/**
 * Ficha da empresa (com_prometheus_empresas): o aviso do CNPJ (RF-ORG-001, 005) e o segmento da CNAE (RF-ORG-007).
 * Quando o CNPJ digitado fica com 14 dígitos, pergunta ao servidor, sem bloquear a digitação, se a raiz já tem matriz
 * ou se o CNPJ já está cadastrado; o servidor confere os dígitos e devolve o aviso já escapado. Quando a CNAE muda,
 * pergunta o segmento dela.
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
    let pedido = null;

    if (!aviso || !campo || campo.readOnly) {
      return;
    }

    campo.addEventListener('input', async () => {
      const digitos = campo.value.replace(/\D/g, '');

      pedido?.abort();
      aviso.hidden = true;
      aviso.innerHTML = '';

      if (digitos.length !== 14) {
        return;
      }

      pedido = new AbortController();

      try {
        const resposta = await pedir(aviso.dataset.prometheusAviso, 'cnpj', digitos, pedido.signal);

        if (resposta && resposta.html) {
          aviso.innerHTML = resposta.html;
          aviso.hidden = false;
        }
      } catch (erro) {
        // Pedido cancelado pela digitação seguinte, ou sem rede: o aviso só ajuda; a gravação confere de novo.
      }
    });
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

  document.addEventListener('DOMContentLoaded', () => {
    avisoDoCnpj();
    segmentoDaCnae();
  });
})(document);
