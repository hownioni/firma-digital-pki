<section class="hero">
  <h1>Firma digital interna</h1>
  <p>El administrador actúa como <strong>autoridad certificadora</strong> de la organización: respalda con su firma los certificados de los usuarios, y estos firman sus solicitudes de empleo con su propia llave privada.</p>
</section>

<h2>¿Qué sigue?</h2>
<p class="tenue">El sistema revisa en qué paso está y marca el siguiente.</p>
<ol class="flujo" id="flujo">
  <li data-paso="admin">
    <span class="flujo-num">1</span>
    <div>
      <h3>El administrador crea su certificado raíz</h3>
      <p>Genera su llave privada, su llave pública y un certificado autofirmado.</p>
      <p class="flujo-estado" data-estado></p>
      <a class="btn" href="?p=admin">Ir al panel de administrador</a>
    </div>
  </li>
  <li data-paso="usuario">
    <span class="flujo-num">2</span>
    <div>
      <h3>El usuario genera sus llaves</h3>
      <p>Descarga su llave privada y pública; su solicitud de certificado (CSR) queda en espera.</p>
      <a class="btn btn-secundario" href="?p=usuario">Ir al panel de usuario</a>
    </div>
  </li>
  <li data-paso="aprobar">
    <span class="flujo-num">3</span>
    <div>
      <h3>El administrador firma el certificado</h3>
      <p>Aprueba la solicitud con su llave privada; el certificado del usuario queda firmado por él.</p>
      <p class="flujo-estado" data-estado></p>
      <a class="btn btn-secundario" href="?p=admin#aprobar">Aprobar certificados</a>
    </div>
  </li>
  <li data-paso="firmar">
    <span class="flujo-num">4</span>
    <div>
      <h3>El usuario firma su solicitud de empleo</h3>
      <p>Descarga su certificado y firma la solicitud subiendo su llave privada y su certificado.</p>
      <a class="btn btn-secundario" href="?p=solicitud">Llenar solicitud</a>
    </div>
  </li>
  <li data-paso="revisar">
    <span class="flujo-num">5</span>
    <div>
      <h3>El administrador revisa las solicitudes</h3>
      <p>El sistema verifica por separado la firma y la cadena de confianza de cada solicitud.</p>
      <a class="btn btn-secundario" href="?p=admin#revisar">Revisar solicitudes</a>
    </div>
  </li>
</ol>
