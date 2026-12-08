<?php
// Limpa qualquer lixo antes do JSON
ob_start();

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db_connect.php';

header('Content-Type: application/json');

// No localhost os erros APARECEM (é onde a gente precisa vê-los).
// Em produção continuam escondidos do visitante.
$__eh_local = (AMBIENTE === 'local');
error_reporting($__eh_local ? E_ALL : 0);
ini_set('display_errors', $__eh_local ? '1' : '0');

$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$senha = $_POST['senha'] ?? '';

if (empty($email) || empty($senha)) {
    ob_clean();
    echo json_encode(['status' => 'error', 'message' => 'Preencha todos os campos.']);
    exit;
}

// ===== LIMITE DE TENTATIVAS (proteção contra força bruta) =====
$tentativas_max = 5;   // tentativas erradas
$bloqueio_min   = 15;  // minutos de bloqueio

$_SESSION['login_falhas']     = $_SESSION['login_falhas'] ?? 0;
$_SESSION['login_bloqueado_ate'] = $_SESSION['login_bloqueado_ate'] ?? 0;

if ($_SESSION['login_bloqueado_ate'] > time()) {
    $restam = (int) ceil(($_SESSION['login_bloqueado_ate'] - time()) / 60);
    ob_clean();
    echo json_encode([
        'status'  => 'error',
        'message' => "Muitas tentativas. Tente novamente em {$restam} minuto(s)."
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, nome, email, senha, tipo_conta, foto FROM usuarios WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($senha, $user['senha'])) {

        // Limpa contadores de falha
        $_SESSION['login_falhas'] = 0;
        $_SESSION['login_bloqueado_ate'] = 0;

        // Evita fixação de sessão (o ID antigo deixa de valer)
        session_regenerate_id(true);

        // Cria a sessão
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nome'] = $user['nome'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_foto'] = $user['foto'];
        $_SESSION['tipo_conta'] = $user['tipo_conta'];

        // --- Redirecionamento Estrito ---
        $redirect = 'usuario.php'; // Padrão (atleta)

        if ($user['tipo_conta'] === 'admin') {
            $redirect = 'admin.php';
        } 
        elseif ($user['tipo_conta'] === 'coach') {
            $redirect = 'coach.php';
        }
        
        ob_clean();
        echo json_encode(['status' => 'success', 'redirect' => $redirect]);
        exit;

    } else {
        // Conta a falha e bloqueia após o limite
        $_SESSION['login_falhas'] = (int) $_SESSION['login_falhas'] + 1;
        $restantes = max(0, $tentativas_max - $_SESSION['login_falhas']);

        if ($_SESSION['login_falhas'] >= $tentativas_max) {
            $_SESSION['login_bloqueado_ate'] = time() + ($bloqueio_min * 60);
            $_SESSION['login_falhas'] = 0;
            ob_clean();
            echo json_encode([
                'status'  => 'error',
                'message' => 'Muitas tentativas incorretas. O acesso foi bloqueado por ' . $bloqueio_min . ' minutos.'
            ]);
            exit;
        }

        ob_clean();
        echo json_encode([
            'status'  => 'error',
            'message' => 'E-mail ou senha incorretos.' . ($restantes <= 2 ? " Tentativas restantes: {$restantes}." : '')
        ]);
        exit;
    }

} catch (Exception $e) {
    ob_clean();
    // Em produção não vaza detalhe técnico para o aluno.
    // No localhost, mostra o erro real — senão fica impossível descobrir a causa.
    $msg = (AMBIENTE === 'local')
        ? 'Erro: ' . $e->getMessage()
        : 'Erro interno do sistema.';
    error_log('[RyanCoach][login] ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $msg]);
    exit;
}
?>