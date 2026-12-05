/**
 * Áreas do colaborador (com_prometheus_colaboradores): só uma é a principal. Marcar "Principal" numa linha desmarca
 * as outras; o servidor confere de novo (ConferirColaborador).
 */
((document) => {
  document.addEventListener('change', (evento) => {
    const marcado = evento.target;

    if (!marcado.matches('[data-prometheus-areas] [data-prometheus-principal] input[type="radio"][value="1"]')
      || !marcado.checked) {
      return;
    }

    const areas = marcado.closest('[data-prometheus-areas]');

    areas.querySelectorAll('[data-prometheus-principal]').forEach((principal) => {
      if (!principal.contains(marcado)) {
        const nao = principal.querySelector('input[type="radio"][value="0"]');

        if (nao) {
          nao.checked = true;
        }
      }
    });
  });
})(document);
