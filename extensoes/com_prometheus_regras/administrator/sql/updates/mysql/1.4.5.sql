-- A unidade dos parâmetros de tempo (RD-07, decisão 8A): minutos, horas, dias, meses ou anos; nula, sem unidade. A
-- semente de quem semeia o parâmetro a grava (RegrasService::acertarUnidade()), e a tela a mostra junto do valor.
ALTER TABLE `#__prometheus_regras_parametro`
  ADD COLUMN `unidade` VARCHAR(10) NULL AFTER `moeda`;
