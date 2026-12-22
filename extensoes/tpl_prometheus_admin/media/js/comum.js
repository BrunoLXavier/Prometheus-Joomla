/**
 * Peças usadas pelos scripts das telas (ADR 0016): o rótulo de um campo e o botão "→ Ir", que leva ao campo, abre a
 * aba ou o bloco em que ele está e põe o foco nele. O destino completo vai no title e no aria-label.
 */
window.PrometheusTelas = (() => {
  'use strict';

  const texto = (chave) => Joomla.Text._(chave);

  /**
   * Rótulo visível do campo, sem a estrela de obrigatório nem a mensagem de erro que o Joomla põe dentro dele. Numa
   * opção (rádio, caixa), o rótulo é o do grupo, no fieldset, e não o da opção; numa parte de um campo de dinheiro
   * (valor, moeda, cotação), o do campo de fora ("Faixa mínima"), e não o da parte ("Valor").
   */
  const rotuloDo = (campo) => {
    const grupo = campo.type === 'radio' || campo.type === 'checkbox' ? campo.closest('fieldset[id]') : null;
    const dinheiro = campo.closest('[data-prometheus-dinheiro]')?.closest('.control-group');
    const rotulo = (dinheiro ? dinheiro.querySelector(':scope > .control-label label') : null)
      || (grupo ? document.getElementById(`${grupo.id}-lbl`) : null)
      || document.getElementById(`${campo.id}-lbl`)
      || (campo.id ? document.querySelector(`label[for="${CSS.escape(campo.id)}"]`) : null);

    if (!rotulo) {
      return campo.getAttribute('aria-label') || campo.name || '';
    }

    const copia = rotulo.cloneNode(true);
    copia.querySelectorAll('.star, .form-control-feedback, [data-prometheus-dica]').forEach((e) => e.remove());

    return copia.textContent.replace(/\s+/g, ' ').trim();
  };

  /** O que recebe o foco: o próprio campo ou, se ele está escondido (seleção com busca), o controle visível dele. */
  const focavel = (campo) => {
    if (campo.offsetParent !== null) {
      return campo;
    }

    const grupo = campo.closest('joomla-field-fancy-select, .controls') || campo.parentElement;

    // No choices, o select escondido vem antes da busca, e o "Remove item" de cada escolha também: o primeiro campo
    // visível e, sem nenhum, o primeiro botão.
    const visivel = (seletor) => [...grupo.querySelectorAll(seletor)].find((e) => e.offsetParent !== null);

    return visivel('input:not([type=hidden]), select, textarea') || visivel('button') || campo;
  };

  const irPara = (campo) => {
    const painel = campo.closest('[role="tabpanel"]');

    if (painel && painel.id) {
      const aba = document.querySelector(`[aria-controls="${CSS.escape(painel.id)}"]`);

      if (aba && aba.getAttribute('aria-expanded') !== 'true' && aba.getAttribute('aria-selected') !== 'true') {
        aba.click();
      }
    }

    // O blocos.js abre o bloco retraído em que o campo está.
    campo.dispatchEvent(new CustomEvent('prometheus:revelar', { bubbles: true }));
    const alvo = focavel(campo);
    alvo.scrollIntoView({ block: 'center' });
    alvo.focus({ preventScroll: true });
  };

  /** Botão "→ Ir" em pílula; o destino é um texto já traduzido. */
  const botaoIr = (campo, destino) => {
    const botao = document.createElement('button');
    const rotulo = texto('TPL_PROMETHEUS_ADMIN_IR_PARA').replace('%s', destino);
    botao.type = 'button';
    botao.setAttribute('data-prometheus-ir', '');
    botao.title = rotulo;
    botao.setAttribute('aria-label', rotulo);
    botao.textContent = texto('TPL_PROMETHEUS_ADMIN_IR');
    botao.addEventListener('click', () => irPara(campo));

    return botao;
  };

  return { texto, rotuloDo, irPara, botaoIr };
})();
