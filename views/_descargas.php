<?php /** Panel que se muestra después de generar llaves: archivos descargados. @var string $id */ ?>
<section id="<?= $id ?>" class="entrega oculto" tabindex="-1" aria-labelledby="<?= $id ?>-titulo">
  <h2 id="<?= $id ?>-titulo" data-mensaje></h2>
  <p>Tu navegador ya descargó estos archivos. Si falta alguno, descárgalo otra vez desde aquí.</p>
  <ul class="lista-archivos" data-archivos></ul>
  <p class="aviso aviso-ambar"><strong>Guarda tu llave privada en un lugar seguro.</strong> El sistema no conserva ninguna copia; si la pierdes, tendrás que generar un par de llaves nuevo.</p>
</section>
