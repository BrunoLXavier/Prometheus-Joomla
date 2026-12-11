/**
 * Ícone ⓘ (layout prometheus.campo.rotulo da lib_prometheus; ADR 0016): mostra o resumo ao passar o mouse, no foco e
 * no toque; não some enquanto o mouse está sobre o resumo; fecha no Esc. O resumo fica em posição fixa, calculada a
 * cada abertura, para não ser cortado pela tabela que rola por dentro.
 */
(() => {
  'use strict';

  const ESPERA_AO_SAIR = 150;
  let aberta = null;
  let saida = 0;

  const resumoDe = (dica) => dica.querySelector('[data-prometheus-dica-resumo]');

  const fechar = () => {
    if (aberta) {
      aberta.removeAttribute('data-aberta');
      aberta = null;
    }
  };

  const abrir = (dica) => {
    window.clearTimeout(saida);

    if (aberta === dica) {
      return;
    }

    fechar();
    const botao = dica.querySelector('[data-prometheus-dica-botao]').getBoundingClientRect();
    const resumo = resumoDe(dica);
    dica.setAttribute('data-aberta', '');
    const largura = resumo.offsetWidth;
    const esquerda = Math.min(Math.max(8, botao.left - 8), window.innerWidth - largura - 8);
    resumo.style.left = `${Math.max(8, esquerda)}px`;
    resumo.style.top = `${botao.bottom + 4}px`;

    if (botao.bottom + 4 + resumo.offsetHeight > window.innerHeight) {
      resumo.style.top = `${Math.max(8, botao.top - 4 - resumo.offsetHeight)}px`;
    }

    aberta = dica;
  };

  const dicaDo = (evento) => (evento.target instanceof Element ? evento.target.closest('[data-prometheus-dica]') : null);

  document.addEventListener('pointerover', (evento) => {
    const dica = dicaDo(evento);

    if (dica && evento.pointerType === 'mouse') {
      abrir(dica);
    }
  });

  document.addEventListener('pointerout', (evento) => {
    const dica = dicaDo(evento);

    if (dica && dica === aberta && !dica.contains(evento.relatedTarget) && evento.pointerType === 'mouse'
      && !dica.contains(document.activeElement)) {
      saida = window.setTimeout(fechar, ESPERA_AO_SAIR);
    }
  });

  document.addEventListener('focusin', (evento) => {
    const dica = dicaDo(evento);

    if (dica) {
      abrir(dica);
    }
  });

  document.addEventListener('focusout', (evento) => {
    const dica = dicaDo(evento);

    if (dica && !dica.contains(evento.relatedTarget)) {
      fechar();
    }
  });

  document.addEventListener('click', (evento) => {
    const dica = dicaDo(evento);

    // No toque o Safari não põe o foco no botão: o toque abre, e o toque fora fecha.
    if (dica) {
      abrir(dica);
    } else {
      fechar();
    }
  });

  document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape' && aberta) {
      fechar();
    }
  });

  window.addEventListener('scroll', fechar, { passive: true, capture: true });
})();
