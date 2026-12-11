/**
 * Área única de mensagens (ADR 0016): o núcleo agrupa as mensagens do mesmo tipo num alerta com um × só; aqui cada
 * mensagem de um alerta com mais de uma ganha o seu ×. A última que fecha fecha o alerta.
 */
(() => {
  'use strict';

  const fecharUma = (alerta, mensagem) => {
    mensagem.remove();

    if (!alerta.querySelector('.alert-message')) {
      alerta.close();
    }
  };

  const tratar = (alerta) => {
    const mensagens = alerta.querySelectorAll('.alert-message');

    if (mensagens.length < 2) {
      return;
    }

    mensagens.forEach((mensagem) => {
      const botao = document.createElement('button');
      botao.type = 'button';
      botao.className = 'btn-close';
      botao.setAttribute('data-prometheus-fechar-mensagem', '');
      botao.setAttribute('aria-label', Joomla.Text._('JCLOSE'));
      botao.addEventListener('click', () => fecharUma(alerta, mensagem));
      mensagem.prepend(botao);
    });
  };

  const iniciar = () => {
    const area = document.getElementById('system-message-container');

    if (!area) {
      return;
    }

    area.querySelectorAll('joomla-alert').forEach(tratar);
    new MutationObserver((mudancas) => mudancas.forEach((mudanca) => mudanca.addedNodes.forEach((no) => {
      if (no.nodeName === 'JOOMLA-ALERT') {
        tratar(no);
      }
    }))).observe(area, { childList: true });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
