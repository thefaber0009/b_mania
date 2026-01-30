<?php
session_start();

// Validación de rol administrador (ajusta si no usas roles)
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acceso denegado. Solo administradores.']);
    exit;
}

// Limpiar cartones
$_SESSION['cartones'] = [];

// Generar cartones
$cartones = [];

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
    for ($j = 0; $j < 5; $j++) $numeros[] = ($j == 2) ? null : $n[$j];
    for ($j = 0; $j < 5; $j++) $numeros[] = $g[$j];
    for ($j = 0; $j < 5; $j++) $numeros[] = $o[$j];

    $cartones[] = $numeros;
}

$_SESSION['cartones'] = $cartones;

if (count($_SESSION['cartones']) === 100) {
    echo json_encode([
        'success' => true,
        'message' => 'Cartones reiniciados correctamente.',
        'cartones' => $_SESSION['cartones']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Error al generar los cartones.'
    ]);
}
exit;




