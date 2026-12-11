/**
 * "Buscar na PTAX" (lib_prometheus, BotaoDaPtax): pede ao servidor (com_ajax, POST com token) a cotação de venda do
 * Banco Central para a moeda e a data do formulário e preenche cotação e data do boletim. Falha mostra o motivo na área
 * de mensagens e deixa os campos como estão, digitáveis.
 */
((document, Joomla) => {
  const ESPERA_DO_NAVEGADOR_MS = 15000;
  const SEM_DATA = '0000-00-00 00:00:00';

  const texto = (chave) => Joomla.Text._(chave);

  // Dentro de um campo de dinheiro, os campos são as partes dele; na ficha da cotação, os do formulário.
  const camposDe = (botao) => {
    const dinheiro = botao.closest('[data-prometheus-dinheiro]');

    if (dinheiro) {
      return {
        moeda: dinheiro.querySelector('select'),
        data: dinheiro.querySelector('input[name$="[data_cotacao]"]'),
        valor: dinheiro.querySelector('input[name$="[cotacao]"]'),
        fonte: null,
      };
    }

    const formulario = botao.closest('form');
    const por = (nome) => formulario.querySelector(`[name="jform[${nome}]"]`);

    return { moeda: por('moeda'), data: por('data'), valor: por('valor'), fonte: por('fonte') };
  };

  // O calendário do Joomla guarda a data em AAAA-MM-DD hh:mm:ss no data-alt-value, qualquer que seja o formato mostrado.
  const dataIso = (entrada) => {
    const alternativo = entrada.getAttribute('data-alt-value');

    if (alternativo && alternativo !== SEM_DATA) {
      return alternativo.slice(0, 10);
    }

    return /^\d{4}-\d{2}-\d{2}$/.test(entrada.value) ? entrada.value : '';
  };

  const gravarData = (entrada, iso) => {
    const calendario = entrada.closest('.field-calendar')?._joomlaCalendar;
    const [ano, mes, dia] = iso.split('-').map(Number);

    if (calendario) {
      calendario.setDate(new Date(ano, mes - 1, dia));
      calendario.callHandler();
    } else {
      entrada.value = iso;
    }
  };

  // Só a mensagem desta busca troca a anterior; as outras da página ficam.
  let anteriores = [];

  const mensagem = (tipo, texto_) => {
    const area = document.getElementById('system-message-container');
    const antes = new Set(area.querySelectorAll('joomla-alert'));

    anteriores.forEach((alerta) => alerta.remove());
    Joomla.renderMessages({ [tipo]: [texto_] });
    anteriores = [...area.querySelectorAll('joomla-alert')].filter((alerta) => !antes.has(alerta));
  };

  const pedir = async (botao, campos) => {
    const corpo = new URLSearchParams({
      [botao.dataset.prometheusPtaxToken]: '1',
      opcao: botao.dataset.prometheusPtaxOpcao || '',
      moeda: campos.moeda.value,
      data: campos.data ? dataIso(campos.data) : '',
    });
    const controle = new AbortController();
    const relogio = setTimeout(() => controle.abort(), ESPERA_DO_NAVEGADOR_MS);

    try {
      const resposta = await fetch(botao.dataset.prometheusPtaxUrl, {
        method: 'POST',
        body: corpo,
        credentials: 'same-origin',
        signal: controle.signal,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      const json = await resposta.json();

      return json.success ? json.data?.[0] : null;
    } catch (erro) {
      return null;
    } finally {
      clearTimeout(relogio);
    }
  };

  // A fonte "PTAX" vale só para o valor e a data buscados: editar um deles devolve a fonte ao que era.
  const guardarFonte = (campos, cotacao) => {
    const { fonte, valor, data } = campos;
    const anterior = fonte.value === cotacao.fonte && fonte.dataset.prometheusFonteAnterior !== undefined
      ? fonte.dataset.prometheusFonteAnterior
      : fonte.value;

    fonte.dataset.prometheusFonteAnterior = anterior;
    fonte.value = cotacao.fonte;

    const conferir = () => {
      if (valor.value !== cotacao.valorNaTela || (data && dataIso(data) !== cotacao.data)) {
        fonte.value = anterior;
        valor.removeEventListener('input', conferir);
        data?.removeEventListener('change', conferir);
        data?.removeEventListener('input', conferir);
      }
    };

    valor.addEventListener('input', conferir);
    data?.addEventListener('change', conferir);
    data?.addEventListener('input', conferir);
  };

  const preencher = (campos, cotacao) => {
    campos.valor.value = cotacao.valorNaTela;
    campos.valor.dispatchEvent(new Event('change', { bubbles: true }));

    if (campos.data) {
      gravarData(campos.data, cotacao.data);
    }

    if (campos.fonte) {
      guardarFonte(campos, cotacao);
    }

    const quando = new Date(`${cotacao.data}T00:00:00`).toLocaleDateString(document.documentElement.lang || undefined);

    mensagem(
      'message',
      texto('LIB_PROMETHEUS_PTAX_ENCONTRADA').replace('%1$s', cotacao.valorNaTela).replace('%2$s', quando)
    );
  };

  const buscar = async (botao) => {
    const campos = camposDe(botao);

    if (!campos.moeda?.value) {
      mensagem('warning', texto('LIB_PROMETHEUS_PTAX_ERRO_SEM_MOEDA'));

      return;
    }

    botao.disabled = true;
    mensagem('info', texto('LIB_PROMETHEUS_PTAX_BUSCANDO'));

    const resposta = await pedir(botao, campos);

    botao.disabled = false;

    if (resposta?.cotacao) {
      preencher(campos, resposta.cotacao);
    } else {
      mensagem('warning', resposta?.erro || texto('LIB_PROMETHEUS_PTAX_ERRO_REDE'));
    }
  };

  document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-prometheus-ptax]');

    if (botao) {
      evento.preventDefault();
      buscar(botao);
    }
  });
})(document, Joomla);
