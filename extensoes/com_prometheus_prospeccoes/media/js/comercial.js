/**
 * Janelas do Comercial e do Contrato: a soma das linhas em dinheiro contra a referência, na moeda base, ao digitar;
 * a das fontes de receita contra o Valor da prospecção (RN-28) e a das receitas por ano contra o valor final (RN-30).
 * Cada linha fora da base é convertida pela cotação digitada e a soma é arredondada nas casas da moeda base, como o
 * servidor compara. Diz quanto falta ou sobra. É só ajuda da tela: quem confere é o servidor.
 * As opções de cada soma (prometheus.fontes, prometheus.receitas) trazem a referência (valor) e as chaves dos textos.
 */
(() => {
  'use strict';

  const SOMAS = [
    { opcoes: 'prometheus.fontes', saida: '[data-prometheus-soma-fontes]' },
    { opcoes: 'prometheus.receitas', saida: '[data-prometheus-soma-receitas]' },
  ];

  const acompanhar = (opcoes, saida) => {
    const conta = window.PrometheusConta(opcoes);
    const valor = opcoes.valor ? conta.paraInteiro(opcoes.valor, '.', ',') : null;
    const texto = (chave) => Joomla.Text._(opcoes.textos[chave]);

    // A soma das linhas; null com uma linha fora da base ainda sem cotação.
    const somar = () => {
      let soma = 0n;

      for (const dinheiro of saida.closest('.subform-repeatable-wrapper').querySelectorAll('[data-prometheus-dinheiro]')) {
        const parte = (nome) => dinheiro.querySelector(`[name$="[${nome}]"]`)?.value;
        const naBase = conta.naBase(parte('valor'), dinheiro.querySelector('select')?.value, parte('cotacao'));

        if (naBase === null && (parte('valor') || '').trim() !== '') {
          return null;
        }

        soma += naBase ?? 0n;
      }

      return conta.nasCasas(soma);
    };

    const diferenca = (soma) => {
      if (soma === valor) {
        return texto('igual');
      }

      return soma < valor
        ? Joomla.Text._('COM_PROMETHEUS_PROSPECCOES_SOMA_FALTAM').replace('%s', conta.escrever(valor - soma))
        : Joomla.Text._('COM_PROMETHEUS_PROSPECCOES_SOMA_SOBRAM').replace('%s', conta.escrever(soma - valor));
    };

    const recalcular = () => {
      const soma = somar();

      if (soma === null) {
        saida.textContent = texto('semCotacao');
      } else if (valor === null) {
        saida.textContent = texto('semValor').replace('%s', conta.escrever(soma));
      } else {
        saida.textContent = `${texto('soma')
          .replace('%1$s', conta.escrever(soma))
          .replace('%2$s', conta.escrever(valor))} ${diferenca(soma)}`;
      }

      saida.classList.remove('d-none');
    };

    const formulario = saida.closest('form');

    formulario?.addEventListener('input', recalcular);
    formulario?.addEventListener('change', recalcular);
    document.addEventListener('subform-row-add', recalcular);
    document.addEventListener('subform-row-remove', () => setTimeout(recalcular));
    recalcular();
  };

  const iniciar = () => {
    for (const { opcoes, saida } of SOMAS) {
      const dadas = Joomla.getOptions(opcoes);
      const elemento = document.querySelector(saida);

      if (dadas && elemento) {
        acompanhar(dadas, elemento);
      }
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
