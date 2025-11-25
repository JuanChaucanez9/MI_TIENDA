<?php
//
// Archivo: includes/footer.php
// Descripcion: Pie de pagina HTML y cierre de la conexion.
//
// Cierre de la conexion a la base de datos
pg_close($db_conn);
?>
        </main>
        <footer class="mt-5 text-center text-muted border-top pt-3">
            <p>&copy; <?php echo date("Y"); ?> Mi Tienda Simple | Proyecto PHP Nativo + PostgreSQL</p>
        </footer>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>