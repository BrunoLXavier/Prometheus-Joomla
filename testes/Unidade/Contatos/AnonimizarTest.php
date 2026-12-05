<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Contatos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Anonimizar;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;
use Prometheus\Testes\Unidade\Dubles\ContatosEmMemoria;
use Prometheus\Testes\Unidade\Dubles\Portas;

/**
 * Anonimização do contato (RD-04, decisão 7B): apaga os dados pessoais, guarda o nome em português, mantém as
 * ligações sem o cargo e audita, tudo numa transação.
 */
final class AnonimizarTest extends TestCase
{
    private const CONTEXTO = 'com_prometheus_contatos.contato';

    private ContatosEmMemoria $contatos;

    private Portas $portas;

    protected function setUp(): void
    {
        $this->contatos = new ContatosEmMemoria();
        $this->portas   = new Portas(self::CONTEXTO);
        $this->contatos->contato(5);
        $this->contatos->ligacoes[5] = [7 => 'Diretora', 9 => 'Sócia'];
        $this->portas->abrir(5, 42);
        $this->portas->transacao->participar($this->contatos);
    }

    #[Test]
    #[TestDox('RD-04: anonimiza com o nome "Contato anonimizado nº", sem e-mail, telefone, observações nem cargo')]
    public function anonimiza(): void
    {
        $this->anonimizar(5, ' pedido do titular ');

        self::assertSame([
            'nome' => 'Contato anonimizado nº 5', 'email' => '', 'telefone' => '', 'observacoes' => null,
            'finalidade' => null, 'situacao' => 'anonimizado',
        ], $this->contatos->contatos[5]);
        self::assertSame([7 => '', 9 => ''], $this->contatos->ligacoes[5]);
        self::assertSame(1, $this->portas->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RD-04: a trilha registra a anonimização com o motivo e só campos vazios no depois')]
    public function auditaSemDadoPessoalNoDepois(): void
    {
        $this->anonimizar(5, 'pedido do titular');

        $evento = $this->portas->auditoria->unico();
        self::assertSame([AcaoAuditada::ANONIMIZACAO, 5, 42], [$evento->acao, $evento->registroId, $evento->usuarioId]);
        self::assertSame('pedido do titular', $evento->motivo());
        self::assertSame(
            ['nome' => '', 'email' => '', 'telefone' => '', 'observacoes' => '', 'finalidade' => '',
                'situacao' => 'anonimizado'],
            $evento->depois()
        );
    }

    #[Test]
    #[TestDox('RD-04: com a máscara dos campos pessoais, o antes da anonimização não guarda nenhum dado pessoal')]
    public function mascaraTiraODadoPessoalDoAntes(): void
    {
        $this->anonimizar(5, 'pedido do titular');

        $pessoais = array_fill_keys(['nome', 'email', 'telefone', 'observacoes'], EventoDeAuditoria::MASCARA_PESSOAL);
        $antes    = $this->portas->auditoria->unico()->mascarado($pessoais)->antes();

        foreach (array_keys($pessoais) as $campo) {
            self::assertSame(EventoDeAuditoria::MASCARA_PESSOAL, $antes[$campo], $campo);
        }

        self::assertStringNotContainsString('exemplo.invalid', (string) json_encode($antes));
    }

    #[Test]
    #[TestDox('RD-04: o contato já anonimizado não se anonimiza de novo')]
    public function jaAnonimizado(): void
    {
        $this->contatos->contato(6, SituacaoDoContato::Anonimizado);
        $this->portas->abrir(6, 42);

        $this->expectExceptionObject(new ContatoRecusado(ContatoRecusado::ANONIMIZADO));
        $this->anonimizar(6, 'de novo');
    }

    #[Test]
    #[TestDox('RD-04: anonimizar exige motivo, contato existente e o bloqueio de quem anonimiza')]
    public function recusas(): void
    {
        $antes = $this->contatos->estado();

        foreach ([[5, ' ', MotivoVazio::class], [99, 'x', RegistroInexistente::class]] as [$id, $motivo, $classe]) {
            try {
                $this->anonimizar($id, $motivo);
                self::fail('Anonimizou ' . $id);
            } catch (\DomainException $e) {
                self::assertInstanceOf($classe, $e);
            }
        }

        $this->portas->abrir(5, 77);
        $this->expectException(SemBloqueio::class);

        try {
            $this->anonimizar(5, 'pedido do titular');
        } finally {
            self::assertSame($antes, $this->contatos->estado());
            self::assertSame([], $this->portas->auditoria->eventos);
        }
    }

    #[Test]
    #[TestDox('RD-04: se a trilha não grava, a anonimização se desfaz')]
    public function desfazSemTrilha(): void
    {
        $antes                           = $this->contatos->estado();
        $this->portas->auditoria->falhar = true;

        try {
            $this->anonimizar(5, 'pedido do titular');
            self::fail('Anonimizou sem a trilha');
        } catch (\RuntimeException) {
            self::assertSame($antes, $this->contatos->estado());
            self::assertSame(1, $this->portas->transacao->desfeitas);
        }
    }

    private function anonimizar(int $id, string $motivo): void
    {
        (new Anonimizar($this->contatos, $this->contatos, $this->portas->comuns))
            ->executar(new ComandoComMotivo($id, 42, $motivo));
    }
}
