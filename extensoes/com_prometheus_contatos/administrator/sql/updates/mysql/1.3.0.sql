-- Tentativas de confirmar um pedido de privacidade pela página do site, por endereço IP e por e-mail (RS-21): a chave
-- é o HMAC do endereço com o segredo do site, nunca o endereço. Dado técnico, não registro de negócio: a tentativa que
-- sai da janela do limite (parâmetro privacidade.tentativas_minutos) é apagada na tentativa seguinte.
CREATE TABLE IF NOT EXISTS `#__prometheus_contatos_tentativa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chave` CHAR(64) NOT NULL,
  `criada` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chave_criada` (`chave`, `criada`),
  KEY `idx_criada` (`criada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
