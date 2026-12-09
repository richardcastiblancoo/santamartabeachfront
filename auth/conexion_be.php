<?php
/**
 * Compatibilidad: los archivos antiguos incluyen este archivo y usan $conn (mysqli).
 * La conexión real y la configuración de seguridad están en app/bootstrap.php.
 * El esquema de la base de datos está en database/schema.sql (ya no se crean tablas en cada visita).
 */
require_once __DIR__ . '/../app/bootstrap.php';

$conn = db();
