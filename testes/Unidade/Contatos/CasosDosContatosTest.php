<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Contatos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ConferirContato;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ConferirReativacaoDoContato;
use Prometheus\Component\Contatos\Administrator\Aplicacao\GravarLigacoes;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PedidoDeContato;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PedidoDeVinculo;
use Prometheus\Component\Contatos\Administrator\Aplicacao\VincularContato;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;
use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;
use Prometheus\Testes\Unidade\Dubles\ContatosEmMemoria;
use Prometheus\Testes\Unidade\Dubles\Portas;

/**
 * Gravação, ligações e reativação do contato, com o cadastro em memória (RD-04, manual 7.4).
 */
final class CasosDosContatosTest extends TestCase
{
    private const CONTEXTO = 'com_prometheus_contatos.contato';
    private const CAMPOS   = ['nome' => 'Pessoa Fictícia', 'email' => 'pessoa@exemplo.invalid',
        'finalidade' => 'prospeccao_relacionamento'];

    private ContatosEmMemoria $contatos;

    private Portas $portas;

    protected function setUp(): void
    {
        $this->contatos = new ContatosEmMemoria();
        $this->portas   = new Portas(self::CONTEXTO);
        $this->contatos->empresas = [7 => true, 8 => false];
        $this->portas->transacao->participar($this->contatos);
    }

    #[Test]
    #[TestDox('RD-04: o contato novo só se liga a empresa ativa')]
    public function novoSoComEmpresaAtiva(): void
    {
        $empresas = $this->conferir(0, [['empresa_id' => 7, 'cargo' => 'Diretora']]);
        self::assertSame([7 => 'Diretora'], $empresas->cargos);

        $this->expectExceptionObject(new ContatoRecusado(ContatoRecusado::EMPRESA_INATIVA));
        $this->conferir(0, [['empresa_id' => 8]]);
    }

    #[Test]
    #[TestDox('RD-04: a ligação já gravada com empresa que ficou inativa continua; a nova é conferida')]
    public function ligacaoAntigaComEmpresaInativa(): void
    {
        $this->contatos->contato(1);
        $this->contatos->ligacoes[1] = [8 => 'Gerente'];

        self::assertSame([8 => 'Analista'], $this->conferir(1, [['empresa_id' => 8, 'cargo' => 'Analista']])->cargos);
    }

    #[Test]
    #[TestDox('RD-04: o contato anonimizado não se edita')]
    public function anonimizadoNaoSeEdita(): void
    {
        $this->contatos->contato(1, SituacaoDoContato::Anonimizado);

        $this->expectExceptionObject(new ContatoRecusado(ContatoRecusado::ANONIMIZADO));
        $this->conferir(1, []);
    }

    #[Test]
    #[TestDox('RD-04: reativa o contato sem empresa ou com uma empresa ativa; só com empresas inativas, recusa')]
    public function reativacao(): void
    {
        $conferir = new ConferirReativacaoDoContato($this->contatos, $this->contatos);
        $this->contatos->ligacoes = [1 => [], 2 => [8 => '', 7 => '']];

        $conferir->executar(1);
        $conferir->executar(2);
        $this->contatos->ligacoes[3] = [8 => ''];
        $this->expectExceptionObject(new ContatoRecusado(ContatoRecusado::SO_EMPRESAS_INATIVAS));
        $conferir->executar(3);
    }

    #[Test]
    #[TestDox('RD-04: as ligações entram na trilha com o cargo em claro; sem mudança, nada se grava')]
    public function gravaLigacoes(): void
    {
        $gravar = new GravarLigacoes($this->contatos, $this->portas->auditoria, self::CONTEXTO);
        $this->contatos->ligacoes[1] = [7 => 'Gerente'];

        $gravar->executar(1, 42, EmpresasDoContato::gravadas([7 => 'Gerente']));
        self::assertSame([], $this->portas->auditoria->eventos);

        $gravar->executar(1, 42, EmpresasDoContato::gravadas([7 => 'Diretora', 9 => '']));
        $evento = $this->portas->auditoria->unico();
        self::assertSame([AcaoAuditada::ALTERACAO, 1], [$evento->acao, $evento->registroId]);
        self::assertSame(['empresas' => '7:Gerente'], $evento->antes());
        self::assertSame(['empresas' => '7:Diretora; 9:'], $evento->depois());
        self::assertSame([7 => 'Diretora', 9 => ''], $this->contatos->ligacoes[1]);
    }

    #[Test]
    #[TestDox('RD-04: vincular o contato a uma empresa ativa exige o bloqueio, grava a ligação e audita')]
    public function vincula(): void
    {
        $this->contatos->contato(1);
        $this->portas->abrir(1, 42);

        $this->vincular(1, 7, ' Diretora ', 42);

        self::assertSame([7 => 'Diretora'], $this->contatos->ligacoes[1]);
        self::assertSame(['empresas' => '7:Diretora'], $this->portas->auditoria->unico()->depois());
        self::assertSame([[self::CONTEXTO, 1, 42]], $this->portas->bloqueio->exigidos);
    }

    #[Test]
    #[TestDox('RD-04: vincular recusa contato inexistente, inativo ou anonimizado, empresa inativa e ligação repetida')]
    public function vincularRecusa(): void
    {
        $this->contatos->contato(2, SituacaoDoContato::Inativo);
        $this->contatos->contato(3, SituacaoDoContato::Anonimizado);
        $this->contatos->contato(4);
        $this->contatos->ligacoes[4] = [7 => ''];

        self::assertSame(ContatoRecusado::INATIVO, $this->recusaDoVinculo(2, 7));
        self::assertSame(ContatoRecusado::ANONIMIZADO, $this->recusaDoVinculo(3, 7));
        self::assertSame(ContatoRecusado::EMPRESA_INATIVA, $this->recusaDoVinculo(4, 8));
        self::assertSame(ContatoRecusado::LIGADO_A_EMPRESA, $this->recusaDoVinculo(4, 7));
        $this->expectException(RegistroInexistente::class);
        $this->vincular(99, 7, '', 42);
    }

    #[Test]
    #[TestDox('RF-BAS-007: vincular sem o bloqueio do contato é recusado sem gravar')]
    public function vincularSemBloqueio(): void
    {
        $this->contatos->contato(1);
        $this->portas->abrir(1, 77);

        try {
            $this->vincular(1, 7, '', 42);
            self::fail('Vinculou sem o bloqueio');
        } catch (SemBloqueio) {
            self::assertArrayNotHasKey(1, $this->contatos->ligacoes);
            self::assertSame([], $this->portas->auditoria->eventos);
        }
    }

    /**
     * @param   list<array<string, mixed>>  $empresas
     */
    private function conferir(int $id, array $empresas): EmpresasDoContato
    {
        return (new ConferirContato($this->contatos, $this->contatos, $this->contatos))
            ->executar(new PedidoDeContato($id, self::CAMPOS, $empresas));
    }

    private function vincular(int $contato, int $empresa, string $cargo, int $usuario): void
    {
        (new VincularContato($this->contatos, $this->contatos, $this->contatos, $this->portas->comuns))
            ->executar(new PedidoDeVinculo($contato, $empresa, $cargo, $usuario));
    }

    private function recusaDoVinculo(int $contato, int $empresa): ?string
    {
        try {
            $this->vincular($contato, $empresa, '', 42);
        } catch (ContatoRecusado $e) {
            return $e->codigo;
        }

        return null;
    }
}
