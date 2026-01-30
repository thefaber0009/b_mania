<?php
// depurar_salas.php - Script para comprobar si obtenerSalas() funciona correctamente

// Incluir archivos necesarios
require_once '../includes/db.php';
require_once 'sala_db.php';

// Configurar cabeceras para una salida legible
header('Content-Type: text/html; charset=utf-8');

echo "<h1>Depuración de Salas</h1>";

// 1. Comprobar la conexión a la base de datos
echo "<h2>1. Comprobando conexión a la base de datos</h2>";
try {
    $check = $pdo->query("SELECT 1");
    echo "<p style='color:green'>✓ Conexión a la base de datos establecida correctamente</p>";
} catch (PDOException $e) {
    echo "<p style='color:red'>✗ Error en la conexión a la base de datos: " . $e->getMessage() . "</p>";
    exit;
}

// 2. Mostrar información de las tablas de salas
echo "<h2>2. Información de las tablas</h2>";
$tablas = ['salas', 'sala_modos', 'sala_combos', 'sala_recurrencia', 'sala_recurrencia_dias'];

foreach ($tablas as $tabla) {
    try {
        $query = $pdo->query("SELECT COUNT(*) as total FROM $tabla");
        $count = $query->fetch()['total'];
        echo "<p>Tabla <strong>$tabla</strong>: $count registros</p>";
    } catch (PDOException $e) {
        echo "<p style='color:red'>Error al consultar la tabla $tabla: " . $e->getMessage() . "</p>";
    }
}

// 3. Obtener salas directamente
echo "<h2>3. Consulta directa de salas</h2>";
try {
    $query = $pdo->query("SELECT * FROM salas ORDER BY id DESC");
    $directSalas = $query->fetchAll();
    
    echo "<p>Número de salas encontradas directamente: " . count($directSalas) . "</p>";
    
    if (count($directSalas) > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Tipo</th><th>Estado</th></tr>";
        
        foreach ($directSalas as $sala) {
            echo "<tr>";
            echo "<td>" . $sala['id'] . "</td>";
            echo "<td>" . $sala['nombre'] . "</td>";
            echo "<td>" . $sala['tipo'] . "</td>";
            echo "<td>" . $sala['estado'] . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<p>No se encontraron salas en la base de datos.</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red'>Error al consultar salas directamente: " . $e->getMessage() . "</p>";
}

// 4. Probar la función obtenerSalas()
echo "<h2>4. Usando la función obtenerSalas()</h2>";
$salas = obtenerSalas();

echo "<p>Número de salas devueltas por obtenerSalas(): " . count($salas) . "</p>";

if (count($salas) > 0) {
    echo "<pre>";
    print_r($salas[0]); // Mostrar la primera sala como ejemplo
    echo "</pre>";
} else {
    echo "<p>La función obtenerSalas() no devolvió resultados.</p>";
}

// 5. Comprobar la estructura de datos esperada por el frontend
echo "<h2>5. Comprobando la estructura JSON para el frontend</h2>";
$jsonData = json_encode(['success' => true, 'salas' => $salas]);

echo "<p>Tamaño del JSON: " . strlen($jsonData) . " bytes</p>";
echo "<p>Primeros 300 caracteres del JSON:</p>";
echo "<pre>" . htmlspecialchars(substr($jsonData, 0, 300)) . "...</pre>";

?>