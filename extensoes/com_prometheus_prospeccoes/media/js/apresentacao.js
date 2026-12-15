/**
 * Janela da apresentação (decisão 4C): a data da visita e os ambientes são obrigatórios quando o formato não é on-line.
 * O showon do formulário esconde os dois campos no on-line; aqui a obrigação os acompanha, para o envio e a barra de
 * preenchimento contarem só o que está à vista. O servidor confere de novo, pelo formato gravado.
 */
(() => {
  'use strict';

  const iniciar = () => {
    const formulario = document.querySelector('form.form-validate');
    const campos = ['jform_data_visita', 'jform_ambientes_visitados']
      .map((id) => document.getElementById(id))
      .filter(Boolean);

    if (!formulario || campos.length === 0) {
      return;
    }

    const sincronizar = () => {
      campos.forEach((campo) => {
        const obrigatorio = !campo.closest('.control-group')?.classList.contains('hidden');

        campo.toggleAttribute('required', obrigatorio);
        campo.classList.toggle('required', obrigatorio);
        campo.setAttribute('aria-required', obrigatorio ? 'true' : 'false');
      });
      // A barra de preenchimento recalcula a cada mudança do formulário.
      formulario.dispatchEvent(new Event('change', { bubbles: true }));
    };

    formulario.addEventListener('joomla:showon-show', sincronizar);
    formulario.addEventListener('joomla:showon-hide', sincronizar);
    sincronizar();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
