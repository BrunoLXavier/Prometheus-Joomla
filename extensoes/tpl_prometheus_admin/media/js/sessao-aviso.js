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

  /** opcoes: as da página (prometheus.sessao), com o limite do dia em horas e o fuso. */
  const frase = (prazo, restante, opcoes) => {
    if (!prazo.peloDia) {
      return texto('TPL_PROMETHEUS_ADMIN_SESSAO_SEM_USO').replace('%s', minutos(restante));
    }

    const limite = opcoes.horas === 1 ? texto('TPL_PROMETHEUS_ADMIN_SESSAO_DIA_1')
      : texto('TPL_PROMETHEUS_ADMIN_SESSAO_DIA').replace('%d', opcoes.horas);

    return limite.replace('%s', horaDoFim(prazo.instante, opcoes.fuso));
  };

  return { lugar, montar, frase, erro };
})();
