<?php
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'No data received']);
    exit;
}

$file = 'salas.json';
$salas = [];

if (file_exists($file)) {
    $salas = json_decode(file_get_contents($file), true);
}

$salas[] = $data;

file_put_contents($file, json_encode($salas, JSON_PRETTY_PRINT));

echo json_encode(['success' => true]);
