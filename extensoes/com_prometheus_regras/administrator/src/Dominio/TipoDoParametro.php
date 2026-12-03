<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * Tipos de valor de um parâmetro (especificação da entrega 1, Regras). O valor é gravado como texto: inteiro sem
 * separadores, decimal com ponto, texto como digitado.
 */
enum TipoDoParametro: string
{
    case Inteiro  = 'inteiro';
    case Decimal  = 'decimal';
    case Dinheiro = 'dinheiro';
    case Dias     = 'dias';
    case Minutos  = 'minutos';
    case Texto    = 'texto';

    /**
     * Tamanho máximo do texto curto (a coluna do valor).
     */
    public const TAMANHO_DO_TEXTO = 255;

    /**
     * @param   string  $valor  Como chegou da tela, já sem os separadores do idioma.
     *
     * @return  string  O valor como se grava.
     *
     * @throws  ValorRecusado  Fora do formato do tipo.
     */
    public function normalizar(string $valor): string
    {
        $valor  = trim($valor);
        $valido = match ($this) {
            self::Inteiro               => (bool) preg_match('/^-?\d{1,18}$/', $valor),
            self::Dias, self::Minutos   => (bool) preg_match('/^\d{1,18}$/', $valor),
            self::Decimal               => Dinheiro::decimalValido($valor),
            self::Dinheiro              => Dinheiro::decimalValido($valor) && !str_starts_with($valor, '-')
                && Dinheiro::casas($valor) <= Dinheiro::ESCALA,
            self::Texto                 => $valor !== '' && mb_strlen($valor) <= self::TAMANHO_DO_TEXTO,
        };

        if (!$valido) {
            throw new ValorRecusado($this);
        }

        return $valor;
    }

    /**
     * Se o valor se digita no formato de número do idioma (separadores de decimal e de milhar).
     */
    public function numeroNoIdioma(): bool
    {
        return $this === self::Decimal || $this === self::Dinheiro;
    }
}
