<?php
// Limpa buffer para garantir JSON puro
ob_start();

// Sessão ANTES de qualquer coisa: as funções exigirLogin()/exigirDonoExercicio()
// leem $_SESSION. Sem abrir a sessão aqui, elas viam $_SESSION vazio, concluíam
// que ninguém estava logado e o admin recebia "Sessão expirada" ao excluir um
// exercício. Era o único arquivo do projeto com esse defeito.
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/session.php';
}

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/auth.php';

// Configurações de erro e JSON
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

$usuario = exigirLogin();

// Exclusão não pode ser feita por GET: um link ou um carregamento de imagem
// com o id na URL apagaria o exercício de um aluno sem ninguém perceber.
exigirPost();
validarCsrf(true);

$id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_NUMBER_INT);

if (!$id) {
    ob_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID inválido.']);
    exit;
}

// Só pode apagar exercício de um treino que o usuário gerencia
exigirDonoExercicio($id);

try {
    $sql = "DELETE FROM exercicios WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $id);

    if ($stmt->execute()) {
        ob_clean();
        echo json_encode(['status' => 'success', 'message' => 'Exercício excluído!']);
    } else {
        ob_clean();
        echo json_encode(['status' => 'error', 'message' => 'Erro ao excluir no banco.']);
    }
} catch (PDOException $e) {
    // Detalhe técnico vai para o log, não para a tela do aluno.
    error_log('[RyanCoach][treino_delete_exercicio] ' . $e->getMessage());
    ob_clean();
    echo json_encode(['status' => 'error', 'message' => 'Não foi possível excluir o exercício.']);
}
