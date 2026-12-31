CREATE TABLE IF NOT EXISTS `#__prometheus_regras_parametro` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(100) NOT NULL,
  `nome` VARCHAR(255) NOT NULL,
  `regra` VARCHAR(20) NOT NULL DEFAULT '',
  `tipo` VARCHAR(10) NOT NULL,
  `moeda` CHAR(3) NULL,
  `unidade` VARCHAR(10) NULL,
  `renovacao_anual` TINYINT NOT NULL DEFAULT 0,
  `situacao` VARCHAR(10) NOT NULL DEFAULT 'ativo',
  `motivo_inativacao` TEXT NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_codigo` (`codigo`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__prometheus_regras_vigencia` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parametro_id` INT UNSIGNED NOT NULL,
  `valor` VARCHAR(255) NOT NULL,
  `inicio` DATETIME NOT NULL,
  `fim` DATETIME NULL,
  `motivo` TEXT NOT NULL,
  `situacao` VARCHAR(10) NOT NULL DEFAULT 'ativo',
  `motivo_inativacao` TEXT NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `_ativa` TINYINT GENERATED ALWAYS AS (IF(`situacao` = 'ativo', 1, NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_parametro_inicio_ativa` (`parametro_id`, `inicio`, `_ativa`),
  KEY `idx_situacao` (`situacao`),
  CONSTRAINT `fk_prometheus_regras_vigencia_parametro` FOREIGN KEY (`parametro_id`)
    REFERENCES `#__prometheus_regras_parametro` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__prometheus_regras_requisito_transicao` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transicao_id` INT UNSIGNED NOT NULL,
  `codigo` VARCHAR(100) NOT NULL,
  `componente` VARCHAR(100) NOT NULL,
  `grupo_dispensa` INT UNSIGNED NOT NULL DEFAULT 0,
  `dispensavel_pela_trilha` TINYINT NOT NULL DEFAULT 0,
  `situacao` VARCHAR(10) NOT NULL DEFAULT 'ativo',
  `motivo_inativacao` TEXT NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `_ativo` TINYINT GENERATED ALWAYS AS (IF(`situacao` = 'ativo', 1, NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_transicao_codigo_ativo` (`transicao_id`, `codigo`, `_ativo`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__prometheus_regras_dispensa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `requisito_id` INT UNSIGNED NOT NULL,
  `contexto` VARCHAR(100) NOT NULL,
  `registro_id` INT UNSIGNED NOT NULL,
  `motivo` TEXT NOT NULL,
  `situacao` VARCHAR(10) NOT NULL DEFAULT 'ativa',
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `concedida_por` INT UNSIGNED NOT NULL DEFAULT 0,
  `concedida_em` DATETIME NULL,
  `encerrada_por` INT UNSIGNED NULL,
  `encerrada_em` DATETIME NULL,
  `motivo_encerramento` TEXT NULL,
  `_ativa` TINYINT GENERATED ALWAYS AS (IF(`situacao` = 'ativa', 1, NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_requisito_registro_ativa` (`requisito_id`, `contexto`, `registro_id`, `_ativa`),
  KEY `idx_registro` (`contexto`, `registro_id`),
  KEY `idx_situacao` (`situacao`),
  KEY `idx_concedida_por` (`concedida_por`),
  CONSTRAINT `fk_prometheus_regras_dispensa_requisito` FOREIGN KEY (`requisito_id`)
    REFERENCES `#__prometheus_regras_requisito_transicao` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci
  COMMENT='Dispensa não se inativa nem tem check-out. created e created_by são preenchidos pela tabela do Joomla; o dado de negócio de quem concedeu e de quando é concedida_por e concedida_em.';
