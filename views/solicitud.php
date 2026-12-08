<h1>Solicitud de empleo</h1>
<p class="entrada">Llena tus datos y fírmalos con tu llave privada. Necesitas los dos archivos del <a href="?p=usuario">panel de usuario</a>: tu llave privada y tu certificado firmado por el administrador.</p>

<form id="form-solicitud" class="bloque" novalidate>
  <fieldset>
    <legend>Tus datos</legend>
    <div class="rejilla-2">
      <label>Nombre completo <input name="nombre" required maxlength="120" autocomplete="name"></label>
      <label>Puesto que solicitas <input name="puesto" required maxlength="120" placeholder="Por ejemplo, Auxiliar del Centro de Cómputo"></label>
      <label>Correo electrónico <input name="correo" type="email" required maxlength="160" autocomplete="email"></label>
      <label>Teléfono <input name="telefono" type="tel" required maxlength="20" pattern="[0-9 +()\-]{7,20}" autocomplete="tel" placeholder="961 123 4567"></label>
    </div>
    <label>Experiencia y motivos
      <textarea name="experiencia" required maxlength="2000" rows="5" placeholder="Describe brevemente tu experiencia y por qué te interesa el puesto."></textarea>
    </label>
  </fieldset>

  <fieldset>
    <legend>Firma</legend>
    <div class="rejilla-2">
      <label class="archivo">Tu llave privada
        <small>El archivo que termina en <code>_llave_privada.pem</code>.</small>
        <input type="file" name="llave" accept=".pem,.key,text/plain" required>
      </label>
      <label class="archivo">Tu certificado
        <small>El archivo que termina en <code>_certificado.crt</code>.</small>
        <input type="file" name="certificado" accept=".crt,.pem,.cer,text/plain" required>
      </label>
    </div>
    <p class="nota">Tu llave se usa solo para calcular la firma y se descarta enseguida. Se guardan la solicitud, la firma y tu certificado, que es información pública.</p>
  </fieldset>

  <button class="btn" type="submit" id="btn-solicitud">Firmar y enviar solicitud</button>
</form>

<section id="resultado-solicitud" class="documento oculto" tabindex="-1" aria-labelledby="titulo-resultado">
  <p class="documento-folio" data-folio></p>
  <h2 id="titulo-resultado">Solicitud firmada y enviada</h2>
  <p>El administrador ya puede revisarla. Esto es exactamente lo que firmaste:</p>
  <dl class="detalle">
    <dt>Cadena original</dt><dd><code class="dato" data-cadena></code></dd>
    <dt>Firma RSA-SHA512 en hexadecimal</dt><dd><code class="dato hex" data-firma></code></dd>
    <dt>Firmante</dt><dd data-firmante></dd>
  </dl>
  <p><a class="btn btn-secundario" href="?p=solicitud">Llenar otra solicitud</a></p>
</section>
