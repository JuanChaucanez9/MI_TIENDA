<?php
//
// Archivo: product.php
// Descripcion: Muestra el detalle de un producto.
//
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Validar y sanear el ID
$product_id = isset($_GET['id']) ? validate_stock($_GET['id']) : false; // Usamos validate_stock como validador de entero no negativo

if ($product_id === false || $product_id <= 0) {
    add_flash_message('ID de producto invalido.', 'error');
    redirect('index.php');
}

// 1. Prepara la consulta
$query_name = "select_product_by_id";
$query_sql = "SELECT id, name, description, price, stock, category, image_path, created_at, updated_at FROM products WHERE id = $1";

if (!pg_prepare($db_conn, $query_name, $query_sql)) {
    error_log("Error al preparar la consulta: " . pg_last_error($db_conn));
    add_flash_message('Error interno al cargar el detalle.', 'error');
    redirect('index.php');
}

// 2. Ejecuta la consulta
$result = pg_execute($db_conn, $query_name, [$product_id]);

if ($result && pg_num_rows($result) > 0) {
    $product = pg_fetch_assoc($result);
} else {
    add_flash_message('El producto con ID ' . $product_id . ' no existe.', 'error');
    redirect('index.php');
}

require_once 'includes/header.php';
?>

<h2>Detalle del Producto: <?php echo htmlspecialchars($product['name']); ?></h2>

<div class="row">
    <div class="col-md-4">
        <?php if (!empty($product['image_path'])): ?>
            <img src="uploads/<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-detail-image img-fluid img-thumbnail">
        <?php else: ?>
            <div class="card p-5 text-center bg-light">
                [Imagen no disponible]
            </div>
        <?php endif; ?>
    </div>
    <div class="col-md-8">
        <p><strong>Categoría:</strong> <?php echo htmlspecialchars($product['category']); ?></p>
        <h3>$<?php echo htmlspecialchars(number_format($product['price'], 2)); ?></h3>
        <p><strong>Stock:</strong> <span class="<?php echo $product['stock'] > 0 ? 'text-success' : 'text-danger'; ?>"><?php echo htmlspecialchars($product['stock']); ?> unidades</span></p>
        <hr>
        <h4>Descripción</h4>
        <p><?php echo nl2br(htmlspecialchars($product['description'] ?? 'Sin descripción.')); ?></p>
        <hr>
        <p class="text-muted small">
            Creado: <?php echo htmlspecialchars($product['created_at']); ?><br>
            Última Actualización: <?php echo htmlspecialchars($product['updated_at'] ?? 'N/A'); ?>
        </p>
        <div class="mt-3">
            <a href="edit_product.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-primary">Editar Producto</a>
            <a href="index.php" class="btn btn-secondary">Volver al Listado</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>