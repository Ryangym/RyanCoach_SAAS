<?php
/**
 * ============================================================================
 *  corrida.php — leitura e formatação de planos de corrida
 * ============================================================================
 *
 *  Só leitura e formatação: nada aqui grava no banco.
 *  Usado pelo painel do aluno/coach/admin e pela geração de PDF.
 *
 *  Tabelas: corrida_planos e corrida_sessoes (ver _migracoes/001_treinos_corrida.sql)
 * ============================================================================
 */

if (!function_exists('corrida_tipos')) {

    /** Tipos de sessão e como aparecem na tela. */
    function corrida_tipos()
    {
        return array(
            'leve'         => array('label' => 'Leve (Z2)',        'cor' => '#4ade80', 'icone' => 'fa-person-running'),
            'intervalado'  => array('label' => 'Intervalado',      'cor' => '#ff6b6b', 'icone' => 'fa-bolt'),
            'tempo'        => array('label' => 'Ritmo forte',      'cor' => '#fbbf24', 'icone' => 'fa-gauge-high'),
            'regenerativo' => array('label' => 'Regenerativo',     'cor' => '#818cf8', 'icone' => 'fa-leaf'),
            'teste'        => array('label' => 'Teste / Prova',    'cor' => '#f97316', 'icone' => 'fa-flag-checkered'),
            'livre'        => array('label' => 'Livre',            'cor' => '#9ca3af', 'icone' => 'fa-shoe-prints'),
        );
    }

    function corrida_tipo_label($tipo)
    {
        $tipos = corrida_tipos();
        return $tipos[$tipo]['label'] ?? ucfirst((string) $tipo);
    }

    function corrida_tipo_cor($tipo)
    {
        $tipos = corrida_tipos();
        return $tipos[$tipo]['cor'] ?? '#9ca3af';
    }

    function corrida_tipo_icone($tipo)
    {
        $tipos = corrida_tipos();
        return $tipos[$tipo]['icone'] ?? 'fa-shoe-prints';
    }

    /** 3 => 'Qua' (o sistema usa 0 e 7 para domingo, como em treinos.dias_semana). */
    function corrida_dia_curto($dia)
    {
        $mapa = array(
            0 => 'Dom', 7 => 'Dom', 1 => 'Seg', 2 => 'Ter',
            3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb',
        );
        $dia = (int) $dia;
        return $mapa[$dia] ?? '—';
    }

    /**
     * Planos de um aluno (do mais recente para o mais antigo).
     *
     * @param PDO $pdo
     * @param int $aluno_id
     * @return array
     */
    function corrida_planos_do_aluno($pdo, $aluno_id)
    {
        $sql = "SELECT * FROM corrida_planos WHERE aluno_id = ?
                 ORDER BY data_inicio DESC, id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(array((int) $aluno_id));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sessões de um plano, agrupadas por semana.
     *
     * @return array [ semana => [ sessao, sessao, ... ], ... ] em ordem de semana
     */
    function corrida_sessoes_por_semana($pdo, $plano_id)
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM corrida_sessoes
              WHERE plano_id = ?
              ORDER BY semana ASC, ordem ASC, id ASC"
        );
        $stmt->execute(array((int) $plano_id));

        $semanas = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $semanas[(int) $s['semana']][] = $s;
        }
        return $semanas;
    }

    /** Totais úteis para o cabeçalho do plano. */
    function corrida_totais($sessoes_por_semana)
    {
        $total_sessoes = 0;
        $total_km = 0.0;
        $total_min = 0;

        foreach ($sessoes_por_semana as $sessoes) {
            foreach ($sessoes as $s) {
                $total_sessoes++;
                if ($s['distancia_km'] !== null && $s['distancia_km'] !== '') {
                    $total_km += (float) $s['distancia_km'];
                }
                if ($s['duracao_min'] !== null && $s['duracao_min'] !== '') {
                    $total_min += (int) $s['duracao_min'];
                }
            }
        }

        return array(
            'sessoes'   => $total_sessoes,
            'semanas'   => count($sessoes_por_semana),
            'distancia' => round($total_km, 1),
            'duracao'   => $total_min,
        );
    }

    /** "1h 25min" a partir de minutos. */
    function corrida_formatar_duracao($minutos)
    {
        $minutos = (int) $minutos;
        if ($minutos <= 0) {
            return '—';
        }
        $h = intdiv($minutos, 60);
        $m = $minutos % 60;
        if ($h > 0) {
            return $h . 'h' . ($m > 0 ? ' ' . $m . 'min' : '');
        }
        return $m . 'min';
    }

    /** "5,2 km" (vírgula, como o resto do sistema). */
    function corrida_formatar_km($km)
    {
        if ($km === null || $km === '') {
            return '—';
        }
        return number_format((float) $km, 1, ',', '') . ' km';
    }

    /* ======================================================================
     *  FORMULÁRIO (prescrição / edição)
     * ====================================================================== */

    /**
     * Uma linha do formulário de sessão.
     *
     * @param int   $n     Número da linha (usado nos ids dos campos)
     * @param array $s     Sessão existente (edição) ou array vazio (nova)
     * @param array $opts  ['semanas' => int]
     */
    function corrida_linha_formulario($n, $s = array(), $opts = array())
    {
        $total_semanas = max(1, (int) ($opts['semanas'] ?? 12));

        $semana    = (int) ($s['semana'] ?? 1);
        // null = "sem dia fixo". Não usar (int) direto: domingo é 0.
        $dia       = array_key_exists('dia_semana', $s) && $s['dia_semana'] !== null && $s['dia_semana'] !== ''
                     ? (int) $s['dia_semana']
                     : null;
        $tipo      = (string) ($s['tipo'] ?? 'leve');
        $distancia = $s['distancia_km'] ?? '';
        $duracao   = $s['duracao_min'] ?? '';
        $pace      = (string) ($s['pace_alvo'] ?? '');
        $zona      = (string) ($s['zona'] ?? '');
        $estrutura = (string) ($s['estrutura'] ?? '');
        $obs       = (string) ($s['observacoes'] ?? '');

        $e = function ($v) {
            return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        };

        echo '<div class="cr-linha" data-linha="' . (int) $n . '">';

        echo '<div class="cr-linha-topo">';

        // Semana
        echo '<label class="cr-campo"><span>Semana</span><select name="sessao_semana[]" class="cr-input">';
        for ($w = 1; $w <= $total_semanas; $w++) {
            echo '<option value="' . $w . '"' . ($w === $semana ? ' selected' : '') . '>' . $w . '</option>';
        }
        echo '</select></label>';

        // Dia
        echo '<label class="cr-campo"><span>Dia</span><select name="sessao_dia[]" class="cr-input">';
        echo '<option value=""' . ($dia === null ? ' selected' : '') . '>—</option>';
        foreach (array('Seg' => 1, 'Ter' => 2, 'Qua' => 3, 'Qui' => 4, 'Sex' => 5, 'Sáb' => 6, 'Dom' => 0) as $rotulo => $valor) {
            echo '<option value="' . $valor . '"' . ($dia === $valor ? ' selected' : '') . '>' . $rotulo . '</option>';
        }
        echo '</select></label>';

        // Tipo
        echo '<label class="cr-campo"><span>Tipo de sessão</span><select name="sessao_tipo[]" class="cr-input">';
        foreach (corrida_tipos() as $chave => $info) {
            echo '<option value="' . $e($chave) . '"' . ($chave === $tipo ? ' selected' : '') . '>' . $e($info['label']) . '</option>';
        }
        echo '</select></label>';

        // Km
        echo '<label class="cr-campo"><span>Km</span>
                <input type="number" step="0.1" min="0" name="sessao_distancia[]" class="cr-input"
                       value="' . $e($distancia) . '" placeholder="—">
              </label>';

        // Min
        echo '<label class="cr-campo"><span>Min</span>
                <input type="number" min="0" name="sessao_duracao[]" class="cr-input"
                       value="' . $e($duracao) . '" placeholder="—">
              </label>';

        // Pace
        echo '<label class="cr-campo"><span>Pace</span>
                <input type="text" name="sessao_pace[]" class="cr-input"
                       value="' . $e($pace) . '" placeholder="6:00-6:30">
              </label>';

        // Zona
        echo '<label class="cr-campo"><span>Zona</span>
                <input type="text" name="sessao_zona[]" class="cr-input"
                       value="' . $e($zona) . '" placeholder="Z2">
              </label>';

        echo '</div>';   // cr-linha-topo

        // Descrição da sessão + botão remover
        echo '<div class="cr-linha-meio">';
        echo '<label class="cr-campo"><span>O que fazer</span>
                <input type="text" name="sessao_estrutura[]" class="cr-input"
                       value="' . $e($estrutura) . '"
                       placeholder="Ex: 6x (1 min forte / 2 min caminhada)">
              </label>';
        echo '<button type="button" class="cr-remover" onclick="corridaRemoverLinha(this)" title="Remover esta sessão">
                <i class="fa-solid fa-trash"></i>
              </button>';
        echo '</div>';

        // Observação
        echo '<label class="cr-campo" style="margin-top:10px;"><span>Observação (opcional)</span>
                <input type="text" name="sessao_obs[]" class="cr-input"
                       value="' . $e($obs) . '" placeholder="Ex: forte não é sprint">
              </label>';

        echo '</div>';   // cr-linha
    }

    /**
     * Modelo de 12 semanas: a estrutura do seu PDF de periodização de 5 km.
     * Serve para o coach não começar do zero.
     *
     * @return array lista de sessões no formato da tabela
     */
    function corrida_modelo_12_semanas()
    {
        // [ semana, dia, tipo, distancia, duracao, pace, zona, estrutura, obs ]
        $linhas = array(
            array(1, 2, 'leve',        null, 20, 'conversa', 'Z2', '20 min contínuo', 'Sem meta de ritmo'),
            array(1, 4, 'intervalado', null, 24, 'forte',    'Z4', '6x (1 min forte / 2 min caminhada)', 'Forte ≠ sprint'),
            array(2, 2, 'leve',        null, 25, 'conversa', 'Z2', '25 min contínuo', 'Sóleo alongado'),
            array(2, 4, 'intervalado', null, 28, 'forte',    'Z4', '8x (1 min forte / 2 min caminhada)', ''),
            array(3, 2, 'leve',        3.5,  30, 'conversa', 'Z2', '30 min contínuo (~3,5 km)', ''),
            array(3, 4, 'intervalado', null, 30, 'forte',    'Z4', '5x (2 min forte / 2 min caminhada)', 'Forte ≠ sprint'),
            array(4, 2, 'regenerativo',null, 20, 'bem leve', 'Z2', '20 min bem leve', 'Semana regenerativa: nada de pace'),
            array(4, 4, 'regenerativo',null, 18, 'bem leve', 'Z2', '6x (1 min leve / 1,5 min caminhada)', 'Volume −40%'),
            array(5, 2, 'leve',        null, 32, 'conversa', 'Z2', '32 min contínuo', 'Perna pesada: segura o leve'),
            array(5, 4, 'intervalado', null, 32, 'forte',    'Z4', '4x (3 min forte / 2 min caminhada)', ''),
            array(6, 2, 'leve',        4.0,  35, 'conversa', 'Z2', '35 min contínuo (~4 km)', 'Marcar o km percorrido'),
            array(6, 4, 'intervalado', null, 34, 'forte',    'Z4', '5x (3 min forte / 2 min caminhada)', ''),
            array(7, 2, 'leve',        4.5,  38, 'conversa', 'Z2', '38 min contínuo (4,5 km)', 'Semana mais pesada no geral'),
            array(7, 4, 'intervalado', null, 38, 'forte',    'Z4', '3x (5 min forte / 2,5 min caminhada)', ''),
            array(8, 2, 'regenerativo',null, 25, 'bem leve', 'Z2', '25 min leve', 'Volume −40%'),
            array(8, 4, 'regenerativo',null, 20, 'bem leve', 'Z2', '5x (1 min leve / 1 min caminhada)', ''),
            array(9, 2, 'leve',        5.0,  40, 'conversa', 'Z2', '40 min leve (~5 km)', '1ª vez perto dos 5 km'),
            array(9, 4, 'intervalado', null, 45, 'forte',    'Z4', '4x (800 m forte / 2 min caminhada)', ''),
            array(10, 2, 'teste',      5.0,  40, 'teste',    'Z4', '5 km contínuos (teste)', 'Teste de 5 km'),
            array(10, 4, 'intervalado',null, 42, 'forte',    'Z4', '3x (1 km forte / 2,5 min caminhada)', '−1 série por exercício no Lower A'),
            array(11, 2, 'teste',      5.0,  38, 'melhor',   'Z4', '5 km contínuos, pace melhor', ''),
            array(11, 4, 'intervalado',null, 45, 'forte',    'Z4', '5x (1 km forte / 2 min caminhada)', 'Cansado: 4x em vez de 5'),
            array(12, 2, 'regenerativo',null, 28, 'bem leve', 'Z2', '25–30 min leve', 'Fechar e reavaliar'),
            array(12, 4, 'regenerativo',null, 20, 'bem leve', 'Z2', '6x (1 min leve / 1 min caminhada)', ''),
        );

        $ordem = array();
        $sessoes = array();

        foreach ($linhas as $l) {
            list($semana, $dia, $tipo, $dist, $dur, $pace, $zona, $estrutura, $obs) = $l;

            $ordem[$semana] = ($ordem[$semana] ?? 0) + 1;

            $sessoes[] = array(
                'semana'         => $semana,
                'dia_semana'     => $dia,
                'tipo'           => $tipo,
                'distancia_km'   => $dist,
                'duracao_min'    => $dur,
                'pace_alvo'      => $pace,
                'zona'           => $zona,
                'estrutura'      => $estrutura,
                'observacoes'    => $obs,
                'ordem'          => $ordem[$semana],
            );
        }

        return $sessoes;
    }
    /* ======================================================================
     *  PDF
     * ====================================================================== */

    /**
     * Monta o array que o gerar_pdf.js consome (json-dados-corrida).
     *
     * Formato:
     *   { nome, inicio, fim, total_semanas, total_sessoes,
     *     semanas: { 1: [ {dia, tipo, ...}, ... ], 2: [...] } }
     */
    function corrida_dados_pdf($pdo, $plano)
    {
        $por_semana = corrida_sessoes_por_semana($pdo, $plano['id']);
        $totais     = corrida_totais($por_semana);

        $semanas = array();
        foreach ($por_semana as $num => $sessoes) {
            foreach ($sessoes as $s) {
                $semanas[$num][] = array(
                    'dia'          => corrida_dia_curto($s['dia_semana']),
                    'tipo'         => $s['tipo'],
                    'distancia_km' => $s['distancia_km'],
                    'duracao_min'  => $s['duracao_min'],
                    'pace_alvo'    => $s['pace_alvo'],
                    'zona'         => $s['zona'],
                    'estrutura'    => $s['estrutura'],
                    'observacoes'  => $s['observacoes'],
                );
            }
        }

        return array(
            'nome'          => $plano['nome'],
            'inicio'        => $plano['data_inicio'],
            'fim'           => $plano['data_fim'],
            'total_semanas' => $totais['semanas'],
            'total_sessoes' => $totais['sessoes'],
            'semanas'       => $semanas,
        );
    }
}
