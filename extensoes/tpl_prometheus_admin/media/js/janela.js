/**
 * Controles da janela (ADR 0016) sobre a janela nativa do Joomla (joomla-dialog), sem alterar o núcleo: minimizar (a
 * janela vira uma barra no canto, com restaurar e fechar), maximizar (só acima de 768 px) e fechar. Minimizada, a
 * janela deixa de ser modal para a tela de trás voltar a responder; o conteúdo, inclusive o da página embutida, fica.
 * A consulta de outro registro (link data-prometheus-abre-janela, ADR 0018) ganha também "Abrir como página", que leva
 * a página inteira ao endereço do link, só quando o link traz data-prometheus-pagina (o endereço que sai da ficha de
 * origem liberando o bloqueio dela).
 */
(() => {
  'use strict';

  const LARGURA_DO_COMPUTADOR = 768;
  const texto = (chave) => Joomla.Text._(chave);
  const ICONES = {
    minimizar: 'M3 11h8',
    restaurar: 'M2 4.5h7.5V12H2z M4.5 4.5V2H12v7.5H9.5',
    maximizar: 'M2 2h10v10H2z',
    normal: 'M2 4.5h7.5V12H2z M4.5 4.5V2H12v7.5H9.5',
    fechar: 'M3 3l8 8M11 3l-8 8',
    pagina: 'M8 2h4v4M12 2L6.5 7.5M10 8.5V12H2V4h3.5',
  };

  const botao = (acao) => {
    const elemento = document.createElement('button');
    elemento.type = 'button';
    elemento.setAttribute('data-prometheus-janela-acao', acao);
    elemento.innerHTML = `<svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="${ICONES[acao]}" `
      + 'fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';

    return elemento;
  };

  const rotular = (elemento, chave) => {
    elemento.setAttribute('aria-label', texto(chave));
    elemento.title = texto(chave);
  };

  /** Troca entre modal e não modal sem que o núcleo trate o fechamento como o fim da janela. */
  const reabrir = (janela, modal) => {
    const dialogo = janela.dialog;
    // O evento close do <dialog> chega depois, numa tarefa à parte: conta as trocas que ele ainda vai anunciar.
    janela.prometheusTrocas = (janela.prometheusTrocas || 0) + 1;
    dialogo.close();

    if (modal) {
      dialogo.showModal();
    } else {
      dialogo.show();
    }
  };

  const desenhar = (janela, controles) => {
    const minimizada = janela.hasAttribute('data-prometheus-minimizada');
    const maximizada = janela.hasAttribute('data-prometheus-maximizada');
    const [minimizar, maximizar, fechar] = controles;
    minimizar.innerHTML = botao(minimizada ? 'restaurar' : 'minimizar').innerHTML;
    rotular(minimizar, minimizada ? 'TPL_PROMETHEUS_ADMIN_JANELA_RESTAURAR' : 'TPL_PROMETHEUS_ADMIN_JANELA_MINIMIZAR');
    maximizar.innerHTML = botao(maximizada ? 'normal' : 'maximizar').innerHTML;
    rotular(maximizar, maximizada ? 'TPL_PROMETHEUS_ADMIN_JANELA_TAMANHO_NORMAL' : 'TPL_PROMETHEUS_ADMIN_JANELA_MAXIMIZAR');
    maximizar.hidden = minimizada || window.innerWidth <= LARGURA_DO_COMPUTADOR;
    rotular(fechar, 'TPL_PROMETHEUS_ADMIN_JANELA_FECHAR');
  };

  /** "Abrir como página" na janela aberta por um link de consulta: o núcleo guarda o link em JoomlaDialogTrigger. */
  const acrescentarPagina = (janela, grupo) => {
    const gatilho = janela.JoomlaDialogTrigger;

    if (!gatilho || !gatilho.hasAttribute('data-prometheus-pagina') || !gatilho.href) {
      return;
    }

    const pagina = botao('pagina');
    rotular(pagina, 'TPL_PROMETHEUS_ADMIN_JANELA_ABRIR_COMO_PAGINA');
    pagina.addEventListener('click', () => {
      window.location.href = gatilho.href;
    });
    grupo.prepend(pagina);
  };

  const preparar = (janela) => {
    const cabecalho = janela.dialog && janela.dialog.querySelector('.joomla-dialog-header');

    if (!cabecalho || cabecalho.querySelector('[data-prometheus-janela]')) {
      return;
    }

    // O fechamento durante a troca entre modal e não modal não chega aos ouvintes do núcleo.
    janela.dialog.addEventListener('close', (evento) => {
      if (janela.prometheusTrocas > 0) {
        janela.prometheusTrocas -= 1;
        evento.stopImmediatePropagation();
      }
    }, true);

    // A janela sem título também ganha os controles: o cabeçalho vazio volta a aparecer.
    cabecalho.classList.remove('empty');
    cabecalho.querySelectorAll('[data-button-close]').forEach((original) => original.remove());
    const grupo = document.createElement('span');
    grupo.setAttribute('data-prometheus-janela', '');
    const controles = [botao('minimizar'), botao('maximizar'), botao('fechar')];
    grupo.append(...controles);
    cabecalho.append(grupo);
    acrescentarPagina(janela, grupo);

    controles[0].addEventListener('click', () => {
      const minimizar = !janela.hasAttribute('data-prometheus-minimizada');
      janela.toggleAttribute('data-prometheus-minimizada', minimizar);
      reabrir(janela, !minimizar);
      desenhar(janela, controles);
    });
    controles[1].addEventListener('click', () => {
      janela.toggleAttribute('data-prometheus-maximizada');
      desenhar(janela, controles);
    });
    controles[2].addEventListener('click', () => janela.close());
    // A janela criada pelo link (dialog-autocreate) é destruída ao fechar: o ouvinte sai com ela.
    const redesenhar = () => desenhar(janela, controles);
    window.addEventListener('resize', redesenhar);
    janela.addEventListener('joomla-dialog:close', () => window.removeEventListener('resize', redesenhar));
    desenhar(janela, controles);
  };

  document.addEventListener('joomla-dialog:open', (evento) => {
    if (evento.target.nodeName === 'JOOMLA-DIALOG') {
      preparar(evento.target);
    }
  });
})();
