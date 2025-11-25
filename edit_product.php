<?php
//
// Archivo: edit_product.php
// Descripcion: Formulario y procesamiento para editar un producto.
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

$errors = [];
$product_data = [];
$current_image_path = NULL;

// Funcion para cargar datos del producto
function load_product_data($conn, $id) {
    $query_name = "select_product_for_edit";
    $query_sql = "SELECT id, name, description, price, stock, category, image_path FROM products WHERE id = $1";

    if (!pg_prepare($conn, $query_name, $query_sql)) {
        error_log("Error al preparar SELECT: " . pg_last_error($conn));
        return false;
    }
    
    $result = pg_execute($conn, $query_name, [$id]);
    
    if ($result && pg_num_rows($result) > 0) {
        return pg_fetch_assoc($result);
    }
    return false;
}

// 2. Carga Inicial de Datos (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' || (isset($_POST) && !empty($errors))) {
    $product_data = load_product_data($db_conn, $product_id);
    if ($product_data === false) {
        add_flash_message('El producto a editar no existe.', 'error');
        redirect('index.php');
    }
    // Convertir a string para el formulario
    $product_data['price'] = number_format($product_data['price'], 2, '.', '');
    $product_data['stock'] = (string)$product_data['stock'];
    $current_image_path = $product_data['image_path'];
}

// 3. Procesamiento de la Edicion (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_product_data = load_product_data($db_conn, $product_id);
    $current_image_path = $current_product_data['image_path']; // Imagen actual

    // Validar Token CSRF
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Error de seguridad: Token CSRF invalido o ausente.";
    }

    // Saneamiento y Validacion (similar a add_product.php)
    $name = sanitize_text_input($_POST['name'] ?? '', true);
    if ($name === false) {
        $errors[] = "Nombre es obligatorio.";
    }

    $description = sanitize_text_input($_POST['description'] ?? '');

    $price = validate_price($_POST['price'] ?? '');
    if ($price === false) {
        $errors[] = "Precio es obligatorio y debe ser un numero no negativo.";
    }

    $stock = validate_stock($_POST['stock'] ?? '');
    if ($stock === false) {
        $errors[] = "Stock es obligatorio y debe ser un numero entero no negativo.";
    }

    $category = sanitize_text_input($_POST['category'] ?? '');

    // 4. Manejo de Subida de Imagen (o eliminacion)
    $new_image_path = $current_image_path; // Mantener la imagen actual por defecto

    // Opcion de Eliminar Imagen
    if (isset($_POST['delete_image']) && $_POST['delete_image'] === '1') {
        if ($current_image_path) {
            // Eliminar archivo fisico (opcional, para simplificar solo ponemos a NULL el campo)
            if (file_exists(UPLOAD_DIR . $current_image_path)) {
                // unlink(UPLOAD_DIR . $current_image_path); // Descomentar para borrar el archivo
            }
        }
        $new_image_path = NULL;
    } 
    // Opcion de Subir Nueva Imagen
    else if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploaded_file = $_FILES['image'];
        if ($uploaded_file['error'] === UPLOAD_ERR_INI_SIZE || $uploaded_file['error'] === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = "La imagen excede el limite de tamaño permitido.";
        } else {
            $image_path_uploaded = save_image($uploaded_file);
            if ($image_path_uploaded === false) {
                $errors[] = "La imagen no es valida o excede el tamaño/tipo permitido (Max " . (MAX_FILE_SIZE / 1024 / 1024) . "MB, JPG/PNG).";
            } else {
                // Borrar la imagen anterior (opcional)
                if ($current_image_path && file_exists(UPLOAD_DIR . $current_image_path)) {
                    // unlink(UPLOAD_DIR . $current_image_path); // Descomentar para borrar el archivo
                }
                $new_image_path = $image_path_uploaded;
            }
        }
    }
    
    // 5. Ejecucion de la actualizacion
    if (empty($errors)) {
        // Consulta preparada para UPDATE
        $query_name = "update_product";
        $query_sql = "UPDATE products SET name = $1, description = $2, price = $3, stock = $4, category = $5, image_path = $6, updated_at = now() WHERE id = $7";

        if (!pg_prepare($db_conn, $query_name, $query_sql)) {
            error_log("Error al preparar UPDATE: " . pg_last_error($db_conn));
            add_flash_message('Error interno al preparar la actualizacion.', 'error');
            redirect("edit_product.php?id=$product_id");
        }

        // Ejecuta la consulta
        $result = pg_execute($db_conn, $query_name, [
            $name, 
            $description, 
            $price, 
            $stock, 
            $category, 
            $new_image_path,
            $product_id
        ]);
        
        if ($result) {
            add_flash_message('Producto "' . $name . '" actualizado exitosamente.', 'success');
            redirect('product.php?id=' . $product_id);
        } else {
            error_log("Error al ejecutar UPDATE: " . pg_last_error($db_conn));
            add_flash_message('Error de base de datos al actualizar el producto.', 'error');
        }
    }
    
    // Si hay errores en POST, usar los datos posteados para rellenar el formulario
    $product_data = [
        'name' => $_POST['name'] ?? '',
        'description' => $_POST['description'] ?? '',
        'price' => $_POST['price'] ?? '0.00',
        'stock' => $_POST['stock'] ?? '0',
        'category' => $_POST['category'] ?? ''
    ];

    // Si hay errores, agregarlos como mensajes flash
    foreach ($errors as $error) {
        add_flash_message($error, 'error');
    }
}

require_once 'includes/header.php';
?>

<h2>Editar Producto #<?php echo (int)$product_id; ?></h2>

<form method="POST" action="edit_product.php?id=<?php echo (int)$product_id; ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
    <input type="hidden" name="id" value="<?php echo (int)$product_id; ?>">
    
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
        
        <?php if (!empty($current_image_path)): ?>
            <div class="mt-2">
                <strong>Imagen actual:</strong>
                <img src="uploads/<?php echo htmlspecialchars($current_image_path); ?>" alt="Imagen actual" class="product-image img-thumbnail">
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" value="1" id="delete_image" name="delete_image">
                    <label class="form-check-label" for="delete_image">
                        Eliminar imagen actual al guardar
                    </label>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <button type="submit" class="btn btn-primary">Actualizar Producto</button>
    <a href="product.php?id=<?php echo (int)$product_id; ?>" class="btn btn-secondary">Cancelar</a>
</form>

<?php require_once 'includes/footer.php'; ?>