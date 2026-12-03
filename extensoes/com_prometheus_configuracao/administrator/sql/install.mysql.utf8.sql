CREATE TABLE IF NOT EXISTS `#__prometheus_configuracao_dominio` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(100) NOT NULL,
  `nome_pt_br` VARCHAR(255) NOT NULL,
  `nome_en_us` VARCHAR(255) NOT NULL DEFAULT '',
  `nome_es_es` VARCHAR(255) NOT NULL DEFAULT '',
  `usado_em` VARCHAR(255) NOT NULL DEFAULT '',
  `protegido` TINYINT UNSIGNED NOT NULL DEFAULT 0,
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

CREATE TABLE IF NOT EXISTS `#__prometheus_configuracao_dominio_valor` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dominio_id` INT UNSIGNED NOT NULL,
  `codigo` VARCHAR(100) NOT NULL,
  `rotulo_pt_br` VARCHAR(255) NOT NULL,
  `rotulo_en_us` VARCHAR(255) NOT NULL DEFAULT '',
  `rotulo_es_es` VARCHAR(255) NOT NULL DEFAULT '',
  `descricao` TEXT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  `protegido` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `situacao` VARCHAR(10) NOT NULL DEFAULT 'ativo',
  `motivo_inativacao` TEXT NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_dominio_codigo` (`dominio_id`, `codigo`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`),
  CONSTRAINT `fk_prometheus_configuracao_valor_dominio` FOREIGN KEY (`dominio_id`)
    REFERENCES `#__prometheus_configuracao_dominio` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__prometheus_configuracao_moeda` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` CHAR(3) NOT NULL,
  `nome_pt_br` VARCHAR(255) NOT NULL,
  `nome_en_us` VARCHAR(255) NOT NULL DEFAULT '',
  `nome_es_es` VARCHAR(255) NOT NULL DEFAULT '',
  `simbolo` VARCHAR(10) NOT NULL DEFAULT '',
  `casas` TINYINT UNSIGNED NOT NULL DEFAULT 2,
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

-- Códigos de moeda que a semente já tratou (criou ou achou no cadastro): moeda excluída definitivamente pelo
-- Administrador não volta na atualização seguinte.
CREATE TABLE IF NOT EXISTS `#__prometheus_configuracao_moeda_semeada` (
  `codigo` CHAR(3) NOT NULL,
  `semeado` DATETIME NOT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__prometheus_configuracao_cotacao` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `moeda` CHAR(3) NOT NULL,
  `data` DATE NOT NULL,
  `valor` DECIMAL(20,8) NOT NULL,
  `fonte` VARCHAR(255) NOT NULL,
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
  UNIQUE KEY `idx_moeda_data_ativa` (`moeda`, `data`, `_ativa`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`),
  CONSTRAINT `fk_prometheus_configuracao_cotacao_moeda` FOREIGN KEY (`moeda`)
    REFERENCES `#__prometheus_configuracao_moeda` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
