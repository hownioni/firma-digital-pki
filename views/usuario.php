<h1>Panel de usuario</h1>

<ol class="pasos">
  <li class="activo">Genera tus llaves</li>
  <li>El administrador aprueba</li>
  <li>Descarga tu certificado</li>
  <li><a href="?p=solicitud">Firma tu solicitud</a></li>
</ol>

<div id="aviso-sin-admin" class="aviso aviso-rojo" hidden>
  <strong>Aún no puedes generar tu certificado:</strong> el administrador todavía no ha creado el certificado raíz, y sin él nadie puede respaldar el tuyo. Pide al administrador que lo genere en su panel.
</div>

<div class="rejilla-lateral">
  <form id="form-usuario" class="tarjeta" novalidate>
    <h2>1. Generar mis llaves</h2>
    <p class="tenue">Se crea tu par de llaves RSA y una solicitud de certificado (CSR). Tu certificado lo firma el administrador; no es autofirmado.</p>
    <?php $prefijo = 'usuario'; $ejemploUnidad = 'Ej. Ing. en Sistemas Computacionales'; require __DIR__ . '/_identidad.php'; ?>
    <button class="btn" type="submit" id="btn-usuario">Generar mis llaves</button>
  </form>

  <form id="form-consulta" class="tarjeta" novalidate>
    <h2>2. Mi certificado</h2>
    <p class="tenue">Consulta si el administrador ya firmó tu certificado y descárgalo.</p>
    <label>Correo con el que generaste tus llaves
      <input name="correo" id="consulta-correo" type="email" required autocomplete="email" placeholder="nombre@tuxtla.tecnm.mx">
    </label>
    <button class="btn btn-secundario" type="submit" id="btn-consulta">Consultar estado</button>
    <div id="resultado-consulta"></div>
  </form>
</div>

<?php $id = 'descargas-usuario'; require __DIR__ . '/_descargas.php'; ?>
