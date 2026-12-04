/**
 * "Vincular contato existente" da aba Contatos da ficha da empresa (com_prometheus_contatos). Os campos ficam dentro do
 * formulário da ficha da empresa; o botão manda esse formulário à tarefa contato.vincular dos Contatos, que vincula e
 * volta à ficha. A tarefa não grava a empresa: com mudança não salva na ficha, o botão não envia e pede para salvar
 * antes, senão a mudança se perderia sem aviso. O servidor confere tudo de novo.
 */
((Joomla, document, window) => {
  // O formulário como foi aberto, sem os campos do próprio Vincular, para saber se a ficha mudou.
  const estado = (formulario) => [...new FormData(formulario).entries()]
    .filter(([nome, valor]) => !nome.startsWith('vincular[') && nome !== 'task' && typeof valor === 'string')
    .map(([nome, valor]) => `${nome}=${valor}`)
    .join('&');
  const inicial = new WeakMap();

  window.addEventListener('load', () => {
    document.querySelectorAll('[data-prometheus-vincular]').forEach((botao) => {
      const formulario = botao.closest('form');

      if (formulario && !inicial.has(formulario)) {
        inicial.set(formulario, estado(formulario));
      }
    });
  });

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

    if (inicial.has(formulario) && inicial.get(formulario) !== estado(formulario)) {
      Joomla.renderMessages({ warning: [Joomla.Text._('COM_PROMETHEUS_CONTATOS_SALVE_A_EMPRESA')] });
      window.scrollTo(0, 0);

      return;
    }

    formulario.action = botao.dataset.prometheusVincular;
    Joomla.submitform('contato.vincular', formulario);
  });
})(Joomla, document, window);
