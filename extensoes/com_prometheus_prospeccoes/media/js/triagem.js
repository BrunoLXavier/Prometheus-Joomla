/**
 * Janela da Triagem (decisão 3C): a decisão da Coordenação que encerra a prospecção mostra, abaixo do campo, o aviso
 * de que salvar a leva a um status final, e o Salvar passa a dizer que encerra; voltar a "Seguir com a prospecção"
 * desfaz os dois. Os textos e os códigos que encerram vêm da página.
 */
(() => {
  'use strict';

  const iniciar = () => {
    const campo = document.getElementById('jform_decisao_aderencia');
    const aviso = document.querySelector('[data-prometheus-aviso-decisao]');
    const salvar = document.querySelector('[data-prometheus-encerrar]');

    if (!campo || !aviso || !salvar) {
      return;
    }

    const encerram = (aviso.getAttribute('data-prometheus-encerram') || '').split(' ');
    const original = salvar.textContent.trim();
    const grupo = campo.closest('.control-group');

    if (grupo) {
      grupo.after(aviso);
    }

    const atualizar = () => {
      const encerra = encerram.includes(campo.value);
      aviso.classList.toggle('d-none', !encerra);
      salvar.textContent = encerra ? salvar.getAttribute('data-prometheus-encerrar') : original;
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
