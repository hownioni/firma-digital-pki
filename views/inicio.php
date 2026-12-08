<section class="portada" aria-labelledby="titulo-cadena">
  <h1 id="titulo-cadena">Cadena de confianza</h1>
  <p class="entrada">El administrador respalda con su firma el certificado de cada usuario, y cada usuario firma sus solicitudes con su propia llave. Así se ve la cadena en este momento:</p>

  <ol class="cadena" id="cadena" aria-live="polite">
    <li class="eslabon" data-eslabon="raiz">
      <span class="eslabon-tipo">Raíz</span>
      <strong class="eslabon-titulo">Certificado del administrador</strong>
      <span class="eslabon-dato" data-dato>Consultando…</span>
    </li>
    <li class="eslabon" data-eslabon="usuarios">
      <span class="eslabon-tipo">Firmados por la raíz</span>
      <strong class="eslabon-titulo">Certificados de usuario</strong>
      <span class="eslabon-dato" data-dato>Consultando…</span>
    </li>
    <li class="eslabon" data-eslabon="solicitudes">
      <span class="eslabon-tipo">Firmadas por usuarios</span>
      <strong class="eslabon-titulo">Solicitudes de empleo</strong>
      <span class="eslabon-dato" data-dato>Consultando…</span>
    </li>
  </ol>
</section>

<section aria-labelledby="titulo-pasos">
  <h2 id="titulo-pasos">Cómo funciona</h2>
  <ol class="flujo" id="flujo">
    <li data-paso="admin">
      <div>
        <h3>El administrador crea el certificado raíz</h3>
        <p>Genera su llave privada, su llave pública y un certificado firmado por él mismo.</p>
      </div>
      <a class="btn btn-secundario" href="?p=admin">Ir al panel de administrador</a>
    </li>
    <li data-paso="usuario">
      <div>
        <h3>El usuario genera sus llaves</h3>
        <p>Descarga su par de llaves y envía una solicitud de certificado al administrador.</p>
      </div>
      <a class="btn btn-secundario" href="?p=usuario">Generar mis llaves</a>
    </li>
    <li data-paso="aprobar">
      <div>
        <h3>El administrador firma el certificado</h3>
        <p>Aprueba la solicitud con su llave privada; el certificado del usuario queda respaldado por él.</p>
      </div>
      <a class="btn btn-secundario" href="?p=admin#aprobar">Firmar certificados</a>
    </li>
    <li data-paso="firmar">
      <div>
        <h3>El usuario firma su solicitud de empleo</h3>
        <p>Descarga su certificado y firma la solicitud con su llave privada.</p>
      </div>
      <a class="btn btn-secundario" href="?p=solicitud">Llenar solicitud</a>
    </li>
    <li data-paso="revisar">
      <div>
        <h3>El administrador revisa las solicitudes</h3>
        <p>El sistema comprueba por separado la firma de cada solicitud y quién emitió su certificado.</p>
      </div>
      <a class="btn btn-secundario" href="?p=admin#revisar">Revisar solicitudes</a>
    </li>
  </ol>
</section>
