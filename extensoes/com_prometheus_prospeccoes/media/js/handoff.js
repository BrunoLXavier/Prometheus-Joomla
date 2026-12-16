/**
 * Janela Handoff: o Desmarcar de cada item põe o código dele no formulário e pede a tarefa, que o diálogo do motivo
 * (lib_prometheus.motivo) intercepta; só o "confirmar", com o motivo, envia. O servidor confere tudo de novo.
 */
(() => {
  'use strict';

  document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-prometheus-desmarcar]');
    const item = document.querySelector('[data-prometheus-item-desmarcado]');

    if (!botao || !item) {
      return;
    }

    item.value = botao.dataset.prometheusDesmarcar;
    Joomla.submitbutton('prospeccao.desmarcarHandoff');
  });
})();
