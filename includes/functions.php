<?php
//
// Archivo: includes/functions.php
// Descripcion: Funciones de utilidad para el proyecto.
//

// --- SEGURIDAD Y VALIDACION ---

/**
 * Genera un token CSRF y lo guarda en la sesion.
 * @return string El token CSRF generado.
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        // Genera un token aleatorio seguro (32 bytes = 64 caracteres hex)
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida un token CSRF recibido por POST.
 * @param string $token El token recibido del formulario.
 * @return bool True si el token es valido, false en caso contrario.
 */
function validate_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    // Opcional: regenerar el token despues de un uso exitoso para "one-time token"
    // unset($_SESSION['csrf_token']);
    return true;
}

/**
 * Sanea y valida un input de tipo cadena.
 * @param mixed $input El valor a sanear.
 * @param bool $required Indica si el campo es obligatorio.
 * @return string|false El valor saneado o false si falla la validacion.
 */
function sanitize_text_input($input, $required = false) {
    if (is_string($input)) {
        $trimmed_input = trim($input);
        if ($required && $trimmed_input === '') {
            return false; // Requerido y vacio
        }
        // Retorna el string saneado (quita espacios extras y tags basicos)
        return htmlspecialchars($trimmed_input, ENT_QUOTES, 'UTF-8');
    }
    return false;
}

/**
 * Valida un input de tipo numero decimal (precio).
 * @param mixed $input El valor a validar.
 * @return float|false El precio como float o false si es invalido/negativo.
 */
function validate_price($input) {
    // Sanea y valida que sea un numero
    if (filter_var($input, FILTER_VALIDATE_FLOAT) !== false) {
        $price = (float) $input;
        // Valida que el precio sea no negativo
        if ($price >= 0) {
            // Retorna el precio formateado a 2 decimales para consistencia
            return number_format($price, 2, '.', '');
        }
    }
    return false;
}

/**
 * Valida un input de tipo entero (stock).
 * @param mixed $input El valor a validar.
 * @return int|false El stock como entero o false si es invalido/negativo.
 */
function validate_stock($input) {
    // Sanea y valida que sea un numero entero
    if (filter_var($input, FILTER_VALIDATE_INT) !== false) {
        $stock = (int) $input;
        // Valida que el stock sea no negativo
        if ($stock >= 0) {
            return $stock;
        }
    }
    return false;
}

/**
 * Agrega un mensaje flash (de sesion) para mostrar en la siguiente peticion.
 * @param string $message El contenido del mensaje.
 * @param string $type El tipo de mensaje (success, error, warning, info).
 */
function add_flash_message($message, $type = 'success') {
    $_SESSION['messages'][] = ['content' => $message, 'type' => $type];
}

/**
 * Muestra y limpia todos los mensajes flash de la sesion.
 */
function display_flash_messages() {
    if (!empty($_SESSION['messages'])) {
        foreach ($_SESSION['messages'] as $msg) {
            // Usa Bootstrap classes para el estilo
            echo '<div class="alert alert-' . htmlspecialchars($msg['type']) . '" role="alert">';
            echo htmlspecialchars($msg['content']);
            echo '</div>';
        }
        // Limpiar mensajes despues de mostrarlos
        $_SESSION['messages'] = [];
    }
}

/**
 * Redirige a una URL y termina la ejecucion.
 * @param string $url La URL a la que redirigir.
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// --- MANEJO DE IMAGENES ---

define('UPLOAD_DIR', __DIR__ . '/../uploads/'); // Ruta absoluta a la carpeta uploads
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2 MB
define('ALLOWED_MIME_TYPES', ['image/jpeg', 'image/png']); // Tipos permitidos

/**
 * Verifica si un archivo subido es una imagen valida.
 * @param array $file_data El array $_FILES['nombre_campo'].
 * @return string|false El tipo MIME si es valida, false en caso contrario.
 */
function is_valid_image($file_data) {
    if ($file_data['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    if ($file_data['size'] > MAX_FILE_SIZE) {
        return false;
    }

    // Usar la funcion de deteccion de MIME para mayor seguridad
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file_data['tmp_name']);
    finfo_close($finfo);
    
    // Validar el tipo MIME
    if (!in_array($mime_type, ALLOWED_MIME_TYPES)) {
        return false;
    }

    return $mime_type;
}

/**
 * Sube la imagen al servidor y genera un nombre unico.
 * @param array $file_data El array $_FILES['nombre_campo'].
 * @return string|false La ruta relativa al archivo guardado o false si falla.
 */
function save_image($file_data) {
    if (!is_valid_image($file_data)) {
        return false;
    }

    // Generar nombre unico usando hash y extension
    $extension = pathinfo($file_data['name'], PATHINFO_EXTENSION);
    $unique_name = uniqid('img_', true) . '.' . strtolower($extension);
    $destination = UPLOAD_DIR . $unique_name;
    
    // Asegurar que el directorio de subidas existe
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true)) {
        error_log('Error creando el directorio de subidas: ' . UPLOAD_DIR);
        return false;
    }
    
    // Mover el archivo subido
    if (move_uploaded_file($file_data['tmp_name'], $destination)) {
        // Retornar la ruta relativa (solo el nombre del archivo)
        return $unique_name; 
    } else {
        error_log('Error moviendo archivo subido de ' . $file_data['tmp_name'] . ' a ' . $destination);
        return false;
    }
}

/**
 * Funcion de ejemplo para verificar autenticacion (no implementada).
 * @return bool Siempre retorna true para este proyecto sin autenticacion.
 */
function is_logged_in() {
    return true; // Simulado
}