<?php
// Este archivo debe estar en ../includes/db_salas.php

// Configuración de la base de datos
$host = 'localhost';
$dbname = 'bingo';
$user = 'root';
$pass = '';

try {
    // Crear una instancia de PDO para la conexión
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    
    // Configurar PDO para lanzar excepciones en errores
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Configuración adicional recomendada
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

} catch (PDOException $e) {
    // Terminar el script si hay error de conexión
    exit("Error de conexión a la base de datos: " . $e->getMessage());
}
?>

