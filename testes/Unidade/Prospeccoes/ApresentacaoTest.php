<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;

final class ApresentacaoTest extends TestCase
{
    #[Test]
    #[TestDox('RF-APR-001: a apresentação on-line fica completa com formato, data e percepções, sem a visita')]
    public function onLine(): void
    {
        $registro = Fotos::apresentacao(
            ['formato' => RegistroDaApresentacao::ON_LINE, 'visita' => '', 'ambientes' => '']
        );

        self::assertFalse($registro->presencial());
        self::assertTrue($registro->completo());
        self::assertFalse(Fotos::apresentacao(['percepcoes' => '  '])->completo());
        self::assertFalse(Fotos::apresentacao(['formato' => ''])->completo());
    }

    #[Test]
    #[TestDox('RF-APR-001: todo formato diferente de on-line é presencial e pede a data da visita e os ambientes')]
    public function foraDoOnLine(): void
    {
        self::assertTrue(RegistroDaApresentacao::formatoPresencial('feira'));
        self::assertFalse(RegistroDaApresentacao::formatoPresencial(''));
        self::assertTrue(Fotos::apresentacao()->completo());
        self::assertTrue(Fotos::apresentacao()->visitaRegistrada());
        self::assertFalse(Fotos::apresentacao(['formato' => 'feira', 'visita' => ''])->visitaRegistrada());
        self::assertFalse(Fotos::apresentacao(['formato' => 'feira', 'ambientes' => ''])->visitaRegistrada());
    }

    #[Test]
    #[TestDox('RN-53: percepções gravadas depois do dia da apresentação, em São Paulo, ficam marcadas como atraso')]
    public function atraso(): void
    {
        $emSp = fn (string $utc) => Fotos::apresentacao(
            ['percepcoesEm' => new \DateTimeImmutable($utc, new \DateTimeZone('UTC'))]
        )->atrasado();

        self::assertFalse($emSp('2026-12-11 02:59:59'));
        self::assertTrue($emSp('2026-12-11 03:00:00'));
        self::assertFalse(Fotos::apresentacao()->atrasado());
        self::assertFalse(Fotos::apresentacao(['data' => '', 'percepcoesEm' => new \DateTimeImmutable()])->atrasado());
    }

    #[Test]
    #[TestDox('RN-53: as percepções mudaram quando o texto novo não é vazio e difere do anterior')]
    public function percepcoesMudaram(): void
    {
        $antes = Fotos::apresentacao();

        self::assertFalse(Fotos::apresentacao(['percepcoes' => ' Boa conversa '])->percepcoesMudaramDesde($antes));
        self::assertFalse(Fotos::apresentacao(['percepcoes' => ''])->percepcoesMudaramDesde($antes));
        self::assertTrue(Fotos::apresentacao(['percepcoes' => 'Outra'])->percepcoesMudaramDesde($antes));
    }

    #[Test]
    #[TestDox('RF-APR-001: recusa data da apresentação, da visita ou do resumo depois de hoje em São Paulo')]
    public function dataFutura(): void
    {
        $agora = new \DateTimeImmutable('2026-12-12 02:00:00', new \DateTimeZone('UTC'));

        Fotos::apresentacao(['resumo' => '2026-12-11'])->conferirDatas($agora);
        $this->expectExceptionObject(new ProspeccaoRecusada(ProspeccaoRecusada::DATA_FUTURA));
        Fotos::apresentacao(['visita' => '2026-12-12'])->conferirDatas($agora);
    }
}
