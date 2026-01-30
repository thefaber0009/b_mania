<?php
// test_api.php - Archivo de prueba para diagnosticar problemas

echo "<h2>🔧 Diagnóstico de API de Salas</h2>";

// 1. Verificar archivos necesarios
echo "<h3>1. Verificación de archivos:</h3>";
echo "<ul>";

$archivos = ['sala_db.php', 'sala_api.php'];
foreach ($archivos as $archivo) {
    if (file_exists($archivo)) {
        echo "<li>✅ $archivo - EXISTE</li>";
    } else {
        echo "<li>❌ $archivo - NO ENCONTRADO</li>";
    }
}
echo "</ul>";

// 2. Probar inclusión de sala_db.php
echo "<h3>2. Probando inclusión de sala_db.php:</h3>";
try {
    if (file_exists('sala_db.php')) {
        require_once 'sala_db.php';
        echo "✅ sala_db.php incluido correctamente<br>";
        
        // Verificar funciones existentes
        $funciones = ['obtenerSalas', 'obtenerSalaPorId', 'guardarSala'];
        foreach ($funciones as $funcion) {
            if (function_exists($funcion)) {
                echo "✅ Función $funcion - EXISTE<br>";
            } else {
                echo "❌ Función $funcion - NO ENCONTRADA<br>";
            }
        }
    } else {
        echo "❌ No se puede incluir sala_db.php";
    }
} catch (Exception $e) {
    echo "❌ Error incluyendo sala_db.php: " . $e->getMessage();
}

// 3. Probar conexión a base de datos (si existe)
echo "<h3>3. Probando obtener salas:</h3>";
try {
    if (function_exists('obtenerSalas')) {
        $salas = obtenerSalas();
        if (is_array($salas)) {
            echo "✅ obtenerSalas() funciona - Encontradas " . count($salas) . " salas<br>";
            
            // Mostrar estructura de la primera sala si existe
            if (count($salas) > 0) {
                echo "<h4>Primera sala encontrada:</h4>";
                echo "<pre>" . print_r($salas[0], true) . "</pre>";
            }
        } else {
            echo "❌ obtenerSalas() no devuelve un array<br>";
        }
    } else {
        echo "❌ Función obtenerSalas no existe<br>";
    }
} catch (Exception $e) {
    echo "❌ Error obteniendo salas: " . $e->getMessage() . "<br>";
}

// 4. Probar API directamente
echo "<h3>4. Probando API directamente:</h3>";

// Simular GET request
$_GET['id'] = 1; // Probar con ID 1
ob_start();

try {
    include 'sala_api.php';
    $output = ob_get_clean();
    echo "✅ API ejecutada sin errores<br>";
    echo "<h4>Respuesta de la API:</h4>";
    echo "<pre>" . htmlspecialchars($output) . "</pre>";
} catch (Exception $e) {
    ob_end_clean();
    echo "❌ Error ejecutando API: " . $e->getMessage() . "<br>";
}

// 5. Crear sala de prueba si no existe
echo "<h3>5. Crear sala de prueba:</h3>";
try {
    if (function_exists('guardarSala')) {
        $salaPrueba = [
            'nombre' => 'Sala de Prueba - ' . date('Y-m-d H:i:s'),
            'estado' => 'activa',
            'tipo' => 'general',
            'cantidadCartones' => 50,
            'valorPremio' => 25000,
            'duracionMaxima' => 30,
            'fechaInicio' => date('Y-m-d H:i:s'),
            'capacidadJugadores' => json_encode(['limitada' => false]),
            'jugadoresActivos' => 0,
            'recurrencia' => json_encode(['activa' => false]),
            'modos' => json_encode([
                ['nombre' => 'Línea', 'precio' => 1000],
                ['nombre' => 'Cartón Lleno', 'precio' => 2000]
            ]),
            'combos' => json_encode([
                ['nombre' => 'Combo 3x', 'cantidad' => 3, 'precio' => 4500]
            ])
        ];
        
        $salaId = guardarSala($salaPrueba);
        if ($salaId) {
            echo "✅ Sala de prueba creada con ID: $salaId<br>";
            echo "<a href='panel-sala.html?id=$salaId' target='_blank'>🔗 Ver Panel de Sala</a><br>";
        } else {
            echo "❌ No se pudo crear la sala de prueba<br>";
        }
    } else {
        echo "❌ Función guardarSala no existe<br>";
    }
} catch (Exception $e) {
    echo "❌ Error creando sala de prueba: " . $e->getMessage() . "<br>";
}

// 6. Enlaces útiles
echo "<h3>6. Enlaces de prueba:</h3>";
echo "<ul>";
echo "<li><a href='sala_api.php' target='_blank'>sala_api.php (sin parámetros)</a></li>";
echo "<li><a href='sala_api.php?id=1' target='_blank'>sala_api.php?id=1</a></li>";
echo "<li><a href='panel-sala.html?id=1' target='_blank'>panel-sala.html?id=1</a></li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>Instrucciones:</strong></p>";
echo "<ol>";
echo "<li>Revisa todos los ✅ y ❌ arriba</li>";
echo "<li>Si hay errores de archivos, verifica que sala_db.php exista</li>";
echo "<li>Si hay errores de base de datos, revisa la conexión</li>";
echo "<li>Si se creó una sala de prueba, usa el enlace para ver el panel</li>";
echo "</ol>";
?>