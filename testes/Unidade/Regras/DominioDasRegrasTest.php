<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Regras;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Regras\Administrator\Dominio\MoedaDoParametro;
use Prometheus\Component\Regras\Administrator\Dominio\MoedaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;
use Prometheus\Component\Regras\Administrator\Dominio\TrocaDaMoedaBase;
use Prometheus\Component\Regras\Administrator\Dominio\TrocaDaMoedaBaseRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\ValorRecusado;

final class DominioDasRegrasTest extends TestCase
{
    /**
     * @return  array<string, array{TipoDoParametro, string, string}>
     */
    public static function valoresAceitos(): array
    {
        return [
            'inteiro negativo'       => [TipoDoParametro::Inteiro, ' -3 ', '-3'],
            'dias'                   => [TipoDoParametro::Dias, '30', '30'],
            'minutos'                => [TipoDoParametro::Minutos, '15', '15'],
            'decimal'                => [TipoDoParametro::Decimal, '-0.125', '-0.125'],
            'dinheiro'               => [TipoDoParametro::Dinheiro, '200000.50', '200000.50'],
            'texto de 255 letras'    => [TipoDoParametro::Texto, str_repeat('á', 255), str_repeat('á', 255)],
        ];
    }

    #[Test]
    #[DataProvider('valoresAceitos')]
    #[TestDox('RF-REG-001: o valor da vigência é validado pelo tipo do parâmetro ($tipo->value)')]
    public function aceitaValorDoTipo(TipoDoParametro $tipo, string $valor, string $esperado): void
    {
        self::assertSame($esperado, $tipo->normalizar($valor));
    }

    /**
     * @return  array<string, array{TipoDoParametro, string}>
     */
    public static function valoresRecusados(): array
    {
        return [
            'inteiro com casas'    => [TipoDoParametro::Inteiro, '1.5'],
            'dias negativos'       => [TipoDoParametro::Dias, '-1'],
            'minutos vazios'       => [TipoDoParametro::Minutos, ''],
            'decimal com vírgula'  => [TipoDoParametro::Decimal, '1,5'],
            'dinheiro negativo'    => [TipoDoParametro::Dinheiro, '-1'],
            'dinheiro com 5 casas' => [TipoDoParametro::Dinheiro, '1.00001'],
            'texto vazio'          => [TipoDoParametro::Texto, '  '],
            'texto longo'          => [TipoDoParametro::Texto, str_repeat('a', 256)],
        ];
    }

    #[Test]
    #[DataProvider('valoresRecusados')]
    #[TestDox('RF-REG-001: recusa valor fora do tipo do parâmetro ($tipo->value)')]
    public function recusaValorForaDoTipo(TipoDoParametro $tipo, string $valor): void
    {
        $this->expectExceptionObject(new ValorRecusado($tipo));

        $tipo->normalizar($valor);
    }

    #[Test]
    #[TestDox('RF-REG-001: só decimal, dinheiro e número limitado se escrevem com o separador do idioma')]
    public function numeroNoIdioma(): void
    {
        $noIdioma = array_filter(TipoDoParametro::cases(), fn (TipoDoParametro $t) => $t->numeroNoIdioma());

        self::assertSame(
            [TipoDoParametro::Decimal, TipoDoParametro::Dinheiro, TipoDoParametro::Limitado],
            array_values($noIdioma)
        );
    }

    #[Test]
    #[TestDox('RD-15: o código da moeda do parâmetro vira ISO 4217 em maiúsculas; outro formato é recusado')]
    public function codigoDaMoeda(): void
    {
        self::assertSame('USD', MoedaDoParametro::codigo(' usd '));

        $this->expectExceptionObject(new MoedaRecusada(MoedaRecusada::FORMATO));

        MoedaDoParametro::codigo('US$');
    }

    #[Test]
    #[TestDox('RD-15: parâmetro em dinheiro exige moeda do cadastro e respeita as casas dela')]
    public function casasDaMoeda(): void
    {
        $casos = [
            MoedaRecusada::SEM_MOEDA        => fn () => MoedaDoParametro::exigirMoeda(' '),
            MoedaRecusada::FORA_DO_CADASTRO => fn () => MoedaDoParametro::exigirCasas('1', null),
            MoedaRecusada::CASAS            => fn () => MoedaDoParametro::exigirCasas('1.001', 2),
        ];

        foreach ($casos as $codigo => $caso) {
            try {
                $caso();
                self::fail('Aceitou ' . $codigo);
            } catch (MoedaRecusada $e) {
                self::assertSame($codigo, $e->codigo);
            }
        }

        self::assertSame('BRL', MoedaDoParametro::exigirMoeda('BRL'));
        MoedaDoParametro::exigirCasas('1.25', 2);
    }

    #[Test]
    #[TestDox('RD-15: só é troca da moeda base a nova vigência de moeda_base com outra moeda')]
    public function eTrocaDaMoedaBase(): void
    {
        self::assertTrue(TrocaDaMoedaBase::eTroca('moeda_base', 'BRL', 'USD'));
        self::assertFalse(TrocaDaMoedaBase::eTroca('moeda_base', 'BRL', 'BRL'));
        self::assertFalse(TrocaDaMoedaBase::eTroca('moeda_base', null, 'USD'));
        self::assertFalse(TrocaDaMoedaBase::eTroca('bloqueio.expira_minutos', '15', '20'));
    }

    #[Test]
    #[TestDox('RD-15: a troca da moeda base vale a partir de hoje, nunca agendada')]
    public function trocaSoHoje(): void
    {
        $agora = new \DateTimeImmutable('2026-12-04 23:30:00', new \DateTimeZone('UTC'));
        $fuso  = new \DateTimeZone('America/Sao_Paulo');

        TrocaDaMoedaBase::exigirInicioHoje(new \DateTimeImmutable('2026-12-04 00:00:00', $fuso), $agora);

        $this->expectExceptionObject(new TrocaDaMoedaBaseRecusada(TrocaDaMoedaBaseRecusada::AGENDADA));

        TrocaDaMoedaBase::exigirInicioHoje(new \DateTimeImmutable('2026-12-05 00:00:00', $fuso), $agora);
    }

    #[Test]
    #[TestDox('RD-15: recusa trocar a moeda base com valores gravados fora dela')]
    public function trocaSemValores(): void
    {
        TrocaDaMoedaBase::exigirSemValores(false);

        $this->expectExceptionObject(new TrocaDaMoedaBaseRecusada(TrocaDaMoedaBaseRecusada::COM_VALORES));

        TrocaDaMoedaBase::exigirSemValores(true);
    }
}
