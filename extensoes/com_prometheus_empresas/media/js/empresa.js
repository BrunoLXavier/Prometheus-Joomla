/**
 * Ficha da empresa (com_prometheus_empresas): o aviso do CNPJ (RF-ORG-001, 005) e o segmento da CNAE (RF-ORG-007).
 * Quando o CNPJ digitado fica completo (14 posições, as 12 primeiras podem ser letras), pergunta ao servidor, sem bloquear a digitação, se a raiz já tem matriz
 * ou se o CNPJ já está cadastrado; o servidor confere os dígitos e devolve o aviso já escapado. A CNAE se busca no
 * servidor, agrupada pela seção; quando ela muda, pergunta o segmento dela.
 */
((document) => {
  const pedir = async (url, parametro, valor, sinal) => {
    const resposta = await fetch(`${url}&${parametro}=${encodeURIComponent(valor)}`, {
      credentials: 'same-origin',
      signal: sinal,
    });

    return resposta.ok ? resposta.json() : null;
  };

  const avisoDoCnpj = () => {
    const aviso = document.querySelector('[data-prometheus-aviso]');
    const campo = document.getElementById('jform_cnpj');
    const quadro = document.querySelector('[data-prometheus-raiz]');
    let pedido = null;

    // O quadro "Raiz do CNPJ" recebe os valores como texto: nada do pedido vira HTML nele.
    const mostrarRaiz = (raiz) => {
      if (!quadro) {
        return;
      }

      quadro.hidden = !raiz;
      quadro.querySelectorAll('[data-prometheus-raiz-valor]').forEach((valor) => {
        valor.textContent = raiz ? raiz[valor.dataset.prometheusRaizValor] : '';
      });
    };

    if (!aviso || !campo || campo.readOnly) {
      return;
    }

    campo.addEventListener('input', async () => {
      const numero = campo.value.replace(/[\s./-]/g, '').toUpperCase();

      pedido?.abort();
      aviso.hidden = true;
      aviso.innerHTML = '';
      mostrarRaiz(null);

      if (!/^[A-Z0-9]{12}\d{2}$/.test(numero)) {
        return;
      }

      pedido = new AbortController();

      try {
        const resposta = await pedir(aviso.dataset.prometheusAviso, 'cnpj', numero, pedido.signal);

        if (resposta && resposta.html) {
          aviso.innerHTML = resposta.html;
          aviso.hidden = false;
        }

        mostrarRaiz(resposta ? resposta.raiz : null);
      } catch (erro) {
        // Pedido cancelado pela digitação seguinte, ou sem rede: o aviso só ajuda; a gravação confere de novo.
      }
    });

    // A empresa nova pode abrir com o CNPJ já preenchido ("Copiar os dados da matriz").
    campo.dispatchEvent(new Event('input'));
  };

  const segmentoDaCnae = () => {
    const url = document.querySelector('[data-prometheus-segmento]')?.dataset.prometheusSegmento;
    const cnae = document.getElementById('jform_cnae');
    const segmento = document.getElementById('jform_segmento');

    if (!url || !cnae || !segmento) {
      return;
    }

    cnae.addEventListener('change', async () => {
      if (cnae.value === '') {
        segmento.value = '';

        return;
      }

      try {
        const resposta = await pedir(url, 'cnae', cnae.value);
        segmento.value = resposta ? resposta.texto : '';
      } catch (erro) {
        segmento.value = '';
      }
    });
  };

  // A busca da CNAE no servidor, nos grupos das seções. O Choices.js só acrescenta opções: as já trazidas não se
  // repetem, e o grupo da seção vem de novo só com as novas.
  const buscaDaCnae = () => {
    const campo = document.querySelector('joomla-field-fancy-select[data-prometheus-cnae]');
    const select = campo?.querySelector('select');
    let espera = null;
    let pedido = null;

    if (!campo || !select) {
      return;
    }

    select.addEventListener('search', (evento) => {
      // O servidor já filtra (código com ou sem máscara, ou parte da descrição) e agrupa pela seção: a lista mostra só
      // a resposta dele, sem o filtro aproximado do Choices, que esconderia o código digitado com máscara. O Choices
      // nasce no load da página, depois deste script.
      campo.choicesInstance.config.searchChoices = false;
      clearTimeout(espera);
      espera = setTimeout(async () => {
        pedido?.abort();
        pedido = new AbortController();

        try {
          const grupos = await pedir(campo.dataset.prometheusCnae, 'busca', evento.detail.value, pedido.signal) || [];
          const escolhida = campo.choicesInstance.getValue(true);
          const semAEscolhida = grupos
            .map((grupo) => ({ ...grupo, choices: grupo.choices.filter((opcao) => opcao.value !== escolhida) }))
            .filter((grupo) => grupo.choices.length);

          campo.choicesInstance.setChoices(semAEscolhida, 'value', 'label', true);
        } catch (erro) {
          // Pedido cancelado pela digitação seguinte, ou sem rede: a busca tenta de novo na próxima tecla.
        }
      }, 300);
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    avisoDoCnpj();
    buscaDaCnae();
    segmentoDaCnae();
  });
})(document);
