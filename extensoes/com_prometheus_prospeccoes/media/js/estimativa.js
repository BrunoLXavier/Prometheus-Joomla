/**
 * Janela da Solução técnica: recalcula ao digitar o Valor da prospecção, o ponto médio da faixa na moeda base, cada
 * faixa convertida pela cotação digitada (fora da base), e mostra o aviso quando a faixa máxima passa do ticket médio
 * de referência (RN-11). É só ajuda da tela: a conta que vale é a do servidor, em decimal, feita na leitura.
 */
(() => {
  'use strict';

  const iniciar = () => {
    const opcoes = Joomla.getOptions('prometheus.valor');
    const saida = document.getElementById('jform_valor_calculado');

    if (!opcoes || !saida) {
      return;
    }

    const conta = window.PrometheusConta(opcoes);
    const aviso = document.querySelector('[data-prometheus-aviso-ticket]');
    // O aviso fica logo depois da faixa máxima, antes do Valor, como no mockup.
    if (aviso) {
      saida.closest('.control-group')?.before(aviso);
    }
    const ticket = opcoes.ticket ? conta.paraInteiro(opcoes.ticket, '.', ',') : null;
    const parte = (campo, nome) => document.getElementById(`jform_${campo}_${nome}`)?.value;
    const naBase = (campo) => conta.naBase(parte(campo, 'valor'), parte(campo, 'moeda'), parte(campo, 'cotacao'));

    const avisar = (maxima) => {
      aviso?.classList.toggle('d-none', maxima === null || ticket === null || maxima <= ticket);
    };

    const recalcular = () => {
      const minima = naBase('faixa_minima');
      const maxima = naBase('faixa_maxima');

      saida.value = minima === null || maxima === null
        ? opcoes.aCalcular
        : conta.escrever(conta.dividir(minima + maxima, 2n));
      avisar(maxima);
    };

    saida.form?.addEventListener('input', recalcular);
    saida.form?.addEventListener('change', recalcular);
    avisar(naBase('faixa_maxima'));
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
