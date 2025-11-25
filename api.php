<?php
//
// Archivo: api.php
// Descripcion: API JSON simple para gestionar productos.
//
require_once 'includes/db.php';
require_once 'includes/functions.php'; // Incluye funciones para validacion y seguridad

// Funcion para enviar respuesta JSON
function send_json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    pg_close($GLOBALS['db_conn']); // Cierre de conexion
    exit;
}

// 1. Obtener la accion y el metodo
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// 2. Enrutamiento por Accion y Metodo
switch ($action) {
    
    // --- LISTAR PRODUCTOS (READ ALL) ---
    case 'list':
        if ($method !== 'GET') {
            send_json_response(['error' => 'Metodo no permitido'], 405);
        }
        
        $query_name = "api_select_all_products";
        $query_sql = "SELECT id, name, price, stock, category, image_path FROM products ORDER BY id DESC";

        if (!pg_prepare($db_conn, $query_name, $query_sql)) {
            error_log("API Error preparing list query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error interno del servidor'], 500);
        }

        $result = pg_execute($db_conn, $query_name, []);
        
        if ($result) {
            $products = pg_fetch_all($result) ?: [];
            send_json_response(['products' => $products], 200);
        } else {
            error_log("API Error executing list query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error de base de datos'], 500);
        }

        break;

    // --- OBTENER PRODUCTO POR ID (READ ONE) ---
    case 'get':
        if ($method !== 'GET') {
            send_json_response(['error' => 'Metodo no permitido'], 405);
        }
        
        $id = validate_stock($_GET['id'] ?? '');
        if ($id === false || $id <= 0) {
            send_json_response(['error' => 'ID de producto invalido'], 400);
        }

        $query_name = "api_select_product_by_id";
        $query_sql = "SELECT id, name, description, price, stock, category, image_path, created_at, updated_at FROM products WHERE id = $1";

        if (!pg_prepare($db_conn, $query_name, $query_sql)) {
            error_log("API Error preparing get query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error interno del servidor'], 500);
        }

        $result = pg_execute($db_conn, $query_name, [$id]);
        
        if ($result && pg_num_rows($result) > 0) {
            send_json_response(pg_fetch_assoc($result), 200);
        } else {
            send_json_response(['error' => 'Producto no encontrado'], 404);
        }

        break;
        
    // --- CREAR PRODUCTO (CREATE) ---
    case 'create':
        if ($method !== 'POST') {
            send_json_response(['error' => 'Metodo no permitido'], 405);
        }
        
        // Cargar JSON del body
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input === null) {
            send_json_response(['error' => 'JSON de entrada invalido'], 400);
        }
        
        $errors = [];
        
        // 3. Validacion y Saneamiento (similar al add_product.php)
        $name = sanitize_text_input($input['name'] ?? '', true);
        if ($name === false) { $errors[] = "Nombre es obligatorio."; }
        
        $description = sanitize_text_input($input['description'] ?? '');
        
        $price = validate_price($input['price'] ?? '');
        if ($price === false) { $errors[] = "Precio es obligatorio y debe ser un numero no negativo."; }
        
        $stock = validate_stock($input['stock'] ?? '');
        if ($stock === false) { $errors[] = "Stock es obligatorio y debe ser un entero no negativo."; }

        $category = sanitize_text_input($input['category'] ?? '');
        
        $image_path = sanitize_text_input($input['image_path'] ?? ''); // Asumimos que la API solo recibe la ruta si ya se subio

        if (!empty($errors)) {
            send_json_response(['error' => 'Errores de validacion', 'details' => $errors], 400);
        }
        
        // 4. Ejecucion de INSERT
        $query_name = "api_insert_product";
        $query_sql = "INSERT INTO products (name, description, price, stock, category, image_path, updated_at) VALUES ($1, $2, $3, $4, $5, $6, now()) RETURNING id";
        
        if (!pg_prepare($db_conn, $query_name, $query_sql)) {
            error_log("API Error preparing insert query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error interno del servidor'], 500);
        }
        
        $result = pg_execute($db_conn, $query_name, [
            $name, 
            $description, 
            $price, 
            $stock, 
            $category, 
            ($image_path ?: NULL)
        ]);

        if ($result) {
            $new_product = pg_fetch_assoc($result);
            send_json_response(['message' => 'Producto creado', 'id' => $new_product['id']], 201);
        } else {
            error_log("API Error executing insert query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error al guardar en base de datos'], 500);
        }
        
        break;

    // --- ACTUALIZAR PRODUCTO (UPDATE) ---
    case 'update':
        if ($method !== 'PUT') {
            send_json_response(['error' => 'Metodo no permitido'], 405);
        }
        
        $id = validate_stock($_GET['id'] ?? '');
        if ($id === false || $id <= 0) {
            send_json_response(['error' => 'ID de producto invalido'], 400);
        }

        // Cargar JSON del body
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input === null) {
            send_json_response(['error' => 'JSON de entrada invalido'], 400);
        }
        
        // Cargar el producto actual para obtener los valores por defecto
        $query_name_get = "api_get_product_for_update";
        $query_sql_get = "SELECT name, description, price, stock, category, image_path FROM products WHERE id = $1";
        if (!pg_prepare($db_conn, $query_name_get, $query_sql_get) || !($result_get = pg_execute($db_conn, $query_name_get, [$id])) || pg_num_rows($result_get) === 0) {
            send_json_response(['error' => 'Producto no encontrado'], 404);
        }
        $current_product = pg_fetch_assoc($result_get);

        $errors = [];
        
        // Saneamiento y Validacion, usando valores actuales si no se proveen
        $name = sanitize_text_input($input['name'] ?? $current_product['name'], true);
        if ($name === false) { $errors[] = "Nombre es obligatorio."; }
        
        $description = sanitize_text_input($input['description'] ?? $current_product['description']);
        
        $price_input = $input['price'] ?? $current_product['price'];
        $price = validate_price($price_input);
        if ($price === false) { $errors[] = "Precio debe ser un numero no negativo."; }
        
        $stock_input = $input['stock'] ?? $current_product['stock'];
        $stock = validate_stock($stock_input);
        if ($stock === false) { $errors[] = "Stock debe ser un entero no negativo."; }

        $category = sanitize_text_input($input['category'] ?? $current_product['category']);
        
        $image_path = sanitize_text_input($input['image_path'] ?? $current_product['image_path']);
        // Permite borrar imagen si se envia un valor vacio
        if (empty($image_path)) {
            $image_path = NULL;
        }

        if (!empty($errors)) {
            send_json_response(['error' => 'Errores de validacion', 'details' => $errors], 400);
        }

        // 5. Ejecucion de UPDATE
        $query_name = "api_update_product";
        $query_sql = "UPDATE products SET name = $1, description = $2, price = $3, stock = $4, category = $5, image_path = $6, updated_at = now() WHERE id = $7";

        if (!pg_prepare($db_conn, $query_name, $query_sql)) {
            error_log("API Error preparing update query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error interno del servidor'], 500);
        }
        
        $result = pg_execute($db_conn, $query_name, [
            $name, 
            $description, 
            $price, 
            $stock, 
            $category, 
            $image_path,
            $id
        ]);
        
        if ($result) {
            if (pg_affected_rows($result) > 0) {
                send_json_response(['message' => 'Producto actualizado'], 200);
            } else {
                send_json_response(['error' => 'Producto no encontrado (0 filas afectadas)'], 404);
            }
        } else {
            error_log("API Error executing update query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error al actualizar en base de datos'], 500);
        }
        
        break;

    // --- ELIMINAR PRODUCTO (DELETE) ---
    case 'delete':
        if ($method !== 'DELETE') {
            send_json_response(['error' => 'Metodo no permitido'], 405);
        }
        
        $id = validate_stock($_GET['id'] ?? '');
        if ($id === false || $id <= 0) {
            send_json_response(['error' => 'ID de producto invalido'], 400);
        }

        // 6. Ejecucion de DELETE
        $query_name = "api_delete_product";
        $query_sql = "DELETE FROM products WHERE id = $1";

        if (!pg_prepare($db_conn, $query_name, $query_sql)) {
            error_log("API Error preparing delete query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error interno del servidor'], 500);
        }
        
        $result = pg_execute($db_conn, $query_name, [$id]);
        
        if ($result) {
            if (pg_affected_rows($result) > 0) {
                send_json_response(['message' => 'Producto eliminado'], 200);
            } else {
                send_json_response(['error' => 'Producto no encontrado'], 404);
            }
        } else {
            error_log("API Error executing delete query: " . pg_last_error($db_conn));
            send_json_response(['error' => 'Error al eliminar en base de datos'], 500);
        }
        
        break;

    // --- ACCION NO ENCONTRADA ---
    default:
        send_json_response(['error' => 'Accion no valida o no especificada'], 400);
        break;
}

// En caso de que se haya olvidado la salida por algun camino
send_json_response(['error' => 'Endpoint no manejado'], 500);