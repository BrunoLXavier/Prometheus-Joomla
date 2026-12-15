/**
 * Aviso do fim da sessão: conta no navegador os prazos que o servidor manda em cada página (plg_user_prometheussenha,
 * opção prometheus.sessao) e, minutos antes do fim, põe o aviso na área de mensagens: pela inatividade, com
 * "Continuar conectado", que renova só a inatividade pela conferência do servidor; pelo limite do dia, sem o botão.
 * Com uma janela aberta, o aviso vai para o alto dela, e só para lá. As abas da mesma pessoa dividem o último uso pelo
 * localStorage (só ele e o limite do dia); antes de avisar ou de encerrar, a aba pergunta os prazos ao servidor, que
 * decide. Ao vencer, a página vai para a entrada, onde o servidor encerra a sessão com a mensagem do motivo. O aviso
 * na tela (lugar, alerta e frase) fica no sessao-aviso.js. Digitar, escolher ou marcar num formulário conta como uso:
 * avisa o servidor (tarefa `uso`) no máximo uma vez por minuto, também a partir da página de uma janela; e a pílula do
 * cabeçalho (override do mod_user) mostra o tempo até o prazo mais perto, com os dois prazos no menu do usuário.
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

  // Intervalo técnico entre dois avisos de uso, não regra de negócio.
  const INTERVALO_DO_USO = 60000;

  /** Chama `avisar` quando alguém digita, escolhe ou marca um campo de um formulário da página. */
  const ouvirUso = (avisar) => {
    const oUso = (evento) => {
      if (evento.target && evento.target.closest && evento.target.closest('form')) {
        avisar();
      }
    };

    document.addEventListener('input', oUso, true);
    document.addEventListener('change', oUso, true);
  };

  if (daPaginaDeFora()) {
    publicar(opcoes);
    window.parent.PrometheusSessao.receber(opcoes);
    ouvirUso(() => window.parent.PrometheusSessao.usar());

    return;
  }

  const Aviso = window.PrometheusSessaoAviso;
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
  let alertaDeErro = null;
  let ultimoAvisoDeUso = 0;
  let usando = false;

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

  // O com_ajax (format=json) responde success false a quem não é mais usuário, mas também a uma falha fora do plugin:
  // só a segunda recusa seguida, numa nova consulta, leva à entrada. A falha que o plugin relata (`erro`: token
  // recusado, erro interno) aparece na tela; erro passageiro (5xx, resposta estranha, sem rede) mantém a contagem e a
  // aba pergunta de novo. Devolve os prazos, ou null; os da consulta de confirmação levam `confirmacao`, porque a
  // tarefa original falhou. Com `silencioso` (o aviso automático de uso), a falha do plugin não vira alerta na tela.
  const pedir = (tarefa, corpo, confirmando = false, silencioso = false) => fetch(`${opcoes.pedido}&tarefa=${tarefa}`, {
    method: corpo ? 'POST' : 'GET', body: corpo, credentials: 'same-origin', headers: { Accept: 'application/json' },
  }).then((resposta) => {
    if (resposta.status === 401 || resposta.status === 403) {
      irParaEntrada();

      return null;
    }

    return resposta.ok ? resposta.json() : null;
  }).then((json) => {
    if (json && json.success === false) {
      if (confirmando) {
        irParaEntrada();

        return null;
      }

      return pedir('prazos', undefined, true, silencioso).then((prazos) => (prazos && { ...prazos, confirmacao: true }));
    }

    const prazos = json && json.success && Array.isArray(json.data) ? json.data[0] : null;

    if (prazos && prazos.erro) {
      if (!silencioso) {
        alertaDeErro = Aviso.erro(Aviso.lugar(), prazos.erro, alertaDeErro);
      }

      return null;
    }

    if (prazos && prazos.encerrada) {
      irParaEntrada();

      return null;
    }

    if (prazos) {
      // O servidor decide: o último uso dele vale mesmo se for anterior ao que esta aba tinha.
      estado.ultimoUso = prazos.ultimoUso;
      estado.fimDoDia = prazos.fimDoDia;
      publicar(prazos);

      if (alertaDeErro) {
        alertaDeErro.remove();
        alertaDeErro = null;
      }
    }

    return prazos;
  }).catch(() => null);

  const conferir = () => {
    if (conferindo) {
      return;
    }

    conferindo = true;
    ultimaConferencia = Date.now();
    pedir('prazos').finally(() => {
      conferindo = false;
    });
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
      // Os prazos da consulta de confirmação não provam a renovação: o aviso fica e a falha aparece.
      if (prazos && !prazos.confirmacao) {
        tirarAviso();

        return;
      }

      botao.disabled = false;

      if (prazos) {
        alertaDeErro = Aviso.erro(Aviso.lugar(), Joomla.Text._('TPL_PROMETHEUS_ADMIN_SESSAO_NAO_RENOVOU'), alertaDeErro);
      }
    });
  };

  /** Mostra ou atualiza o aviso; ao trocar de lugar, o foco no botão vai junto e o aviso é anunciado de novo. */
  const avisar = (prazo, restante) => {
    const para = `${prazo.peloDia}:${prazo.instante}`;

    if (dispensadoPara === para) {
      return;
    }

    const local = Aviso.lugar();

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
      aviso = Aviso.montar(local, prazo.peloDia, {
        continuar,
        focar: () => { focoNoBotao = true; },
        desfocar: () => {
          focoNoBotao = false;
          focoSaiuEm = Date.now();
        },
        fechado: (alerta) => {
          if (aviso && aviso.elemento === alerta) {
            dispensadoPara = aviso.para;
            aviso = null;
          }
        },
      });
    }

    aviso.para = para;
    const novaFrase = Aviso.frase(prazo, restante, opcoes);

    if (aviso.frase.textContent !== novaFrase) {
      aviso.frase.textContent = novaFrase;
    }

    const botao = aviso.elemento.querySelector('button.btn-primary');

    if (levarFoco && botao) {
      botao.focus();
    }
  };

  /** Digitar conta como uso: o servidor decide; a sessão vencida o recusa, e a página vai à entrada (pedir()). */
  const usar = () => {
    if (usando || Date.now() - ultimoAvisoDeUso < INTERVALO_DO_USO) {
      return;
    }

    usando = true;
    const corpo = new FormData();
    corpo.append(opcoes.token, '1');
    // O minuto só conta depois de uma resposta boa: a falha deixa tentar de novo no próximo evento de digitação.
    pedir('uso', corpo, false, true).then((prazos) => {
      usando = false;

      // Falhou: nova tentativa só dali a 5 s, para o erro permanente não gerar um pedido por tecla.
      ultimoAvisoDeUso = Date.now() - (prazos && !prazos.confirmacao ? 0 : INTERVALO_DO_USO - 5000);
    });
  };

  const contar = () => {
    const prazo = fim();
    const restante = prazo.instante - agora();

    Aviso.mostrarPrazos({ prazo, restante: Math.max(restante, 0), estado, opcoes, agora: agora() });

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

  window.PrometheusSessao = { receber, usar };
  ouvirUso(usar);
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
