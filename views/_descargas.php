<?php /** Panel que se muestra después de generar llaves: archivos descargados. @var string $id */ ?>
<section id="<?= $id ?>" class="tarjeta exito oculto" tabindex="-1">
  <h3>✅ <span data-mensaje></span></h3>
  <p>Tu navegador descargó estos archivos. Si alguno no se descargó, usa su botón:</p>
  <ul class="lista-archivos" data-archivos></ul>
  <p class="aviso aviso-ambar">⚠️ <strong>Guarda tu llave privada.</strong> El sistema no conserva ninguna copia; si la pierdes tendrás que generar un par nuevo.</p>
</section>
