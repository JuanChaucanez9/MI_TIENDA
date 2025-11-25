<?php
//
// Archivo: index.php
// Descripcion: Pagina principal con el listado de productos.
//
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

// Consulta preparada para listar todos los productos
// Uso de pg_prepare y pg_execute para seguridad
$query_name = "select_all_products";
$query_sql = "SELECT id, name, price, stock, category, image_path FROM products ORDER BY created_at DESC";

// Prepara la consulta (solo una vez por sesion/conexion)
if (!pg_prepare($db_conn, $query_name, $query_sql)) {
    error_log("Error al preparar la consulta: " . pg_last_error($db_conn));
    add_flash_message('Error interno al cargar productos.', 'error');
    $products = [];
} else {
    // Ejecuta la consulta (sin parametros)
    $result = pg_execute($db_conn, $query_name, []);

    if ($result) {
        $products = pg_fetch_all($result) ?: []; // Obtiene todos los resultados
    } else {
        error_log("Error al ejecutar la consulta: " . pg_last_error($db_conn));
        add_flash_message('Error al obtener los productos de la base de datos.', 'error');
        $products = [];
    }
}
?>

<h2>Listado de Productos</h2>

<?php if (empty($products)): ?>
    <div class="alert alert-info" role="alert">
        No hay productos registrados. <a href="add_product.php">¡Agrega uno ahora!</a>
    </div>
<?php else: ?>
    <table class="table table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th>Imagen</th>
                <th>Nombre</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Categoría</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
            <tr>
                <td>
                    <?php if (!empty($product['image_path'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image img-thumbnail">
                    <?php else: ?>
                        [Sin imagen]
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($product['name']); ?></td>
                <td>$<?php echo htmlspecialchars(number_format($product['price'], 2)); ?></td>
                <td>
                    <?php 
                        $stock_class = $product['stock'] > 10 ? 'text-success' : ($product['stock'] > 0 ? 'text-warning' : 'text-danger');
                        echo '<span class="' . $stock_class . '">' . htmlspecialchars($product['stock']) . '</span>'; 
                    ?>
                </td>
                <td><?php echo htmlspecialchars($product['category']); ?></td>
                <td class="action-links">
                    <a href="product.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-sm btn-info">Ver</a>
                    <a href="edit_product.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-sm btn-primary">Editar</a>
                    <a href="delete_product.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-sm btn-danger">Eliminar</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>