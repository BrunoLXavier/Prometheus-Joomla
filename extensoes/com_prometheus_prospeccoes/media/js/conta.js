/**
 * A conta em dinheiro das janelas das Prospecções (o Valor da Solução técnica, a soma das fontes do Comercial): em
 * inteiros (BigInt) com 8 casas, nunca em ponto flutuante. É só ajuda da tela: a conta que vale é a do servidor, em
 * decimal. As opções dão a moeda base (código, símbolo e casas) e os separadores do idioma.
 */
((window) => {
  'use strict';

  const ESCALA = 8;
  const UM = 10n ** BigInt(ESCALA);

  window.PrometheusConta = (opcoes) => {
    // O texto como a tela o mostra (separadores do idioma) ou com ponto decimal.
    const paraInteiro = (texto, decimal = opcoes.decimal, milhar = opcoes.milhar) => {
      const limpo = (texto || '').trim().split(milhar).join('').replace(decimal, '.');

      if (!/^\d+(\.\d+)?$/.test(limpo)) {
        return null;
      }

      const [inteiro, fracao = ''] = limpo.split('.');

      return BigInt(inteiro) * UM + BigInt((fracao + '0'.repeat(ESCALA)).slice(0, ESCALA));
    };

    // Divide arredondando a metade para cima (os valores não são negativos).
    const dividir = (a, b) => (a * 2n + b) / (b * 2n);

    // O valor digitado na moeda base: fora dela, pela cotação digitada, com 4 casas, como o servidor.
    const naBase = (valorTexto, moeda, cotacaoTexto) => {
      const valor = paraInteiro(valorTexto);

      if (valor === null || !moeda || moeda === opcoes.base) {
        return valor;
      }

      const cotacao = paraInteiro(cotacaoTexto);
      const quatro = 10n ** BigInt(ESCALA - 4);

      return cotacao === null ? null : dividir(dividir(valor * cotacao, UM), quatro) * quatro;
    };

    // Arredondado nas casas da moeda base, como o servidor compara (em centavos).
    const nasCasas = (valor) => {
      const passo = 10n ** BigInt(ESCALA - opcoes.casas);

      return dividir(valor, passo) * passo;
    };

    const escrever = (valor) => {
      const passo = 10n ** BigInt(ESCALA - opcoes.casas);
      const texto = dividir(valor, passo).toString().padStart(opcoes.casas + 1, '0');
      const inteiro = texto.slice(0, texto.length - opcoes.casas).replace(/\B(?=(\d{3})+(?!\d))/g, opcoes.milhar);
      const fracao = opcoes.casas > 0 ? opcoes.decimal + texto.slice(-opcoes.casas) : '';

      return `${opcoes.simbolo} ${inteiro}${fracao}`;
    };

    return { paraInteiro, dividir, naBase, nasCasas, escrever };
  };
})(window);
