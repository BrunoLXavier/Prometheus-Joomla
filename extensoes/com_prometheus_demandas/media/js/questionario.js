/**
 * Questionário (RF-DEM-012): o progresso fixo no alto, o atalho para a primeira pergunta sem resposta e a marca de
 * "sem resposta"; na revisão do registro da demanda, "Usar estas respostas" as devolve ao formulário que abriu a janela.
 */
(() => {
  const formulario = document.querySelector('[data-prometheus-questionario]');

  const atualizar = () => {
    const perguntas = [...formulario.querySelectorAll('[data-prometheus-pergunta]')];
    const faltam = perguntas.filter((p) => !p.querySelector('input[type="radio"]:checked'));
    const respondidas = perguntas.length - faltam.length;
    const ir = formulario.querySelector('[data-prometheus-ir]');

    perguntas.forEach((p) => {
      const sem = faltam.includes(p);
      p.classList.toggle('border-warning', sem);
      p.style.borderStyle = sem ? 'dashed' : '';
      p.querySelector('[data-prometheus-sem-resposta]').hidden = !sem;
    });
    formulario.querySelector('[data-prometheus-contagem]').textContent = Joomla.Text._('COM_PROMETHEUS_DEMANDAS_PROGRESSO')
      .replace('%1$s', respondidas).replace('%2$s', perguntas.length);
    formulario.querySelector('[data-prometheus-faltam]').textContent = faltam.length
      ? Joomla.Text._('COM_PROMETHEUS_DEMANDAS_FALTAM').replace('%s', faltam.map((p) => p.dataset.prometheusPergunta).join(', '))
      : '';
    // O do progresso, não o da barra de preenchimento, que o template põe antes no mesmo formulário.
    formulario.querySelector('[data-prometheus-progresso] progress').value = respondidas;
    ir.classList.toggle('d-none', !faltam.length);
    ir.dataset.alvo = faltam.length ? faltam[0].id : '';
  };

  if (formulario) {
    formulario.addEventListener('change', atualizar);
    formulario.querySelector('[data-prometheus-ir]').addEventListener('click', (evento) => {
      evento.preventDefault();
      const alvo = document.getElementById(evento.currentTarget.dataset.alvo);
      alvo.scrollIntoView({ block: 'center' });
      alvo.focus({ preventScroll: true });
    });
    atualizar();
  }

  document.addEventListener('click', (evento) => {
    const usar = evento.target.closest('[data-prometheus-usar]');

    if (usar && window.parent !== window) {
      window.parent.postMessage({
        prometheusQuestionario: usar.dataset.prometheusUsar,
        resumo: usar.dataset.prometheusResumo,
      }, window.location.origin);
    }
  });
})();
