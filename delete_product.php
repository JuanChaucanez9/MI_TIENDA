<?php
//
// Archivo: delete_product.php
// Descripcion: Confirmacion y procesamiento de eliminacion de un producto.
//
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Verificar permisos mínimos (simulado)
if (!is_logged_in()) {
    add_flash_message('Acceso denegado. Debe iniciar sesion.', 'error');
    redirect('index.php');
}

// 1. Validar y obtener ID del producto
$product_id = isset($_REQUEST['id']) ? validate_stock($_REQUEST['id']) : false;

if ($product_id === false || $product_id <= 0) {
    add_flash_message('ID de producto invalido.', 'error');
    redirect('index.php');
}

// Cargar datos del producto para la confirmacion
$product_to_delete = load_product_data($db_conn, $product_id); // Reutilizamos la funcion de edit_product

if ($product_to_delete === false) {
    add_flash_message('El producto a eliminar no existe.', 'error');
    redirect('index.php');
}

$errors = [];

// 2. Procesamiento de la Eliminacion (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar Token CSRF
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Error de seguridad: Token CSRF invalido o ausente.";
    }

    if (empty($errors)) {
        // Consulta preparada para DELETE
        $query_name = "delete_product";
        $query_sql = "DELETE FROM products WHERE id = $1";

        if (!pg_prepare($db_conn, $query_name, $query_sql)) {
            error_log("Error al preparar DELETE: " . pg_last_error($db_conn));
            add_flash_message('Error interno al preparar la eliminacion.', 'error');
            redirect('index.php');
        }

        // Ejecuta la consulta
        $result = pg_execute($db_conn, $query_name, [$product_id]);
        
        if ($result) {
            // Opcional: Eliminar la imagen fisica
            // if ($product_to_delete['image_path'] && file_exists(UPLOAD_DIR . $product_to_delete['image_path'])) {
            //     unlink(UPLOAD_DIR . $product_to_delete['image_path']);
            // }

            add_flash_message('Producto "' . htmlspecialchars($product_to_delete['name']) . '" eliminado exitosamente.', 'success');
            redirect('index.php');
        } else {
            error_log("Error al ejecutar DELETE: " . pg_last_error($db_conn));
            add_flash_message('Error de base de datos al eliminar el producto.', 'error');
            redirect('index.php');
        }
    } else {
        foreach ($errors as $error) {
            add_flash_message($error, 'error');
        }
        redirect('delete_product.php?id=' . $product_id);
    }
}

require_once 'includes/header.php';
?>

<h2>Confirmar Eliminación</h2>

<div class="alert alert-warning" role="alert">
    <strong>¡Atención!</strong> Está a punto de eliminar el siguiente producto. Esta acción es irreversible.
</div>

<div class="card p-4">
    <h3><?php echo htmlspecialchars($product_to_delete['name']); ?> (#<?php echo (int)$product_id; ?>)</h3>
    <p><strong>Precio:</strong> $<?php echo htmlspecialchars(number_format($product_to_delete['price'], 2)); ?></p>
    <p><strong>Stock:</strong> <?php echo htmlspecialchars($product_to_delete['stock']); ?></p>
</div>

<form method="POST" action="delete_product.php?id=<?php echo (int)$product_id; ?>" class="mt-3">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
    
    <button type="submit" class="btn btn-danger btn-lg">Sí, Eliminar Permanentemente</button>
    <a href="index.php" class="btn btn-secondary btn-lg">Cancelar</a>
</form>

<?php require_once 'includes/footer.php'; ?>