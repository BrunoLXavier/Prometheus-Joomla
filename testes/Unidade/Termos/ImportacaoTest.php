<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Termos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Component\Termos\Administrator\Aplicacao\CriacaoDoArquivo;
use Prometheus\Component\Termos\Administrator\Aplicacao\ImportarDicionario;
use Prometheus\Component\Termos\Administrator\Aplicacao\SemearDicionario;
use Prometheus\Component\Termos\Administrator\Aplicacao\TermosEmEdicao;
use Prometheus\Testes\Unidade\Dubles\DicionarioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\Portas;
use Prometheus\Testes\Unidade\Dubles\Termos;

final class ImportacaoTest extends TestCase
{
    private const CONTEXTO = 'com_prometheus_termos.termo';

    private const ADMIN = 42;

    private Portas $portas;

    private DicionarioEmMemoria $dicionario;

    private int $empresa;

    private int $daTela;

    protected function setUp(): void
    {
        $this->portas     = new Portas(self::CONTEXTO);
        $this->dicionario = new DicionarioEmMemoria($this->portas->bloqueio, self::CONTEXTO);
        $this->empresa    = $this->dicionario->guardar(Termos::termo('empresa', 'Empresa', ['cliente']));
        $this->daTela     = $this->dicionario->guardar(Termos::termo('fornecedor', 'Fornecedor ficticio'));
    }

    #[Test]
    #[TestDox('RF-I18N-005: importar cria os termos novos, acrescenta sinônimos e nenhum termo criado na tela some')]
    public function importaSemApagar(): void
    {
        $plano = $this->importar()->aplicar($this->arquivo(), self::ADMIN);

        self::assertSame(1, $plano->mantidos);
        self::assertSame(['cliente', 'freguês'], $this->dicionario->sinonimosDe($this->empresa)->de('pt-BR'));
        self::assertSame('Fornecedor ficticio', $this->dicionario->termos[$this->daTela]->termo('pt-BR'));
        self::assertNotNull($this->dicionario->idDe('prospeccao'));
        self::assertSame(
            [AcaoAuditada::CRIACAO, AcaoAuditada::ALTERACAO],
            array_map(fn ($e) => $e->acao, $this->portas->auditoria->eventos)
        );
        $criacao = $this->portas->auditoria->eventos[0];
        self::assertSame(['codigo' => 'prospeccao', 'termo_pt_br' => 'Prospecção'], $criacao->depois());
        self::assertSame([$this->empresa], $this->dicionario->devolvidos);
        self::assertNull($this->portas->bloqueio->de(self::CONTEXTO, $this->empresa));
    }

    #[Test]
    #[TestDox('RF-BAS-004: a prévia recusa a importação que mexe em termo em edição por outra pessoa')]
    public function recusaTermoEmEdicao(): void
    {
        $posse = new Posse(7, new \DateTimeImmutable(), null);
        $this->portas->bloqueio->abrir(self::CONTEXTO, $this->empresa, $posse);

        try {
            $this->importar()->previa($this->arquivo(), self::ADMIN);
            self::fail('Importou termo em edição por outra pessoa');
        } catch (TermosEmEdicao $e) {
            self::assertSame(['empresa' => $posse], $e->termos);
        }

        self::assertSame([], $this->portas->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-BAS-007: o termo que quem importa já tem aberto recebe os sinônimos e continua aberto')]
    public function termoAbertoPorQuemImporta(): void
    {
        $this->portas->abrir($this->empresa, self::ADMIN);

        $this->importar()->aplicar($this->arquivo(), self::ADMIN);

        self::assertSame(['cliente', 'freguês'], $this->dicionario->sinonimosDe($this->empresa)->de('pt-BR'));
        self::assertSame(self::ADMIN, $this->portas->bloqueio->de(self::CONTEXTO, $this->empresa)?->usuarioId);
    }

    #[Test]
    #[TestDox('RF-I18N-005: a semente cria só os termos que nunca semeou e não recria o que o Administrador apagou')]
    public function semeiaUmaVez(): void
    {
        $semente = new SemearDicionario(
            $this->dicionario,
            new CriacaoDoArquivo($this->dicionario, $this->portas->comuns),
            $this->portas->transacao
        );

        self::assertSame(1, $semente->executar($this->arquivo()));
        self::assertSame(['empresa' => true, 'prospeccao' => true], $this->dicionario->semeados);
        self::assertSame(0, $this->portas->auditoria->eventos[0]->usuarioId);

        unset($this->dicionario->termos[(int) $this->dicionario->idDe('prospeccao')]);

        self::assertSame(0, $semente->executar($this->arquivo()));
        self::assertNull($this->dicionario->idDe('prospeccao'));
    }

    private function importar(): ImportarDicionario
    {
        return new ImportarDicionario($this->dicionario, $this->portas->comuns);
    }

    /**
     * @return  list<\Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario>
     */
    private function arquivo(): array
    {
        return [Termos::termo('empresa', 'Empresa', ['freguês']), Termos::termo('prospeccao', 'Prospecção')];
    }
}
