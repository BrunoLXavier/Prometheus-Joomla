/**
 * Campo de dinheiro (lib_prometheus, DinheiroField): cotação e data da cotação só aparecem quando a moeda escolhida
 * não é a moeda base (RD-16, RD-17). Pela delegação de eventos, vale também para as linhas que um subformulário
 * acrescenta depois de a página carregar.
 */
((document) => {
  const ajustar = (campo) => {
    const moeda = campo.querySelector('select');
    const cotacao = campo.querySelector('[data-prometheus-cotacao]');

    cotacao.hidden = !moeda || moeda.value === campo.dataset.prometheusDinheiro;
  };

  const ajustarDentro = (raiz) => raiz.querySelectorAll('[data-prometheus-dinheiro]').forEach(ajustar);

  document.addEventListener('DOMContentLoaded', () => ajustarDentro(document));

  document.addEventListener('change', (evento) => {
    const campo = evento.target.closest?.('[data-prometheus-dinheiro]');

    if (campo && evento.target.matches('select')) {
      ajustar(campo);
    }
  });

  document.addEventListener('subform-row-add', (evento) => {
    const linha = evento.detail?.row;

    if (linha) {
      ajustarDentro(linha);
    }
  });
})(document);
