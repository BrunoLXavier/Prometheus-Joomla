<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Colaboradores;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ColaboradorConferido;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\GravarPerfil;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\MudancaComFilas;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PedidoDeReordenacao;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PortasDasFilas;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ReordenarFila;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ReservaDasFilas;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\SincronizarFilas;
use Prometheus\Component\Colaboradores\Administrator\Dominio\AreasDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\DadosDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ListaLivre;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PosicaoNaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\TipoDeFila;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;
use Prometheus\Testes\Unidade\Dubles\BloqueioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\ColaboradoresEmMemoria;
use Prometheus\Testes\Unidade\Dubles\FilasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;
use Prometheus\Testes\Unidade\Dubles\TransacaoEmMemoria;

/**
 * As filas acompanham o colaborador e a Coordenação as reordena (RN-37, decisões 3A, 4A e 9C).
 */
final class FilasDoColaboradorTest extends TestCase
{
    private const FILA = 'com_prometheus_colaboradores.fila';

    private ColaboradoresEmMemoria $cadastro;

    private FilasEmMemoria $filas;

    private BloqueioEmMemoria $bloqueio;

    private AuditoriaEmMemoria $auditoria;

    private TransacaoEmMemoria $transacao;

    private PortasDasFilas $portas;

    protected function setUp(): void
    {
        $this->cadastro  = new ColaboradoresEmMemoria();
        $this->filas     = new FilasEmMemoria();
        $this->bloqueio  = new BloqueioEmMemoria();
        $this->auditoria = new AuditoriaEmMemoria();
        $this->transacao = new TransacaoEmMemoria();
        $this->portas    = new PortasDasFilas(
            $this->filas,
            new ReservaDasFilas($this->bloqueio, self::FILA, null),
            $this->auditoria,
            new RelogioParado('2026-12-05 12:00')
        );
        $this->transacao->participar($this->cadastro, $this->filas);
        $this->cadastro->colaborador(1, 10, 'scf', ['iac']);
        $this->filas->criar(new ChaveDaFila('scf', TipoDeFila::Conducao), [self::posicao(5)]);
    }

    #[Test]
    #[TestDox('RN-37: ao ganhar áreas, o apto a conduzir entra no fim de cada fila de condução e a entrada se audita')]
    public function entraNasFilas(): void
    {
        $this->sincronizar()->executar(1, 42);

        self::assertSame([5, 1], $this->filas->membros('scf.conducao'));
        self::assertSame([1], $this->filas->membros('iac.conducao'));
        self::assertSame([AcaoAuditada::ENTRADA_NA_FILA, AcaoAuditada::ENTRADA_NA_FILA], array_map(
            fn ($e) => $e->acao,
            $this->auditoria->eventos
        ));
        self::assertSame(['ordem' => '5'], $this->auditoria->eventos[0]->antes());
        self::assertSame(['ordem' => '5,1'], $this->auditoria->eventos[0]->depois());
    }

    #[Test]
    #[TestDox('RN-37: inativado, sai das filas com as posições recompactadas e a saída na trilha')]
    public function inativadoSai(): void
    {
        $this->sincronizar()->executar(1, 42);
        $this->auditoria->eventos = [];
        $this->cadastro->colaboradores[1]['situacao'] = 'inativo';

        $this->sincronizar()->executar(1, 42);

        self::assertSame([5], $this->filas->membros('scf.conducao'));
        self::assertSame([], $this->filas->membros('iac.conducao'));
        $acoes = array_unique(array_map(fn ($e) => $e->acao, $this->auditoria->eventos));
        self::assertSame([AcaoAuditada::SAIDA_DA_FILA], $acoes);
    }

    #[Test]
    #[TestDox('RN-37: se uma das filas afetadas está reservada por outra pessoa, nenhuma muda')]
    public function filaReservadaNaoMudaNenhuma(): void
    {
        $iac = $this->filas->criar(new ChaveDaFila('iac', TipoDeFila::Conducao), []);
        $this->bloqueio->abrir(self::FILA, $iac->id, new Posse(77, new \DateTimeImmutable(), null));

        $this->expectException(FilaReservada::class);

        try {
            $this->sincronizar()->executar(1, 42);
        } finally {
            self::assertSame(0, $this->filas->gravacoes);
            self::assertSame([], $this->auditoria->eventos);
        }
    }

    #[Test]
    #[TestDox('RN-37: reordenar exige a reserva da fila e o motivo, grava a nova ordem e audita antes e depois')]
    public function reordena(): void
    {
        $fila = $this->filaDeExecucao();
        $this->bloqueio->abrir(self::FILA, $fila->id, new Posse(42, new \DateTimeImmutable(), null));

        self::assertTrue($this->reordenar($fila->id, [2, 1], 0, 'prioridade'));

        self::assertSame([2, 1], $this->filas->membros('ms.execucao'));
        $evento = $this->auditoria->unico();
        self::assertSame([AcaoAuditada::REORDENACAO_DA_FILA, 'prioridade'], [$evento->acao, $evento->motivo()]);
        self::assertSame([['ordem' => '1,2'], ['ordem' => '2,1*']], [$evento->antes(), $evento->depois()]);
        self::assertSame(1, $this->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RN-37, decisão 9C: salvar a mesma ordem automática sem fixar não grava nem audita')]
    public function mesmaOrdemNaoGrava(): void
    {
        $fila = $this->filas->porId(1);
        $this->bloqueio->abrir(self::FILA, $fila->id, new Posse(42, new \DateTimeImmutable(), null));

        self::assertFalse($this->reordenar($fila->id, [5], 0, 'nada muda'));
        self::assertSame([0, []], [$this->filas->gravacoes, $this->auditoria->eventos]);
    }

    #[Test]
    #[TestDox('RN-37: reordenar sem a reserva ou sobre versão antiga é recusado sem mudar nada')]
    public function reordenarRecusado(): void
    {
        $fila = $this->filaDeExecucao();

        try {
            $this->reordenar($fila->id, [2, 1], 0, 'sem reserva');
            self::fail('Reordenou sem a reserva');
        } catch (SemBloqueio) {
            $this->bloqueio->abrir(self::FILA, $fila->id, new Posse(42, new \DateTimeImmutable(), null));
        }

        $this->expectExceptionObject(new FilaRecusada(FilaRecusada::VERSAO_DESATUALIZADA));

        try {
            $this->reordenar($fila->id, [2, 1], 3, 'versão antiga');
        } finally {
            self::assertSame([[1, 2], 0, []], [$this->filas->membros('ms.execucao'), $this->filas->gravacoes,
                $this->auditoria->eventos]);
        }
    }

    #[Test]
    #[TestDox('RF-ORG-003: o perfil gravado entra na trilha só com o que mudou, e as filas acompanham')]
    public function gravaPerfil(): void
    {
        $conferido = new ColaboradorConferido(
            DadosDoColaborador::de(
                ['nome' => 'Pessoa Fictícia', 'conta' => 10, 'conduzir' => true, 'executar' => false]
            ),
            AreasDoColaborador::gravadas('scf', ['iac']),
            ListaLivre::gravada(['Robótica']),
            ListaLivre::gravada([])
        );
        $contexto = 'com_prometheus_colaboradores.colaborador';
        $gravar   = new GravarPerfil($this->cadastro, $this->auditoria, $this->sincronizar(), $contexto);

        $gravar->executar(1, 42, $conferido);

        $perfil = $this->auditoria->eventos[0];
        self::assertSame(['competencias' => ''], $perfil->antes());
        self::assertSame(['competencias' => 'Robótica'], $perfil->depois());
        self::assertSame([5, 1], $this->filas->membros('scf.conducao'));

        $this->auditoria->eventos = [];
        $gravar->executar(1, 42, $conferido);
        self::assertSame([1, []], [$this->cadastro->substituicoes, $this->auditoria->eventos]);
    }

    #[Test]
    #[TestDox('RN-37: inativar e excluir levam as filas junto, na mesma transação; a exclusão tira antes de apagar')]
    public function mudancaComFilas(): void
    {
        $this->sincronizar()->executar(1, 42);
        $caso = new class ($this->filas) implements CasoComMotivo {
            /** @var list<string> Onde estava o colaborador quando o caso rodou. */
            public array $vistos = [];

            public function __construct(private readonly FilasEmMemoria $filas)
            {
            }

            public function executar(ComandoComMotivo $comando): void
            {
                $this->vistos[] = $this->filas->filasDe($comando->id) === [] ? 'fora das filas' : 'nas filas';
            }
        };

        $this->cadastro->colaboradores[1]['situacao'] = 'inativo';
        (new MudancaComFilas($caso, $this->sincronizar(), $this->transacao))
            ->executar(new ComandoComMotivo(1, 42, 'saiu'));
        self::assertSame([[5], []], [$this->filas->membros('scf.conducao'), $this->filas->membros('iac.conducao')]);

        $this->cadastro->colaboradores[1]['situacao'] = 'ativo';
        $this->sincronizar()->executar(1, 42);
        (new MudancaComFilas($caso, $this->sincronizar(), $this->transacao, true))
            ->executar(new ComandoComMotivo(1, 42, 'exclusão'));
        self::assertSame([5], $this->filas->membros('scf.conducao'));
        self::assertSame(['nas filas', 'fora das filas'], $caso->vistos);
        self::assertSame(2, $this->transacao->confirmadas);
    }

    private function filaDeExecucao(): Fila
    {
        return $this->filas->criar(
            new ChaveDaFila('ms', TipoDeFila::Execucao),
            [self::posicao(1), self::posicao(2, 9)]
        );
    }

    private function sincronizar(): SincronizarFilas
    {
        return new SincronizarFilas($this->cadastro, $this->portas);
    }

    /**
     * @param   list<int>  $ordem
     */
    private function reordenar(int $filaId, array $ordem, int $versao, string $motivo): bool
    {
        return (new ReordenarFila($this->portas, $this->transacao))
            ->executar(new PedidoDeReordenacao($filaId, $ordem, $versao, $motivo), 42);
    }

    private static function posicao(int $id, int $hora = 8): PosicaoNaFila
    {
        return new PosicaoNaFila($id, new \DateTimeImmutable(sprintf('2026-12-01 %02d:00', $hora)));
    }
}
