/**
 * Barra de preenchimento no alto de todo formulário (ADR 0016): "N de M obrigatórios preenchidos · Faltam … · → Ir",
 * atualizada ao digitar. Conta os campos obrigatórios do form.form-validate que estão à vista e se editam (o campo que
 * o showon esconde e o só para leitura não contam); grupo de opções conta uma vez; sem nenhum, a barra some.
 */
(() => {
  'use strict';

  const { texto, rotuloDo, botaoIr } = window.PrometheusTelas;

  // O campo só para leitura (a ficha que só se consulta ou que outra pessoa edita) não se preenche: não conta. A
  // seleção com busca (choices) esconde o <select> original com o atributo hidden: vale a caixa dela, que está à vista.
  const escondido = (campo) => campo.disabled || campo.readOnly || campo.type === 'hidden'
    || campo.closest('.control-group')?.style.display === 'none'
    || (campo.closest('.choices') ?? campo).closest('[hidden]:not([role="tabpanel"])');

  /** @returns {Array<{campo: Element, preenchido: boolean}>} Um item por campo obrigatório (por grupo de opções). */
  const obrigatorios = (formulario) => {
    const grupos = new Map();

    formulario.querySelectorAll('input[required], select[required], textarea[required], input.required, '
      + 'select.required, textarea.required').forEach((campo) => {
      if (escondido(campo)) {
        return;
      }

      const opcao = campo.type === 'radio' || campo.type === 'checkbox';
      const chave = opcao ? `opcao:${campo.name}` : campo;
      const preenchido = opcao ? campo.checked : String(campo.value ?? '').trim() !== '';
      const anterior = grupos.get(chave);
      grupos.set(chave, { campo: anterior ? anterior.campo : campo, preenchido: preenchido || !!anterior?.preenchido });
    });

    return [...grupos.values()];
  };

  const desenhar = (formulario, barra) => {
    const itens = obrigatorios(formulario);
    const faltam = itens.filter((item) => !item.preenchido);
    const assinatura = `${itens.length}:${faltam.map((item) => item.campo.id).join(',')}`;

    // Só muda o atributo quando muda: a mudança volta pelo MutationObserver.
    if (barra.hidden !== (itens.length === 0)) {
      barra.hidden = itens.length === 0;
    }

    if (barra.dataset.assinatura === assinatura) {
      return;
    }

    barra.dataset.assinatura = assinatura;
    barra.replaceChildren();
    const resumo = document.createElement('strong');
    resumo.textContent = texto('TPL_PROMETHEUS_ADMIN_BARRA_PREENCHIDOS')
      .replace('%1$s', String(itens.length - faltam.length)).replace('%2$s', String(itens.length));
    const detalhe = document.createElement('span');
    detalhe.textContent = faltam.length
      ? texto('TPL_PROMETHEUS_ADMIN_BARRA_FALTAM').replace('%s', faltam.map((item) => rotuloDo(item.campo)).join(', '))
      : texto('TPL_PROMETHEUS_ADMIN_BARRA_PRONTO');
    const progresso = document.createElement('progress');
    progresso.max = itens.length || 1;
    progresso.value = itens.length - faltam.length;
    progresso.setAttribute('aria-hidden', 'true');
    barra.append(resumo, ' · ', detalhe);

    if (faltam.length) {
      barra.append(' ', botaoIr(faltam[0].campo, texto('TPL_PROMETHEUS_ADMIN_IR_PRIMEIRO')));
    }

    barra.append(progresso);
  };

  const iniciar = () => {
    document.querySelectorAll('form.form-validate').forEach((formulario) => {
      const barra = document.createElement('div');
      barra.setAttribute('data-prometheus-barra', '');
      barra.setAttribute('role', 'status');
      formulario.prepend(barra);
      const atualizar = () => desenhar(formulario, barra);
      formulario.addEventListener('input', atualizar);
      formulario.addEventListener('change', atualizar);
      // O showon e os campos montados por script mudam o que está à vista depois do carregamento.
      new MutationObserver((mudancas) => {
        if (mudancas.some((mudanca) => !barra.contains(mudanca.target))) {
          atualizar();
        }
      }).observe(formulario, { attributes: true, attributeFilter: ['style', 'hidden'], subtree: true });
      atualizar();
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
