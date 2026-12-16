/**
 * Janela da Solução técnica: recalcula ao digitar o Valor da prospecção, o ponto médio da faixa na moeda base, cada
 * faixa convertida pela cotação digitada (fora da base). É só ajuda da tela: a conta que vale é a do servidor, em
 * decimal, feita na leitura. Aqui também em inteiros (BigInt), nunca em ponto flutuante.
 */
(() => {
  'use strict';

  const ESCALA = 8;
  const UM = 10n ** BigInt(ESCALA);

  const iniciar = () => {
    const opcoes = Joomla.getOptions('prometheus.valor');
    const saida = document.getElementById('jform_valor_calculado');

    if (!opcoes || !saida) {
      return;
    }

    const paraInteiro = (texto) => {
      const limpo = (texto || '').trim().split(opcoes.milhar).join('').replace(opcoes.decimal, '.');

      if (!/^\d+(\.\d+)?$/.test(limpo)) {
        return null;
      }

      const [inteiro, fracao = ''] = limpo.split('.');

      return BigInt(inteiro) * UM + BigInt((fracao + '0'.repeat(ESCALA)).slice(0, ESCALA));
    };

    // Divide arredondando a metade para cima (os valores não são negativos).
    const dividir = (a, b) => (a * 2n + b) / (b * 2n);

    const naBase = (campo) => {
      const valor = paraInteiro(document.getElementById(`jform_${campo}_valor`)?.value);
      const moeda = document.getElementById(`jform_${campo}_moeda`)?.value || opcoes.base;

      if (valor === null || moeda === opcoes.base) {
        return valor;
      }

      const cotacao = paraInteiro(document.getElementById(`jform_${campo}_cotacao`)?.value);
      const quatro = 10n ** BigInt(ESCALA - 4);

      return cotacao === null ? null : dividir(dividir(valor * cotacao, UM), quatro) * quatro;
    };

    const escrever = (valor) => {
      const passo = 10n ** BigInt(ESCALA - opcoes.casas);
      const arredondado = dividir(valor, passo);
      const texto = arredondado.toString().padStart(opcoes.casas + 1, '0');
      const inteiro = texto.slice(0, texto.length - opcoes.casas).replace(/\B(?=(\d{3})+(?!\d))/g, opcoes.milhar);
      const fracao = opcoes.casas > 0 ? opcoes.decimal + texto.slice(-opcoes.casas) : '';

      return `${opcoes.simbolo} ${inteiro}${fracao}`;
    };

    const recalcular = () => {
      const minima = naBase('faixa_minima');
      const maxima = naBase('faixa_maxima');

      saida.value = minima === null || maxima === null ? opcoes.aCalcular : escrever(dividir(minima + maxima, 2n));
    };

    saida.form?.addEventListener('input', recalcular);
    saida.form?.addEventListener('change', recalcular);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
