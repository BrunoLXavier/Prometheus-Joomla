/**
 * Diálogo do motivo das tarefas inativar, reativar, excluirDefinitivamente e encerrar e das próprias de cada tela
 * (lib_prometheus, DialogoDeMotivo).
 * O botão da barra chama Joomla.submitbutton('<lista>.<tarefa>'); aqui ele abre o diálogo, e só o "confirmar", com o
 * motivo preenchido, envia a tarefa. O servidor confere o motivo de novo.
 */
((Joomla, document) => {
  const CHAVES = {
    inativar: 'LIB_PROMETHEUS_INATIVAR',
    reativar: 'LIB_PROMETHEUS_REATIVAR',
    excluirDefinitivamente: 'LIB_PROMETHEUS_EXCLUIR_DEFINITIVAMENTE',
    encerrar: 'LIB_PROMETHEUS_ENCERRAR',
  };
  // Tarefas com motivo próprias da tela (DialogoDeMotivo::html()), como o anonimizar dos Contatos.
  const PROPRIAS = (Joomla.getOptions('prometheus.motivo') || {}).tarefas || {};
  const enviarDoNucleo = Joomla.submitbutton;

  const nomeDoMarcado = (formulario) => {
    // Na lista, as linhas marcadas; na ficha, o registro aberto vai num cid[] oculto.
    const marcados = formulario.querySelectorAll('input[name="cid[]"]:checked, input[type="hidden"][name="cid[]"]');
    const linha = marcados.length === 1 ? marcados[0].closest('[data-prometheus-nome]') : null;

    return linha ? linha.dataset.prometheusNome : '';
  };

  // O número de cada registro marcado, para o texto que o cita (%d), como o nome do contato anonimizado.
  const numerosDosMarcados = (formulario) => [...formulario.querySelectorAll(
    'input[name="cid[]"]:checked, input[type="hidden"][name="cid[]"]'
  )].map((marcado) => marcado.value).join(', ');

  const abrir = (dialogo, tarefaCompleta, chave) => {
    const nome = nomeDoMarcado(document.adminForm);
    const confirmar = dialogo.querySelector('[data-prometheus-confirmar]');
    const motivo = dialogo.querySelector('textarea[name="motivo"]');

    dialogo.querySelector('.modal-title').textContent = nome
      ? Joomla.Text._(`${chave}_TITULO`).replace('%s', () => nome)
      : Joomla.Text._(`${chave}_TITULO_VARIOS`);
    dialogo.querySelector('[data-prometheus-explicacao]').textContent = Joomla.Text._(`${chave}_EXPLICACAO`)
      .replace('%d', () => numerosDosMarcados(document.adminForm));
    const alerta = dialogo.querySelector('[data-prometheus-alerta]');
    alerta.textContent = Joomla.Text._(`${chave}_ALERTA`, '');
    alerta.hidden = alerta.textContent === '';
    confirmar.textContent = Joomla.Text._(chave);
    confirmar.dataset.tarefa = tarefaCompleta;
    motivo.value = '';
    motivo.setCustomValidity('');

    // Dentro do cartão da lista, o diálogo fica sob o fundo escuro do Bootstrap: ele vai para o body, e o motivo
    // continua sendo enviado com o adminForm pelo atributo form, só enquanto o diálogo está aberto (fechado, o motivo
    // vazio e obrigatório barraria o Salvar da ficha).
    motivo.setAttribute('form', document.adminForm.id);
    dialogo.addEventListener('hide.bs.modal', () => motivo.removeAttribute('form'), { once: true });

    if (dialogo.parentElement !== document.body) {
      document.body.appendChild(dialogo);
    }

    window.bootstrap.Modal.getOrCreateInstance(dialogo).show();
    dialogo.addEventListener('shown.bs.modal', () => motivo.focus(), { once: true });
  };

  Joomla.submitbutton = (tarefaCompleta, ...resto) => {
    const tarefa = String(tarefaCompleta).split('.').pop();
    const chave = CHAVES[tarefa] || PROPRIAS[tarefa];
    const dialogo = document.getElementById('prometheus-motivo');

    if (chave && dialogo) {
      abrir(dialogo, tarefaCompleta, chave);

      return;
    }

    enviarDoNucleo(tarefaCompleta, ...resto);
  };

  document.addEventListener('click', (evento) => {
    const confirmar = evento.target.closest('[data-prometheus-confirmar]');

    if (!confirmar) {
      return;
    }

    const motivo = document.querySelector('#prometheus-motivo textarea[name="motivo"]');

    motivo.setCustomValidity(motivo.value.trim() ? '' : Joomla.Text._('LIB_PROMETHEUS_ERRO_MOTIVO_VAZIO'));

    if (motivo.reportValidity()) {
      Joomla.submitform(confirmar.dataset.tarefa, document.adminForm);
    }
  });

  document.addEventListener('input', (evento) => {
    if (evento.target.matches('#prometheus-motivo textarea[name="motivo"]')) {
      evento.target.setCustomValidity('');
    }
  });
})(Joomla, document);
