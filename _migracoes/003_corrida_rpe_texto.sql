-- ============================================================================
--  003_corrida_rpe_texto.sql
--  O RPE passa a aceitar FAIXA ("4–5", "6–6,5", "7–8")
-- ============================================================================
--
--  POR QUE
--
--  O plano de 12 semanas prescreve o esforço em faixa, não em número único:
--
--      S1 terça  → RPE 4–5
--      S9 quinta → RPE 7–8
--      S10 terça → RPE 6–6,5
--
--  A coluna criada na migração 002 é TINYINT (só inteiro). Ela recusaria
--  "4–5" e cortaria "6,5" para 6. Texto é o tipo certo para faixa.
--
--  SEGURO PARA OS DADOS QUE JÁ EXISTEM
--    Os valores atuais (4, 5, 6, 7, 8) são convertidos automaticamente
--    para texto na mesma operação. Nada é apagado.
--
--  ---------------------------------------------------------------------------
--  Se der erro de sintaxe no seu MySQL/MariaDB, use a alternativa mais abaixo.
-- ============================================================================

ALTER TABLE corrida_sessoes
    MODIFY COLUMN rpe VARCHAR(12) DEFAULT NULL;

-- ============================================================================
--  ALTERNATIVA (se o MODIFY acima reclamar)
--  Rode uma linha por vez:
-- ============================================================================
-- ALTER TABLE corrida_sessoes ADD COLUMN rpe_txt VARCHAR(12) DEFAULT NULL AFTER rpe;
-- UPDATE corrida_sessoes SET rpe_txt = CAST(rpe AS CHAR) WHERE rpe IS NOT NULL;
-- ALTER TABLE corrida_sessoes DROP COLUMN rpe;
-- ALTER TABLE corrida_sessoes CHANGE rpe_txt rpe VARCHAR(12) DEFAULT NULL;

-- ============================================================================
--  CONFERIR (rode depois)
-- ============================================================================
-- SHOW COLUMNS FROM corrida_sessoes LIKE 'rpe';
--   → Type deve ser varchar(12)
