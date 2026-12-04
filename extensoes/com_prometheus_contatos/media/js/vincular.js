/**
 * "Vincular contato existente" da aba Contatos da ficha da empresa (com_prometheus_contatos). Os campos ficam dentro do
 * formulário da ficha da empresa; o botão manda esse formulário à tarefa contato.vincular dos Contatos, que vincula e
 * volta à ficha. O servidor confere tudo de novo.
 */
((Joomla, document) => {
  document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-prometheus-vincular]');

    if (!botao) {
      return;
    }

    const formulario = botao.closest('form');
    const contato = formulario ? formulario.querySelector('[name="vincular[contato_id]"]') : null;

    if (!contato || !contato.value) {
      if (contato) {
        contato.closest('.control-group')?.querySelector('input, select')?.focus();
      }

      return;
    }

    formulario.action = botao.dataset.prometheusVincular;
    Joomla.submitform('contato.vincular', formulario);
  });
})(Joomla, document);
