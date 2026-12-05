/**
 * Reordenar a fila (com_prometheus_colaboradores, RN-37, decisão 4A): arrastar a linha (no computador) ou Subir e
 * Descer (também no celular) muda a ordem que vai em ordem[]; "Voltar à ordem automática" põe na ordem que o
 * servidor calculou (data-automatica). Só o "Salvar nova ordem", com o motivo, grava; o diálogo mostra quem mudou
 * de posição, e o servidor confere a versão e as pessoas. Com a ordem igual à automática, antes do motivo, o diálogo
 * pergunta se a fixa como ajuste manual (fixar=1) ou se a fila volta à automática (fixar=0), decisão 9C.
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
      .replace('%s', () => linha.dataset.nome)
      .replace('%d', () => posicao);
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

  // A ordem automática é a do servidor (Fila::automatica()), com o mesmo desempate.
  const ordemAutomatica = () => {
    [...lista.children]
      .sort((a, b) => Number(a.dataset.automatica) - Number(b.dataset.automatica))
      .forEach((linha) => lista.appendChild(linha));
  };

  // O resumo do diálogo do motivo: quem mudou de posição, da posição lida para a nova.
  const inicial = [...lista.children];

  const resumo = () => inicial
    .map((linha, indice) => ({ linha, antes: indice + 1, depois: [...lista.children].indexOf(linha) + 1 }))
    .filter(({ antes, depois }) => antes !== depois)
    .sort((a, b) => a.depois - b.depois)
    .map(({ linha, antes, depois }) => Joomla.Text._('COM_PROMETHEUS_COLABORADORES_RESUMO_POSICAO')
      .replace('%1$s', () => linha.dataset.nome)
      .replace('%2$s', () => antes)
      .replace('%3$s', () => depois));

  document.addEventListener('show.bs.modal', (evento) => {
    const dialogo = evento.target;
    const confirmar = dialogo.querySelector('[data-prometheus-confirmar]');

    if (dialogo.id !== 'prometheus-motivo' || !confirmar || confirmar.dataset.tarefa !== 'fila.salvarOrdem') {
      return;
    }

    let quadro = dialogo.querySelector('[data-prometheus-resumo]');

    if (!quadro) {
      quadro = document.createElement('ul');
      quadro.dataset.prometheusResumo = '';
      dialogo.querySelector('[data-prometheus-explicacao]').before(quadro);
    }

    const linhas = resumo();
    const textos = linhas.length ? linhas : [Joomla.Text._('COM_PROMETHEUS_COLABORADORES_RESUMO_SEM_MUDANCA')];

    quadro.replaceChildren(...textos.map((texto) => {
      const item = document.createElement('li');
      item.textContent = texto;

      return item;
    }));
  });

  // O do motivo (lib_prometheus.motivo, dependência deste script, carregado antes): o "Salvar nova ordem" passa por
  // aqui primeiro e, com a ordem igual à automática, só segue para o motivo depois da escolha.
  const enviarAntes = Joomla.submitbutton;
  const igual = document.getElementById('prometheus-fila-igual');
  const fixar = document.adminForm.elements.fixar;
  let escolhida = false;

  const igualAutomatica = () => [...lista.children].every((linha, indice) => Number(linha.dataset.automatica) === indice);

  // A escolha vai em fixar; só depois que o diálogo fecha, o do motivo abre (dois diálogos abertos se sobrepõem).
  igual.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-prometheus-fixar]');

    if (botao) {
      fixar.value = botao.dataset.prometheusFixar;
      escolhida = true;
      window.bootstrap.Modal.getOrCreateInstance(igual).hide();
    }
  });

  igual.addEventListener('hidden.bs.modal', () => {
    if (escolhida) {
      escolhida = false;
      enviarAntes('fila.salvarOrdem');
    }
  });

  Joomla.submitbutton = (tarefa, ...resto) => {
    if (tarefa === 'fila.ordemAutomatica') {
      ordemAutomatica();

      return;
    }

    if (tarefa === 'fila.salvarOrdem' && igualAutomatica()) {
      window.bootstrap.Modal.getOrCreateInstance(igual).show();

      return;
    }

    fixar.value = '0';
    enviarAntes(tarefa, ...resto);
  };
})(Joomla, document);
