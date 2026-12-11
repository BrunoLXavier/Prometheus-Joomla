/**
 * Filtros das listas (ADR 0016), sobre as ferramentas de busca nativas: no celular o botão dos filtros diz quantos
 * estão ativos ("Filtros (N ativos)") e cada filtro ativo vira uma etiqueta com ×, que o tira e recarrega a lista. No
 * computador os filtros ficam abertos (CSS do template) e as etiquetas não aparecem.
 */
(() => {
  'use strict';

  const texto = (chave) => Joomla.Text._(chave);

  const valorVisivel = (campo) => {
    if (campo.tagName === 'SELECT') {
      return [...campo.selectedOptions].filter((opcao) => opcao.value !== '').map((opcao) => opcao.text.trim()).join(', ');
    }

    return campo.value.trim();
  };

  const rotuloDo = (campo) => {
    const rotulo = campo.id ? document.querySelector(`label[for="${CSS.escape(campo.id)}"]`) : null;

    return rotulo ? rotulo.textContent.replace(/\s+/g, ' ').trim() : '';
  };

  const tirar = (campo) => {
    if (campo.tagName === 'SELECT') {
      [...campo.options].forEach((opcao) => { opcao.selected = opcao.value === ''; });
    } else {
      campo.value = '';
    }

    campo.form.submit();
  };

  const etiqueta = (campo) => {
    const nome = rotuloDo(campo);
    const valor = valorVisivel(campo);
    const item = document.createElement('span');
    item.setAttribute('data-prometheus-filtro-ativo', '');
    item.textContent = nome ? `${nome}: ${valor}` : valor;
    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'btn-close';
    botao.setAttribute('aria-label', texto('TPL_PROMETHEUS_ADMIN_FILTRO_TIRAR').replace('%s', item.textContent));
    botao.addEventListener('click', () => tirar(campo));
    item.append(botao);

    return item;
  };

  const preparar = (ferramentas) => {
    const filtros = ferramentas.querySelector('.js-stools-container-filters');
    const botaoDosFiltros = ferramentas.querySelector('.js-stools-btn-filter');

    if (!filtros || !botaoDosFiltros) {
      return;
    }

    const ativos = [...filtros.querySelectorAll('select, input:not([type=hidden])')]
      .filter((campo) => campo.name && valorVisivel(campo) !== '');
    const nome = ativos.length
      ? texto('TPL_PROMETHEUS_ADMIN_FILTROS_ATIVOS').replace('%s', String(ativos.length))
      : texto('TPL_PROMETHEUS_ADMIN_FILTROS');
    const textoDoBotao = [...botaoDosFiltros.childNodes].find((no) => no.nodeType === Node.TEXT_NODE && no.textContent.trim());

    if (textoDoBotao) {
      textoDoBotao.textContent = `${nome} `;
    }

    if (ativos.length) {
      const grupo = document.createElement('div');
      grupo.setAttribute('data-prometheus-filtros-ativos', '');
      grupo.append(...ativos.map(etiqueta));
      ferramentas.querySelector('.js-stools-container-bar').after(grupo);
    }
  };

  const iniciar = () => document.querySelectorAll('.js-stools').forEach(preparar);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
