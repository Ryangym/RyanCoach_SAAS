<?php
/**
 * ============================================================================
 *  get_corrida.php — telas de corrida (lista, formulário e visualização)
 * ============================================================================
 *
 *  Chamado por GET, devolve HTML pronto:
 *    ?pagina=corrida                            lista de planos do aluno
 *    ?pagina=corrida_form                       formulário de novo plano
 *    ?pagina=corrida_form&plano_id=5             formulário em edição
 *    ?pagina=corrida_ver&plano_id=5              visualização do plano
 *
 *  Quem pode ver o quê:
 *    - atleta: só os planos do próprio aluno
 *    - coach:  só alunos dele
 *    - admin:  qualquer aluno (precisa passar &aluno_id=)
 *
 *  Tabelas: corrida_planos / corrida_sessoes (migração 001_treinos_corrida.sql)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';   // sessão + csrf
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/corrida.php';

$pagina   = $_GET['pagina'] ?? 'corrida';
$usuario  = exigirLogin();
$plano_id = (int) ($_GET['plano_id'] ?? 0);

// Escape de HTML usado em todas as telas. Declarado uma vez só: na primeira
// versão ele era criado dentro da TELA 3, depois de já ter sido usado.
$e = function ($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

/* ---------------------------------------------------------------------------
 *  Define o aluno alvo da tela
 * ------------------------------------------------------------------------- */
function corrida_aluno_da_tela($usuario)
{
    if ($usuario['eh_atleta']) {
        return (int) $usuario['id'];    // atleta: sempre ele
    }

    $aluno_id = (int) ($_GET['aluno_id'] ?? 0);
    if (!$aluno_id) {
        echo '<section class="glass-card" style="padding:30px;">
                <h2 style="color:#fff;">Selecione um aluno</h2>
                <p style="color:#888;">Abra a corrida a partir do painel de um aluno.</p>
              </section>';
        exit;
    }

    if (!podeGerenciarAluno($aluno_id)) {
        http_response_code(403);
        echo '<section class="glass-card" style="padding:30px;">
                <h2 style="color:#fff;">Acesso negado</h2>
                <p style="color:#888;">Você não gerencia este aluno.</p>
              </section>';
        exit;
    }

    return $aluno_id;
}

/* ---------------------------------------------------------------------------
 *  Busca um plano garantindo permissão
 * ------------------------------------------------------------------------- */
function corrida_plano_autorizado($pdo, $plano_id)
{
    $stmt = $pdo->prepare("SELECT * FROM corrida_planos WHERE id = ?");
    $stmt->execute(array($plano_id));
    $plano = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$plano) {
        http_response_code(404);
        echo '<section class="glass-card" style="padding:30px;"><h2 style="color:#fff;">Plano não encontrado</h2></section>';
        exit;
    }

    if (!podeGerenciarAluno($plano['aluno_id'])) {
        http_response_code(403);
        echo '<section class="glass-card" style="padding:30px;"><h2 style="color:#fff;">Acesso negado</h2></section>';
        exit;
    }

    return $plano;
}

$aluno_id = corrida_aluno_da_tela($usuario);

/**
 * Regra de negócio: aluno COM coach não prescreve a própria corrida.
 * Mesma regra das fichas de musculação (case 'novo_treino').
 * Admin e coach nunca são bloqueados.
 */
function corrida_aluno_tem_coach($pdo, $aluno_id)
{
    $stmt = $pdo->prepare("SELECT coach_id FROM usuarios WHERE id = ?");
    $stmt->execute(array((int) $aluno_id));
    return !empty($stmt->fetchColumn());
}

/** Tela de bloqueio, usada quando o atleta tem coach. */
function corrida_bloqueio_coach()
{
    echo '<section class="glass-card" style="padding:40px; max-width:420px; margin:0 auto; text-align:center;">
            <i class="fa-solid fa-user-lock" style="font-size:2.6rem; color:var(--gold); margin-bottom:18px;"></i>
            <h2 style="color:#fff; margin-bottom:10px;">Gerenciamento Restrito</h2>
            <p style="color:#888; margin-bottom:22px;">
              Seu treino de corrida é definido pelo seu Treinador.
              Assim como as fichas de musculação, você não cria nem edita por aqui.
            </p>
            <button class="btn-gold" onclick="corridaFechar()" style="width:100%;">
              <i class="fa-solid fa-arrow-left"></i> VOLTAR
            </button>
          </section>';
    exit;
}

/* ===========================================================================
 *  TELA 1 — LISTA DE PLANOS
 * ========================================================================= */
if ($pagina === 'corrida') {
    // Quem prescreve? Aluno com coach NÃO prescreve (mesma regra da ficha de
    // musculação) — mas PRECISA ver o que o coach prescreveu. Por isso a
    // lista é liberada para todos e só o botão de criar/editar desaparece.
    $pode_prescrever = !($usuario['eh_atleta'] && corrida_aluno_tem_coach($pdo, $aluno_id));

    $planos = corrida_planos_do_aluno($pdo, $aluno_id);

    echo '<section id="corrida-painel" class="fade-in">';

    echo '<div class="cr-topo">
            <div>
              <h2><i class="fa-solid fa-person-running"></i> Corrida</h2>
              <p>Planos de treino de corrida</p>
            </div>
            <div class="cr-topo-acoes">';

    if ($pode_prescrever) {
        echo '<button class="cr-btn" onclick="corridaAbrirForm(0)">
                <i class="fa-solid fa-plus"></i> Novo plano
              </button>';
    }
    echo '<button class="cr-btn" onclick="corridaFechar()" title="Voltar ao painel">
            <i class="fa-solid fa-xmark"></i> Fechar
          </button>';

    echo '  </div>
          </div>';

    if (!$pode_prescrever) {
        echo '<div class="cr-aviso">
                <i class="fa-solid fa-user-lock"></i>
                Seu treino de corrida é definido pelo seu Treinador — aqui você acompanha o que foi prescrito.
              </div>';
    }

    if (empty($planos)) {
        echo '<div class="cr-vazio">
                <i class="fa-solid fa-shoe-prints"></i>
                <p>Nenhum plano de corrida ainda.</p>'
                . ($pode_prescrever
                    ? '<p>Clique em <b>Novo plano</b> para começar.</p>'
                    : '<p>Quando seu Treinador prescrever, ele aparece aqui.</p>') . '
              </div>';
    } else {
        echo '<div class="cr-planos">';

        foreach ($planos as $p) {
            $semanas = corrida_sessoes_por_semana($pdo, $p['id']);
            $totais  = corrida_totais($semanas);

            $inicio = $p['data_inicio'] ? date('d/m/Y', strtotime($p['data_inicio'])) : '—';
            $fim    = $p['data_fim']    ? date('d/m/Y', strtotime($p['data_fim']))    : '—';

            echo '<div class="cr-plano" onclick="corridaAbrirPlano(' . (int) $p['id'] . ')">
                    <div class="cr-plano-topo">
                      <div class="cr-plano-icone"><i class="fa-solid fa-person-running"></i></div>'
                      . ($pode_prescrever
                          ? '<button class="cr-btn" onclick="event.stopPropagation(); corridaAbrirForm(' . (int) $p['id'] . ')" title="Editar">
                               <i class="fa-solid fa-pen"></i>
                             </button>'
                          : '') . '
                    </div>
                    <h3>' . htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') . '</h3>
                    <div class="cr-tags">
                      <span class="cr-tag cr-tag-ouro">' . $totais['semanas'] . ' sem</span>
                      <span class="cr-tag">' . $totais['sessoes'] . ' sessões</span>'
                      . ($p['objetivo'] ? '<span class="cr-tag cr-tag-verde">' . htmlspecialchars($p['objetivo'], ENT_QUOTES, 'UTF-8') . '</span>' : '') . '
                    </div>
                    <div class="cr-plano-rodape">
                      <span>' . $inicio . ' → ' . $fim . '</span>
                      <span>Ver <i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                  </div>';
        }

        echo '</div>';
    }

    echo '</section>';
    exit;
}

/* ===========================================================================
 *  TELA 2 — FORMULÁRIO (novo ou edição)
 * ========================================================================= */
if ($pagina === 'corrida_form') {
    if ($usuario['eh_atleta'] && corrida_aluno_tem_coach($pdo, $aluno_id)) {
        corrida_bloqueio_coach();
    }

    $plano = null;
    $sessoes = array();

    if ($plano_id > 0) {
        $plano = corrida_plano_autorizado($pdo, $plano_id);
        $aluno_id = (int) $plano['aluno_id'];

        $stmt = $pdo->prepare("SELECT * FROM corrida_sessoes WHERE plano_id = ? ORDER BY semana ASC, ordem ASC, id ASC");
        $stmt->execute(array($plano_id));
        $sessoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Plano novo: começa com duas linhas em branco. O modelo de 12 semanas
    // fica no botão "Modelo 12 semanas" — impor 24 sessões de um programa
    // pronto, sem o usuário pedir, é decidir por ele.
    if (empty($sessoes)) {
        $sessoes = array(array(), array());
    }

    $editando = $plano ? (int) $plano['id'] : 0;

    echo '<section id="corrida-form" class="fade-in">';

    echo '<div class="cr-topo">
            <button class="cr-voltar" onclick="corridaVoltar()" title="Voltar">
              <i class="fa-solid fa-arrow-left"></i>
            </button>
            <div>
              <h2>' . ($editando ? 'Editar plano' : 'Novo plano de corrida') . '</h2>
              <p>' . ($editando ? 'Altere os dados e salve' : 'Defina o plano e as sessões da semana') . '</p>
            </div>
          </div>';

    // Sugestões de fase (datalist). O coach pode digitar outra.
    echo '<datalist id="cr-fases">';
    foreach (corrida_fases_sugeridas() as $f) {
        echo '<option value="' . htmlspecialchars($f, ENT_QUOTES, 'UTF-8') . '">';
    }
    echo '</datalist>';

    echo '<form id="formCorrida" onsubmit="corridaSalvar(event)">
            <input type="hidden" name="plano_id" value="' . $editando . '">
            <input type="hidden" name="aluno_id" value="' . (int) $aluno_id . '">
            ' . csrf_field() . '

            <div class="cr-card">
              <div class="cr-card-titulo"><h3><i class="fa-solid fa-circle-info"></i> Dados do plano</h3></div>

              <div class="cr-grade">
                <label class="cr-campo cr-largo"><span>Nome do plano</span>
                  <input type="text" name="nome" class="cr-input" required
                         value="' . $e($plano['nome'] ?? 'Corrida 12 semanas') . '"
                         placeholder="Ex: Base para 5 km">
                </label>

                <label class="cr-campo"><span>Objetivo</span>
                  <input type="text" name="objetivo" class="cr-input"
                         value="' . $e($plano['objetivo'] ?? '5 km') . '" placeholder="5 km, 10 km...">
                </label>

                <label class="cr-campo"><span>Nível</span>
                  <select name="nivel" class="cr-input">'
                    . implode('', array_map(function ($n) use ($plano) {
                        $sel = (($plano['nivel'] ?? 'iniciante') === $n) ? ' selected' : '';
                        return '<option value="' . $n . '"' . $sel . '>' . ucfirst($n) . '</option>';
                    }, array('iniciante', 'intermediario', 'avancado'))) . '
                  </select>
                </label>

                <label class="cr-campo"><span>Início</span>
                  <input type="date" name="data_inicio" class="cr-input" required
                         value="' . $e($plano['data_inicio'] ?? date('Y-m-d')) . '">
                </label>

                <label class="cr-campo"><span>Fim (opcional)</span>
                  <input type="date" name="data_fim" class="cr-input"
                         value="' . $e($plano['data_fim'] ?? '') . '">
                </label>

                <label class="cr-campo cr-largo"><span>Observações gerais (opcional)</span>
                  <input type="text" name="observacoes" class="cr-input"
                         value="' . $e($plano['observacoes'] ?? '') . '"
                         placeholder="Ex: terça leve depois do Upper A">
                </label>
              </div>
            </div>

            <div class="cr-card">
              <div class="cr-card-titulo">
                <h3><i class="fa-solid fa-list-check"></i> Sessões <span class="cr-contador" id="cr-contador"></span></h3>
                <div class="cr-topo-acoes" style="margin-left:0;">
                  <button type="button" class="cr-btn" onclick="corridaCarregarModelo()">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Modelo 12 semanas
                  </button>
                  <button type="button" class="cr-btn" onclick="corridaAdicionarLinha()">
                    <i class="fa-solid fa-plus"></i> Adicionar
                  </button>
                </div>
              </div>

              <div id="corridaLinhas">';

    foreach ($sessoes as $i => $s) {
        corrida_linha_formulario($i, $s, array('semanas' => 12));
    }

    echo '    </div>
            </div>';

    // Modelo de 12 semanas num <template>: o JS clona daqui ao clicar em
    // "Modelo 12 semanas". Fica fora do form (template não é enviado).
    echo '<template id="corrida-modelo">';
    foreach (corrida_modelo_12_semanas() as $i => $s) {
        corrida_linha_formulario($i, $s, array('semanas' => 12));
    }
    echo '</template>';

    echo '
            <div class="cr-acoes-fim">
              <button type="button" class="cr-btn" onclick="corridaVoltar()">Cancelar</button>
              <button type="submit" class="cr-btn-salvar">
                <i class="fa-solid fa-floppy-disk"></i> Salvar plano
              </button>
            </div>
          </form>
          </section>';
    exit;
}

/* ===========================================================================
 *  TELA 3 — VISUALIZAÇÃO DO PLANO
 * ========================================================================= */
if ($pagina === 'corrida_ver') {
    if (!$plano_id) {
        echo '<section class="cr-card"><h2 style="color:#fff;">Plano não informado</h2></section>';
        exit;
    }

    $plano = corrida_plano_autorizado($pdo, $plano_id);
    $semanas = corrida_sessoes_por_semana($pdo, $plano_id);
    $totais = corrida_totais($semanas);

    $pode_prescrever = !($usuario['eh_atleta'] && corrida_aluno_tem_coach($pdo, (int) $plano['aluno_id']));

    $hoje = date('Y-m-d');
    $inicio = $plano['data_inicio'];
    $fim = $plano['data_fim'];

    echo '<section id="corrida-ver" class="fade-in">';

    echo '<div class="cr-topo">
            <button class="cr-voltar" onclick="corridaVoltar()" title="Voltar">
              <i class="fa-solid fa-arrow-left"></i>
            </button>
            <div>
              <h2>' . $e($plano['nome']) . '</h2>
              <p>' . ($inicio ? date('d/m/Y', strtotime($inicio)) : '—')
                . ' → ' . ($fim ? date('d/m/Y', strtotime($fim)) : '—')
                . ($plano['objetivo'] ? ' • ' . $e($plano['objetivo']) : '') . '</p>
            </div>
            <div class="cr-topo-acoes">'
              . ($pode_prescrever
                  ? '<button class="cr-btn" onclick="corridaAbrirForm(' . (int) $plano['id'] . ')">
                       <i class="fa-solid fa-pen"></i> Editar
                     </button>'
                  : '') . '
            </div>
          </div>';

    // Resumo
    echo '<div class="cr-resumo">
            <div><strong>' . $totais['semanas'] . '</strong><span>semanas</span></div>
            <div><strong>' . $totais['sessoes'] . '</strong><span>sessões</span></div>
            <div><strong>' . ($totais['distancia'] > 0 ? number_format($totais['distancia'], 1, ',', '') : '—') . '</strong><span>km totais</span></div>
            <div><strong>' . corrida_formatar_duracao($totais['duracao']) . '</strong><span>tempo</span></div>
          </div>';

    if ($plano['observacoes']) {
        echo '<div class="cr-aviso">' . nl2br($e($plano['observacoes'])) . '</div>';
    }

    if (empty($semanas)) {
        echo '<div class="cr-vazio">
                <i class="fa-solid fa-shoe-prints"></i>
                <p>Este plano ainda não tem sessões.</p>
              </div>';
    } else {
        foreach ($semanas as $num => $sessoes) {
            // Marca a semana atual quando o plano tem calendário
            $atual = false;
            if ($inicio && $fim) {
                $ini_sem = date('Y-m-d', strtotime($inicio . ' +' . (($num - 1) * 7) . ' days'));
                $fim_sem = date('Y-m-d', strtotime($ini_sem . ' +6 days'));
                if ($hoje >= $ini_sem && $hoje <= $fim_sem) {
                    $atual = true;
                }
            }

            // Fase da semana (todas as sessões da semana usam a mesma)
            $fase_semana = '';
            foreach ($sessoes as $s) {
                if (!empty($s['fase'])) { $fase_semana = $s['fase']; break; }
            }
            $eh_deload = $fase_semana !== '' && corrida_fase_eh_deload($fase_semana);

            echo '<div class="cr-semana' . ($atual ? ' cr-semana-atual' : '') . ($eh_deload ? ' cr-semana-deload' : '') . '">
                    <div class="cr-semana-topo">
                      <h3>Semana ' . (int) $num
                        . ($fase_semana !== ''
                            ? ' <span class="cr-fase' . ($eh_deload ? ' cr-fase-deload' : '') . '">' . $e($fase_semana) . '</span>'
                            : '')
                        . ($atual ? ' <span class="cr-agora">• AGORA</span>' : '') . '</h3>
                      <span class="cr-semana-qtd">' . count($sessoes) . ' sessão(ões)</span>
                    </div>';

            foreach ($sessoes as $s) {
                $cor = corrida_tipo_cor($s['tipo']);
                $icone = corrida_tipo_icone($s['tipo']);

                echo '<div class="cr-sessao" style="border-left-color:' . $cor . ';">
                        <div class="cr-sessao-topo">
                          <span class="cr-sessao-tipo" style="color:' . $cor . ';">
                            <i class="fa-solid ' . $icone . '"></i> ' . $e(corrida_tipo_label($s['tipo'])) . '
                          </span>
                          <span class="cr-sessao-dia">' . $e(corrida_dia_curto($s['dia_semana'])) . '</span>
                        </div>';

                // Linha de números: km · tempo · pace · zona
                $nums = array();
                if ($s['distancia_km'] !== null && $s['distancia_km'] !== '') {
                    $nums[] = '<b>' . $e(corrida_formatar_km($s['distancia_km'])) . '</b>';
                }
                if ($s['duracao_min']) {
                    $nums[] = '<b>' . $e(corrida_formatar_duracao($s['duracao_min'])) . '</b>';
                }
                if ($s['pace_alvo']) {
                    $nums[] = 'pace ' . $e($s['pace_alvo']);
                }
                if ($s['zona']) {
                    $nums[] = $e($s['zona']);
                }
                // RPE é texto (pode ser faixa: "4–5"). NÃO usar (int) aqui —
                // (int) '4–5' viraria 4 e a faixa desapareceria.
                if ($s['rpe'] !== null && $s['rpe'] !== '') {
                    $nums[] = 'RPE ' . $e($s['rpe']);
                }

                if (!empty($nums)) {
                    echo '<div class="cr-sessao-nums">' . implode('<span class="sep">·</span>', $nums) . '</div>';
                }

                if ($s['estrutura']) {
                    echo '<div class="cr-sessao-estrutura">' . $e($s['estrutura']) . '</div>';
                }

                if ($s['observacoes']) {
                    echo '<div class="cr-sessao-obs">' . $e($s['observacoes']) . '</div>';
                }

                echo '</div>';
            }

            echo '</div>';
        }
    }

    echo '</section>';
    exit;
}

/* Fallback */
http_response_code(404);
echo '<section class="cr-card"><h2 style="color:#fff;">Página não encontrada</h2></section>';
