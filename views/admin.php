<h1>Panel de administrador</h1>
<p class="entrada">Desde aquí administras la autoridad certificadora: tu certificado raíz, la firma de certificados de usuario y la revisión de solicitudes de empleo.</p>

<div class="pestanas" role="tablist" aria-label="Tareas del administrador">
  <button role="tab" data-pestana="raiz" class="activa" aria-selected="true">1. Certificado raíz</button>
  <button role="tab" data-pestana="aprobar" aria-selected="false">2. Firmar certificados <span class="contador" id="contador-pendientes" hidden></span></button>
  <button role="tab" data-pestana="revisar" aria-selected="false">3. Revisar solicitudes</button>
</div>

<!-- ============ 1. Certificado raíz ============ -->
<section class="panel" data-panel="raiz" role="tabpanel">
  <div id="estado-raiz" class="bloque"><p class="cargando">Consultando el certificado actual…</p></div>

  <form id="form-admin" class="bloque" novalidate>
    <h2 id="titulo-form-admin">Crear certificado raíz</h2>
    <div id="aviso-regenerar" class="aviso aviso-rojo" hidden>
      <strong>Ya existe un certificado raíz.</strong> Si lo regeneras, todos los certificados de usuario emitidos hasta ahora dejarán de verificarse, no solo el tuyo: la cadena de confianza depende de la llave original. Cada usuario tendrá que pedir un certificado nuevo.
    </div>
    <?php $prefijo = 'admin'; $ejemploUnidad = 'Por ejemplo, Centro de Cómputo'; require __DIR__ . '/_identidad.php'; ?>
    <p class="nota">Se genera un par de llaves RSA de 2048 bits y un certificado firmado con SHA-512, válido por 5 años (1825 días).</p>
    <button class="btn" type="submit" id="btn-admin">Crear certificado raíz</button>
  </form>

  <?php $id = 'descargas-admin'; require __DIR__ . '/_descargas.php'; ?>
</section>

<!-- ============ 2. Firmar certificados ============ -->
<section class="panel oculto" data-panel="aprobar" role="tabpanel">
  <form id="form-aprobar" class="bloque" novalidate>
    <h2>Solicitudes de certificado pendientes</h2>
    <p class="entrada">Cada usuario generó sus llaves y te envió una solicitud de certificado. Marca las que quieras firmar y carga tu llave privada: se usa solo para esta firma y no se guarda.</p>
    <div id="lista-pendientes"><p class="cargando">Cargando solicitudes…</p></div>
    <div id="zona-aprobar" class="zona-aprobar" hidden>
      <label class="archivo">Tu llave privada de administrador
        <small>El archivo <code>admin_llave_privada.pem</code> que descargaste al crear el certificado raíz.</small>
        <input type="file" name="llave" accept=".pem,.key,text/plain" required>
      </label>
      <button class="btn" type="submit" id="btn-aprobar">Firmar certificados</button>
    </div>
  </form>
</section>

<!-- ============ 3. Revisar solicitudes ============ -->
<section class="panel oculto" data-panel="revisar" role="tabpanel">
  <div class="fila-titulo">
    <h2>Solicitudes de empleo recibidas</h2>
    <button class="btn btn-secundario btn-chico" id="btn-recargar-solicitudes" type="button">Verificar de nuevo</button>
  </div>
  <p class="entrada">Cada solicitud lleva dos sellos independientes. El primero dice si la firma corresponde al documento y al certificado que la acompaña. El segundo dice si ese certificado lo emitió tu certificado raíz actual.</p>
  <div id="lista-solicitudes"><p class="cargando">Cargando solicitudes…</p></div>
</section>
