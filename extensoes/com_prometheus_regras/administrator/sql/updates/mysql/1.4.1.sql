-- O serviço público tira o grupo de dispensa que a semente gravou num requisito (tirarGrupoDeDispensa), sem mudar o banco.

-- A marca do parâmetro cuja vigência vale por ano civil e se copia para o ano seguinte (RN-11, decisão 7D); a semente
-- de quem lê o parâmetro a liga (marcarRenovacaoAnual), e a tela a mostra só para leitura.
ALTER TABLE `#__prometheus_regras_parametro`
  ADD COLUMN `renovacao_anual` TINYINT NOT NULL DEFAULT 0 AFTER `moeda`;
