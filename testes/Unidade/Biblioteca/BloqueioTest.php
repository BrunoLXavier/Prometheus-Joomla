<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\EncerrarBloqueioVencido;
use Prometheus\Biblioteca\Bloqueio\LiberacaoDoBloqueio;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Bloqueio\PrazoDoBloqueio;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;
use Prometheus\Testes\Unidade\Dubles\BloqueioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\TransacaoEmMemoria;

final class BloqueioTest extends TestCase
{
    private const CONTEXTO = 'com_prometheus_configuracao.valor';

    private BloqueioEmMemoria $bloqueio;

    private AuditoriaEmMemoria $auditoria;

    private EncerrarBloqueioVencido $caso;

    protected function setUp(): void
    {
        $this->bloqueio  = new BloqueioEmMemoria();
        $this->auditoria = new AuditoriaEmMemoria();
        $this->caso      = new EncerrarBloqueioVencido(
            $this->bloqueio,
            $this->bloqueio,
            $this->auditoria,
            new TransacaoEmMemoria()
        );
    }

    #[Test]
    #[TestDox('RF-BAS-005: o bloqueio vence quando o último sinal de vida passa de bloqueio.expira_minutos')]
    public function venceSemSinalDeVida(): void
    {
        $prazo = new PrazoDoBloqueio(15, $this->em('12:00:01'));

        self::assertTrue($prazo->venceu(new Posse(7, $this->em('11:00:00'), $this->em('11:45:00'))));
        self::assertFalse($prazo->venceu(new Posse(7, $this->em('11:00:00'), $this->em('11:45:01'))));
    }

    #[Test]
    #[TestDox('RF-BAS-005: sem sinal de vida, o prazo do bloqueio conta desde a abertura')]
    public function contaDesdeAAbertura(): void
    {
        $prazo = new PrazoDoBloqueio(15, $this->em('12:00:00'));

        self::assertTrue($prazo->venceu(new Posse(7, $this->em('11:40:00'), null)));
        self::assertFalse($prazo->venceu(new Posse(7, $this->em('11:50:00'), $this->em('11:30:00'))));
        self::assertFalse($prazo->venceu(new Posse(7, null, null)));
    }

    #[Test]
    #[TestDox('RF-BAS-005: recusa prazo de bloqueio sem minutos e posse sem usuário')]
    public function recusaPrazoEPosseInvalidos(): void
    {
        foreach ([fn () => new PrazoDoBloqueio(0, $this->em('12:00:00')), fn () => new Posse(0, null, null)] as $caso) {
            try {
                $caso();
                self::fail('Aceitou valor inválido');
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    #[Test]
    #[TestDox('RF-BAS-005: o bloqueio vencido se encerra e o encerramento entra na trilha, pelo sistema')]
    public function encerraOVencidoEAudita(): void
    {
        $this->bloqueio->abrir(self::CONTEXTO, 3, new Posse(7, $this->em('11:00:00'), $this->em('11:30:00')));

        $encerrou = $this->caso->executar(self::CONTEXTO, 3, new PrazoDoBloqueio(15, $this->em('12:00:00')), 'expirou');

        self::assertTrue($encerrou);
        self::assertNull($this->bloqueio->de(self::CONTEXTO, 3));
        $evento = $this->auditoria->unico();
        self::assertSame(AcaoAuditada::ENCERRAMENTO_DE_BLOQUEIO, $evento->acao);
        self::assertSame(0, $evento->usuarioId);
        self::assertSame('expirou', $evento->motivo());
        self::assertSame(7, $evento->antes()['em_edicao_por']);
        self::assertSame('2026-12-04 11:30:00', $evento->antes()['ultimo_sinal']);
        self::assertSame(['em_edicao_por' => null, 'desde' => null, 'ultimo_sinal' => null], $evento->depois());
    }

    #[Test]
    #[TestDox('RF-BAS-005: o bloqueio dentro do prazo, ou que já não existe, não se encerra')]
    public function naoEncerraDentroDoPrazo(): void
    {
        $this->bloqueio->abrir(self::CONTEXTO, 3, new Posse(7, $this->em('11:50:00'), null));
        $prazo = new PrazoDoBloqueio(15, $this->em('12:00:00'));

        self::assertFalse($this->caso->executar(self::CONTEXTO, 3, $prazo, 'expirou'));
        self::assertFalse($this->caso->executar(self::CONTEXTO, 4, $prazo, 'expirou'));
        self::assertNotNull($this->bloqueio->de(self::CONTEXTO, 3));
        self::assertSame([], $this->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-BAS-005: se a posse mudou desde a leitura (novo sinal de vida), não encerra nem audita')]
    public function naoEncerraPosseQueMudou(): void
    {
        $lida = new Posse(7, $this->em('11:00:00'), null);
        $this->bloqueio->abrir(self::CONTEXTO, 3, $lida);
        // Outro pedido renova o sinal de vida entre a leitura e a liberação.
        $mudou = new class ($this->bloqueio, $lida) implements LiberacaoDoBloqueio {
            public function __construct(private readonly BloqueioEmMemoria $b, private readonly Posse $lida)
            {
            }

            public function liberar(string $contexto, int $id, Posse $comoLida): bool
            {
                $this->b->abrir($contexto, $id, new Posse(7, $this->lida->desde, new \DateTimeImmutable()));

                return $this->b->liberar($contexto, $id, $comoLida);
            }
        };
        $caso = new EncerrarBloqueioVencido($this->bloqueio, $mudou, $this->auditoria, new TransacaoEmMemoria());

        self::assertFalse($caso->executar(self::CONTEXTO, 3, new PrazoDoBloqueio(15, $this->em('12:00:00')), 'x'));
        self::assertNotNull($this->bloqueio->de(self::CONTEXTO, 3));
        self::assertSame([], $this->auditoria->eventos);
    }

    private function em(string $hora): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-04 ' . $hora, new \DateTimeZone('UTC'));
    }
}
