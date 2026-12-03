CREATE TABLE IF NOT EXISTS `#__prometheus_termos_termo` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(100) NOT NULL,
  `termo_pt_br` VARCHAR(255) NOT NULL,
  `termo_en_us` VARCHAR(255) NOT NULL DEFAULT '',
  `termo_es_es` VARCHAR(255) NOT NULL DEFAULT '',
  `definicao` TEXT NULL,
  `nome_no_codigo` VARCHAR(255) NOT NULL DEFAULT '',
  `fonte` VARCHAR(255) NOT NULL DEFAULT '',
  `origem` VARCHAR(10) NOT NULL DEFAULT 'tela',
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

-- O sinônimo compara-se byte a byte no índice único: "Organização" e "Organizacao" são dois sinônimos; a repetição
-- sem diferença de maiúsculas é tirada antes de gravar (Sinonimos).
CREATE TABLE IF NOT EXISTS `#__prometheus_termos_sinonimo_proibido` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `termo_id` INT UNSIGNED NOT NULL,
  `idioma` VARCHAR(5) NOT NULL,
  `sinonimo` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_termo_idioma_sinonimo` (`termo_id`, `idioma`, `sinonimo`),
  CONSTRAINT `fk_prometheus_termos_sinonimo_termo` FOREIGN KEY (`termo_id`)
    REFERENCES `#__prometheus_termos_termo` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Códigos que a semente já tratou (criou ou achou no cadastro): termo excluído definitivamente pelo Administrador não
-- volta na atualização seguinte.
CREATE TABLE IF NOT EXISTS `#__prometheus_termos_semeado` (
  `codigo` VARCHAR(100) NOT NULL,
  `semeado` DATETIME NOT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
