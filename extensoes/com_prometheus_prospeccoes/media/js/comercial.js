/**
 * Janela do Comercial: a soma das fontes de receita contra o Valor da prospecção, na moeda base, ao digitar (RN-28),
 * cada fonte fora da base convertida pela cotação digitada e a soma arredondada nas casas da moeda base, como o
 * servidor compara. Diz quanto falta ou sobra. É só ajuda da tela: quem confere é o servidor, na saída da etapa 4.
 */
(() => {
  'use strict';

  const iniciar = () => {
    const opcoes = Joomla.getOptions('prometheus.fontes');
    const saida = document.querySelector('[data-prometheus-soma-fontes]');

    if (!opcoes || !saida) {
      return;
    }

    const conta = window.PrometheusConta(opcoes);
    const valor = opcoes.valor ? conta.paraInteiro(opcoes.valor, '.', ',') : null;
    const texto = (chave) => Joomla.Text._(chave);

    // A soma das linhas; null com uma fonte fora da base ainda sem cotação.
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
        return texto('COM_PROMETHEUS_PROSPECCOES_SOMA_IGUAL');
      }

      return soma < valor
        ? texto('COM_PROMETHEUS_PROSPECCOES_SOMA_FALTAM').replace('%s', conta.escrever(valor - soma))
        : texto('COM_PROMETHEUS_PROSPECCOES_SOMA_SOBRAM').replace('%s', conta.escrever(soma - valor));
    };

    const recalcular = () => {
      const soma = somar();

      if (soma === null) {
        saida.textContent = texto('COM_PROMETHEUS_PROSPECCOES_SOMA_SEM_COTACAO');
      } else if (valor === null) {
        saida.textContent = texto('COM_PROMETHEUS_PROSPECCOES_SOMA_SEM_VALOR').replace('%s', conta.escrever(soma));
      } else {
        saida.textContent = `${texto('COM_PROMETHEUS_PROSPECCOES_SOMA_FONTES')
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

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
