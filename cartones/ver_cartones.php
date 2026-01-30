<?php
include("../includes/db.php");
include("../includes/auth_check.php");

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM cartones WHERE usuario_id = ?");
$stmt->execute([$user_id]);
$cartones = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mis Cartones</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container mt-5">
    <h3 class="mb-4">🧾 Mis cartones asignados</h3>

    <?php if (count($cartones) === 0): ?>
        <div class="alert alert-warning">No tienes cartones asignados todavía.</div>
    <?php else: ?>
        <?php foreach ($cartones as $c): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5>Cartón #<?= $c['id'] ?></h5>
                    <?php
                        $nums = json_decode($c['numeros'], true); // aseguramos que sea array
                        if (is_array($nums)) {
                            echo "<strong>Números:</strong> " . implode(", ", $nums);
                        } else {
                            echo "<span class='text-danger'>❌ Error: cartón sin números válidos.</span>";
                        }
                    ?>
                    <p class="text-muted mt-2">Método de pago: <strong><?= htmlspecialchars($c['metodo_pago']) ?></strong></p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
