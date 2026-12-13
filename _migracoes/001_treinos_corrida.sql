-- ============================================================================
--  001_treinos_corrida.sql
--  Prescrição de treino de corrida (fase 1: prescrever e visualizar)
-- ============================================================================
--
--  POR QUE TABELAS PRÓPRIAS E NÃO A TABELA `treinos`
--
--  A tabela `treinos` (e tudo que pende dela: treino_divisoes, exercicios,
--  series, periodizacoes, microciclos) foi desenhada para musculação:
--  série × repetição × carga × descanso. Corrida não tem nada disso — tem
--  distância, ritmo, tempo e tipo de sessão.
--
--  Enfiar corrida ali exigiria: exercício fictício ("Corrida"), séries com
--  "reps" sendo minutos, e campos vazios em toda parte. Isso contaminaria
--  relatórios, PDF, histórico e a lógica de periodização que já funcionam.
--
--  Com tabelas próprias, a musculação fica intacta. Quando entrar o registro
--  de execução (GPS/Strava), é aqui que se pluga.
-- ============================================================================

-- ---------------------------------------------------------------------------
--  1. Planos de corrida
--     Um plano = um bloco de treino de corrida de um aluno, com data de
--     início e fim. Parecido com `treinos`, mas com semântica de corrida.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS corrida_planos (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    aluno_id       INT UNSIGNED NOT NULL,
    criador_id     INT UNSIGNED DEFAULT NULL,
    nome           VARCHAR(120) NOT NULL,
    objetivo       VARCHAR(60)  DEFAULT NULL,   -- ex: '5 km', '10 km', 'Base'
    nivel          VARCHAR(20)  DEFAULT 'iniciante',
    data_inicio    DATE NOT NULL,
    data_fim       DATE DEFAULT NULL,
    observacoes    TEXT DEFAULT NULL,
    criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_corrida_planos_aluno (aluno_id, data_inicio),
    KEY idx_corrida_planos_criador (criador_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
--  2. Sessões de corrida (as linhas do plano: semana a semana, dia a dia)
--
--     `tipo` segue o vocabulário que já está no seu PDF de periodização:
--       'leve'        - contínuo em Z2
--       'intervalado' - tiros com recuperação
--       'tempo'       - ritmo forte contínuo
--       'regenerativo'- deload, bem leve
--       'teste'       - teste de 5 km, prova simulada
--       'livre'       - sem prescrição fechada
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS corrida_sessoes (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plano_id        INT UNSIGNED NOT NULL,
    semana          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    dia_semana      TINYINT UNSIGNED DEFAULT NULL,  -- 1=Seg ... 7=Dom (mesmo padrão de `treinos.dias_semana`)
    tipo            VARCHAR(20) NOT NULL DEFAULT 'leve',
    distancia_km    DECIMAL(6,2) DEFAULT NULL,
    duracao_min     SMALLINT UNSIGNED DEFAULT NULL,
    pace_alvo       VARCHAR(20) DEFAULT NULL,       -- texto livre: '6:00-6:30', 'conversa'
    zona            VARCHAR(20) DEFAULT NULL,       -- 'Z2', 'Z4'
    estrutura       VARCHAR(190) DEFAULT NULL,      -- '6x (1min forte / 2min caminhada)'
    observacoes     TEXT DEFAULT NULL,
    ordem           SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_corrida_sessoes_plano (plano_id, semana, ordem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
--  Nada de DROP, nada de ALTER em tabela existente.
--  A musculação não é afetada por este arquivo.
-- ---------------------------------------------------------------------------
