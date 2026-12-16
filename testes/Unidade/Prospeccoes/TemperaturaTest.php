<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ReguaDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;

final class TemperaturaTest extends TestCase
{
    #[Test]
    #[TestDox('RN-70: os pontos são a soma das seis respostas vezes o fator de tempo; Quente a partir do mínimo')]
    public function quente(): void
    {
        $avaliacao = Temperatura::avaliar($this->respostas('alta'), 60, $this->regua());

        self::assertNotNull($avaliacao);
        self::assertSame(12, $avaliacao->soma);
        self::assertSame('1.0', $avaliacao->fator);
        self::assertSame('12.000', $avaliacao->pontos);
        self::assertSame(Temperatura::QUENTE, $avaliacao->temperatura());
    }

    #[Test]
    #[TestDox('RN-70: o fator cai com os dias desde o registro e a prospecção esfria abaixo do mínimo')]
    public function fria(): void
    {
        $regua = $this->regua();

        self::assertSame('0.8', $regua->fator(61));
        self::assertSame('0.5', $regua->fator(500));
        $avaliacao = Temperatura::avaliar($this->respostas('alta'), 121, $regua);
        self::assertNotNull($avaliacao);
        self::assertSame('6.000', $avaliacao->pontos);
        self::assertSame(Temperatura::FRIA, $avaliacao->temperatura());
        $noLimite = Temperatura::avaliar($this->respostas('alta'), 61, $regua);
        self::assertSame(Temperatura::QUENTE, $noLimite?->temperatura());
    }

    #[Test]
    #[TestDox('RN-70: sem as seis respostas a temperatura fica vazia')]
    public function semAsSeis(): void
    {
        $respostas       = $this->respostas('media');
        $respostas['q6'] = '';

        self::assertNull(Temperatura::avaliar($respostas, 0, $this->regua()));
        unset($respostas['q6']);
        self::assertNull(Temperatura::avaliar($respostas, 0, $this->regua()));
    }

    #[Test]
    #[TestDox('RN-70: resposta sem pontos e parâmetro fora do formato recusam a régua')]
    public function reguaInvalida(): void
    {
        $invalida = new ProspeccaoRecusada(ProspeccaoRecusada::REGUA_INVALIDA);

        foreach ([['minimoQuente' => '-1'], ['fatorDeTempo' => '60=1'], ['pontosDasRespostas' => 'alta=x']] as $troca) {
            try {
                ReguaDaTemperatura::dosParametros($troca + $this->parametros());
                self::fail('aceitou ' . json_encode($troca));
            } catch (ProspeccaoRecusada $e) {
                self::assertSame($invalida->codigo, $e->codigo);
            }
        }

        $this->expectExceptionObject($invalida);
        Temperatura::avaliar($this->respostas('altissima'), 0, $this->regua());
    }

    #[Test]
    #[TestDox('RN-70: o mínimo para Quente aceita vírgula decimal')]
    public function minimoComVirgula(): void
    {
        self::assertSame('7.5', ReguaDaTemperatura::dosParametros(['minimoQuente' => '7,5'] + $this->parametros())
            ->minimoQuente);
    }

    #[Test]
    #[TestDox('RN-70: os dias contam do dia do registro ao dia de hoje em São Paulo, nunca negativos')]
    public function dias(): void
    {
        $utc = fn (string $agora) => new \DateTimeImmutable($agora, new \DateTimeZone('UTC'));

        self::assertSame(0, Temperatura::dias('2026-12-10', $utc('2026-12-11 02:59:59')));
        self::assertSame(1, Temperatura::dias('2026-12-10 09:00:00', $utc('2026-12-11 03:00:00')));
        self::assertSame(0, Temperatura::dias('2026-12-20', $utc('2026-12-11 12:00')));
        self::assertSame(0, Temperatura::dias('ilegível', $utc('2026-12-11 12:00')));
    }

    /**
     * @return  array<string, string|null>
     */
    private function respostas(string $codigo): array
    {
        return array_fill_keys(Temperatura::QUESTOES, $codigo);
    }

    private function regua(): ReguaDaTemperatura
    {
        return ReguaDaTemperatura::dosParametros($this->parametros());
    }

    /**
     * @return  array{minimoQuente: string, fatorDeTempo: string, pontosDasRespostas: string}
     */
    private function parametros(): array
    {
        return [
            'minimoQuente'       => '9.6',
            'fatorDeTempo'       => '60=1.0; 120=0.8; 0.5',
            'pontosDasRespostas' => 'baixa=0; media=1; alta=2',
        ];
    }
}
