'use strict';

/* =====================================================================
 *  Utilidades comunes
 * ===================================================================== */

/** Escapa texto para insertarlo en HTML. */
function esc(texto) {
  return String(texto ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[c]));
}

const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

/** "2026-12-08 08:23:10" -> "8 dic 2026, 08:23" */
function fecha(valor, conHora = true) {
  const m = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/.exec(valor || '');
  if (!m) return valor || '';
  const texto = Number(m[3]) + ' ' + MESES[Number(m[2]) - 1] + ' ' + m[1];
  return conHora && m[4] ? texto + ', ' + m[4] + ':' + m[5] : texto;
}

function plural(n, uno, varios) {
  return n + ' ' + (n === 1 ? uno : varios);
}

/**
 * Llama a la API. Siempre devuelve un objeto {ok, mensaje, ...}: los
 * errores de red también se convierten en un mensaje entendible.
 */
async function api(accion, opciones = {}) {
  const url = 'api.php?accion=' + encodeURIComponent(accion) + (opciones.consulta ? '&' + new URLSearchParams(opciones.consulta) : '');
  try {
    const respuesta = await fetch(url, { method: opciones.cuerpo ? 'POST' : 'GET', body: opciones.cuerpo });
    const datos = await respuesta.json().catch(() => null);
    if (!datos) {
      return { ok: false, mensaje: 'El servidor respondió algo inesperado (código ' + respuesta.status + '). Inténtalo de nuevo.' };
    }
    return datos;
  } catch {
    return { ok: false, error: 'red', mensaje: 'No se pudo contactar al servidor. Revisa que esté en ejecución y tu conexión.' };
  }
}

function toast(mensaje, tipo = 'info', duracion = 6000) {
  const nodo = document.createElement('div');
  nodo.className = 'toast toast-' + tipo;
  nodo.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
  nodo.textContent = mensaje;
  document.getElementById('toasts').appendChild(nodo);
  setTimeout(() => nodo.classList.add('saliendo'), duracion);
  setTimeout(() => nodo.remove(), duracion + 400);
}

/** Pone un botón en estado "trabajando…" y lo deshabilita. */
function ocupado(boton, activo, texto) {
  if (activo) {
    boton.dataset.original = boton.innerHTML;
    boton.disabled = true;
    boton.innerHTML = '<span class="spinner" aria-hidden="true"></span> ' + esc(texto);
  } else {
    boton.disabled = false;
    boton.innerHTML = boton.dataset.original || boton.innerHTML;
  }
}

/** Ventana de confirmación. Resuelve true si la persona acepta. */
function confirmar(titulo, cuerpoHtml, textoAceptar) {
  const modal = document.getElementById('modal');
  document.getElementById('modal-titulo').textContent = titulo;
  document.getElementById('modal-cuerpo').innerHTML = cuerpoHtml;
  document.getElementById('modal-aceptar').textContent = textoAceptar;
  modal.returnValue = '';
  modal.showModal();
  return new Promise((resolver) => {
    modal.addEventListener('close', () => resolver(modal.returnValue === 'aceptar'), { once: true });
  });
}

/** Descarga un archivo de texto generado en memoria (no pasa por el servidor). */
function descargarTexto(nombre, contenido) {
  const url = URL.createObjectURL(new Blob([contenido], { type: 'application/x-pem-file' }));
  const enlace = document.createElement('a');
  enlace.href = url;
  enlace.download = nombre;
  document.body.appendChild(enlace);
  enlace.click();
  enlace.remove();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}

/**
 * Descarga automáticamente los archivos (con una pausa entre cada uno para
 * que el navegador no los bloquee) y muestra la lista para volver a
 * descargarlos.
 */
async function entregarArchivos(idPanel, mensaje, archivos) {
  const panel = document.getElementById(idPanel);
  panel.querySelector('[data-mensaje]').textContent = mensaje;
  const lista = panel.querySelector('[data-archivos]');
  lista.innerHTML = '';
  archivos.forEach((archivo) => {
    const li = document.createElement('li');
    li.innerHTML = '<span><strong>' + esc(archivo.nombre) + '</strong><small>' + esc(archivo.descripcion) + '</small></span>';
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'btn btn-secundario btn-chico';
    boton.textContent = 'Descargar de nuevo';
    boton.addEventListener('click', () => descargarTexto(archivo.nombre, archivo.contenido));
    li.appendChild(boton);
    lista.appendChild(li);
  });
  panel.classList.remove('oculto');
  panel.focus();
  panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
  for (const archivo of archivos) {
    descargarTexto(archivo.nombre, archivo.contenido);
    await new Promise((r) => setTimeout(r, 400));
  }
}

/** Valida el formulario con las reglas HTML y enfoca el primer campo con error. */
function formularioValido(form) {
  if (form.checkValidity()) return true;
  const invalido = form.querySelector(':invalid');
  const detalles = invalido.closest('details');
  if (detalles) detalles.open = true;
  invalido.focus();
  const etiqueta = invalido.closest('label')?.childNodes[0]?.textContent.trim() || 'Un campo';
  toast('Revisa el campo "' + etiqueta + '": ' + invalido.validationMessage, 'error');
  return false;
}

/** Muestra el nombre del archivo elegido en los campos de archivo. */
function mejorarCamposArchivo() {
  document.querySelectorAll('label.archivo input[type=file]').forEach((input) => {
    const nota = document.createElement('span');
    nota.className = 'archivo-nombre';
    nota.textContent = 'Ningún archivo seleccionado';
    input.after(nota);
    input.addEventListener('change', () => {
      const archivo = input.files[0];
      nota.textContent = archivo ? 'Seleccionado: ' + archivo.name : 'Ningún archivo seleccionado';
      input.closest('label').classList.toggle('con-archivo', !!archivo);
    });
  });
}

function limpiarCampoArchivo(form) {
  form.querySelectorAll('label.archivo').forEach((label) => {
    label.classList.remove('con-archivo');
    label.querySelector('.archivo-nombre').textContent = 'Ningún archivo seleccionado';
  });
}

const ESTADOS = {
  pendiente: 'Pendiente de firma',
  emitido: 'Emitido',
  rechazado: 'Rechazado',
  reemplazado: 'Reemplazado',
};

function etiquetaEstado(estado) {
  return '<span class="estado estado-' + esc(estado) + '">' + esc(ESTADOS[estado] || estado) + '</span>';
}

/* =====================================================================
 *  Inicio: la cadena de confianza en vivo
 * ===================================================================== */

async function iniciarInicio() {
  const [estado, solicitudes] = await Promise.all([api('admin.estado'), api('solicitud.listar')]);
  if (!estado.ok) {
    toast(estado.mensaje, 'error', 10000);
    document.querySelectorAll('#cadena [data-dato]').forEach((d) => { d.textContent = 'Sin conexión con la base de datos.'; });
    return;
  }
  const eslabon = (nombre, clase, texto) => {
    const li = document.querySelector('[data-eslabon="' + nombre + '"]');
    li.classList.add(clase);
    li.querySelector('[data-dato]').textContent = texto;
  };
  const paso = (nombre, clase) => document.querySelector('#flujo [data-paso="' + nombre + '"]').classList.add(clase);

  const lista = solicitudes.ok ? solicitudes.solicitudes : [];
  const confiables = lista.filter((s) => s.verificacion_firma.valida && s.verificacion_cadena.valida).length;

  if (!estado.admin) {
    eslabon('raiz', 'pendiente', 'Todavía no existe. Es el primer paso.');
    eslabon('usuarios', 'sin-datos', 'Sin raíz no se puede firmar ninguno.');
    eslabon('solicitudes', 'sin-datos', lista.length ? plural(lista.length, 'solicitud recibida', 'solicitudes recibidas') + ', ninguna con cadena confiable.' : 'Ninguna todavía.');
    paso('admin', 'siguiente');
    return;
  }

  eslabon('raiz', 'listo', estado.admin.nombre + ', vigente hasta el ' + fecha(estado.admin.certificado.valido_hasta, false) + '.');
  paso('admin', 'hecho');

  if (estado.emitidos > 0) {
    eslabon('usuarios', 'listo', plural(estado.emitidos, 'certificado vigente', 'certificados vigentes') + (estado.pendientes ? ' y ' + plural(estado.pendientes, 'esperando firma', 'esperando firma') + '.' : '.'));
  } else if (estado.pendientes > 0) {
    eslabon('usuarios', 'pendiente', plural(estado.pendientes, 'solicitud espera', 'solicitudes esperan') + ' tu firma.');
  } else {
    eslabon('usuarios', 'sin-datos', 'Ningún usuario ha generado sus llaves.');
  }

  if (confiables > 0) {
    eslabon('solicitudes', 'listo', plural(lista.length, 'recibida', 'recibidas') + '; ' + plural(confiables, 'con firma y cadena válidas', 'con firma y cadena válidas') + '.');
  } else if (lista.length > 0) {
    eslabon('solicitudes', 'sin-datos', plural(lista.length, 'recibida', 'recibidas') + ', ninguna con cadena confiable.');
  } else {
    eslabon('solicitudes', 'sin-datos', 'Ninguna todavía.');
  }

  // El siguiente paso según el estado real; los anteriores quedan como hechos.
  const orden = ['admin', 'usuario', 'aprobar', 'firmar', 'revisar'];
  let siguiente = 'revisar';
  if (estado.pendientes > 0) siguiente = 'aprobar';
  else if (estado.emitidos === 0) siguiente = 'usuario';
  else if (confiables === 0 && lista.length === 0) siguiente = 'firmar';
  orden.slice(1, orden.indexOf(siguiente)).forEach((p) => paso(p, 'hecho'));
  paso(siguiente, 'siguiente');
}

/* =====================================================================
 *  Panel de administrador
 * ===================================================================== */

function cambiarPestana(nombre) {
  document.querySelectorAll('[data-pestana]').forEach((b) => {
    const activa = b.dataset.pestana === nombre;
    b.classList.toggle('activa', activa);
    b.setAttribute('aria-selected', activa);
  });
  document.querySelectorAll('[data-panel]').forEach((p) => p.classList.toggle('oculto', p.dataset.panel !== nombre));
  history.replaceState(null, '', '#' + nombre);
  if (nombre === 'aprobar') cargarPendientes();
  if (nombre === 'revisar') cargarSolicitudes();
}

async function cargarEstadoAdmin() {
  const caja = document.getElementById('estado-raiz');
  const estado = await api('admin.estado');
  if (!estado.ok) {
    caja.innerHTML = '<p class="aviso aviso-rojo">' + esc(estado.mensaje) + '</p>';
    return null;
  }
  const contador = document.getElementById('contador-pendientes');
  contador.hidden = estado.pendientes === 0;
  contador.textContent = estado.pendientes;

  const hay = !!estado.admin;
  const boton = document.getElementById('btn-admin');
  document.getElementById('aviso-regenerar').hidden = !hay;
  document.getElementById('titulo-form-admin').textContent = hay ? 'Regenerar certificado raíz' : 'Crear certificado raíz';
  boton.textContent = hay ? 'Regenerar certificado raíz' : 'Crear certificado raíz';
  boton.classList.toggle('btn-peligro', hay);

  if (!hay) {
    caja.innerHTML = '<h2>Tu certificado raíz</h2><p class="vacio"><strong>Todavía no existe.</strong> Créalo con el formulario de abajo; mientras no exista, ningún usuario puede obtener su certificado.</p>';
    return estado;
  }
  const c = estado.admin.certificado;
  caja.innerHTML =
    '<div class="fila-titulo"><h2>Tu certificado raíz</h2><span class="estado estado-vigente">Vigente</span></div>' +
    '<dl class="detalle">' +
    '<dt>Titular</dt><dd>' + esc(c.sujeto) + '</dd>' +
    '<dt>Área</dt><dd>' + esc(estado.admin.unidad) + '</dd>' +
    '<dt>Vigencia</dt><dd>Del ' + esc(fecha(c.valido_desde, false)) + ' al ' + esc(fecha(c.valido_hasta, false)) + '</dd>' +
    '<dt>Número de serie</dt><dd><code class="dato">' + esc(c.serie) + '</code></dd>' +
    '<dt>Huella SHA-256</dt><dd><code class="dato hex">' + esc(c.huella) + '</code></dd>' +
    '<dt>Certificados de usuario</dt><dd>' + plural(estado.emitidos, 'vigente', 'vigentes') + ' y ' + plural(estado.pendientes, 'pendiente de firma', 'pendientes de firma') + '</dd>' +
    '</dl><a class="btn btn-secundario btn-chico" href="api.php?accion=admin.certificado">Descargar certificado raíz</a>';
  return estado;
}

async function enviarFormularioAdmin(evento) {
  evento.preventDefault();
  const form = evento.target;
  if (!formularioValido(form)) return;
  const boton = document.getElementById('btn-admin');
  const datos = new FormData(form);

  if (!document.getElementById('aviso-regenerar').hidden) {
    const acepta = await confirmar(
      '¿Regenerar el certificado raíz?',
      '<p>Esto <strong>invalida la verificación de todos los certificados de usuario</strong> emitidos hasta ahora, no solo el tuyo.</p>' +
      '<p>Las solicitudes ya firmadas aparecerán con la cadena de confianza rota, y cada usuario tendrá que pedir un certificado nuevo.</p>',
      'Regenerar'
    );
    if (!acepta) return;
    datos.append('confirmar', '1');
  }

  ocupado(boton, true, 'Generando llaves…');
  const r = await api('admin.generar', { cuerpo: datos });
  ocupado(boton, false);
  if (!r.ok) {
    toast(r.mensaje, 'error', 9000);
    return;
  }
  toast(r.mensaje, 'exito');
  await cargarEstadoAdmin();
  await entregarArchivos('descargas-admin', r.mensaje, r.archivos);
}

async function cargarPendientes() {
  const caja = document.getElementById('lista-pendientes');
  const zona = document.getElementById('zona-aprobar');
  const r = await api('admin.pendientes');
  if (!r.ok) {
    caja.innerHTML = '<p class="aviso aviso-rojo">' + esc(r.mensaje) + '</p>';
    return;
  }
  zona.hidden = r.solicitudes.length === 0;
  if (r.solicitudes.length === 0) {
    caja.innerHTML = '<p class="vacio"><strong>No hay solicitudes pendientes.</strong> Cuando un usuario genere sus llaves, su solicitud aparecerá aquí.</p>';
    return;
  }
  caja.innerHTML =
    '<table class="tabla"><thead><tr><th><input type="checkbox" id="todos" checked aria-label="Marcar todas"></th>' +
    '<th>Titular</th><th>Área</th><th>Solicitado</th><th><span class="sr-only">Acciones</span></th></tr></thead><tbody>' +
    r.solicitudes.map((s) =>
      '<tr><td><input type="checkbox" name="ids[]" value="' + s.id + '" checked aria-label="Firmar el certificado de ' + esc(s.nombre) + '"></td>' +
      '<td><strong>' + esc(s.nombre) + '</strong><small>' + esc(s.correo) + '</small></td>' +
      '<td>' + esc(s.unidad) + '</td><td>' + esc(fecha(s.creado_en)) + '</td>' +
      '<td><button type="button" class="btn btn-secundario btn-chico" data-rechazar="' + s.id + '" data-nombre="' + esc(s.nombre) + '">Rechazar</button></td></tr>'
    ).join('') + '</tbody></table>';
  document.getElementById('todos').addEventListener('change', (e) => {
    caja.querySelectorAll('input[name="ids[]"]').forEach((c) => { c.checked = e.target.checked; });
  });
}

async function enviarAprobacion(evento) {
  evento.preventDefault();
  const form = evento.target;
  const datos = new FormData(form);
  if (datos.getAll('ids[]').length === 0) {
    toast('Marca al menos una solicitud para firmarla.', 'error');
    return;
  }
  if (!form.llave.files.length) {
    toast('Carga tu llave privada de administrador para poder firmar.', 'error');
    form.llave.focus();
    return;
  }
  const boton = document.getElementById('btn-aprobar');
  ocupado(boton, true, 'Firmando certificados…');
  const r = await api('admin.aprobar', { cuerpo: datos });
  ocupado(boton, false);
  toast(r.mensaje, r.ok ? 'exito' : 'error', 9000);
  if (r.ok) {
    form.reset();
    limpiarCampoArchivo(form);
    await cargarPendientes();
    await cargarEstadoAdmin();
  }
}

async function rechazarPendiente(boton) {
  const acepta = await confirmar(
    '¿Rechazar la solicitud?',
    '<p>Se rechazará la solicitud de certificado de <strong>' + esc(boton.dataset.nombre) + '</strong>. Para obtener un certificado tendrá que generar sus llaves de nuevo.</p>',
    'Rechazar'
  );
  if (!acepta) return;
  const datos = new FormData();
  datos.append('id', boton.dataset.rechazar);
  const r = await api('admin.rechazar', { cuerpo: datos });
  toast(r.mensaje, r.ok ? 'exito' : 'error');
  await cargarPendientes();
  await cargarEstadoAdmin();
}

/** El sello: el resultado de una verificación estampado sobre el documento. */
function sello(valida, textoSi, textoNo, rotulo) {
  return '<span class="sello estampar' + (valida ? '' : ' sello-invalido') + '" role="img" aria-label="' + esc(rotulo + ': ' + (valida ? textoSi : textoNo)) + '">' +
    esc(valida ? textoSi : textoNo) + '<small>' + esc(rotulo) + '</small></span>';
}

function motivo(titulo, v) {
  const pasos = (v.comprobaciones || []).map((c) =>
    '<li class="' + (c.ok ? 'ok' : 'mal') + '"><strong>' + esc(c.nombre) + '.</strong> ' + esc(c.detalle) + '</li>'
  ).join('');
  return '<div class="motivo motivo-' + (v.valida ? 'valido' : 'invalido') + '"><h4>' + esc(titulo) + '</h4>' +
    '<p>' + esc(v.mensaje) + '</p>' + (pasos ? '<ul class="comprobaciones">' + pasos + '</ul>' : '') + '</div>';
}

async function cargarSolicitudes() {
  const caja = document.getElementById('lista-solicitudes');
  caja.innerHTML = '<p class="cargando">Verificando firmas…</p>';
  const r = await api('solicitud.listar');
  if (!r.ok) {
    caja.innerHTML = '<p class="aviso aviso-rojo">' + esc(r.mensaje) + '</p>';
    return;
  }
  if (r.solicitudes.length === 0) {
    caja.innerHTML = '<p class="vacio"><strong>Aún no llega ninguna solicitud de empleo.</strong> Los usuarios las envían desde la sección Solicitud de empleo.</p>';
    return;
  }
  caja.innerHTML = r.solicitudes.map((s) => {
    const f = s.verificacion_firma;
    const c = s.verificacion_cadena;
    return '<article class="documento">' +
      '<div class="documento-cabeza"><div>' +
      '<p class="documento-folio">Solicitud núm. ' + s.id + ', firmada el ' + esc(fecha(s.fecha_firma)) + '</p>' +
      '<h3 class="documento-titulo">' + esc(s.puesto) + '</h3>' +
      '<p class="documento-firmante">' + esc(s.nombre) + ', ' + esc(s.correo) + ', tel. ' + esc(s.telefono) + '</p>' +
      '</div><div class="sellos">' +
      sello(f.valida, 'Firma válida', 'Firma no válida', 'Firma del documento') +
      sello(c.valida, 'Emitido por la raíz', 'Cadena no confiable', 'Cadena de confianza') +
      '</div></div>' +
      '<div class="documento-cuerpo"><p class="pre">' + esc(s.experiencia) + '</p></div>' +
      '<div class="motivos">' +
      motivo('¿La firma es válida contra el certificado adjunto?', f) +
      motivo('¿El certificado lo emitió el administrador?', c) +
      '</div>' +
      '<details><summary>Ver la cadena original, la firma y el certificado</summary><dl class="detalle">' +
      '<dt>Cadena original</dt><dd><code class="dato">' + esc(s.cadena_original) + '</code></dd>' +
      '<dt>Firma en hexadecimal</dt><dd><code class="dato hex">' + esc(s.firma_hex) + '</code></dd>' +
      '<dt>Titular del certificado</dt><dd>' + esc(s.certificado.sujeto) + '</dd>' +
      '<dt>Emisor del certificado</dt><dd>' + esc(s.certificado.emisor) + '</dd>' +
      '<dt>Número de serie</dt><dd><code class="dato">' + esc(s.certificado.serie) + '</code></dd>' +
      '</dl></details></article>';
  }).join('');
}

function iniciarAdmin() {
  document.querySelectorAll('[data-pestana]').forEach((b) => b.addEventListener('click', () => cambiarPestana(b.dataset.pestana)));
  document.getElementById('form-admin').addEventListener('submit', enviarFormularioAdmin);
  document.getElementById('form-aprobar').addEventListener('submit', enviarAprobacion);
  document.getElementById('lista-pendientes').addEventListener('click', (e) => {
    const boton = e.target.closest('[data-rechazar]');
    if (boton) rechazarPendiente(boton);
  });
  document.getElementById('btn-recargar-solicitudes').addEventListener('click', cargarSolicitudes);
  cargarEstadoAdmin();
  const desdeHash = () => {
    const pestana = location.hash.slice(1);
    if (['raiz', 'aprobar', 'revisar'].includes(pestana)) cambiarPestana(pestana);
  };
  window.addEventListener('hashchange', desdeHash);
  desdeHash();
}

/* =====================================================================
 *  Panel de usuario
 * ===================================================================== */

async function enviarFormularioUsuario(evento, confirmado = false) {
  evento.preventDefault?.();
  const form = document.getElementById('form-usuario');
  if (!formularioValido(form)) return;
  const boton = document.getElementById('btn-usuario');
  const datos = new FormData(form);
  if (confirmado) datos.append('confirmar', '1');

  ocupado(boton, true, 'Generando llaves…');
  const r = await api('usuario.generar', { cuerpo: datos });
  ocupado(boton, false);

  if (!r.ok && r.error === 'sin_admin') {
    const aviso = document.getElementById('aviso-sin-admin');
    aviso.hidden = false;
    aviso.scrollIntoView({ behavior: 'smooth' });
    toast(r.mensaje, 'error', 10000);
    return;
  }
  if (!r.ok && r.error === 'confirmacion_requerida') {
    const acepta = await confirmar(
      '¿Generar llaves nuevas?',
      '<p>' + esc(r.mensaje) + '</p><p>Tu certificado actual, o tu solicitud pendiente, quedará como reemplazado y el administrador tendrá que firmar el nuevo.</p>',
      'Generar llaves nuevas'
    );
    if (acepta) enviarFormularioUsuario({}, true);
    return;
  }
  if (!r.ok) {
    toast(r.mensaje, 'error', 9000);
    return;
  }
  toast(r.mensaje, 'exito');
  document.getElementById('consulta-correo').value = datos.get('correo');
  await entregarArchivos('descargas-usuario', r.mensaje, r.archivos);
  consultarCertificado();
}

async function consultarCertificado(evento) {
  evento?.preventDefault();
  const form = document.getElementById('form-consulta');
  if (!formularioValido(form)) return;
  const caja = document.getElementById('resultado-consulta');
  const boton = document.getElementById('btn-consulta');
  ocupado(boton, true, 'Consultando…');
  const r = await api('usuario.consultar', { consulta: { correo: form.correo.value } });
  ocupado(boton, false);
  if (!r.ok) {
    caja.innerHTML = '<div class="consulta"><p class="aviso aviso-ambar">' + esc(r.mensaje) + '</p></div>';
    return;
  }
  const [actual, ...anteriores] = r.historial;
  let html = '<div class="consulta">' + etiquetaEstado(actual.estado);
  if (actual.estado === 'pendiente') {
    html += '<p>Enviaste tu solicitud el ' + esc(fecha(actual.creado_en)) + '. Espera a que el administrador la firme y vuelve a consultar.</p>';
  } else if (actual.estado === 'emitido') {
    html += '<p>Lo firmó ' + esc(actual.certificado.emisor) + '. Es válido hasta el ' + esc(fecha(actual.certificado.valido_hasta, false)) + '.</p>' +
      '<p><a class="btn" href="api.php?accion=usuario.certificado&id=' + actual.id + '">Descargar mi certificado</a></p>' +
      '<p><a href="?p=solicitud">Firmar mi solicitud de empleo</a></p>';
  } else if (actual.estado === 'rechazado') {
    html += '<p>El administrador rechazó tu solicitud. Puedes generar tus llaves de nuevo.</p>';
  }
  if (anteriores.length) {
    html += '<details><summary>' + plural(anteriores.length, 'solicitud anterior', 'solicitudes anteriores') + '</summary><ul class="historial">' +
      anteriores.map((c) => '<li>' + esc(ESTADOS[c.estado]) + ', enviada el ' + esc(fecha(c.creado_en)) + '</li>').join('') +
      '</ul></details>';
  }
  caja.innerHTML = html + '</div>';

  const indice = { pendiente: 1, emitido: 2 }[actual.estado] ?? 0;
  document.querySelectorAll('.pasos li').forEach((li, i) => {
    li.classList.toggle('activo', i === indice);
    li.classList.toggle('hecho', i < indice);
  });
}

async function iniciarUsuario() {
  document.getElementById('form-usuario').addEventListener('submit', enviarFormularioUsuario);
  document.getElementById('form-consulta').addEventListener('submit', consultarCertificado);
  const estado = await api('admin.estado');
  if (estado.ok && !estado.admin) {
    document.getElementById('aviso-sin-admin').hidden = false;
  }
}

/* =====================================================================
 *  Solicitud de empleo
 * ===================================================================== */

async function enviarSolicitud(evento) {
  evento.preventDefault();
  const form = evento.target;
  if (!formularioValido(form)) return;
  const boton = document.getElementById('btn-solicitud');
  ocupado(boton, true, 'Firmando…');
  const r = await api('solicitud.enviar', { cuerpo: new FormData(form) });
  ocupado(boton, false);
  if (!r.ok) {
    toast(r.mensaje, 'error', 10000);
    return;
  }
  toast(r.mensaje, 'exito');
  const panel = document.getElementById('resultado-solicitud');
  panel.querySelector('[data-folio]').textContent = 'Solicitud núm. ' + r.solicitud.id + ', firmada el ' + fecha(r.solicitud.fecha_firma);
  panel.querySelector('[data-cadena]').textContent = r.solicitud.cadena_original;
  panel.querySelector('[data-firma]').textContent = r.solicitud.firma_hex;
  panel.querySelector('[data-firmante]').textContent = r.solicitud.certificado.sujeto + ', con certificado emitido por ' + r.solicitud.certificado.emisor;
  panel.classList.remove('oculto');
  form.classList.add('oculto');
  panel.focus();
  panel.scrollIntoView({ behavior: 'smooth' });
}

/* =====================================================================
 *  Arranque
 * ===================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  mejorarCamposArchivo();
  const iniciar = {
    inicio: iniciarInicio,
    admin: iniciarAdmin,
    usuario: iniciarUsuario,
    solicitud: () => document.getElementById('form-solicitud').addEventListener('submit', enviarSolicitud),
  }[document.body.dataset.pagina];
  if (iniciar) iniciar();
});
