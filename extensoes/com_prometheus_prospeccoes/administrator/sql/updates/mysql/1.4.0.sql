-- As transições e os requisitos das etapas 3 a 7 chegam pela semente. A Solução técnica (etapa 3): a estimativa
-- rápida (faixa mínima e máxima em dinheiro, com moeda e, fora da moeda base, cotação e data da cotação, e o prazo em
-- meses), a data da apresentação formal, a justificativa estratégica e a última faixa máxima avisada à Coordenação (na
-- moeda base). A contratação (código do domínio modelo_contratacao) e o potencial de propriedade intelectual (1 sim,
-- 0 não) entram já nulos: a trilha simplificada os lê, e as seções Comercial e Proposta os preenchem.
ALTER TABLE `#__prometheus_prospeccoes_prospeccao`
  ADD COLUMN `faixa_minima_valor` DECIMAL(20,4) NULL AFTER `temperatura_momento`,
  ADD COLUMN `faixa_minima_moeda` CHAR(3) NULL AFTER `faixa_minima_valor`,
  ADD COLUMN `faixa_minima_cotacao` DECIMAL(20,8) NULL AFTER `faixa_minima_moeda`,
  ADD COLUMN `faixa_minima_data_cotacao` DATE NULL AFTER `faixa_minima_cotacao`,
  ADD COLUMN `faixa_maxima_valor` DECIMAL(20,4) NULL AFTER `faixa_minima_data_cotacao`,
  ADD COLUMN `faixa_maxima_moeda` CHAR(3) NULL AFTER `faixa_maxima_valor`,
  ADD COLUMN `faixa_maxima_cotacao` DECIMAL(20,8) NULL AFTER `faixa_maxima_moeda`,
  ADD COLUMN `faixa_maxima_data_cotacao` DATE NULL AFTER `faixa_maxima_cotacao`,
  ADD COLUMN `prazo_meses` SMALLINT UNSIGNED NULL AFTER `faixa_maxima_data_cotacao`,
  ADD COLUMN `data_apresentacao_formal` DATE NULL AFTER `prazo_meses`,
  ADD COLUMN `justificativa_estrategica` TEXT NULL AFTER `data_apresentacao_formal`,
  ADD COLUMN `faixa_avisada` DECIMAL(20,4) NULL AFTER `justificativa_estrategica`,
  ADD COLUMN `contratacao` VARCHAR(100) NULL AFTER `faixa_avisada`,
  ADD COLUMN `agente_dicap_id` INT UNSIGNED NULL AFTER `contratacao`,
  ADD COLUMN `potencial_pi` TINYINT UNSIGNED NULL AFTER `agente_dicap_id`;

-- A seção Comercial (etapa 4, RN-28): o Agente da DICAP (acima) e o valor por fonte de receita (código do valor no
-- domínio fonte_receita, uma vez por prospecção, com o dinheiro). A fonte tirada da lista se inativa.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_fonte_receita` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `fonte` VARCHAR(100) NOT NULL,
  `valor` DECIMAL(20,4) NOT NULL,
  `moeda` CHAR(3) NOT NULL,
  `cotacao` DECIMAL(20,8) NULL,
  `data_cotacao` DATE NULL,
  `ativo` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_fonte` (`prospeccao_id`, `fonte`),
  CONSTRAINT `fk_prometheus_prospeccoes_fonte_receita` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- A Proposta (etapa 5): os bolsistas previstos, a cláusula de propriedade intelectual acordada e o link do registro
-- nos sistemas corporativos; o aceite (etapa 6): o valor final em dinheiro, o tipo e a referência da evidência, a data
-- da decisão e as lições aprendidas. Nulos nas prospecções que já existem.
ALTER TABLE `#__prometheus_prospeccoes_prospeccao`
  ADD COLUMN `bolsistas_previstos` SMALLINT UNSIGNED NULL AFTER `potencial_pi`,
  ADD COLUMN `clausula_pi` TEXT NULL AFTER `bolsistas_previstos`,
  ADD COLUMN `link_sistemas_corporativos` VARCHAR(500) NULL AFTER `clausula_pi`,
  ADD COLUMN `valor_final_valor` DECIMAL(20,4) NULL AFTER `link_sistemas_corporativos`,
  ADD COLUMN `valor_final_moeda` CHAR(3) NULL AFTER `valor_final_valor`,
  ADD COLUMN `valor_final_cotacao` DECIMAL(20,8) NULL AFTER `valor_final_moeda`,
  ADD COLUMN `valor_final_data_cotacao` DATE NULL AFTER `valor_final_cotacao`,
  ADD COLUMN `tipo_evidencia_aceite` VARCHAR(100) NULL AFTER `valor_final_data_cotacao`,
  ADD COLUMN `evidencia_aceite` VARCHAR(500) NULL AFTER `tipo_evidencia_aceite`,
  ADD COLUMN `data_decisao` DATE NULL AFTER `evidencia_aceite`,
  ADD COLUMN `licoes_aprendidas` TEXT NULL AFTER `data_decisao`;

-- Parceiros de PD&I da Proposta (etapa 5, C21): a empresa (do cadastro das Empresas), uma vez por prospecção, o tipo
-- (domínio tipo_parceiro_pdi) e o repasse em dinheiro, opcional (valor, moeda e, fora da moeda base, cotação e data
-- da cotação). O parceiro tirado da lista se inativa.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_parceiro` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `empresa_id` INT UNSIGNED NOT NULL,
  `tipo` VARCHAR(100) NOT NULL,
  `valor` DECIMAL(20,4) NULL,
  `moeda` CHAR(3) NULL,
  `cotacao` DECIMAL(20,8) NULL,
  `data_cotacao` DATE NULL,
  `ativo` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_empresa` (`prospeccao_id`, `empresa_id`),
  KEY `idx_empresa` (`empresa_id`),
  CONSTRAINT `fk_prometheus_prospeccoes_parceiro` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- O encerramento sem conversão (RN-21, decisão 3A): a causa principal (código do domínio motivo_nao_conversao). A data
-- da decisão e as lições aprendidas são as do aceite: as duas janelas as gravam. Nula nas prospecções que já existem.
ALTER TABLE `#__prometheus_prospeccoes_prospeccao`
  ADD COLUMN `causa_nao_conversao` VARCHAR(100) NULL AFTER `licoes_aprendidas`;

-- Na Aceita (decisão 5C): o contrato (data de assinatura e número) e a passagem à execução (C31: o responsável pela
-- execução e a data da delegação, que a Delegação grava pelo serviço público). Nulos nas prospecções que já existem.
ALTER TABLE `#__prometheus_prospeccoes_prospeccao`
  ADD COLUMN `data_assinatura` DATE NULL AFTER `causa_nao_conversao`,
  ADD COLUMN `numero_contrato` VARCHAR(100) NULL AFTER `data_assinatura`,
  ADD COLUMN `responsavel_execucao_id` INT UNSIGNED NULL AFTER `numero_contrato`,
  ADD COLUMN `data_delegacao_execucao` DATE NULL AFTER `responsavel_execucao_id`;

-- Receita prevista por ano do contrato (Aceita, RN-30): o ano civil, uma vez por prospecção, com o dinheiro (valor,
-- moeda e, fora da moeda base, cotação e data da cotação). O ano tirado da lista se inativa.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_receita_ano` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `ano` SMALLINT UNSIGNED NOT NULL,
  `valor` DECIMAL(20,4) NOT NULL,
  `moeda` CHAR(3) NOT NULL,
  `cotacao` DECIMAL(20,8) NULL,
  `data_cotacao` DATE NULL,
  `ativo` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_ano` (`prospeccao_id`, `ano`),
  CONSTRAINT `fk_prometheus_prospeccoes_receita_ano` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Checklist de handoff (RN-40, D-15, C31): uma marca por item feito (código do domínio item_handoff), com a data (não
-- futura), a observação curta (resumo ou link, nunca o documento, RN-51), o autor e o instante (UTC). Desmarcar
-- inativa a marca, com motivo na auditoria; marcar de novo cria outra. Uma marca ativa por item.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_handoff_item` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `item` VARCHAR(100) NOT NULL,
  `data` DATE NOT NULL,
  `observacao` TEXT NULL,
  `autor` INT UNSIGNED NOT NULL,
  `instante` DATETIME NOT NULL,
  `ativo` TINYINT NOT NULL DEFAULT 1,
  `marca_ativa` VARCHAR(100) AS (IF(`ativo` = 1, `item`, NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_marca_ativa` (`prospeccao_id`, `marca_ativa`),
  CONSTRAINT `fk_prometheus_prospeccoes_handoff_item` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
