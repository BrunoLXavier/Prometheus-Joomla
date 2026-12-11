-- Dispensas (decisão 5B): quem concedeu e quando, quem encerrou, quando e por quê, e a situação do domínio
-- situacao_dispensa (ativa, encerrada). Uma dispensa ativa por requisito e registro, pelo índice único.
ALTER TABLE `#__prometheus_regras_dispensa`
  ALTER `situacao` SET DEFAULT 'ativa',
  ADD COLUMN `concedida_por` INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN `concedida_em` DATETIME NULL,
  ADD COLUMN `encerrada_por` INT UNSIGNED NULL,
  ADD COLUMN `encerrada_em` DATETIME NULL,
  ADD COLUMN `motivo_encerramento` TEXT NULL;

UPDATE `#__prometheus_regras_dispensa`
  SET `concedida_por` = `created_by`, `concedida_em` = `created`,
    `situacao` = IF(`situacao` = 'ativo', 'ativa', 'encerrada');

ALTER TABLE `#__prometheus_regras_dispensa`
  ADD COLUMN `_ativa` TINYINT GENERATED ALWAYS AS (IF(`situacao` = 'ativa', 1, NULL)) STORED,
  ADD UNIQUE KEY `idx_requisito_registro_ativa` (`requisito_id`, `contexto`, `registro_id`, `_ativa`),
  ADD KEY `idx_concedida_por` (`concedida_por`);
