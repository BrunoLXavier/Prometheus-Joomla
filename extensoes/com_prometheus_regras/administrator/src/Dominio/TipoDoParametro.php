<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

use Prometheus\Biblioteca\Parametro\FaixasDeDias;
use Prometheus\Biblioteca\Parametro\InteirosPorCodigo;
use Prometheus\Biblioteca\Parametro\NumeroLimitado;
use Prometheus\Biblioteca\Parametro\UrlHttps;
use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * Tipos de valor de um parâmetro (especificação da entrega 1, Regras). O valor é gravado como texto: inteiro sem
 * separadores (o positivo, de 1 em diante, para o que o zero quebraria, como um limite de tentativas), decimal com
 * ponto, texto como digitado. Faixas de dias, inteiros por código, endereço https e número com limites são textos com
 * formato (FaixasDeDias, InteirosPorCodigo, UrlHttps e NumeroLimitado da biblioteca), conferidos aqui para que um erro
 * de digitação não chegue a quem lê o parâmetro.
 */
enum TipoDoParametro: string
{
    case Inteiro  = 'inteiro';
    case Decimal  = 'decimal';
    case Dinheiro = 'dinheiro';
    case Dias     = 'dias';
    case Minutos  = 'minutos';
    case Texto    = 'texto';
    case Faixas   = 'faixas';
    case PorCodigo = 'por_codigo';
    case UrlHttps = 'url_https';
    case Limitado = 'limitado';
    case Positivo = 'positivo';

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
            self::Positivo              => (bool) preg_match('/^[1-9]\d{0,17}$/', $valor),
            self::Decimal               => Dinheiro::decimalValido($valor),
            self::Dinheiro              => Dinheiro::decimalValido($valor) && !str_starts_with($valor, '-')
                && Dinheiro::casas($valor) <= Dinheiro::ESCALA,
            self::Texto                 => $valor !== '' && mb_strlen($valor) <= self::TAMANHO_DO_TEXTO,
            self::Faixas, self::PorCodigo, self::UrlHttps, self::Limitado
                => mb_strlen($valor) <= self::TAMANHO_DO_TEXTO && $this->noFormato($valor),
        };

        if (!$valido) {
            throw new ValorRecusado($this);
        }

        return $valor;
    }

    private function noFormato(string $valor): bool
    {
        try {
            match ($this) {
                self::Faixas    => FaixasDeDias::doTexto($valor),
                self::UrlHttps  => UrlHttps::doTexto($valor),
                self::Limitado  => NumeroLimitado::doTexto($valor),
                default         => InteirosPorCodigo::doTexto($valor),
            };

            return true;
        } catch (\DomainException) {
            return false;
        }
    }

    /**
     * Se o valor se digita no formato de número do idioma (separadores de decimal e de milhar).
     */
    public function numeroNoIdioma(): bool
    {
        return $this === self::Decimal || $this === self::Dinheiro || $this === self::Limitado;
    }
}
