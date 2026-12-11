/**
 * Blocos que expandem e retraem (ADR 0016): todo título de bloco do conteúdo (h2, h3 e a legenda do fieldset) ganha o
 * botão com o triângulo e aria-expanded; o bloco é o que vem depois do título, até o próximo título. A escolha fica no
 * navegador, por tela.
 */
(() => {
  'use strict';

  const TITULOS = '#content h2, #content h3, #content fieldset > legend';
  const FORA = 'table, .alert, joomla-alert, .modal, joomla-dialog, [role="tooltip"], .login, [data-prometheus-barra]';
  const parametros = new URLSearchParams(window.location.search);
  const tela = ['option', 'view', 'layout'].map((nome) => parametros.get(nome) || '').join(':');
  const CHAVE = `prometheus-blocos:${tela}`;
  const donoDe = new WeakMap();

  const lerRetraidos = () => {
    try {
      return new Set(JSON.parse(window.localStorage.getItem(CHAVE) || '[]'));
    } catch (e) {
      return new Set();
    }
  };

  const retraidos = lerRetraidos();

  const gravar = () => {
    try {
      window.localStorage.setItem(CHAVE, JSON.stringify([...retraidos]));
    } catch (e) {
      // Sem armazenamento no navegador, a escolha vale só até recarregar a tela.
    }
  };

  const conteudoDo = (titulo) => {
    const partes = [];
    let irmao = titulo.nextElementSibling;

    while (irmao && !irmao.matches('h2, h3, legend')) {
      partes.push(irmao);
      irmao = irmao.nextElementSibling;
    }

    return partes;
  };

  const nomeDo = (titulo) => {
    const copia = titulo.cloneNode(true);
    copia.querySelectorAll('[data-prometheus-bloco], [data-prometheus-dica]').forEach((e) => e.remove());

    return copia.textContent.replace(/\s+/g, ' ').trim();
  };

  const aplicar = (titulo, botao, partes, retraido) => {
    const nome = nomeDo(titulo);
    botao.setAttribute('aria-expanded', String(!retraido));
    botao.setAttribute('aria-label', Joomla.Text._(retraido ? 'TPL_PROMETHEUS_ADMIN_BLOCO_EXPANDIR'
      : 'TPL_PROMETHEUS_ADMIN_BLOCO_RETRAIR').replace('%s', nome));
    partes.forEach((parte) => parte.toggleAttribute('data-prometheus-bloco-oculto', retraido));
  };

  const preparar = (titulo) => {
    const partes = conteudoDo(titulo);
    const nome = nomeDo(titulo);

    if (!partes.length || !nome || titulo.closest(FORA) || titulo.querySelector('[data-prometheus-bloco]')) {
      return;
    }

    const botao = document.createElement('button');
    botao.type = 'button';
    botao.setAttribute('data-prometheus-bloco', '');
    titulo.prepend(botao);
    partes.forEach((parte) => donoDe.set(parte, () => {
      retraidos.delete(nome);
      gravar();
      aplicar(titulo, botao, partes, false);
    }));
    botao.addEventListener('click', () => {
      const retraido = botao.getAttribute('aria-expanded') === 'true';

      if (retraido) {
        retraidos.add(nome);
      } else {
        retraidos.delete(nome);
      }

      gravar();
      aplicar(titulo, botao, partes, retraido);
    });
    aplicar(titulo, botao, partes, retraidos.has(nome));
  };

  // O "→ Ir" para um campo de bloco retraído abre o bloco antes de pôr o foco.
  document.addEventListener('prometheus:revelar', (evento) => {
    let elemento = evento.target;

    while (elemento && elemento !== document.body) {
      if (donoDe.has(elemento) && elemento.hasAttribute('data-prometheus-bloco-oculto')) {
        donoDe.get(elemento)();
      }

      elemento = elemento.parentElement;
    }
  });

  const iniciar = () => document.querySelectorAll(TITULOS).forEach(preparar);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
