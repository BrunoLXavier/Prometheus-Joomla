/**
 * Janela do Contrato: com a lista das receitas vazia, a data de assinatura sugere os anos civis do prazo (do ano da
 * assinatura ao ano em que o prazo, em meses, termina), uma linha por ano, sem valor. A pessoa ajusta: tira, acrescenta
 * e preenche. Nada se sugere quando já há linhas. A soma ao digitar é a do comercial.js.
 */
(() => {
  'use strict';

  const iniciar = () => {
    const opcoes = Joomla.getOptions('prometheus.contrato');
    const data = document.querySelector('[name="jform[data_assinatura]"]');
    const linhas = document.querySelector('[data-prometheus-receitas] [data-prometheus-linhas]');
    const acrescentar = document.querySelector('[data-prometheus-receitas] .group-add');

    if (!opcoes || !opcoes.prazo || !data || !linhas || !acrescentar) {
      return;
    }

    // O calendário guarda a data escolhida em data-alt-value (AAAA-MM-DD hh:mm:ss), qualquer que seja o formato da tela.
    const anos = () => {
      const [ano, mes] = (data.getAttribute('data-alt-value') || '').split('-').map(Number);

      if (!ano || !mes) {
        return [];
      }

      // O último mês do prazo é o (prazo - 1)º depois do da assinatura.
      const ultimo = ano + Math.floor((mes - 1 + opcoes.prazo - 1) / 12);

      return Array.from({ length: ultimo - ano + 1 }, (_, i) => ano + i);
    };

    const sugerir = () => {
      if (linhas.querySelector('.subform-repeatable-group')) {
        return;
      }

      for (const ano of anos()) {
        acrescentar.click();
        const novas = linhas.querySelectorAll('.subform-repeatable-group');
        const campo = novas[novas.length - 1]?.querySelector('[name$="[ano]"]');

        if (campo) {
          campo.value = String(ano);
        }
      }
    };

    data.addEventListener('change', sugerir);
    sugerir();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
