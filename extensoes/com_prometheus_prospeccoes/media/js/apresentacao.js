/**
 * Campos obrigatórios só quando o showon os mostra: na janela da apresentação (decisão 4C), a data da visita e os
 * ambientes, fora do formato on-line; na janela da exceção, a causa principal e a data da decisão, num status final sem
 * conversão. Aqui a obrigação acompanha o showon, para o envio e a barra de preenchimento contarem só o que está à
 * vista. O servidor confere de novo (o formato gravado; o requisito da transição de exceção).
 */
(() => {
  'use strict';

  const iniciar = () => {
    const formulario = document.querySelector('form.form-validate');
    const campos = ['jform_data_visita', 'jform_ambientes_visitados', 'jform_causa_nao_conversao', 'jform_data_decisao']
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
