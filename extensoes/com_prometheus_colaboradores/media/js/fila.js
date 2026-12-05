/**
 * Reordenar a fila (com_prometheus_colaboradores, RN-37, decisão 4A): arrastar a linha (no computador) ou Subir e
 * Descer (também no celular) muda a ordem que vai em ordem[]; "Voltar à ordem automática" põe de novo pela referência
 * de cada um (a entrada ou a última designação, a mais recente), a mais antiga primeiro. Só o "Salvar nova ordem",
 * com o motivo, grava; o servidor confere a versão e as pessoas.
 */
((Joomla, document) => {
  const lista = document.querySelector('[data-prometheus-fila]');

  if (!lista) {
    return;
  }

  const anuncio = document.querySelector('[data-prometheus-anuncio]');
  let arrastada = null;

  const anunciar = (linha) => {
    const posicao = [...lista.children].indexOf(linha) + 1;

    anuncio.textContent = Joomla.Text._('COM_PROMETHEUS_COLABORADORES_POSICAO_MUDOU')
      .replace('%s', linha.dataset.nome)
      .replace('%d', posicao);
  };

  const mover = (linha, paraCima) => {
    const vizinha = paraCima ? linha.previousElementSibling : linha.nextElementSibling;

    if (!vizinha) {
      return;
    }

    lista.insertBefore(paraCima ? linha : vizinha, paraCima ? vizinha : linha);
    anunciar(linha);
    linha.querySelector(paraCima ? '[data-prometheus-subir]' : '[data-prometheus-descer]').focus();
  };

  lista.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-prometheus-subir], [data-prometheus-descer]');

    if (botao) {
      mover(botao.closest('li'), botao.hasAttribute('data-prometheus-subir'));
    }
  });

  lista.addEventListener('dragstart', (evento) => {
    arrastada = evento.target.closest('li');
    evento.dataTransfer.effectAllowed = 'move';
  });

  lista.addEventListener('dragover', (evento) => {
    const alvo = evento.target.closest('li');

    if (!arrastada || !alvo || alvo === arrastada) {
      return;
    }

    evento.preventDefault();
    const meio = alvo.getBoundingClientRect().top + alvo.offsetHeight / 2;
    lista.insertBefore(arrastada, evento.clientY < meio ? alvo : alvo.nextElementSibling);
  });

  lista.addEventListener('dragend', () => {
    if (arrastada) {
      anunciar(arrastada);
    }

    arrastada = null;
  });

  const ordemAutomatica = () => {
    const linhas = [...lista.children];

    linhas
      .map((linha, indice) => ({ linha, indice }))
      .sort((a, b) => a.linha.dataset.referencia.localeCompare(b.linha.dataset.referencia) || a.indice - b.indice)
      .forEach(({ linha }) => lista.appendChild(linha));
  };

  const enviarAntes = Joomla.submitbutton;

  Joomla.submitbutton = (tarefa, ...resto) => {
    if (tarefa === 'fila.ordemAutomatica') {
      ordemAutomatica();

      return;
    }

    enviarAntes(tarefa, ...resto);
  };
})(Joomla, document);
