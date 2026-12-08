<?php
/** @var string $pagina @var string $titulo @var string $vista @var array $paginas */
$enlace = static fn (string $p): string => $p === $pagina ? ' class="activo" aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($titulo) ?> · Firma Digital ITTG</title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body data-pagina="<?= htmlspecialchars($pagina) ?>">
  <header class="barra">
    <a class="marca" href="?p=inicio">
      <span class="marca-icono" aria-hidden="true">🔏</span>
      <span>Firma Digital <small>PKI interna · ITTG</small></span>
    </a>
    <nav>
      <a href="?p=inicio"<?= $enlace('inicio') ?>>Inicio</a>
      <a href="?p=admin"<?= $enlace('admin') ?>>Administrador</a>
      <a href="?p=usuario"<?= $enlace('usuario') ?>>Usuario</a>
      <a href="?p=solicitud"<?= $enlace('solicitud') ?>>Solicitud de empleo</a>
    </nav>
  </header>

  <main class="contenedor">
    <?php require __DIR__ . '/' . $vista; ?>
  </main>

  <footer class="pie">
    🔒 Las llaves privadas se generan, se descargan a tu equipo y se descartan: este sistema nunca las guarda.
  </footer>

  <div id="toasts" class="toasts" aria-live="polite"></div>

  <dialog id="modal" class="modal">
    <form method="dialog">
      <h3 id="modal-titulo"></h3>
      <div id="modal-cuerpo"></div>
      <div class="modal-acciones">
        <button value="cancelar" class="btn btn-secundario">Cancelar</button>
        <button value="aceptar" id="modal-aceptar" class="btn btn-peligro">Continuar</button>
      </div>
    </form>
  </dialog>

  <script src="assets/app.js"></script>
</body>
</html>
