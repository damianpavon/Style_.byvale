<?php
declare(strict_types=1);

/** Servicios: nombre, descripción, precio, duración (bloquea la agenda) e imagen. */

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
        if ($action === 'save') {
            $name = post_str('name', 140);
            if ($name === '' || !CatalogRepository::category((int) ($_POST['category_id'] ?? 0))) {
                throw new ValidationException(['name' => 'Indica el nombre y la categoría del servicio.']);
            }
            $duration = (int) post_str('duration_min');
            if ($duration < 5 || $duration > 600) {
                throw new ValidationException(['duration_min' => 'La duración debe estar entre 5 y 600 minutos.']);
            }
            $price = post_str('price');
            if ($price !== '' && (!ctype_digit($price) || (int) $price > 10000000)) {
                throw new ValidationException(['price' => 'El precio debe ser un número entero en pesos, sin puntos. Déjalo vacío para mostrar “Consultar”.']);
            }
            CatalogRepository::saveService([
                'category_id' => (int) $_POST['category_id'],
                'subcategory_id' => (int) ($_POST['subcategory_id'] ?? 0),
                'name' => $name,
                'description' => post_str('description'),
                'price' => $price,
                'duration_min' => $duration,
                'sort_order' => (int) post_str('sort_order'),
                'active' => post_bool('active'),
                'image' => post_image('image', 'services'),
            ], $id);
            flash($id ? 'Servicio actualizado.' : 'Servicio creado. Asígnalo a una profesional para que se pueda reservar.');
        } elseif ($action === 'delete' && $id) {
            CatalogRepository::deleteService($id);
            flash('Servicio eliminado.');
        }
    } catch (ValidationException $e) {
        flash($e->getMessage(), 'error');
    } catch (PDOException $e) {
        flash(delete_blocked_message('este servicio'), 'error');
    }
    redirect(self_url());
}

$categories = CatalogRepository::categories();
$subcategories = CatalogRepository::subcategories();
$filterCat = (int) ($_GET['category_id'] ?? 0);
$services = array_values(array_filter(
    CatalogRepository::services(),
    static fn ($s) => !$filterCat || (int) $s['category_id'] === $filterCat
));

$categoryOptions = array_column($categories, 'name', 'id');
$subOptions = ['' => 'Sin subcategoría'];
foreach ($subcategories as $s) {
    $subOptions[$s['id']] = ['label' => $s['category_name'] . ' › ' . $s['name'], 'data' => ['category' => $s['category_id']]];
}

$nextServiceOrder = CatalogRepository::services() ? max(array_map(static fn ($x) => (int) $x['sort_order'], CatalogRepository::services())) + 1 : 1;

$serviceForm = static function (?array $sv) use ($categoryOptions, $subOptions, $nextServiceOrder): void {
    ?>
    <form method="post" enctype="multipart/form-data" class="form-grid" data-service-form>
      <?= Csrf::field() ?><?= f_hidden('action', 'save') ?><?= $sv ? f_hidden('id', $sv['id']) : '' ?>
      <?= f_text('name', 'Nombre', $sv['name'] ?? '', ['required' => true, 'maxlength' => 140]) ?>
      <?= f_select('category_id', 'Categoría', $categoryOptions, $sv['category_id'] ?? '', ['required' => true]) ?>
      <?= f_select('subcategory_id', 'Subcategoría', $subOptions, $sv['subcategory_id'] ?? '') ?>
      <?= f_text('price', 'Precio (CLP)', $sv['price'] ?? '', ['type' => 'number', 'min' => 0, 'step' => 1, 'inputmode' => 'numeric', 'help' => 'Solo números. Vacío = “Consultar”.']) ?>
      <?= f_text('duration_min', 'Duración (minutos)', $sv['duration_min'] ?? 60, ['type' => 'number', 'required' => true, 'min' => 5, 'max' => 600, 'step' => 5, 'help' => 'Es el tiempo que se bloquea en la agenda.']) ?>
      <?= f_text('sort_order', 'Orden', $sv['sort_order'] ?? $nextServiceOrder, ['type' => 'number']) ?>
      <?= f_check('active', 'Visible y reservable', $sv ? (bool) $sv['active'] : true) ?>
      <div class="form-grid__wide"><?= f_area('description', 'Descripción', $sv['description'] ?? '') ?></div>
      <div class="form-grid__wide"><?= f_file('image', 'Imagen', $sv['image'] ?? null) ?></div>
      <div class="form-grid__actions"><button class="btn" type="submit"><?= $sv ? 'Guardar cambios' : 'Crear servicio' ?></button></div>
    </form>
    <?php
};

admin_header('Servicios', 'services');
?>
<form class="filters" method="get">
  <?= f_select('category_id', 'Categoría', ['' => 'Todas'] + $categoryOptions, $filterCat ?: '') ?>
  <div class="filters__actions"><button class="btn" type="submit">Filtrar</button></div>
</form>

<section class="panel">
  <details class="panel--details inline-details">
    <summary class="btn btn--small">Nuevo servicio</summary>
    <?php $serviceForm(null); ?>
  </details>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Servicio</th><th>Categoría</th><th>Precio</th><th>Duración</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($services as $sv): ?>
        <tr>
          <td>
            <strong><?= e($sv['name']) ?></strong>
            <?php if (!(int) $sv['active']): ?><span class="badge badge--cancelled">Oculto</span><?php endif; ?>
            <?php if ($sv['subcategory_name']): ?><br><small><?= e($sv['subcategory_name']) ?></small><?php endif; ?>
          </td>
          <td><?= e($sv['category_name']) ?></td>
          <td><?= e(money($sv['price'])) ?></td>
          <td><?= e(duration_label((int) $sv['duration_min'])) ?></td>
          <td class="actions">
            <details class="inline-details inline-details--wide">
              <summary class="btn btn--small btn--ghost">Editar</summary>
              <?php $serviceForm($sv); ?>
              <form method="post" action="<?= e(self_url()) ?>" onsubmit="return confirm('¿Eliminar este servicio? Si tiene citas asociadas no se podrá borrar y conviene desactivarlo.');">
                <?= Csrf::field() ?><?= f_hidden('action', 'delete') ?><?= f_hidden('id', $sv['id']) ?>
                <button class="btn btn--small btn--danger" type="submit">Eliminar servicio</button>
              </form>
            </details>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php admin_footer(); ?>
