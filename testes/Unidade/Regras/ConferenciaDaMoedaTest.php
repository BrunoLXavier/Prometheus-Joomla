<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Regras;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\ConferenciaDaMoeda;
use Prometheus\Component\Regras\Administrator\Dominio\MoedaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;
use Prometheus\Component\Regras\Administrator\Dominio\TrocaDaMoedaBaseRecusada;
use Prometheus\Testes\Unidade\Dubles\MoedasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\ParametrosEmMemoria;

final class ConferenciaDaMoedaTest extends TestCase
{
    private ParametrosEmMemoria $parametros;

    private MoedasEmMemoria $moedas;

    private ConferenciaDaMoeda $conferencia;

    private \DateTimeImmutable $agora;

    protected function setUp(): void
    {
        $this->agora      = new \DateTimeImmutable('2026-12-04 12:00:00', new \DateTimeZone('UTC'));
        $this->parametros = new ParametrosEmMemoria();
        $this->moedas     = (new MoedasEmMemoria())->guardar('BRL', 2)->guardar('USD', 2)->guardar('XAU', 4, false);
        $this->guardar(1, 'moeda_base', TipoDoParametro::Texto, null);
        $this->guardar(2, 'teto_de_projeto', TipoDoParametro::Dinheiro, 'BRL');
        $this->guardar(3, 'teto_sem_moeda', TipoDoParametro::Dinheiro, null);
        $this->guardar(4, 'prazo', TipoDoParametro::Dias, null);
        $this->conferencia = new ConferenciaDaMoeda($this->parametros, $this->moedas);
    }

    #[Test]
    #[TestDox('RD-15: a moeda base é uma moeda ativa do cadastro, em ISO 4217')]
    public function moedaBaseAtiva(): void
    {
        self::assertSame('USD', $this->conferencia->valor('moeda_base', 'usd'));

        foreach (['XAU', 'EUR'] as $foraDoCadastro) {
            try {
                $this->conferencia->valor('moeda_base', $foraDoCadastro);
                self::fail('Aceitou ' . $foraDoCadastro);
            } catch (MoedaRecusada $e) {
                self::assertSame(MoedaRecusada::FORA_DO_CADASTRO, $e->codigo);
            }
        }
    }

    #[Test]
    #[TestDox('RD-15: parâmetro em dinheiro respeita as casas da moeda dele e exige a moeda')]
    public function dinheiroNasCasasDaMoeda(): void
    {
        self::assertSame('200000.50', $this->conferencia->valor('teto_de_projeto', '200000.50'));
        self::assertSame('30', $this->conferencia->valor('prazo', '30'));

        $casos = [
            MoedaRecusada::CASAS     => ['teto_de_projeto', '1.505'],
            MoedaRecusada::SEM_MOEDA => ['teto_sem_moeda', '1'],
        ];

        foreach ($casos as $codigo => [$parametro, $valor]) {
            try {
                $this->conferencia->valor($parametro, $valor);
                self::fail('Aceitou ' . $codigo);
            } catch (MoedaRecusada $e) {
                self::assertSame($codigo, $e->codigo);
            }
        }
    }

    #[Test]
    #[TestDox('RD-15: a troca da moeda base vale só a partir de hoje e só sem valores fora da base')]
    public function trocaDaMoedaBase(): void
    {
        $hoje   = new Vigencia('USD', $this->agora->setTime(0, 0), null, 'troca');
        $amanha = new Vigencia('USD', $this->agora->modify('+1 day'), null, 'troca');

        $this->conferencia->troca('moeda_base', 'brl', $hoje, $this->agora);
        $this->conferencia->troca('moeda_base', 'USD', $amanha, $this->agora);
        $this->conferencia->troca('prazo', '30', $amanha, $this->agora);

        $this->moedas->haValores = true;
        $casos = [TrocaDaMoedaBaseRecusada::AGENDADA => $amanha, TrocaDaMoedaBaseRecusada::COM_VALORES => $hoje];

        foreach ($casos as $codigo => $vigencia) {
            try {
                $this->conferencia->troca('moeda_base', 'BRL', $vigencia, $this->agora);
                self::fail('Trocou a moeda base: ' . $codigo);
            } catch (TrocaDaMoedaBaseRecusada $e) {
                self::assertSame($codigo, $e->codigo);
            }
        }
    }

    private function guardar(int $id, string $codigo, TipoDoParametro $tipo, ?string $moeda): void
    {
        $vigencia = new Vigencia('BRL', $this->agora->modify('-3 days'), null, 'semente');

        $this->parametros->guardar($id, new Parametro($codigo, [$vigencia]), $tipo, $moeda);
    }
}
