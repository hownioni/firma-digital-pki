<h1>Panel de administrador</h1>
<p class="tenue">Aquí se administra la autoridad certificadora: el certificado raíz, la aprobación de certificados de usuario y la revisión de solicitudes.</p>

<div class="pestanas" role="tablist">
  <button role="tab" data-pestana="raiz" class="activa">1. Certificado raíz</button>
  <button role="tab" data-pestana="aprobar">2. Aprobar certificados <span class="contador" id="contador-pendientes" hidden></span></button>
  <button role="tab" data-pestana="revisar">3. Revisar solicitudes</button>
</div>

<!-- ============ 1. Certificado raíz ============ -->
<section class="panel" data-panel="raiz">
  <div id="estado-raiz" class="tarjeta"><p class="cargando">Consultando el certificado actual…</p></div>

  <form id="form-admin" class="tarjeta" novalidate>
    <h2 id="titulo-form-admin">Generar llaves y certificado raíz</h2>
    <div id="aviso-regenerar" class="aviso aviso-rojo" hidden>
      <strong>Atención:</strong> ya existe un certificado raíz. Si generas uno nuevo, <strong>todos los certificados de usuario emitidos hasta ahora dejarán de verificarse</strong>, no solo el tuyo: la cadena de confianza depende de la llave original. Los usuarios tendrán que pedir un certificado nuevo.
    </div>
    <?php $prefijo = 'admin'; $ejemploUnidad = 'Ej. Centro de Cómputo'; require __DIR__ . '/_identidad.php'; ?>
    <p class="tenue">Se generará un par RSA de 2048 bits y un certificado autofirmado SHA-512 con vigencia de 5 años (1825 días).</p>
    <button class="btn" type="submit" id="btn-admin">Generar llaves y certificado</button>
  </form>

  <?php $id = 'descargas-admin'; require __DIR__ . '/_descargas.php'; ?>
</section>

<!-- ============ 2. Aprobar certificados ============ -->
<section class="panel oculto" data-panel="aprobar">
  <form id="form-aprobar" class="tarjeta" novalidate>
    <h2>Solicitudes de certificado pendientes</h2>
    <p class="tenue">Cada usuario generó sus llaves y envió su CSR. Selecciona las que quieras aprobar y sube tu llave privada para firmarlas. La llave se usa solo para esta operación y no se guarda.</p>
    <div id="lista-pendientes"><p class="cargando">Cargando…</p></div>
    <div id="zona-aprobar" hidden>
      <label class="archivo">Tu llave privada de administrador (admin_llave_privada.pem)
        <input type="file" name="llave" accept=".pem,.key,text/plain" required>
      </label>
      <button class="btn" type="submit" id="btn-aprobar">Firmar certificados seleccionados</button>
    </div>
  </form>
</section>

<!-- ============ 3. Revisar solicitudes ============ -->
<section class="panel oculto" data-panel="revisar">
  <div class="tarjeta">
    <div class="fila-titulo">
      <h2>Solicitudes de empleo recibidas</h2>
      <button class="btn btn-secundario btn-chico" id="btn-recargar-solicitudes" type="button">↻ Volver a verificar</button>
    </div>
    <p class="tenue">Para cada solicitud se comprueban dos cosas por separado:
      <strong>(1)</strong> que la firma corresponda al documento y al certificado que la acompaña, y
      <strong>(2)</strong> que ese certificado haya sido emitido por el administrador vigente (cadena de confianza).</p>
    <div id="lista-solicitudes"><p class="cargando">Cargando…</p></div>
  </div>
</section>
