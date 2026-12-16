<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Regras;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;
use Prometheus\Component\Regras\Administrator\Dominio\ValorRecusado;

/**
 * Os tipos de parâmetro com formato próprio (tarefas 3.7 e 3.13): faixas de dias, inteiros por código, endereço
 * https e número com limites.
 */
final class TiposComFormatoTest extends TestCase
{
    /**
     * @return  array<string, array{TipoDoParametro, string}>
     */
    public static function aceitos(): array
    {
        return [
            'faixas'               => [TipoDoParametro::Faixas, '60=1.0; 120=0.8; 180=0,6; 0.4'],
            'por código'           => [TipoDoParametro::PorCodigo, 'baixa=0; media=1; alta=2'],
            'url https'            => [TipoDoParametro::UrlHttps, 'https://olinda.bcb.gov.br/olinda/servico/PTAX/'],
            'limitado'             => [TipoDoParametro::Limitado, '99999.999'],
            'limitado sem decimal' => [TipoDoParametro::Limitado, '0'],
        ];
    }

    #[Test]
    #[DataProvider('aceitos')]
    #[TestDox('RF-REG-005: o valor da vigência no formato do tipo ($tipo->value) é gravado como digitado')]
    public function aceita(TipoDoParametro $tipo, string $valor): void
    {
        self::assertSame($valor, $tipo->normalizar(' ' . $valor . ' '));
    }

    /**
     * @return  array<string, array{TipoDoParametro, string}>
     */
    public static function recusados(): array
    {
        return [
            'faixas sem a última'     => [TipoDoParametro::Faixas, '60=1.0; 120=0.8'],
            'faixas que decrescem'    => [TipoDoParametro::Faixas, '120=1.0; 60=0.8; 0.4'],
            'faixas com fator 10'     => [TipoDoParametro::Faixas, '60=10; 0.4'],
            'código repetido'         => [TipoDoParametro::PorCodigo, 'alta=1; alta=2'],
            'código com maiúscula'    => [TipoDoParametro::PorCodigo, 'Alta=1'],
            'inteiro de três dígitos' => [TipoDoParametro::PorCodigo, 'alta=100'],
            'url http'                => [TipoDoParametro::UrlHttps, 'http://exemplo.invalid'],
            'url com IP'              => [TipoDoParametro::UrlHttps, 'https://10.0.0.1/ptax'],
            'url com usuário'         => [TipoDoParametro::UrlHttps, 'https://eu:senha@exemplo.invalid'],
            'url com consulta'        => [TipoDoParametro::UrlHttps, 'https://exemplo.invalid/?a=1'],
            'url com barra invertida' => [TipoDoParametro::UrlHttps, 'https://exemplo.invalid\\x'],
            'url longa'               => [TipoDoParametro::UrlHttps, 'https://exemplo.invalid/' . str_repeat('a', 240)],
            'limitado negativo'       => [TipoDoParametro::Limitado, '-1'],
            'limitado acima'          => [TipoDoParametro::Limitado, '100000'],
            'limitado com 4 casas'    => [TipoDoParametro::Limitado, '1.0001'],
            'limitado com vírgula'    => [TipoDoParametro::Limitado, '1,5'],
        ];
    }

    #[Test]
    #[DataProvider('recusados')]
    #[TestDox('RF-REG-005: recusa valor fora do formato do tipo ($tipo->value)')]
    public function recusa(TipoDoParametro $tipo, string $valor): void
    {
        $this->expectExceptionObject(new ValorRecusado($tipo));

        $tipo->normalizar($valor);
    }
}
