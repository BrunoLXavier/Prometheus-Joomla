<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;

final class AuditoriaTest extends TestCase
{
    #[Test]
    #[TestDox('RS-08, RD-04, RN-37, RN-11, RN-35: a trilha conhece as ações da Base, contato, filas, status e troca')]
    public function acoesAuditadas(): void
    {
        self::assertEqualsCanonicalizing(
            [
                'criacao', 'alteracao', 'inativacao', 'reativacao', 'exclusao_definitiva',
                'encerramento_de_bloqueio', 'mudanca_de_status', 'permissao', 'vigencia', 'anonimizacao',
                'entrada_na_fila', 'saida_da_fila', 'reordenacao_da_fila', 'excecao_de_status', 'aviso_por_email',
                'troca_do_responsavel_pela_execucao', 'delegacao_da_conducao', 'excecao_da_fila_esgotada',
                'mudanca_de_temperatura', 'recalculo_da_temperatura',
            ],
            AcaoAuditada::todas()
        );
    }

    #[Test]
    #[TestDox('RS-08: recusa evento com ação desconhecida ou sem contexto')]
    public function recusaEventoInvalido(): void
    {
        foreach ([['com_prometheus_x.y', 'apagar'], ['', AcaoAuditada::CRIACAO]] as [$contexto, $acao]) {
            try {
                new EventoDeAuditoria($contexto, 1, $acao, 7);
                self::fail('Aceitou o evento ' . $contexto . '/' . $acao);
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    #[Test]
    #[TestDox('RD-12: o evento guarda antes, depois e motivo sem mudar o original')]
    public function guardaAntesEDepois(): void
    {
        $original = new EventoDeAuditoria('com_prometheus_x.y', 1, AcaoAuditada::ALTERACAO, 7);

        $completo = $original->comValores(['rotulo' => 'A'], ['rotulo' => 'B'])->comMotivo('ajuste');

        self::assertSame(['rotulo' => 'A'], $completo->antes());
        self::assertSame(['rotulo' => 'B'], $completo->depois());
        self::assertSame('ajuste', $completo->motivo());
        self::assertSame([], $original->antes());
        self::assertNull($original->motivo());
    }

    #[Test]
    #[TestDox('RN-51: o campo de CPF ou signatário sai mascarado no antes e no depois; vazio continua vazio')]
    public function mascaraOsCamposRestritos(): void
    {
        $evento = (new EventoDeAuditoria('com_prometheus_x.y', 1, AcaoAuditada::ALTERACAO, 7))
            ->comValores(
                ['cpf' => '000.000.000-00', 'nome' => 'Fulano', 'signatario' => null],
                ['cpf' => '', 'nome' => 'Beltrano', 'signatario' => 'Pessoa Fictícia']
            )
            ->mascarado(['cpf' => '[RN-51]', 'signatario' => '[RN-51]']);

        self::assertSame(['cpf' => '[RN-51]', 'nome' => 'Fulano', 'signatario' => null], $evento->antes());
        self::assertSame(['cpf' => '', 'nome' => 'Beltrano', 'signatario' => '[RN-51]'], $evento->depois());
    }

    #[Test]
    #[TestDox('RN-73: a mudança de status guarda de que estágio para qual, pela transição')]
    public function mudancaDeStatus(): void
    {
        $mudanca = (new MudancaDeStatus('com_prometheus_x.y', 3, 9, 7))->entre(null, 2);

        self::assertNull($mudanca->deEstagio());
        self::assertSame(2, $mudanca->paraEstagio());
        self::assertSame(9, $mudanca->transicaoId);
    }

    #[Test]
    #[TestDox('RN-73: recusa mudança de status sem registro, sem transição ou sem estágio de destino')]
    public function recusaMudancaIncompleta(): void
    {
        $casos = [
            fn () => new MudancaDeStatus('com_prometheus_x.y', 0, 9, 7),
            fn () => new MudancaDeStatus('com_prometheus_x.y', 3, 0, 7),
            fn () => new MudancaDeStatus('', 3, 9, 7),
            fn () => (new MudancaDeStatus('com_prometheus_x.y', 3, 9, 7))->entre(1, 0),
        ];

        foreach ($casos as $caso) {
            try {
                $caso();
                self::fail('Aceitou a mudança incompleta');
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    #[Test]
    #[TestDox('RN-73: a mudança de status sem estágio de destino não chega ao histórico')]
    public function mudancaSemEntreNaoTemDestino(): void
    {
        $this->expectException(\LogicException::class);

        (new MudancaDeStatus('com_prometheus_x.y', 3, 9, 7))->paraEstagio();
    }
}
