<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Colaboradores;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Bloqueio\PrazoDoBloqueio;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ConferirColaborador;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PedidoDeColaborador;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PortasDasFilas;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ReservaDasFilas;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ColaboradorConferido;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ColaboradorRecusado;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\TipoDeFila;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;
use Prometheus\Testes\Unidade\Dubles\BloqueioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\ColaboradoresEmMemoria;
use Prometheus\Testes\Unidade\Dubles\FilasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;

/**
 * Conferência do colaborador antes de gravar: conta de acesso, domínios e filas livres (RF-ORG-003, RN-37).
 */
final class ConferirColaboradorTest extends TestCase
{
    private const FILA = 'com_prometheus_colaboradores.fila';

    private ColaboradoresEmMemoria $cadastro;

    private FilasEmMemoria $filas;

    private BloqueioEmMemoria $bloqueio;

    protected function setUp(): void
    {
        $this->cadastro = new ColaboradoresEmMemoria();
        $this->filas    = new FilasEmMemoria();
        $this->bloqueio = new BloqueioEmMemoria();
        $this->cadastro->contas = [10 => ['nome' => 'Conta Fictícia', 'interna' => true],
            11 => ['nome' => 'Convidado Fictício', 'interna' => false], 12 => ['nome' => 'Outra', 'interna' => true]];
        $this->cadastro->colaborador(1, 10, 'scf');
    }

    #[Test]
    #[TestDox('RF-ORG-003: o nome vem da conta de acesso; sem conta, do campo; o perfil sai conferido')]
    public function conferido(): void
    {
        $conferido = $this->conferir(0, ['usuario_id' => 12, 'apto_conduzir' => 1], self::perfil('iac'), true);

        self::assertSame(['Outra', 12, true], [$conferido->dados->nome, $conferido->dados->contaId,
            $conferido->dados->aptoConduzir]);
        self::assertSame(['iac'], $conferido->areas->codigos());
        self::assertSame(['Visão computacional'], $conferido->competencias->itens);

        $semConta = $this->conferir(0, ['nome' => 'Pessoa Fictícia'], self::perfil('ms'), false);
        self::assertSame('Pessoa Fictícia', $semConta->dados->nome);
    }

    #[Test]
    #[TestDox('RF-ORG-003: só o Administrador liga a conta, que tem de existir, ser interna e não ser de outro')]
    public function contaDeAcesso(): void
    {
        $recusas = [
            ColaboradorRecusado::CONTA_SO_ADMINISTRADOR => [12, false],
            ColaboradorRecusado::CONTA_INEXISTENTE      => [99, true],
            ColaboradorRecusado::CONTA_NAO_INTERNA      => [11, true],
            ColaboradorRecusado::CONTA_EM_USO           => [10, true],
        ];

        foreach ($recusas as $recusa => [$conta, $pode]) {
            self::assertSame($recusa, $this->recusa(0, ['usuario_id' => $conta], self::perfil('scf'), $pode));
        }

        self::assertSame(10, $this->conferir(1, ['usuario_id' => 10], self::perfil('scf'), false)->dados->contaId);
    }

    #[Test]
    #[TestDox('RF-ORG-003: área e setor novos têm de ser valores ativos do domínio; inativo não se edita')]
    public function dominiosEInativo(): void
    {
        self::assertSame(ColaboradorRecusado::AREA_FORA_DO_DOMINIO, $this->recusa(1, [], self::perfil('xyz'), true));
        $setor = ['areas' => [['area' => 'scf', 'principal' => 1]], 'setores' => ['z']];
        self::assertSame(ColaboradorRecusado::SETOR_FORA_DO_DOMINIO, $this->recusa(1, [], $setor, true));

        $this->cadastro->colaboradores[1]['situacao'] = 'inativo';
        self::assertSame(ColaboradorRecusado::INATIVO, $this->recusa(1, [], self::perfil('scf'), true));
    }

    #[Test]
    #[TestDox('RN-37: mudar o colaborador de fila reservada por outra pessoa é recusado antes de gravar')]
    public function filaReservadaPorOutro(): void
    {
        $fila = $this->filas->criar(new ChaveDaFila('iac', TipoDeFila::Conducao), []);
        $this->bloqueio->abrir(self::FILA, $fila->id, new Posse(77, new \DateTimeImmutable('2026-12-05 11:55'), null));

        try {
            $this->conferir(1, ['apto_conduzir' => 1], self::perfil('scf', 'iac'), true);
            self::fail('Aceitou mudar fila reservada');
        } catch (FilaReservada $e) {
            self::assertSame(['iac.conducao', 77], [$e->chave->texto(), $e->posse->usuarioId]);
        }

        self::assertSame(0, $this->filas->gravacoes);
    }

    #[Test]
    #[TestDox('RF-BAS-005: a reserva da fila vencida ou de quem grava não impede a gravação')]
    public function reservaVencidaOuPropria(): void
    {
        $fila = $this->filas->criar(new ChaveDaFila('iac', TipoDeFila::Conducao), []);
        $this->bloqueio->abrir(self::FILA, $fila->id, new Posse(77, new \DateTimeImmutable('2026-12-05 11:00'), null));
        $this->conferir(1, ['apto_conduzir' => 1], self::perfil('scf', 'iac'), true);

        $this->bloqueio->abrir(self::FILA, $fila->id, new Posse(42, new \DateTimeImmutable('2026-12-05 11:59'), null));
        $this->addToAssertionCount(1);
        $this->conferir(1, ['apto_conduzir' => 1], self::perfil('scf', 'iac'), true);
    }

    /**
     * @return  array<string, mixed>
     */
    private static function perfil(string $principal, string ...$apoio): array
    {
        return [
            'areas'        => [
                ['area' => $principal, 'principal' => 1],
                ...array_map(fn ($a) => ['area' => $a], $apoio),
            ],
            'competencias' => ['Visão computacional'],
            'setores'      => ['a'],
        ];
    }

    /**
     * @param   array<string, mixed>  $campos
     * @param   array<string, mixed>  $perfil
     */
    private function conferir(int $id, array $campos, array $perfil, bool $podeLigar): ColaboradorConferido
    {
        $prazo  = new PrazoDoBloqueio(15, new \DateTimeImmutable('2026-12-05 12:00'));
        $portas = new PortasDasFilas(
            $this->filas,
            new ReservaDasFilas($this->bloqueio, self::FILA, $prazo),
            new AuditoriaEmMemoria(),
            new RelogioParado('2026-12-05 12:00')
        );

        return (new ConferirColaborador($this->cadastro, $this->cadastro, $portas))
            ->executar(new PedidoDeColaborador($id, $campos, $perfil, $podeLigar), 42);
    }

    /**
     * @param   array<string, mixed>  $campos
     * @param   array<string, mixed>  $perfil
     */
    private function recusa(int $id, array $campos, array $perfil, bool $podeLigar): ?string
    {
        try {
            $this->conferir($id, $campos, $perfil, $podeLigar);
        } catch (ColaboradorRecusado $e) {
            return $e->codigo;
        }

        return null;
    }
}
