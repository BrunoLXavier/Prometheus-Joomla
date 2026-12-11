/**
 * Aviso do fim da sessão: conta no navegador os prazos que o servidor manda em cada página (plg_user_prometheussenha,
 * opção prometheus.sessao) e, minutos antes do fim, põe o aviso na área de mensagens: pela inatividade, com
 * "Continuar conectado", que renova só a inatividade pela conferência do servidor; pelo limite do dia, sem o botão.
 * Com uma janela aberta, o aviso vai para o alto dela, e só para lá. As abas da mesma pessoa dividem o último uso pelo
 * localStorage (só ele e o limite do dia); antes de avisar ou de encerrar, a aba pergunta os prazos ao servidor, que
 * decide. Ao vencer, a página vai para a entrada, onde o servidor encerra a sessão com a mensagem do motivo.
 */
(() => {
  'use strict';

  const opcoes = Joomla.getOptions('prometheus.sessao');

  if (!opcoes || !opcoes.usuario) {
    return;
  }

  const chave = `prometheus.sessao.${opcoes.usuario}`;

  // A página dentro de uma janela só repassa os prazos que recebeu: quem conta e avisa é a página de fora.
  const daPaginaDeFora = () => {
    try {
      return window.parent !== window && Boolean(window.parent.PrometheusSessao);
    } catch (erro) {
      return false;
    }
  };

  const publicar = (prazos) => {
    try {
      localStorage.setItem(chave, JSON.stringify({ ultimoUso: prazos.ultimoUso, fimDoDia: prazos.fimDoDia }));
    } catch (erro) {
      // Sem localStorage, cada aba segue o servidor quando pergunta.
    }
  };

  if (daPaginaDeFora()) {
    publicar(opcoes);
    window.parent.PrometheusSessao.receber(opcoes);

    return;
  }

  const texto = (codigo) => Joomla.Text._(codigo);
  const desvio = opcoes.agora - Date.now();
  const agora = () => Date.now() + desvio;
  const estado = { ultimoUso: opcoes.ultimoUso, fimDoDia: opcoes.fimDoDia, inatividade: opcoes.inatividade };
  let aviso = null;
  let focoNoBotao = false;
  let focoSaiuEm = 0;
  let dispensadoPara = null;
  let conferidoPara = null;
  let conferindo = false;
  let ultimaConferencia = 0;

  const receber = (prazos) => {
    estado.ultimoUso = Math.max(estado.ultimoUso, prazos.ultimoUso);
    estado.fimDoDia = prazos.fimDoDia;
  };

  const fim = () => {
    const fimDaInatividade = estado.ultimoUso + estado.inatividade;
    const peloDia = estado.fimDoDia !== null && estado.fimDoDia <= fimDaInatividade;

    return { instante: peloDia ? estado.fimDoDia : fimDaInatividade, peloDia };
  };

  const irParaEntrada = () => {
    window.location.href = opcoes.entrada;
  };

  // Resposta sem os prazos (a sessão já encerrada recebe a recusa do com_ajax) leva à entrada; sem rede, tenta de novo.
  const pedir = (tarefa, corpo) => fetch(`${opcoes.pedido}&tarefa=${tarefa}`, {
    method: corpo ? 'POST' : 'GET',
    body: corpo,
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
  }).then((resposta) => resposta.json().catch(() => null)).then((json) => {
    const prazos = json && json.success && Array.isArray(json.data) ? json.data[0] : null;

    if (!prazos || prazos.encerrada) {
      irParaEntrada();

      return null;
    }

    // O servidor decide: o último uso dele vale mesmo se for anterior ao que esta aba tinha.
    estado.ultimoUso = prazos.ultimoUso;
    estado.fimDoDia = prazos.fimDoDia;
    publicar(prazos);

    return prazos;
  });

  const conferir = () => {
    if (conferindo) {
      return;
    }

    conferindo = true;
    ultimaConferencia = Date.now();
    pedir('prazos').catch(() => {}).finally(() => {
      conferindo = false;
    });
  };

  /** A janela aberta de cima, se houver: a página embutida dela (com a área de mensagens) ou o corpo. */
  const lugar = () => {
    const janelas = [...document.querySelectorAll('joomla-dialog')]
      .filter((janela) => janela.dialog && janela.dialog.open && !janela.hasAttribute('data-prometheus-minimizada'));
    const janela = janelas[janelas.length - 1];

    if (!janela) {
      return document.getElementById('system-message-container');
    }

    const quadro = janela.dialog.querySelector('iframe');

    try {
      const area = quadro && quadro.contentDocument && quadro.contentDocument.getElementById('system-message-container');

      if (area) {
        return area;
      }
    } catch (erro) {
      // Página de outra origem: o aviso vai para o corpo da janela.
    }

    return janela.dialog.querySelector('.joomla-dialog-body') || janela.dialog;
  };

  const tirarAviso = () => {
    if (aviso) {
      aviso.elemento.remove();
      aviso = null;
      focoNoBotao = false;
    }
  };

  const continuar = (botao) => {
    const corpo = new FormData();
    corpo.append(opcoes.token, '1');
    botao.disabled = true;
    pedir('continuarConectado', corpo).then((prazos) => {
      if (prazos) {
        tirarAviso();
      }
    }).catch(() => {
      botao.disabled = false;
    });
  };

  const montar = (local, peloDia) => {
    const documento = local.ownerDocument;
    const alerta = documento.createElement('joomla-alert');
    alerta.setAttribute('type', 'warning');
    alerta.setAttribute('close-text', texto('JCLOSE'));
    alerta.setAttribute('dismiss', 'true');
    alerta.setAttribute('data-prometheus-sessao', peloDia ? 'dia' : 'inatividade');
    const envoltorio = documento.createElement('div');
    envoltorio.className = 'alert-wrapper';
    const mensagem = documento.createElement('div');
    mensagem.className = 'alert-message';
    const frase = documento.createElement('span');
    mensagem.append(frase);

    if (!peloDia) {
      const botao = documento.createElement('button');
      botao.type = 'button';
      botao.className = 'btn btn-primary';
      botao.textContent = texto('TPL_PROMETHEUS_ADMIN_SESSAO_CONTINUAR');
      botao.addEventListener('click', () => continuar(botao));
      botao.addEventListener('focus', () => { focoNoBotao = true; });
      botao.addEventListener('blur', () => {
        focoNoBotao = false;
        focoSaiuEm = Date.now();
      });
      mensagem.append(' ', botao);
    }

    envoltorio.append(mensagem);
    alerta.append(envoltorio);
    alerta.addEventListener('joomla.alert.closed', () => {
      if (aviso && aviso.elemento === alerta) {
        dispensadoPara = aviso.para;
        aviso = null;
      }
    });
    local.prepend(alerta);

    return { elemento: alerta, frase, local, peloDia };
  };

  const minutos = (restante) => {
    const quantos = Math.max(1, Math.ceil(restante / 60000));

    return quantos === 1 ? texto('TPL_PROMETHEUS_ADMIN_SESSAO_1_MINUTO')
      : texto('TPL_PROMETHEUS_ADMIN_SESSAO_N_MINUTOS').replace('%d', quantos);
  };

  const horaDoFim = (instante) => {
    const formato = { hour: '2-digit', minute: '2-digit' };

    try {
      return new Intl.DateTimeFormat(document.documentElement.lang || undefined, { ...formato, timeZone: opcoes.fuso })
        .format(new Date(instante));
    } catch (erro) {
      return new Intl.DateTimeFormat(document.documentElement.lang || undefined, formato).format(new Date(instante));
    }
  };

  const frase = (prazo, restante) => {
    if (!prazo.peloDia) {
      return texto('TPL_PROMETHEUS_ADMIN_SESSAO_SEM_USO').replace('%s', minutos(restante));
    }

    const limite = opcoes.horas === 1 ? texto('TPL_PROMETHEUS_ADMIN_SESSAO_DIA_1')
      : texto('TPL_PROMETHEUS_ADMIN_SESSAO_DIA').replace('%d', opcoes.horas);

    return limite.replace('%s', horaDoFim(prazo.instante));
  };

  /** Mostra ou atualiza o aviso; ao trocar de lugar, o foco no botão vai junto e o aviso é anunciado de novo. */
  const avisar = (prazo, restante) => {
    const para = `${prazo.peloDia}:${prazo.instante}`;

    if (dispensadoPara === para) {
      return;
    }

    const local = lugar();

    if (!local) {
      return;
    }

    let levarFoco = false;

    if (aviso && (aviso.local !== local || !aviso.local.isConnected || aviso.peloDia !== prazo.peloDia)) {
      // A janela que fecha devolve o foco ao link que a abriu antes de o aviso mudar de lugar: o foco que saiu do
      // botão há pouco também conta como estando nele.
      levarFoco = focoNoBotao || Date.now() - focoSaiuEm < 1500;
      tirarAviso();
    }

    if (!aviso) {
      aviso = montar(local, prazo.peloDia);
    }

    aviso.para = para;
    const novaFrase = frase(prazo, restante);

    if (aviso.frase.textContent !== novaFrase) {
      aviso.frase.textContent = novaFrase;
    }

    const botao = aviso.elemento.querySelector('button.btn-primary');

    if (levarFoco && botao) {
      botao.focus();
    }
  };

  const contar = () => {
    const prazo = fim();
    const restante = prazo.instante - agora();

    if (restante <= 0) {
      if (Date.now() - ultimaConferencia > 10000) {
        conferir();
      }

      return;
    }

    if (!opcoes.aviso || restante > opcoes.aviso) {
      tirarAviso();

      return;
    }

    if (conferindo) {
      return;
    }

    // Antes do primeiro aviso de cada prazo, o servidor confirma: outra aba pode ter renovado a sessão.
    if (conferidoPara !== prazo.instante) {
      conferidoPara = prazo.instante;
      conferir();

      return;
    }

    avisar(prazo, restante);
  };

  window.PrometheusSessao = { receber: (prazos) => receber(prazos) };
  publicar(opcoes);
  window.addEventListener('storage', (evento) => {
    if (evento.key === chave && evento.newValue) {
      try {
        receber(JSON.parse(evento.newValue));
      } catch (erro) {
        // Valor estranho na chave: a conferência com o servidor corrige.
      }
    }
  });
  window.setInterval(contar, 1000);
})();
