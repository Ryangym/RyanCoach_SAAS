<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../helpers/csrf.php';

/**
 * ============================================================================
 *  dieta_save.php — Criar / editar / excluir dietas
 * ============================================================================
 *  ANTES: qualquer pessoa conseguia apagar ou substituir a dieta de qualquer
 *  aluno apenas acessando esta URL. Agora cada ação confere permissão.
 * ============================================================================
 */

$acao = $_REQUEST['acao'] ?? $_POST['acao'] ?? '';

// Captura a ORIGEM para saber se volta pro Admin, Coach ou Usuário
$origem = $_POST['origem'] ?? $_GET['origem'] ?? 'admin';
if (!in_array($origem, ['admin', 'coach', 'usuario'], true)) {
    $origem = 'admin';
}

// Aluno de referência vindo do formulário/URL
$aluno_id = (int) ($_POST['aluno_id'] ?? $_GET['aluno_id'] ?? 0);

/** Redireciona de volta para a tela de origem. */
function redirecionarDieta($origem, $aluno_id)
{
    if ($origem === 'usuario') {
        header("Location: ../usuario.php?page=dieta_editor&msg=sucesso");
    } elseif ($origem === 'coach') {
        header("Location: ../coach.php?pagina=dieta_editor&id={$aluno_id}&msg=sucesso");
    } else {
        header("Location: ../admin.php?pagina=dieta_editor&id={$aluno_id}&msg=sucesso");
    }
    exit;
}

try {

    // ============================ 1. CRIAR DIETA ============================
    if ($acao === 'criar_dieta') {
        exigirLogin();
        exigirPost();
        validarCsrf();

        $aluno_id = (int) ($_POST['aluno_id'] ?? $aluno_id);
        exigirAluno($aluno_id);

        $titulo   = $_POST['titulo'] ?? '';
        $objetivo = $_POST['objetivo'] ?? '';

        // Desativa dietas anteriores
        $pdo->prepare("UPDATE dietas SET ativo = 0 WHERE aluno_id = ?")->execute([$aluno_id]);

        $stmt = $pdo->prepare("INSERT INTO dietas (aluno_id, titulo, objetivo, ativo) VALUES (?, ?, ?, 1)");
        $stmt->execute([$aluno_id, $titulo, $objetivo]);
    }

    // ========================= 2. EXCLUIR DIETA ============================
    elseif ($acao === 'excluir_dieta') {
        exigirLogin();
        validarCsrf(); // aceita GET com token na URL

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        exigirDonoDietaPor('dieta', $id);

        $pdo->prepare("DELETE FROM dietas WHERE id = ?")->execute([$id]);
    }

    // ======================= 3. ADICIONAR REFEIÇÃO ==========================
    elseif ($acao === 'add_refeicao') {
        exigirLogin();
        exigirPost();
        validarCsrf();

        $dieta_id = (int) ($_POST['dieta_id'] ?? 0);
        exigirDonoDietaPor('dieta', $dieta_id);

        $nome    = $_POST['nome'] ?? '';
        $horario = $_POST['horario'] ?? '';
        $ordem   = (int) ($_POST['ordem'] ?? 1);

        $stmt = $pdo->prepare("INSERT INTO refeicoes (dieta_id, nome, horario, ordem) VALUES (?, ?, ?, ?)");
        $stmt->execute([$dieta_id, $nome, $horario, $ordem]);
    }

    // ========================= EXCLUIR REFEIÇÃO ============================
    elseif ($acao === 'excluir_refeicao') {
        exigirLogin();
        validarCsrf();

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        exigirDonoDietaPor('refeicao', $id);

        $pdo->prepare("DELETE FROM refeicoes WHERE id = ?")->execute([$id]);
    }

    // ========================= ADICIONAR ITEM ==============================
    elseif ($acao === 'add_item') {
        exigirLogin();
        exigirPost();
        validarCsrf();

        $refeicao_id = (int) ($_POST['refeicao_id'] ?? 0);
        exigirDonoDietaPor('refeicao', $refeicao_id);

        $opcao = (int) ($_POST['opcao_numero'] ?? 1);
        $desc  = $_POST['descricao'] ?? '';
        $obs   = $_POST['observacao'] ?? '';

        $stmt = $pdo->prepare("INSERT INTO itens_dieta (refeicao_id, opcao_numero, descricao, observacao) VALUES (?, ?, ?, ?)");
        $stmt->execute([$refeicao_id, $opcao, $desc, $obs]);
    }

    // =========================== EXCLUIR ITEM ==============================
    elseif ($acao === 'excluir_item') {
        exigirLogin();
        validarCsrf();

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        exigirDonoDietaPor('item', $id);

        $pdo->prepare("DELETE FROM itens_dieta WHERE id = ?")->execute([$id]);
    }

    // =========================== IMPORTAR DIETA ============================
    elseif ($acao === 'importar_dieta') {
        exigirLogin();
        exigirPost();
        validarCsrf();

        $origem_id  = (int) ($_POST['aluno_origem_id'] ?? 0);
        $destino_id = (int) ($_POST['aluno_destino_id'] ?? 0);

        // Permissão nos dois lados: quem copia e de quem copia
        exigirAluno($destino_id);
        if ($origem_id) {
            exigirAluno($origem_id);
        }

        $stmt = $pdo->prepare("SELECT * FROM dietas WHERE aluno_id = ? AND ativo = 1 LIMIT 1");
        $stmt->execute([$origem_id]);
        $dietaOrigem = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($dietaOrigem) {
            $pdo->prepare("DELETE FROM dietas WHERE aluno_id = ?")->execute([$destino_id]);

            $stmt = $pdo->prepare("INSERT INTO dietas (aluno_id, titulo, objetivo, ativo) VALUES (?, ?, ?, 1)");
            $stmt->execute([$destino_id, $dietaOrigem['titulo'], $dietaOrigem['objetivo']]);
            $novaDietaId = $pdo->lastInsertId();

            $stmtRef = $pdo->prepare("SELECT * FROM refeicoes WHERE dieta_id = ?");
            $stmtRef->execute([$dietaOrigem['id']]);
            $refeicoes = $stmtRef->fetchAll(PDO::FETCH_ASSOC);

            foreach ($refeicoes as $ref) {
                $stmtInsRef = $pdo->prepare("INSERT INTO refeicoes (dieta_id, nome, horario, ordem) VALUES (?, ?, ?, ?)");
                $stmtInsRef->execute([$novaDietaId, $ref['nome'], $ref['horario'], $ref['ordem']]);
                $novaRefId = $pdo->lastInsertId();

                $stmtItens = $pdo->prepare("SELECT * FROM itens_dieta WHERE refeicao_id = ?");
                $stmtItens->execute([$ref['id']]);
                $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

                foreach ($itens as $item) {
                    $stmtInsItem = $pdo->prepare("INSERT INTO itens_dieta (refeicao_id, opcao_numero, descricao, observacao) VALUES (?, ?, ?, ?)");
                    $stmtInsItem->execute([$novaRefId, $item['opcao_numero'], $item['descricao'], $item['observacao']]);
                }
            }
        }
        $aluno_id = $destino_id;
    }

    // ========================== AÇÃO DESCONHECIDA ==========================
    else {
        responderErro(400, 'Ação inválida.');
    }

    redirecionarDieta($origem, $aluno_id);

} catch (PDOException $e) {
    error_log('[dieta_save] ' . $e->getMessage());
    responderErro(500, 'Não foi possível salvar a dieta. Tente novamente.');
}
