/**
 * Link que abre fora da tela (ADR 0016): o que abre numa nova aba (target="_blank") e o que abre numa janela
 * (data-prometheus-abre-janela) dizem isso no title e no aria-label; o ícone vem do CSS do template.
 */
(() => {
  'use strict';

  const marcar = (link, chave) => {
    if (link.hasAttribute('data-prometheus-avisado')) {
      return;
    }

    const aviso = Joomla.Text._(chave);
    const nome = (link.getAttribute('aria-label') || link.textContent).replace(/\s+/g, ' ').trim();
    link.setAttribute('aria-label', nome ? `${nome} (${aviso})` : aviso);
    link.title = link.title ? `${link.title} (${aviso})` : aviso;
    link.setAttribute('data-prometheus-avisado', '');
  };

  const iniciar = () => {
    document.querySelectorAll('a[target="_blank"], a[data-prometheus-abre-janela]').forEach((link) => {
      marcar(link, link.hasAttribute('data-prometheus-abre-janela')
        ? 'TPL_PROMETHEUS_ADMIN_ABRE_JANELA' : 'TPL_PROMETHEUS_ADMIN_ABRE_NOVA_ABA');
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
