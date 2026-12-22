<?php
declare(strict_types=1);

/** Categorías y subcategorías del catálogo. Los servicios se gestionan en services.php. */

require __DIR__ . '/_init.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\ValidationException;
use App\Repositories\CatalogRepository;

Auth::requireAdmin();

if (is_post()) {
    Csrf::check();
    $action = post_str('action');
    $id = (int) ($_POST['id'] ?? 0) ?: null;
    try {
        if ($action === 'save_category') {
            $name = post_str('name', 120);
            if ($name === '') {
                throw new ValidationException(['name' => 'La categoría necesita un nombre.']);
            }
            CatalogRepository::saveCategory([
                'name' => $name,
                'nav_label' => post_str('nav_label', 40),
                'description' => post_str('description'),
                'sort_order' => (int) post_str('sort_order'),
                'active' => post_bool('active'),
                'image' => post_image('image', 'catalog'),
            ], $id);
            flash($id ? 'Categoría actualizada.' : 'Categoría creada.');
        } elseif ($action === 'delete_category' && $id) {
            CatalogRepository::deleteCategory($id);
            flash('Categoría eliminada junto con sus subcategorías y servicios.');
        } elseif ($action === 'save_subcategory') {
            $name = post_str('name', 120);
            if ($name === '' || !CatalogRepository::category((int) ($_POST['category_id'] ?? 0))) {
                throw new ValidationException(['name' => 'Indica el nombre y la categoría de la subcategoría.']);
            }
            CatalogRepository::saveSubcategory([
                'category_id' => (int) $_POST['category_id'],
                'name' => $name,
                'description' => post_str('description'),
                'sort_order' => (int) post_str('sort_order'),
                'active' => post_bool('active'),
            ], $id);
            flash($id ? 'Subcategoría actualizada.' : 'Subcategoría creada.');
        } elseif ($action === 'delete_subcategory' && $id) {
            CatalogRepository::deleteSubcategory($id);
            flash('Subcategoría eliminada. Sus servicios quedaron sin subcategoría.');
        }
    } catch (ValidationException $e) {
        flash($e->getMessage(), 'error');
    } catch (PDOException $e) {
        flash(delete_blocked_message('esta categoría o alguno de sus servicios'), 'error');
    }
    redirect('/admin/catalog.php');
}

$categories = CatalogRepository::categories();
$subcategories = CatalogRepository::subcategories();
$categoryOptions = array_column($categories, 'name', 'id');
// Una categoría o subcategoría nueva queda al final por defecto.
$nextCategoryOrder = $categories ? max(array_map(static fn ($c) => (int) $c['sort_order'], $categories)) + 1 : 1;
$nextSubOrder = $subcategories ? max(array_map(static fn ($s) => (int) $s['sort_order'], $subcategories)) + 1 : 1;

/** Formulario de categoría (nueva o existente). */
$categoryForm = static function (?array $c) use ($nextCategoryOrder): void {
    ?>
    <form method="post" enctype="multipart/form-data" class="form-grid">
      <?= Csrf::field() ?><?= f_hidden('action', 'save_category') ?><?= $c ? f_hidden('id', $c['id']) : '' ?>
      <?= f_text('name', 'Nombre', $c['name'] ?? '', ['required' => true, 'maxlength' => 120]) ?>
      <?= f_text('nav_label', 'Texto corto para el menú', $c['nav_label'] ?? '', ['maxlength' => 40, 'help' => 'Opcional. Si lo dejas vacío se usa el nombre.']) ?>
      <?= f_text('sort_order', 'Orden', $c['sort_order'] ?? $nextCategoryOrder, ['type' => 'number']) ?>
      <?= f_check('active', 'Visible en el sitio', $c ? (bool) $c['active'] : true) ?>
      <div class="form-grid__wide"><?= f_area('description', 'Descripción', $c['description'] ?? '') ?></div>
      <div class="form-grid__wide"><?= f_file('image', 'Imagen', $c['image'] ?? null) ?></div>
      <div class="form-grid__actions"><button class="btn" type="submit"><?= $c ? 'Guardar cambios' : 'Crear categoría' ?></button></div>
    </form>
    <?php
};

$subForm = static function (?array $s) use ($categoryOptions, $nextSubOrder): void {
    ?>
    <form method="post" class="form-grid">
      <?= Csrf::field() ?><?= f_hidden('action', 'save_subcategory') ?><?= $s ? f_hidden('id', $s['id']) : '' ?>
      <?= f_select('category_id', 'Categoría', $categoryOptions, $s['category_id'] ?? '', ['required' => true]) ?>
      <?= f_text('name', 'Nombre', $s['name'] ?? '', ['required' => true, 'maxlength' => 120]) ?>
      <?= f_text('sort_order', 'Orden', $s['sort_order'] ?? $nextSubOrder, ['type' => 'number']) ?>
      <?= f_check('active', 'Visible en el sitio', $s ? (bool) $s['active'] : true) ?>
      <div class="form-grid__wide"><?= f_area('description', 'Descripción (opcional)', $s['description'] ?? '') ?></div>
      <div class="form-grid__actions"><button class="btn" type="submit"><?= $s ? 'Guardar cambios' : 'Crear subcategoría' ?></button></div>
    </form>
    <?php
};

admin_header('Categorías y subcategorías', 'catalog');
?>
<section class="panel">
  <h2 class="panel__title">Categorías</h2>
  <p class="panel__lead">Cada categoría aparece como sección en el sitio y como enlace en el menú superior.</p>

  <details class="panel--details inline-details">
    <summary class="btn btn--small">Nueva categoría</summary>
    <?php $categoryForm(null); ?>
  </details>

  <ul class="rows">
    <?php foreach ($categories as $c): ?>
      <li class="row">
        <div class="row__head">
          <div>
            <strong><?= e($c['name']) ?></strong>
            <?php if (!(int) $c['active']): ?><span class="badge badge--cancelled">Oculta</span><?php endif; ?>
            <br><small>#<?= e($c['slug']) ?> · orden <?= (int) $c['sort_order'] ?></small>
          </div>
          <details class="inline-details">
            <summary class="btn btn--small btn--ghost">Editar</summary>
            <?php $categoryForm($c); ?>
            <form method="post" onsubmit="return confirm('¿Eliminar esta categoría con todas sus subcategorías y servicios? Esta acción no se puede deshacer.');">
              <?= Csrf::field() ?><?= f_hidden('action', 'delete_category') ?><?= f_hidden('id', $c['id']) ?>
              <button class="btn btn--small btn--danger" type="submit">Eliminar categoría</button>
            </form>
          </details>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="panel">
  <h2 class="panel__title">Subcategorías</h2>
  <p class="panel__lead">Agrupan servicios dentro de una categoría, por ejemplo “Tratamiento reductivo”.</p>

  <details class="panel--details inline-details">
    <summary class="btn btn--small">Nueva subcategoría</summary>
    <?php $subForm(null); ?>
  </details>

  <ul class="rows">
    <?php foreach ($subcategories as $s): ?>
      <li class="row">
        <div class="row__head">
          <div>
            <strong><?= e($s['name']) ?></strong>
            <?php if (!(int) $s['active']): ?><span class="badge badge--cancelled">Oculta</span><?php endif; ?>
            <br><small><?= e($s['category_name']) ?> · orden <?= (int) $s['sort_order'] ?></small>
          </div>
          <details class="inline-details">
            <summary class="btn btn--small btn--ghost">Editar</summary>
            <?php $subForm($s); ?>
            <form method="post" onsubmit="return confirm('¿Eliminar esta subcategoría? Sus servicios se conservan, pero quedan sin subcategoría.');">
              <?= Csrf::field() ?><?= f_hidden('action', 'delete_subcategory') ?><?= f_hidden('id', $s['id']) ?>
              <button class="btn btn--small btn--danger" type="submit">Eliminar subcategoría</button>
            </form>
          </details>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (!$subcategories): ?><li class="empty">Aún no hay subcategorías.</li><?php endif; ?>
  </ul>
</section>
<?php admin_footer(); ?>
