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

/**
 * Llama a la API. Siempre devuelve un objeto {ok, mensaje, ...}: los
 * errores de red también se convierten en un mensaje entendible.
 */
async function api(accion, opciones = {}) {
  const url = 'api.php?accion=' + encodeURIComponent(accion) + (opciones.consulta ? '&' + new URLSearchParams(opciones.consulta) : '');
  try {
    const respuesta = await fetch(url, {
      method: opciones.cuerpo ? 'POST' : 'GET',
      body: opciones.cuerpo,
    });
    const datos = await respuesta.json().catch(() => null);
    if (!datos) {
      return { ok: false, mensaje: 'El servidor respondió algo inesperado (código ' + respuesta.status + ').' };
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
 * que el navegador no los bloquee) y muestra el panel con botones para
 * volver a descargarlos.
 */
async function entregarArchivos(idPanel, mensaje, archivos) {
  const panel = document.getElementById(idPanel);
  panel.querySelector('[data-mensaje]').textContent = mensaje;
  const lista = panel.querySelector('[data-archivos]');
  lista.innerHTML = '';
  archivos.forEach((archivo, i) => {
    const li = document.createElement('li');
    li.innerHTML = '<span><strong>' + esc(archivo.nombre) + '</strong><br><small class="tenue">' + esc(archivo.descripcion) + '</small></span>';
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'btn btn-secundario btn-chico';
    boton.textContent = '⬇ Descargar';
    boton.addEventListener('click', () => descargarTexto(archivo.nombre, archivo.contenido));
    li.appendChild(boton);
    lista.appendChild(li);
  });
  panel.classList.remove('oculto');
  panel.focus();
  panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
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
      nota.textContent = archivo ? '📄 ' + archivo.name : 'Ningún archivo seleccionado';
      input.closest('label').classList.toggle('con-archivo', !!archivo);
    });
  });
}

function insignia(estado, texto) {
  return '<span class="insignia insignia-' + esc(estado) + '">' + esc(texto) + '</span>';
}

const ETIQUETAS_ESTADO = {
  pendiente: '⏳ Pendiente de aprobación',
  emitido: '✅ Emitido',
  rechazado: '⛔ Rechazado',
  reemplazado: '♻️ Reemplazado',
};

/* =====================================================================
 *  Inicio
 * ===================================================================== */

async function iniciarInicio() {
  const estado = await api('admin.estado');
  const pasos = document.querySelectorAll('#flujo li');
  if (!estado.ok) {
    toast(estado.mensaje, 'error');
    return;
  }
  const marcar = (paso, texto, clase) => {
    const li = document.querySelector('#flujo [data-paso="' + paso + '"]');
    li.classList.add(clase);
    const nota = li.querySelector('[data-estado]');
    if (nota && texto) nota.textContent = texto;
  };
  pasos.forEach((li) => li.classList.remove('hecho', 'siguiente'));
  if (estado.admin) {
    marcar('admin', '✔ Certificado raíz de ' + estado.admin.nombre + ' vigente hasta ' + estado.admin.certificado.valido_hasta.slice(0, 10) + '.', 'hecho');
    if (estado.pendientes > 0) {
      marcar('aprobar', '⏳ Hay ' + estado.pendientes + ' certificado(s) esperando tu firma.', 'siguiente');
    } else {
      marcar('usuario', '', 'siguiente');
    }
  } else {
    marcar('admin', '⚠ Todavía no existe. Empieza aquí.', 'siguiente');
  }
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
  document.getElementById('aviso-regenerar').hidden = !hay;
  document.getElementById('titulo-form-admin').textContent = hay ? 'Regenerar llaves y certificado raíz' : 'Generar llaves y certificado raíz';
  document.getElementById('btn-admin').textContent = hay ? 'Regenerar llaves y certificado' : 'Generar llaves y certificado';
  document.getElementById('btn-admin').classList.toggle('btn-peligro', hay);

  if (!hay) {
    caja.innerHTML = '<h2>Certificado raíz actual</h2><p class="aviso aviso-ambar">Todavía no existe un certificado de administrador. Mientras no lo generes, los usuarios no pueden obtener su certificado.</p>';
    return estado;
  }
  const c = estado.admin.certificado;
  caja.innerHTML =
    '<div class="fila-titulo"><h2>Certificado raíz actual</h2>' + insignia('valida', '✔ Vigente') + '</div>' +
    '<dl class="detalle compacto">' +
    '<dt>Titular</dt><dd>' + esc(c.sujeto) + '</dd>' +
    '<dt>Área</dt><dd>' + esc(estado.admin.unidad) + '</dd>' +
    '<dt>Vigencia</dt><dd>' + esc(c.valido_desde) + ' → ' + esc(c.valido_hasta) + ' (UTC)</dd>' +
    '<dt>Número de serie</dt><dd><code>' + esc(c.serie) + '</code></dd>' +
    '<dt>Huella SHA-256</dt><dd><code class="hex">' + esc(c.huella) + '</code></dd>' +
    '<dt>Emitidos con él</dt><dd>' + estado.emitidos + ' certificado(s) de usuario vigentes · ' + estado.pendientes + ' pendiente(s)</dd>' +
    '</dl><a class="btn btn-secundario btn-chico" href="api.php?accion=admin.certificado">⬇ Descargar certificado</a>';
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
      '<p>Esto <strong>invalida la verificación de TODOS los certificados de usuario</strong> emitidos hasta ahora, no solo el tuyo.</p>' +
      '<p>Las solicitudes ya firmadas aparecerán como “certificado no emitido por el administrador vigente” y los usuarios tendrán que pedir un certificado nuevo.</p>',
      'Sí, regenerar'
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
    caja.innerHTML = '<p class="vacio">🎉 No hay solicitudes de certificado pendientes.</p>';
    return;
  }
  caja.innerHTML =
    '<table class="tabla"><thead><tr><th><input type="checkbox" id="todos" checked aria-label="Seleccionar todas"></th>' +
    '<th>Titular</th><th>Área</th><th>Solicitado</th><th></th></tr></thead><tbody>' +
    r.solicitudes.map((s) =>
      '<tr><td><input type="checkbox" name="ids[]" value="' + s.id + '" checked aria-label="Aprobar a ' + esc(s.nombre) + '"></td>' +
      '<td><strong>' + esc(s.nombre) + '</strong><br><small class="tenue">' + esc(s.correo) + '</small></td>' +
      '<td>' + esc(s.unidad) + '</td><td>' + esc(s.creado_en) + '</td>' +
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
    toast('Selecciona al menos una solicitud para aprobar.', 'error');
    return;
  }
  if (!form.llave.files.length) {
    toast('Sube tu llave privada de administrador para poder firmar.', 'error');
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
    form.querySelector('.archivo-nombre').textContent = 'Ningún archivo seleccionado';
    form.querySelector('label.archivo').classList.remove('con-archivo');
    await cargarPendientes();
    await cargarEstadoAdmin();
  }
}

async function rechazarPendiente(boton) {
  const acepta = await confirmar(
    '¿Rechazar la solicitud?',
    '<p>Se rechazará la solicitud de certificado de <strong>' + esc(boton.dataset.nombre) + '</strong>. Tendrá que generar sus llaves de nuevo.</p>',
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

function tarjetaVerificacion(titulo, v) {
  const clase = v.valida ? 'valida' : (v.estado === 'error' ? 'error' : 'invalida');
  const icono = v.valida ? '✔' : '✘';
  const pasos = (v.comprobaciones || []).map((c) =>
    '<li class="' + (c.ok ? 'ok' : 'mal') + '">' + (c.ok ? '✔' : '✘') + ' <strong>' + esc(c.nombre) + ':</strong> ' + esc(c.detalle) + '</li>'
  ).join('');
  return '<div class="verificacion verificacion-' + clase + '">' +
    '<div class="verificacion-titulo">' + icono + ' ' + esc(titulo) + '</div>' +
    '<div>' + esc(v.mensaje) + '</div>' + (pasos ? '<ul>' + pasos + '</ul>' : '') + '</div>';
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
    caja.innerHTML = '<p class="vacio">Todavía no se ha recibido ninguna solicitud de empleo.</p>';
    return;
  }
  caja.innerHTML = r.solicitudes.map((s) => {
    const f = s.verificacion_firma;
    const c = s.verificacion_cadena;
    return '<article class="solicitud">' +
      '<header><div><h3>' + esc(s.puesto) + '</h3><span class="tenue">#' + s.id + ' · ' + esc(s.nombre) + ' · ' + esc(s.correo) + ' · firmada el ' + esc(s.fecha_firma) + '</span></div>' +
      '<div class="insignias">' + insignia(f.valida ? 'valida' : 'invalida', (f.valida ? '✔' : '✘') + ' Firma') +
      insignia(c.valida ? 'valida' : 'invalida', (c.valida ? '✔' : '✘') + ' Cadena de confianza') + '</div></header>' +
      '<div class="verificaciones">' +
      tarjetaVerificacion('1. ¿La firma es válida contra el certificado adjunto?', f) +
      tarjetaVerificacion('2. ¿El certificado fue emitido por el administrador?', c) +
      '</div>' +
      '<details><summary>Ver solicitud, firma y certificado</summary><dl class="detalle">' +
      '<dt>Teléfono</dt><dd>' + esc(s.telefono) + '</dd>' +
      '<dt>Experiencia</dt><dd class="pre">' + esc(s.experiencia) + '</dd>' +
      '<dt>Cadena original</dt><dd><code>' + esc(s.cadena_original) + '</code></dd>' +
      '<dt>Firma (hex)</dt><dd><code class="hex">' + esc(s.firma_hex) + '</code></dd>' +
      '<dt>Certificado: titular</dt><dd>' + esc(s.certificado.sujeto) + '</dd>' +
      '<dt>Certificado: emisor</dt><dd>' + esc(s.certificado.emisor) + '</dd>' +
      '<dt>Certificado: serie</dt><dd><code>' + esc(s.certificado.serie) + '</code></dd>' +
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
    document.getElementById('aviso-sin-admin').hidden = false;
    document.getElementById('aviso-sin-admin').scrollIntoView({ behavior: 'smooth' });
    toast(r.mensaje, 'error', 10000);
    return;
  }
  if (!r.ok && r.error === 'confirmacion_requerida') {
    const acepta = await confirmar(
      '¿Generar un par de llaves nuevo?',
      '<p>' + esc(r.mensaje) + '</p><p>Tu certificado actual (o tu solicitud pendiente) quedará como <em>reemplazado</em> y el administrador tendrá que firmar el nuevo.</p>',
      'Sí, generar nuevas'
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
    caja.innerHTML = '<p class="aviso aviso-ambar">' + esc(r.mensaje) + '</p>';
    return;
  }
  const [actual, ...anteriores] = r.historial;
  let html = '<div class="estado-cert">' + insignia(actual.estado, ETIQUETAS_ESTADO[actual.estado]) + '<p>';
  if (actual.estado === 'pendiente') {
    html += 'Tu solicitud del ' + esc(actual.creado_en) + ' espera la firma del administrador. Vuelve a consultar más tarde.';
  } else if (actual.estado === 'emitido') {
    html += 'Firmado por <strong>' + esc(actual.certificado.emisor) + '</strong>. Válido hasta ' + esc(actual.certificado.valido_hasta) + '.</p>' +
      '<p><a class="btn" href="api.php?accion=usuario.certificado&id=' + actual.id + '">⬇ Descargar mi certificado</a> ' +
      '<a class="btn btn-secundario" href="?p=solicitud">Siguiente: firmar solicitud →</a>';
  } else if (actual.estado === 'rechazado') {
    html += 'El administrador rechazó tu solicitud. Puedes generar tus llaves de nuevo.';
  }
  html += '</p></div>';
  if (anteriores.length) {
    html += '<details><summary>Historial (' + anteriores.length + ' anterior/es)</summary><ul class="historial">' +
      anteriores.map((c) => '<li>' + insignia(c.estado, ETIQUETAS_ESTADO[c.estado]) + ' solicitado el ' + esc(c.creado_en) + '</li>').join('') +
      '</ul></details>';
  }
  caja.innerHTML = html;
  const pasos = document.querySelectorAll('.pasos li');
  pasos.forEach((li, i) => li.classList.toggle('activo', i === ({ pendiente: 1, emitido: 2 }[actual.estado] ?? 0)));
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
  panel.querySelector('[data-cadena]').textContent = r.solicitud.cadena_original;
  panel.querySelector('[data-firma]').textContent = r.solicitud.firma_hex;
  panel.querySelector('[data-firmante]').textContent = r.solicitud.certificado.sujeto + ' — emitido por ' + r.solicitud.certificado.emisor;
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
