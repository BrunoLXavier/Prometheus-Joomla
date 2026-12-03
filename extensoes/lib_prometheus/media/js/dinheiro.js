/**
 * Campo de dinheiro (lib_prometheus, DinheiroField): cotação e data da cotação só aparecem quando a moeda escolhida
 * não é a moeda base (RD-16, RD-17).
 */
((document) => {
  const ajustar = (campo) => {
    const moeda = campo.querySelector('select');
    const cotacao = campo.querySelector('[data-prometheus-cotacao]');

    cotacao.hidden = !moeda || moeda.value === campo.dataset.prometheusDinheiro;
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-prometheus-dinheiro]').forEach((campo) => {
      ajustar(campo);
      campo.querySelector('select')?.addEventListener('change', () => ajustar(campo));
    });
  });
})(document);
