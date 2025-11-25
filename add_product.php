<?php
//
// Archivo: add_product.php
// Descripcion: Formulario y procesamiento para agregar un nuevo producto.
//
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Verificar permisos mínimos (simulado)
if (!is_logged_in()) {
    add_flash_message('Acceso denegado. Debe iniciar sesion.', 'error');
    redirect('index.php');
}

$errors = [];
$product_data = [
    'name' => '',
    'description' => '',
    'price' => '0.00',
    'stock' => '0',
    'category' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validar Token CSRF
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Error de seguridad: Token CSRF invalido o ausente.";
    }

    // 2. Saneamiento y Validacion de Inputs
    $name = sanitize_text_input($_POST['name'] ?? '', true);
    if ($name === false) {
        $errors[] = "Nombre es obligatorio.";
    } else {
        $product_data['name'] = $name;
    }

    $description = sanitize_text_input($_POST['description'] ?? '');
    $product_data['description'] = $description;

    $price = validate_price($_POST['price'] ?? '');
    if ($price === false) {
        $errors[] = "Precio es obligatorio y debe ser un numero no negativo.";
    } else {
        $product_data['price'] = $price;
    }

    $stock = validate_stock($_POST['stock'] ?? '');
    if ($stock === false) {
        $errors[] = "Stock es obligatorio y debe ser un numero entero no negativo.";
    } else {
        $product_data['stock'] = $stock;
    }

    $category = sanitize_text_input($_POST['category'] ?? '');
    $product_data['category'] = $category;

    $image_path = NULL; // Por defecto, sin imagen

    // 3. Manejo de Subida de Imagen
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploaded_file = $_FILES['image'];
        if ($uploaded_file['error'] === UPLOAD_ERR_INI_SIZE || $uploaded_file['error'] === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = "La imagen excede el limite de tamaño permitido.";
        } else {
            $image_path = save_image($uploaded_file);
            if ($image_path === false) {
                // save_image incluye las validaciones de tipo/size
                $errors[] = "La imagen no es valida o excede el tamaño/tipo permitido (Max " . (MAX_FILE_SIZE / 1024 / 1024) . "MB, JPG/PNG).";
            }
        }
    }
    
    // 4. Procesamiento de DB si no hay errores
    if (empty($errors)) {
        // Consulta preparada para INSERT
        $query_name = "insert_product";
        $query_sql = "INSERT INTO products (name, description, price, stock, category, image_path, updated_at) VALUES ($1, $2, $3, $4, $5, $6, now()) RETURNING id";

        if (!pg_prepare($db_conn, $query_name, $query_sql)) {
            error_log("Error al preparar INSERT: " . pg_last_error($db_conn));
            add_flash_message('Error interno al preparar la insercion.', 'error');
            redirect('add_product.php');
        }

        // Ejecuta la consulta
        $result = pg_execute($db_conn, $query_name, [
            $product_data['name'], 
            $product_data['description'], 
            $product_data['price'], 
            $product_data['stock'], 
            $product_data['category'], 
            $image_path
        ]);
        
        if ($result) {
            $new_product = pg_fetch_assoc($result);
            add_flash_message('Producto "' . $product_data['name'] . '" agregado exitosamente.', 'success');
            // Redirigir al detalle del nuevo producto
            redirect('product.php?id=' . $new_product['id']);
        } else {
            error_log("Error al ejecutar INSERT: " . pg_last_error($db_conn));
            $errors[] = 'Error de base de datos al guardar el producto.';
        }
    }
    
    // Si hay errores, agregarlos como mensajes flash
    foreach ($errors as $error) {
        add_flash_message($error, 'error');
    }
}

require_once 'includes/header.php';
?>

<h2>Agregar Nuevo Producto</h2>

<form method="POST" action="add_product.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
    
    <div class="mb-3">
        <label for="name" class="form-label">Nombre del Producto <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($product_data['name']); ?>" required maxlength="255">
    </div>
    <div class="mb-3">
        <label for="description" class="form-label">Descripción</label>
        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($product_data['description']); ?></textarea>
    </div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="price" class="form-label">Precio ($) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" value="<?php echo htmlspecialchars($product_data['price']); ?>" required>
        </div>
        <div class="col-md-6 mb-3">
            <label for="stock" class="form-label">Stock <span class="text-danger">*</span></label>
            <input type="number" min="0" class="form-control" id="stock" name="stock" value="<?php echo htmlspecialchars($product_data['stock']); ?>" required>
        </div>
    </div>
    <div class="mb-3">
        <label for="category" class="form-label">Categoría</label>
        <input type="text" class="form-control" id="category" name="category" value="<?php echo htmlspecialchars($product_data['category']); ?>" maxlength="100">
    </div>
    <div class="mb-3">
        <label for="image" class="form-label">Imagen (Max <?php echo (MAX_FILE_SIZE / 1024 / 1024); ?>MB, JPG/PNG)</label>
        <input class="form-control" type="file" id="image" name="image" accept="image/jpeg, image/png">
    </div>
    
    <button type="submit" class="btn btn-success">Guardar Producto</button>
    <a href="index.php" class="btn btn-secondary">Cancelar</a>
</form>

<?php require_once 'includes/footer.php'; ?>