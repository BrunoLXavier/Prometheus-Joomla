-- Os pontos que a opção escolhida deu a cada dimensão (resultado=pontos, separados por vírgula), copiados da versão do
-- questionário. Nulo: resposta anterior, sem pontos gravados; vazio: a opção não deu pontos àquela dimensão.
ALTER TABLE `#__prometheus_demandas_resposta_item`
  ADD COLUMN `pontos_aderencia` VARCHAR(500) NULL AFTER `papel`,
  ADD COLUMN `pontos_area` VARCHAR(500) NULL AFTER `pontos_aderencia`,
  ADD COLUMN `pontos_natureza` VARCHAR(500) NULL AFTER `pontos_area`;
