<?php
/**
 * Campos de identidad (DN) compartidos por los formularios de admin y usuario.
 * @var string $prefijo  prefijo para los id de los campos
 * @var string $ejemploUnidad
 */
use App\Pki\Identidad;
?>
<div class="rejilla-2">
  <label>Nombre completo
    <input name="nombre" id="<?= $prefijo ?>-nombre" required maxlength="120" autocomplete="name" placeholder="Por ejemplo, María López Ruiz">
  </label>
  <label>Correo electrónico
    <input name="correo" id="<?= $prefijo ?>-correo" type="email" required maxlength="160" autocomplete="email" placeholder="nombre@tuxtla.tecnm.mx">
  </label>
</div>
<label>Área o departamento
  <input name="unidad" required maxlength="120" placeholder="<?= htmlspecialchars($ejemploUnidad) ?>">
</label>
<details class="mas-datos">
  <summary>Datos de la organización <span class="tenue">ya vienen llenos; cámbialos solo si hace falta</span></summary>
  <label>Organización
    <input name="organizacion" required maxlength="160" value="<?= htmlspecialchars(Identidad::ORGANIZACION_DEFAULT) ?>">
  </label>
  <div class="rejilla-3">
    <label>Ciudad <input name="localidad" required maxlength="120" value="<?= htmlspecialchars(Identidad::LOCALIDAD_DEFAULT) ?>"></label>
    <label>Estado <input name="estado" required maxlength="120" value="<?= htmlspecialchars(Identidad::ESTADO_DEFAULT) ?>"></label>
    <label>País <input name="pais" required maxlength="2" pattern="[A-Za-z]{2}" title="Código de dos letras, p. ej. MX" value="<?= Identidad::PAIS_DEFAULT ?>"></label>
  </div>
</details>
