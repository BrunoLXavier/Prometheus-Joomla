/**
 * O aviso do fim da sessão na tela, para o sessao.js, que conta os prazos e fala com o servidor: onde ele fica (a área
 * de mensagens da página ou, com uma janela aberta, a da janela), o alerta com "Continuar conectado" e a frase.
 */
window.PrometheusSessaoAviso = (() => {
  'use strict';

  const texto = (codigo) => Joomla.Text._(codigo);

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

  /**
   * O alerta do núcleo (joomla-alert, com × e papel de alerta), criado pelo documento do lugar: o da página embutida
   * tem o próprio registro do elemento. eventos: continuar(botão), focar(), desfocar() e fechado(alerta).
   */
  const montar = (local, peloDia, eventos) => {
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
      botao.addEventListener('click', () => eventos.continuar(botao));
      botao.addEventListener('focus', eventos.focar);
      botao.addEventListener('blur', eventos.desfocar);
      mensagem.append(' ', botao);
    }

    envoltorio.append(mensagem);
    alerta.append(envoltorio);
    alerta.addEventListener('joomla.alert.closed', () => eventos.fechado(alerta));
    local.prepend(alerta);

    return { elemento: alerta, frase, local, peloDia };
  };

  /** A falha que o servidor relatou (token recusado, erro interno), num alerta próprio; o já aberto só troca o texto. */
  const erro = (local, mensagem, atual) => {
    if (atual && atual.isConnected) {
      atual.querySelector('.alert-message').textContent = mensagem;

      return atual;
    }

    if (!local) {
      return null;
    }

    const alerta = local.ownerDocument.createElement('joomla-alert');
    alerta.setAttribute('type', 'danger');
    alerta.setAttribute('close-text', texto('JCLOSE'));
    alerta.setAttribute('dismiss', 'true');
    const envoltorio = local.ownerDocument.createElement('div');
    envoltorio.className = 'alert-wrapper';
    const corpo = local.ownerDocument.createElement('div');
    corpo.className = 'alert-message';
    corpo.textContent = mensagem;
    envoltorio.append(corpo);
    alerta.append(envoltorio);
    local.prepend(alerta);

    return alerta;
  };

  const minutos = (restante) => {
    const quantos = Math.max(1, Math.ceil(restante / 60000));

    return quantos === 1 ? texto('TPL_PROMETHEUS_ADMIN_SESSAO_1_MINUTO')
      : texto('TPL_PROMETHEUS_ADMIN_SESSAO_N_MINUTOS').replace('%d', quantos);
  };

  /** No fuso de quem entrou; fuso que o navegador não conhece sai no fuso do navegador. */
  const horaDoFim = (instante, fuso) => {
    const formato = { hour: '2-digit', minute: '2-digit' };
    const idioma = document.documentElement.lang || undefined;

    try {
      return new Intl.DateTimeFormat(idioma, { ...formato, timeZone: fuso }).format(new Date(instante));
    } catch (erro) {
      return new Intl.DateTimeFormat(idioma, formato).format(new Date(instante));
    }
  };

  /** O dia do instante no fuso de quem entrou (AAAA-MM-DD), para dizer "hoje" ou "amanhã". */
  const diaNoFuso = (instante, fuso) => {
    try {
      return new Intl.DateTimeFormat('en-CA', { timeZone: fuso }).format(new Date(instante));
    } catch (erro) {
      return new Intl.DateTimeFormat('en-CA').format(new Date(instante));
    }
  };

  /** O limite do dia no aviso, na pílula e no menu: "hoje" ou, se ele cai depois da meia-noite, "amanhã". */
  const limiteDoDia = (chave, instante, agora, fuso) => {
    const amanha = diaNoFuso(instante, fuso) !== diaNoFuso(agora, fuso);

    return texto(amanha ? `${chave}_AMANHA` : chave).replace('%s', horaDoFim(instante, fuso));
  };

  /** opcoes: as da página (prometheus.sessao), com o limite do dia em horas e o fuso. */
  const frase = (prazo, restante, opcoes) => {
    if (!prazo.peloDia) {
      return texto('TPL_PROMETHEUS_ADMIN_SESSAO_SEM_USO').replace('%s', minutos(restante));
    }

    const chave = opcoes.horas === 1 ? 'TPL_PROMETHEUS_ADMIN_SESSAO_DIA_1' : 'TPL_PROMETHEUS_ADMIN_SESSAO_DIA';

    // O agora do servidor (o sessao.js corrige o relógio da máquina): o instante do fim menos o que resta.
    return limiteDoDia(chave, prazo.instante, prazo.instante - restante, opcoes.fuso).replace('%d', opcoes.horas);
  };

  const trocar = (elemento, atributo, valor) => {
    if (elemento.getAttribute(atributo) !== valor) {
      elemento.setAttribute(atributo, valor);
    }
  };

  const escrever = (elemento, texto) => {
    if (elemento.textContent !== texto) {
      elemento.textContent = texto;
    }

    elemento.classList.remove('d-none');
  };

  /**
   * A pílula do cabeçalho (o prazo mais perto) e os dois prazos do menu do usuário (override do mod_user); só mexe no
   * que muda. dados: prazo ({ instante, peloDia }), restante, agora e o estado e as opções do sessao.js.
   */
  const mostrarPrazos = ({ prazo, restante, estado, opcoes, agora }) => {
    const pilula = document.querySelector('[data-prometheus-sessao-pilula]');
    const linhaDoUso = document.querySelector('[data-prometheus-sessao-uso]');
    const linhaDoDia = document.querySelector('[data-prometheus-sessao-dia]');

    if (pilula) {
      const frase = prazo.peloDia
        ? limiteDoDia('TPL_PROMETHEUS_ADMIN_SESSAO_PILULA_DIA', prazo.instante, agora, opcoes.fuso)
        : texto('TPL_PROMETHEUS_ADMIN_SESSAO_PILULA_USO').replace('%s', minutos(restante));

      escrever(
        pilula.querySelector('[data-prometheus-sessao-numero]'),
        texto('TPL_PROMETHEUS_ADMIN_SESSAO_PILULA').replace('%d', Math.max(1, Math.ceil(restante / 60000)))
      );
      trocar(pilula, 'title', frase);
      trocar(pilula, 'aria-label', frase);
      pilula.classList.remove('d-none');
      trocar(pilula, 'data-prometheus-aviso', opcoes.aviso && restante <= opcoes.aviso ? 'sim' : 'nao');
    }

    if (linhaDoUso) {
      escrever(
        linhaDoUso,
        texto('TPL_PROMETHEUS_ADMIN_SESSAO_MENU_USO').replace('%s', minutos(estado.ultimoUso + estado.inatividade - agora))
      );
    }

    if (linhaDoUso || linhaDoDia) {
      document.querySelector('[data-prometheus-sessao-divisor]')?.classList.remove('d-none');
    }

    if (linhaDoDia && estado.fimDoDia !== null) {
      escrever(
        linhaDoDia,
        limiteDoDia('TPL_PROMETHEUS_ADMIN_SESSAO_MENU_DIA', estado.fimDoDia, agora, opcoes.fuso)
      );
    }
  };

  return { lugar, montar, frase, erro, mostrarPrazos };
})();
