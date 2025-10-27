<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

$cadeiraId = intval($_GET['cadeira_id'] ?? 0);

if ($cadeiraId <= 0) {
    echo json_encode([]);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("
        SELECT u.id, u.nome, u.email
        FROM usuarios u
        INNER JOIN docente_cadeira dc ON u.id = dc.docente_id
        WHERE dc.cadeira_id = ?
        ORDER BY u.nome
    ");
    $stmt->execute([$cadeiraId]);
    $docentes = $stmt->fetchAll();
    
    echo json_encode($docentes);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erro ao buscar docentes']);
}
?>