-- Empresas (C04 a C07, RF-ORG-001, 002, 005 a 007): o CNPJ em 14 posições (alfanumérico), único; a raiz (8 primeiras) junta as
-- unidades à matriz (ordem 0001). Tipo, porte, fonte do porte, UF e CNAE guardam o código do valor do domínio; o
-- segmento não se grava: sai da seção da CNAE, na leitura.
CREATE TABLE IF NOT EXISTS `#__prometheus_empresas_empresa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cnpj` CHAR(14) NOT NULL,
  `raiz` CHAR(8) NOT NULL,
  `ordem` CHAR(4) NOT NULL,
  `razao_social` VARCHAR(255) NOT NULL,
  `nome_fantasia` VARCHAR(200) NOT NULL DEFAULT '',
  `tipo` VARCHAR(100) NOT NULL,
  `porte` VARCHAR(100) NOT NULL,
  `fonte_porte` VARCHAR(100) NOT NULL,
  `uf` VARCHAR(100) NOT NULL,
  `cnae` VARCHAR(100) NULL,
  `observacoes` TEXT NULL,
  `situacao` VARCHAR(10) NOT NULL DEFAULT 'ativo',
  `motivo_inativacao` TEXT NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_cnpj` (`cnpj`),
  KEY `idx_raiz_ordem` (`raiz`, `ordem`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Sigla de cada raiz do CNPJ (RF-ORG-006): gerada na primeira empresa da raiz e reservada para sempre, mesmo depois
-- da exclusão definitiva da última empresa da raiz (PEN-125). A colação _ci faz o índice único valer sem diferença de
-- maiúsculas.
CREATE TABLE IF NOT EXISTS `#__prometheus_empresas_sigla_raiz` (
  `raiz` CHAR(8) NOT NULL,
  `sigla` VARCHAR(10) NOT NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`raiz`),
  UNIQUE KEY `idx_sigla` (`sigla`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Contratos feitos fora do sistema (RF-ORG-004, RN-25). O número não se repete na mesma empresa e origem entre os
-- ativos: a coluna _ativo vale NULL no inativo, e o índice único ignora NULL.
CREATE TABLE IF NOT EXISTS `#__prometheus_empresas_contrato_anterior` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `empresa_id` INT UNSIGNED NOT NULL,
  `numero` VARCHAR(100) NOT NULL,
  `data` DATE NOT NULL,
  `natureza` VARCHAR(100) NOT NULL,
  `origem` VARCHAR(100) NOT NULL,
  `observacoes` TEXT NULL,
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
  UNIQUE KEY `idx_empresa_origem_numero_ativo` (`empresa_id`, `origem`, `numero`, `_ativo`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`),
  CONSTRAINT `fk_prometheus_empresas_contrato_empresa` FOREIGN KEY (`empresa_id`)
    REFERENCES `#__prometheus_empresas_empresa` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- A seção (segmento, C06) de cada divisão da CNAE 2.3, da semente gerada do arquivo oficial: o segmento da empresa
-- sai daqui pelos 2 primeiros dígitos da CNAE, também para o código fora da lista (RF-ORG-007).
CREATE TABLE IF NOT EXISTS `#__prometheus_empresas_cnae_divisao` (
  `divisao` CHAR(2) NOT NULL,
  `secao` CHAR(1) NOT NULL,
  PRIMARY KEY (`divisao`),
  KEY `idx_secao` (`secao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Códigos que a semente do componente já tratou (domínios, valores e parâmetros): o que o Administrador excluiu
-- definitivamente não volta na atualização seguinte.
CREATE TABLE IF NOT EXISTS `#__prometheus_empresas_semeado` (
  `codigo` VARCHAR(150) NOT NULL,
  `semeado` DATETIME NOT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
