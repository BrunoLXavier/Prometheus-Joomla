/**
 * Janela da Triagem (decisão 3C): a decisão da Coordenação que encerra a prospecção mostra, abaixo do campo, o aviso
 * de que salvar a leva a um status final, e o Salvar passa a dizer que encerra; voltar a "Seguir com a prospecção"
 * desfaz os dois. Com ela, a causa principal e a data da decisão ficam obrigatórias (o showon só as esconde) e a causa
 * vem sugerida pela decisão enquanto ninguém a trocou (RN-21). Os textos, os códigos que encerram e as sugestões vêm
 * da página; o servidor confere de novo.
 */
(() => {
  'use strict';

  const iniciar = () => {
    const campo = document.getElementById('jform_decisao_aderencia');
    const aviso = document.querySelector('[data-prometheus-aviso-decisao]');
    const salvar = document.querySelector('[data-prometheus-encerrar]');
    const formulario = document.querySelector('form.form-validate');

    if (!campo || !aviso || !salvar || !formulario) {
      return;
    }

    const encerram = (aviso.getAttribute('data-prometheus-encerram') || '').split(' ');
    const sugestoes = JSON.parse(aviso.getAttribute('data-prometheus-sugestoes') || '{}');
    const causa = document.getElementById('jform_causa_nao_conversao');
    const obrigatorios = [causa, document.getElementById('jform_data_decisao')].filter(Boolean);
    const original = salvar.textContent.trim();
    const grupo = campo.closest('.control-group');
    let sugerida = '';

    if (grupo) {
      grupo.after(aviso);
    }

    const sugerir = (encerra) => {
      if (!causa || !encerra || (causa.value !== '' && causa.value !== sugerida)) {
        return;
      }

      sugerida = sugestoes[campo.value] || '';
      causa.value = sugerida;
      causa.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const atualizar = () => {
      const encerra = encerram.includes(campo.value);
      aviso.classList.toggle('d-none', !encerra);
      salvar.textContent = encerra ? salvar.getAttribute('data-prometheus-encerrar') : original;

      obrigatorios.forEach((obrigatorio) => {
        obrigatorio.toggleAttribute('required', encerra);
        obrigatorio.classList.toggle('required', encerra);
        obrigatorio.setAttribute('aria-required', encerra ? 'true' : 'false');
      });
      sugerir(encerra);
      // A barra de preenchimento recalcula a cada mudança do formulário.
      formulario.dispatchEvent(new Event('change', { bubbles: true }));
    };

    campo.addEventListener('change', atualizar);
    atualizar();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
