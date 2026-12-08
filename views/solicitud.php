<h1>Solicitud de empleo</h1>
<p class="tenue">Llena tus datos y fírmalos con tu llave privada. Necesitas los dos archivos que obtuviste en el <a href="?p=usuario">panel de usuario</a>: tu <strong>llave privada</strong> y tu <strong>certificado firmado por el administrador</strong>.</p>

<form id="form-solicitud" class="tarjeta" novalidate>
  <fieldset>
    <legend>Datos de la solicitud</legend>
    <div class="rejilla-2">
      <label>Nombre completo <input name="nombre" required maxlength="120" autocomplete="name"></label>
      <label>Puesto que solicitas <input name="puesto" required maxlength="120" placeholder="Ej. Auxiliar del Centro de Cómputo"></label>
      <label>Correo electrónico <input name="correo" type="email" required maxlength="160" autocomplete="email"></label>
      <label>Teléfono <input name="telefono" type="tel" required maxlength="20" pattern="[0-9 +()\-]{7,20}" autocomplete="tel" placeholder="961 123 4567"></label>
    </div>
    <label>Experiencia y motivos
      <textarea name="experiencia" required maxlength="2000" rows="5" placeholder="Cuéntanos brevemente tu experiencia y por qué te interesa el puesto."></textarea>
    </label>
  </fieldset>

  <fieldset>
    <legend>Firma digital</legend>
    <div class="rejilla-2">
      <label class="archivo">Tu llave privada (<code>*_llave_privada.pem</code>)
        <input type="file" name="llave" accept=".pem,.key,text/plain" required>
      </label>
      <label class="archivo">Tu certificado (<code>*_certificado.crt</code>)
        <input type="file" name="certificado" accept=".crt,.pem,.cer,text/plain" required>
      </label>
    </div>
    <p class="tenue">🔒 La llave se usa solo para calcular la firma en este momento y se descarta; no se guarda. Lo que se guarda es la solicitud, la firma y tu certificado (que es público).</p>
  </fieldset>

  <button class="btn" type="submit" id="btn-solicitud">Firmar y enviar solicitud</button>
</form>

<section id="resultado-solicitud" class="tarjeta exito oculto" tabindex="-1">
  <h3>✅ Solicitud firmada y enviada</h3>
  <p>El administrador ya puede revisarla. Esto es lo que se firmó:</p>
  <dl class="detalle">
    <dt>Cadena original</dt><dd><code data-cadena></code></dd>
    <dt>Firma (RSA-SHA512, hexadecimal)</dt><dd><code class="hex" data-firma></code></dd>
    <dt>Firmante según el certificado</dt><dd data-firmante></dd>
  </dl>
</section>
