<?php
/** @var string $pagina @var string $titulo @var string $vista @var array $paginas */
$enlace = static fn (string $p): string => $p === $pagina ? ' class="activo" aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($titulo) ?> | Firma Digital ITTG</title>
  <link rel="preload" href="assets/fuentes/public-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="assets/fuentes/source-serif-4-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body data-pagina="<?= htmlspecialchars($pagina) ?>">
  <a class="saltar" href="#contenido">Saltar al contenido</a>

  <header class="barra">
    <a class="marca" href="?p=inicio">
      <span class="marca-nombre">Firma Digital</span>
      <span class="marca-sub">Autoridad certificadora interna del ITTG</span>
    </a>
    <nav aria-label="Secciones">
      <a href="?p=inicio"<?= $enlace('inicio') ?>>Inicio</a>
      <a href="?p=admin"<?= $enlace('admin') ?>>Administrador</a>
      <a href="?p=usuario"<?= $enlace('usuario') ?>>Usuario</a>
      <a href="?p=solicitud"<?= $enlace('solicitud') ?>>Solicitud de empleo</a>
    </nav>
  </header>

  <main class="contenedor" id="contenido">
    <?php require __DIR__ . '/' . $vista; ?>
  </main>

  <footer class="pie">
    Las llaves privadas se generan, se descargan a tu equipo y se descartan. Este sistema nunca las guarda.
  </footer>

  <div id="toasts" class="toasts" aria-live="polite"></div>

  <dialog id="modal" class="modal">
    <form method="dialog">
      <h2 id="modal-titulo"></h2>
      <div id="modal-cuerpo"></div>
      <div class="modal-acciones">
        <button value="cancelar" class="btn btn-secundario">Cancelar</button>
        <button value="aceptar" id="modal-aceptar" class="btn btn-peligro">Continuar</button>
      </div>
    </form>
  </dialog>

  <!-- Textura de tinta para los sellos: bordes ligeramente irregulares -->
  <svg width="0" height="0" aria-hidden="true" focusable="false" style="position:absolute">
    <filter id="tinta">
      <feTurbulence type="fractalNoise" baseFrequency="0.9" numOctaves="2" seed="7" result="ruido"/>
      <feDisplacementMap in="SourceGraphic" in2="ruido" scale="1.1"/>
    </filter>
  </svg>

  <script src="assets/app.js"></script>
</body>
</html>
