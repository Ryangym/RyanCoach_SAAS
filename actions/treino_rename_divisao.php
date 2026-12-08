<?php
// actions/treino_rename_divisao.php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../helpers/csrf.php';

// Recebe os dados JSON
$data = json_decode(file_get_contents('php://input'), true);
$GLOBALS['__json_body'] = is_array($data) ? $data : null;

$usuario = exigirLogin();
exigirPost();
validarCsrf(true);

$divisao_id = $data['id'] ?? null;
$novo_nome  = $data['nome'] ?? '';

if (!$divisao_id) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

// Só quem gerencia o treino dono da divisão pode renomear
exigirDonoDivisao($divisao_id);

try {
    // Atualiza o nome da divisão
    $stmt = $pdo->prepare("UPDATE treino_divisoes SET nome = :nome WHERE id = :id");
    $stmt->execute(['nome' => $novo_nome, 'id' => $divisao_id]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erro ao salvar: ' . $e->getMessage()]);
}
?>