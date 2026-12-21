-- A empresa da prospecção num papel só, o filtro Minhas com quem registrou, a cláusula de PI que não se aplica e a ação
-- Encerrar só do Líder Responsável e da Coordenação (a semente muda a ACL do ativo) não mudam o banco.

-- A marca do aviso do ticket médio por pessoa (RN-11, decisão 8B): quem da Coordenação recebeu o aviso de qual faixa
-- máxima (decimal na moeda base) de uma prospecção, e quando (UTC). Uma marca por prospecção, pessoa e faixa: ninguém
-- recebe duas vezes o aviso da mesma faixa. Dado técnico, que acompanha a prospecção.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_ticket_aviso` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `faixa` DECIMAL(20,4) NOT NULL,
  `enviado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_pessoa_faixa` (`prospeccao_id`, `user_id`, `faixa`),
  CONSTRAINT `fk_prometheus_prospeccoes_ticket_aviso` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
