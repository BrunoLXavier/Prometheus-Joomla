/**
 * "Consultar" e "Novo" do campo de relação (lib_prometheus, BotoesDaRelacao), e a volta do registro novo ao campo.
 * Consultar abre a leitura do escolhido na janela do Joomla; Novo abre o cadastro do componente dono na janela, com
 * Salvar e Cancelar no pé (a página do cadastro, em tmpl=component, não tem a barra de botões). Salvo, o cadastro vai
 * à leitura com escolhido=1: esta mesma página, dentro da janela, avisa a página de origem, que põe o registro no
 * campo e fecha a janela. Consultar aparece com um escolhido e Novo quando a busca não acha (a lista da busca diz
 * "sem resultado"). A tela pode pedir campos já preenchidos no cadastro novo pela opção prometheus.relacao.novo
 * (entidade => {campo: valor}), que vão como preencher[campo]. Os botões ficam numa caixa por campo, por isso valem
 * também nas linhas novas de um subformulário.
 */
((document, Joomla) => {
  const MENSAGEM = 'prometheus-relacao';

  const escolhido = Joomla.getOptions('prometheus.relacao.escolhido');

  if (escolhido) {
    if (window.parent !== window) {
      window.parent.postMessage({ tipo: MENSAGEM, ...escolhido }, window.location.origin);
    }

    return;
  }

  const Janela = () => customElements.get('joomla-dialog');

  const mostrar = (caixa, acao, visivel) => {
    caixa.querySelector(`[data-prometheus-relacao-acao="${acao}"]`)?.classList.toggle('d-none', !visivel);
  };

  const aoEscolher = (caixa) => {
    const select = caixa.querySelector('select');

    mostrar(caixa, 'consultar', Boolean(select && parseInt(select.value, 10) > 0));
    mostrar(caixa, 'novo', false);
  };

  // A lista da busca muda a cada tecla e quando chega a resposta da busca remota: "sem resultado" mostra o Novo, e
  // opções na lista o escondem.
  const aoMudarALista = (caixa) => {
    const lista = caixa.querySelector('.choices__list--dropdown');

    if (!lista) {
      return;
    }

    if (lista.querySelector('.has-no-results')) {
      mostrar(caixa, 'novo', true);
    } else if (lista.querySelector('.choices__item--choice:not(.has-no-choices)')) {
      mostrar(caixa, 'novo', false);
    }
  };

  const comPreenchidos = (url, entidade) => {
    const preencher = Joomla.getOptions('prometheus.relacao.novo', {})[entidade] || {};

    return Object.entries(preencher).reduce(
      (endereco, [campo, valor]) => `${endereco}&preencher[${encodeURIComponent(campo)}]=${encodeURIComponent(valor)}`,
      url,
    );
  };

  const escolher = (caixa, id, rotulo) => {
    const select = caixa.querySelector('select');
    const busca = caixa.querySelector('joomla-field-fancy-select');
    const valor = String(id);

    if (busca && busca.choicesInstance) {
      busca.choicesInstance.setChoices([{ value: valor, label: rotulo }], 'value', 'label', false);
      busca.choicesInstance.setChoiceByValue(valor);
    } else if (select) {
      select.add(new Option(rotulo, valor, true, true));
    }

    if (select) {
      select.dispatchEvent(new Event('change', { bubbles: true }));
    }
  };

  const consultar = (caixa, botao) => {
    const select = caixa.querySelector('select');
    const id = select ? parseInt(select.value, 10) : 0;

    if (!id) {
      select?.focus();
      return;
    }

    const opcao = select.options[select.selectedIndex];
    const janela = new (Janela())({
      popupType: 'iframe',
      src: botao.dataset.prometheusRelacaoUrl.replace('id=ID', `id=${id}`),
      textHeader: opcao ? opcao.text : botao.textContent.trim(),
    });
    janela.addEventListener('joomla-dialog:close', () => janela.destroy());
    janela.show();
  };

  // O formulário do cadastro aponta para a própria página, sem a janela: o pedido leva relacao e tmpl, para a
  // gravação voltar à janela (de novo o formulário, se recusada; a leitura com escolhido=1, se salva).
  const salvar = (pagina, entidade) => {
    const formulario = pagina.document.querySelector('form[name="adminForm"]');

    if (!formulario) {
      return;
    }

    [['relacao', '1'], ['tmpl', 'component']].forEach(([nome, valor]) => {
      if (!formulario.querySelector(`input[name="${nome}"]`)) {
        const campo = pagina.document.createElement('input');
        campo.type = 'hidden';
        campo.name = nome;
        campo.value = valor;
        formulario.append(campo);
      }
    });

    pagina.Joomla.submitbutton(`${entidade}.save`);
  };

  const novo = (caixa, botao) => {
    const entidade = caixa.dataset.prometheusRelacaoEntidade;
    const janela = new (Janela())({
      popupType: 'iframe',
      src: comPreenchidos(botao.dataset.prometheusRelacaoUrl, entidade),
      textHeader: botao.textContent.trim(),
    });
    const quadro = () => janela.getBodyContent();

    janela.popupButtons = [
      {
        label: Joomla.Text._('LIB_PROMETHEUS_RELACAO_SALVAR'),
        className: 'btn btn-primary',
        onClick: () => salvar(quadro().contentWindow, entidade),
      },
      {
        label: Joomla.Text._('LIB_PROMETHEUS_RELACAO_CANCELAR'),
        className: 'btn btn-secondary',
        onClick: () => janela.close(),
      },
    ];

    const aoVoltar = (mensagem) => {
      if (mensagem.origin !== window.location.origin || mensagem.source !== quadro()?.contentWindow
        || mensagem.data?.tipo !== MENSAGEM) {
        return;
      }

      escolher(caixa, mensagem.data.id, mensagem.data.rotulo);
      janela.close();
    };

    window.addEventListener('message', aoVoltar);
    janela.addEventListener('joomla-dialog:close', () => {
      window.removeEventListener('message', aoVoltar);
      janela.destroy();
    });
    janela.show();
  };

  document.addEventListener('change', (evento) => {
    const caixa = evento.target.closest('[data-prometheus-relacao]');

    if (caixa && evento.target.matches('select')) {
      aoEscolher(caixa);
    }
  });

  new MutationObserver((mudancas) => {
    new Set(mudancas.map((mudanca) => mudanca.target.closest?.('[data-prometheus-relacao]')).filter(Boolean))
      .forEach(aoMudarALista);
  }).observe(document.body, { childList: true, subtree: true });

  document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-prometheus-relacao-acao]');
    const caixa = botao?.closest('[data-prometheus-relacao]');

    if (!caixa || !Janela()) {
      return;
    }

    evento.preventDefault();

    if (botao.dataset.prometheusRelacaoAcao === 'novo') {
      novo(caixa, botao);
    } else {
      consultar(caixa, botao);
    }
  });
})(document, Joomla);
