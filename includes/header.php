<?php
//
// Archivo: includes/header.php
// Descripcion: Encabezado HTML y carga de recursos.
//
require_once 'db.php';
require_once 'functions.php';
// Asegurar que el token CSRF este generado para cualquier formulario
generate_csrf_token(); 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Tienda Simple - PHP Nativo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <header class="mb-4">
            <h1 class="text-center"><a href="index.php" class="text-decoration-none">Mi Tienda Simple</a></h1>
            <nav class="nav justify-content-center">
                <a class="nav-link" href="index.php">Listado de Productos</a>
                <a class="nav-link" href="add_product.php">Agregar Producto</a>
            </nav>
        </header>
        <main>
            <?php display_flash_messages(); ?>