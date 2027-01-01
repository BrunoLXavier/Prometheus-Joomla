/**
 * Campo de data do Prometheus (DataField). Ao digitar, o calendário do núcleo aceita o dia que não existe (31/02 vira
 * 03/03) e, com o que ele não lê, guarda a data anterior ou nada, sem avisar. Aqui, a data digitada fora do formato da
 * tela, sem o ano com quatro algarismos ou que não existe vai ao servidor como foi digitada (o calendário envia o
 * data-alt-value), e o servidor a recusa com a mensagem do campo. Recusada, ela volta digitada ao campo.
 */
(() => {
  'use strict';

  const SELETOR = 'input[data-prometheus-data]';

  const formatoDe = (entrada) => {
    const botao = entrada.closest('.field-calendar')?.querySelector('[data-date-format]');

    return botao ? botao.dataset.dateFormat : '';
  };

  // A posição do dia, do mês e do ano vem do formato do calendário ("%d/%m/%Y" ou "%m/%d/%Y").
  const existe = (texto, formato) => {
    const ordem = formato.match(/%[dmY]/g) || [];
    const partes = texto.split(/\D+/).filter(Boolean);

    if (ordem.length !== 3 || partes.length !== 3 || !/^\d{4}$/.test(partes[ordem.indexOf('%Y')] || '')) {
      return false;
    }

    const [dia, mes, ano] = ['%d', '%m', '%Y'].map((parte) => Number(partes[ordem.indexOf(parte)]));
    const data = new Date(ano, mes - 1, dia);

    return data.getFullYear() === ano && data.getMonth() === mes - 1 && data.getDate() === dia;
  };

  // Depois do calendário, que trata o mesmo evento no próprio campo.
  const conferir = (entrada) => {
    if (!(entrada instanceof HTMLInputElement) || !entrada.matches(SELETOR)) {
      return;
    }

    const texto = entrada.value.trim();

    if (texto !== '' && !existe(texto, formatoDe(entrada))) {
      entrada.setAttribute('data-alt-value', texto);
    }
  };

  // O calendário regrava o data-alt-value no blur do próprio campo; o focusout chega depois, mas a ordem entre os
  // dois muda de navegador para navegador: o setTimeout põe a conferência depois do blur, em qualquer um. No input,
  // o ouvinte do campo (o do calendário) já roda antes deste, que está no document.
  document.addEventListener('input', (evento) => conferir(evento.target));
  document.addEventListener('focusout', (evento) => setTimeout(() => conferir(evento.target), 0));

  // O calendário também regrava o data-alt-value ao fechar a janela do mês, sem input nem focusout depois, e o envio
  // levaria o dia do estouro (31/02 gravado como 03/03): a última conferência é no envio, na captura, antes do onSubmit
  // do calendário, que está no próprio formulário.
  document.addEventListener('submit', (evento) => {
    if (evento.target instanceof HTMLFormElement) {
      evento.target.querySelectorAll(SELETOR).forEach(conferir);
    }
  }, true);

  // O calendário só se monta no DOMContentLoaded e, montado, reescreveria o digitado: ele volta no load.
  window.addEventListener('load', () => {
    document.querySelectorAll(`${SELETOR}[data-prometheus-digitado]`).forEach((entrada) => {
      entrada.value = entrada.dataset.prometheusDigitado;
      entrada.setAttribute('data-alt-value', entrada.dataset.prometheusDigitado);
    });
  });
})();
