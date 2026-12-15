-- Demandas (RF-PRO-001, RF-DEM-001, C03, C36): a porta de entrada (código de porta_entrada), a prospecção anterior,
-- só na porta 4, a data do contato realizado e a descrição. A prospecção que a demanda abriu aponta para ela
-- (demanda_id das Prospecções).
CREATE TABLE IF NOT EXISTS `#__prometheus_demandas_demanda` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `empresa_id` INT UNSIGNED NOT NULL,
  `porta_entrada` VARCHAR(100) NOT NULL,
  `prospeccao_anterior_id` INT UNSIGNED NULL,
  `data_contato` DATE NULL,
  `descricao` TEXT NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_empresa` (`empresa_id`),
  KEY `idx_anterior` (`prospeccao_anterior_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Versões do questionário de qualificação (RF-DEM-008): só o rascunho muda; publicada é a que está em uso, e publicar
-- arquiva a anterior. O número é único: a semente do pacote se reconhece por ele.
CREATE TABLE IF NOT EXISTS `#__prometheus_demandas_questionario_versao` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `numero` INT UNSIGNED NOT NULL,
  `situacao` VARCHAR(12) NOT NULL DEFAULT 'rascunho',
  `publicada` DATETIME NULL,
  `publicada_por` INT UNSIGNED NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_numero` (`numero`),
  KEY `idx_situacao` (`situacao`),
  KEY `idx_checkout` (`checked_out`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Perguntas da versão, na ordem: enunciado, ajuda do "?" (até 500) e papel (código de papel_da_pergunta, um por
-- versão, conferido pelo caso de uso).
CREATE TABLE IF NOT EXISTS `#__prometheus_demandas_pergunta` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `versao_id` INT UNSIGNED NOT NULL,
  `ordem` SMALLINT UNSIGNED NOT NULL,
  `enunciado` VARCHAR(1000) NOT NULL,
  `ajuda` VARCHAR(500) NULL,
  `papel` VARCHAR(100) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_versao_ordem` (`versao_id`, `ordem`),
  CONSTRAINT `fk_prometheus_demandas_pergunta_versao` FOREIGN KEY (`versao_id`)
    REFERENCES `#__prometheus_demandas_questionario_versao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Opções da pergunta, na ordem: texto, sigla (até 12), ajuda (até 500) e os pontos por dimensão, em JSON
-- ([{"dimensao": "area", "resultado": "iac", "pontos": 10}]).
CREATE TABLE IF NOT EXISTS `#__prometheus_demandas_opcao` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pergunta_id` INT UNSIGNED NOT NULL,
  `ordem` SMALLINT UNSIGNED NOT NULL,
  `texto` VARCHAR(1000) NOT NULL,
  `sigla` VARCHAR(12) NULL,
  `ajuda` VARCHAR(500) NULL,
  `pontos` TEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_pergunta_ordem` (`pergunta_id`, `ordem`),
  CONSTRAINT `fk_prometheus_demandas_opcao_pergunta` FOREIGN KEY (`pergunta_id`)
    REFERENCES `#__prometheus_demandas_pergunta` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Respostas ao questionário (RF-DEM-009): a versão, quem, quando e o resultado; a última de cada prospecção vale.
CREATE TABLE IF NOT EXISTS `#__prometheus_demandas_resposta` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `versao_id` INT UNSIGNED NOT NULL,
  `versao_numero` INT UNSIGNED NOT NULL,
  `resultado_aderencia` VARCHAR(100) NULL,
  `area` VARCHAR(100) NULL,
  `areas_apoio` VARCHAR(1000) NULL,
  `natureza` VARCHAR(100) NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_prospeccao` (`prospeccao_id`),
  KEY `idx_versao` (`versao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Cada resposta com o texto da versão em que foi dada: o enunciado, a opção, a sigla e o papel da pergunta.
CREATE TABLE IF NOT EXISTS `#__prometheus_demandas_resposta_item` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resposta_id` INT UNSIGNED NOT NULL,
  `ordem` SMALLINT UNSIGNED NOT NULL,
  `enunciado` VARCHAR(1000) NOT NULL,
  `opcao` VARCHAR(1000) NOT NULL,
  `sigla` VARCHAR(12) NULL,
  `papel` VARCHAR(100) NULL,
  `pontos_aderencia` VARCHAR(500) NULL,
  `pontos_area` VARCHAR(500) NULL,
  `pontos_natureza` VARCHAR(500) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_resposta` (`resposta_id`),
  CONSTRAINT `fk_prometheus_demandas_item_resposta` FOREIGN KEY (`resposta_id`)
    REFERENCES `#__prometheus_demandas_resposta` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Códigos que a semente já tratou (domínios, valores, parâmetro e a versão 2): o que o Administrador excluiu não volta.
CREATE TABLE IF NOT EXISTS `#__prometheus_demandas_semeado` (
  `codigo` VARCHAR(150) NOT NULL,
  `semeado` DATETIME NOT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
