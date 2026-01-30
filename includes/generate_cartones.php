<?php
if (!isset($_SESSION)) session_start();

// Verificar si no existen cartones y generarlos
if (!isset($_SESSION['cartones']) || empty($_SESSION['cartones'])) {
    $_SESSION['cartones'] = [];

    // Generar 100 cartones
    for ($i = 1; $i <= 100; $i++) {
        $b = range(1, 15);
        $i_col = range(16, 30);
        $n = range(31, 45);
        $g = range(46, 60);
        $o = range(61, 75);

        shuffle($b); shuffle($i_col); shuffle($n); shuffle($g); shuffle($o);

        $numeros = [];
        for ($j = 0; $j < 5; $j++) $numeros[] = $b[$j];
        for ($j = 0; $j < 5; $j++) $numeros[] = $i_col[$j];
        for ($j = 0; $j < 5; $j++) $numeros[] = ($j == 2) ? null : $n[$j]; // El centro es null
        for ($j = 0; $j < 5; $j++) $numeros[] = $g[$j];
        for ($j = 0; $j < 5; $j++) $numeros[] = $o[$j];

        $_SESSION['cartones'][$i] = $numeros;
    }
    
    // Depuración: Verificar si los cartones se generaron correctamente
    error_log("Cartones generados: " . json_encode($_SESSION['cartones']));  // Solo en desarrollo
} else {
    // Si los cartones ya existen en la sesión
    error_log("Cartones ya existentes: " . json_encode($_SESSION['cartones'])); // Solo en desarrollo
}
?>

