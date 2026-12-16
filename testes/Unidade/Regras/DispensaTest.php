<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Regras;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Regras\Administrator\Aplicacao\ConcederDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\EncerrarDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\EncerrarDispensasDaEtapa;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeEncerramentoDaDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\PortasDaDispensa;
use Prometheus\Component\Regras\Administrator\Dominio\DispensaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\RegistroDispensado;
use Prometheus\Component\Regras\Administrator\Dominio\SituacaoDaDispensa;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;
use Prometheus\Testes\Unidade\Dubles\DispensasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;
use Prometheus\Testes\Unidade\Dubles\TransacaoEmMemoria;

final class DispensaTest extends TestCase
{
    private const CONTEXTO = 'com_prometheus_regras.dispensa';

    private const GRUPO = 20;

    private const COORDENADOR = 7;

    private const ADMIN = 1;

    private DispensasEmMemoria $dispensas;

    private AuditoriaEmMemoria $auditoria;

    private TransacaoEmMemoria $transacao;

    private PortasDaDispensa $portas;

    protected function setUp(): void
    {
        $this->dispensas                  = new DispensasEmMemoria();
        $this->dispensas->grupos          = [3 => self::GRUPO, 4 => 0];
        $this->dispensas->membros         = [self::GRUPO => [self::COORDENADOR]];
        $this->dispensas->administradores = [self::ADMIN];
        $this->auditoria                  = new AuditoriaEmMemoria();
        $this->transacao                  = new TransacaoEmMemoria();
        $this->portas                     = new PortasDaDispensa(
            $this->auditoria,
            $this->transacao,
            new RelogioParado('2026-12-11 10:00:00'),
            self::CONTEXTO
        );
    }

    #[Test]
    #[TestDox('RN-71: quem está no grupo de dispensa concede a dispensa com motivo, e a concessão entra na trilha')]
    public function concede(): void
    {
        $id = $this->conceder()->executar($this->pedido(3, self::COORDENADOR, 'empresa já conhecida'));

        self::assertSame(1, $id);
        self::assertTrue($this->dispensas->temAtiva(3, $this->registro()));
        $evento = $this->auditoria->unico();
        self::assertSame(AcaoAuditada::CRIACAO, $evento->acao);
        self::assertSame('empresa já conhecida', $evento->motivo());
        self::assertSame(
            ['requisito_id' => 3, 'contexto' => 'com_prometheus_prospeccoes.prospeccao', 'registro_id' => 9,
                'situacao' => 'ativa'],
            $evento->depois()
        );
    }

    #[Test]
    #[TestDox('RN-71: só pode dispensar quem está no grupo de dispensa de um requisito que o tem')]
    public function pode(): void
    {
        $caso = $this->conceder();

        self::assertTrue($caso->pode(3, self::COORDENADOR));
        self::assertFalse($caso->pode(3, 99));
        self::assertFalse($caso->pode(4, self::COORDENADOR));
        self::assertFalse($caso->pode(5, self::COORDENADOR));
        self::assertFalse($caso->pode(3, 0));
    }

    #[Test]
    #[TestDox('RN-71: recusa dispensar requisito sem grupo de dispensa, inativo ou inexistente')]
    public function recusaNaoDispensavel(): void
    {
        foreach ([4, 5] as $requisito) {
            $this->recusa(DispensaRecusada::NAO_DISPENSAVEL, fn () => $this->conceder()
                ->executar($this->pedido($requisito, self::COORDENADOR, 'x')));
        }
    }

    #[Test]
    #[TestDox('RN-71: recusa a dispensa pedida por quem está fora do grupo, mesmo o Administrador')]
    public function recusaForaDoGrupo(): void
    {
        $this->recusa(DispensaRecusada::FORA_DO_GRUPO, fn () => $this->conceder()
            ->executar($this->pedido(3, self::ADMIN, 'x')));
    }

    #[Test]
    #[TestDox('RN-71: recusa a dispensa sem motivo')]
    public function recusaSemMotivo(): void
    {
        $this->expectException(MotivoVazio::class);

        $this->conceder()->executar($this->pedido(3, self::COORDENADOR, '  '));
    }

    #[Test]
    #[TestDox('RN-71: uma só dispensa ativa por registro e requisito; a segunda é recusada sem trilha')]
    public function recusaSegunda(): void
    {
        $this->conceder()->executar($this->pedido(3, self::COORDENADOR, 'primeira'));

        $this->recusa(DispensaRecusada::JA_DISPENSADO, fn () => $this->conceder()
            ->executar($this->pedido(3, self::COORDENADOR, 'segunda')));
        self::assertCount(1, $this->auditoria->eventos);
        self::assertSame(1, $this->transacao->desfeitas);
    }

    #[Test]
    #[TestDox('RN-71: quem concedeu encerra a dispensa à mão, com motivo, e o encerramento entra na trilha')]
    public function encerraAMao(): void
    {
        $id = $this->conceder()->executar($this->pedido(3, self::COORDENADOR, 'x'));

        $this->encerrar()->executar(new PedidoDeEncerramentoDaDispensa($id, self::COORDENADOR, 'mudou o caso'));

        self::assertSame(SituacaoDaDispensa::Encerrada, $this->dispensas->porId($id)?->situacao);
        $evento = $this->auditoria->eventos[1];
        self::assertSame(['situacao' => 'ativa'], $evento->antes());
        self::assertSame(['situacao' => 'encerrada'], $evento->depois());
        self::assertSame('mudou o caso', $evento->motivo());
    }

    #[Test]
    #[TestDox('RN-71: o Administrador encerra a dispensa que outro concedeu; os demais, não')]
    public function encerraSoQuemConcedeuOuAdministrador(): void
    {
        $id = $this->conceder()->executar($this->pedido(3, self::COORDENADOR, 'x'));

        $this->recusa(DispensaRecusada::SO_QUEM_CONCEDEU, fn () => $this->encerrar()
            ->executar(new PedidoDeEncerramentoDaDispensa($id, 99, 'y')));
        $this->encerrar()->executar(new PedidoDeEncerramentoDaDispensa($id, self::ADMIN, 'y'));

        self::assertSame(SituacaoDaDispensa::Encerrada, $this->dispensas->porId($id)?->situacao);
    }

    #[Test]
    #[TestDox('RN-71: recusa encerrar dispensa inexistente, já encerrada ou encerrada por outro no meio')]
    public function recusaEncerramento(): void
    {
        $id = $this->conceder()->executar($this->pedido(3, self::COORDENADOR, 'x'));

        $this->recusa(DispensaRecusada::INEXISTENTE, fn () => $this->encerrar()
            ->executar(new PedidoDeEncerramentoDaDispensa(77, self::ADMIN, 'y')));
        $this->dispensas->encerradaNoMeio = true;
        $this->recusa(DispensaRecusada::JA_ENCERRADA, fn () => $this->encerrar()
            ->executar(new PedidoDeEncerramentoDaDispensa($id, self::ADMIN, 'y')));
        $this->dispensas->encerradaNoMeio = false;
        $this->encerrar()->executar(new PedidoDeEncerramentoDaDispensa($id, self::ADMIN, 'y'));
        $this->recusa(DispensaRecusada::JA_ENCERRADA, fn () => $this->encerrar()
            ->executar(new PedidoDeEncerramentoDaDispensa($id, self::ADMIN, 'z')));
    }

    #[Test]
    #[TestDox('RN-71: a saída da etapa encerra as dispensas ativas do registro, sem motivo, cada uma na trilha')]
    public function encerraNaSaidaDaEtapa(): void
    {
        $this->dispensas->grupos[6] = self::GRUPO;
        $primeira                   = $this->conceder()->executar($this->pedido(3, self::COORDENADOR, 'x'));
        $this->conceder()->executar($this->pedido(6, self::COORDENADOR, 'x'));
        $outro = new PedidoDeDispensa(3, new RegistroDispensado('com_prometheus_demandas.demanda', 9), 7, 'x');
        $this->conceder()->executar($outro);
        $this->encerrar()->executar(new PedidoDeEncerramentoDaDispensa($primeira, self::COORDENADOR, 'y'));
        $this->auditoria->eventos = [];

        $quantas = (new EncerrarDispensasDaEtapa($this->dispensas, $this->portas))->executar($this->registro(), 5);

        self::assertSame(1, $quantas);
        self::assertSame(SituacaoDaDispensa::Encerrada, $this->dispensas->porId(2)?->situacao);
        self::assertSame(SituacaoDaDispensa::Ativa, $this->dispensas->porId(3)?->situacao);
        self::assertNull($this->auditoria->unico()->motivo());
        self::assertSame(5, $this->dispensas->gravadas[2]['encerramento']?->usuarioId);
    }

    #[Test]
    #[TestDox('RN-71: o registro dispensado e as portas recusam contexto vazio e número que não é de registro')]
    public function recusaRegistroInvalido(): void
    {
        foreach ([['', 1], ['x', 0]] as [$contexto, $id]) {
            try {
                new RegistroDispensado($contexto, $id);
                self::fail('aceitou ' . $contexto . '.' . $id);
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(\InvalidArgumentException::class);
        new PortasDaDispensa($this->auditoria, $this->transacao, new RelogioParado('2026-12-11'), '');
    }

    private function conceder(): ConcederDispensa
    {
        return new ConcederDispensa($this->dispensas, $this->dispensas, $this->portas);
    }

    private function encerrar(): EncerrarDispensa
    {
        return new EncerrarDispensa($this->dispensas, $this->dispensas, $this->portas);
    }

    private function registro(): RegistroDispensado
    {
        return new RegistroDispensado('com_prometheus_prospeccoes.prospeccao', 9);
    }

    private function pedido(int $requisito, int $usuario, string $motivo): PedidoDeDispensa
    {
        return new PedidoDeDispensa($requisito, $this->registro(), $usuario, $motivo);
    }

    private function recusa(string $codigo, \Closure $acao): void
    {
        try {
            $acao();
            self::fail('esperada a recusa ' . $codigo);
        } catch (DispensaRecusada $e) {
            self::assertSame($codigo, $e->codigo);
        }
    }
}
