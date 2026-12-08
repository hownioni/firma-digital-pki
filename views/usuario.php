<h1>Panel de usuario</h1>

<ol class="pasos" aria-label="Tu avance">
  <li class="activo">Generar tus llaves</li>
  <li>Esperar la firma del administrador</li>
  <li>Descargar tu certificado</li>
  <li><a href="?p=solicitud">Firmar tu solicitud</a></li>
</ol>

<div id="aviso-sin-admin" class="aviso aviso-rojo" hidden>
  <strong>Todavía no puedes obtener un certificado.</strong> El administrador aún no crea el certificado raíz, y sin él nadie puede respaldar el tuyo. Pídele que lo cree en su panel y vuelve a intentarlo.
</div>

<div class="rejilla-lateral">
  <form id="form-usuario" class="bloque" novalidate>
    <h2>Generar mis llaves</h2>
    <p class="entrada">Se crean tu par de llaves RSA y una solicitud de certificado. Tu certificado no lo firmas tú: lo firma el administrador.</p>
    <?php $prefijo = 'usuario'; $ejemploUnidad = 'Por ejemplo, Ing. en Sistemas Computacionales'; require __DIR__ . '/_identidad.php'; ?>
    <button class="btn" type="submit" id="btn-usuario">Generar mis llaves</button>
  </form>

  <form id="form-consulta" class="bloque bloque-lateral" novalidate>
    <h2>Mi certificado</h2>
    <p class="entrada">Consulta si el administrador ya firmó tu certificado.</p>
    <label>Correo con el que generaste tus llaves
      <input name="correo" id="consulta-correo" type="email" required autocomplete="email" placeholder="nombre@tuxtla.tecnm.mx">
    </label>
    <button class="btn btn-secundario" type="submit" id="btn-consulta">Consultar estado</button>
    <div id="resultado-consulta" aria-live="polite"></div>
  </form>
</div>

<?php $id = 'descargas-usuario'; require __DIR__ . '/_descargas.php'; ?>
