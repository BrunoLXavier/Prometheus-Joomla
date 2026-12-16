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
