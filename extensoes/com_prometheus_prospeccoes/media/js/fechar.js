/**
 * Página de "feito" da janela da ficha: avisa a ficha (a janela do Joomla fecha com qualquer mensagem da página dela
 * e recarrega a ficha); aberta fora da janela, segue para a ficha.
 */
(() => {
  if (window.parent !== window) {
    window.parent.postMessage('prometheus-prospeccao-feito', window.location.origin);
    return;
  }

  const voltar = document.querySelector('[data-prometheus-voltar]');

  if (voltar) {
    window.location.href = voltar.href;
  }
})();
