<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\GravarLigacoes;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\GrupoDaPessoa as G;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada as R;

final class GravarLigacoesTest extends TestCase
{
    private const ID = CenarioDaProspeccao::ID;

    private const USUARIO = CenarioDaProspeccao::USUARIO;

    private CenarioDaProspeccao $cenario;

    private GravarLigacoes $gravar;

    protected function setUp(): void
    {
        $this->cenario = new CenarioDaProspeccao();
        $vizinhos      = $this->cenario->vizinhos;
        $vizinhos->cabecas[self::ID]          = ['empresa' => 5, 'lider' => 30, 'agente' => 31];
        $vizinhos->empresasGravadas[self::ID] = [['empresa' => 6, 'papel' => 'parceira']];
        $vizinhos->empresasDoContato          = [40 => [6], 41 => [9]];
        $vizinhos->colaboradoresAtivos        = [32];
        $vizinhos->contatosAtivos             = [40, 41];
        $vizinhos->empresas                   = [
            7 => ['raiz' => 'r', 'ativa' => true],
            8 => ['raiz' => 'r', 'ativa' => false],
        ];
        $this->gravar                         = new GravarLigacoes($vizinhos, $this->cenario->portasDaProspeccao);
    }

    #[Test]
    #[TestDox('RF-PRO-001, C02: cada pessoa entra com o grupo calculado e o ponto focal, e a mudança é auditada')]
    public function pessoas(): void
    {
        $this->gravar->pessoas(self::ID, [
            ['colaborador_id' => 32],
            ['contato_id' => 40, 'ponto_focal' => '1'],
            ['contato_id' => 41],
        ], self::USUARIO);

        self::assertSame([
            ['colaborador' => 32, 'contato' => 0, 'grupo' => G::ISI_SVP, 'pontoFocal' => false],
            ['colaborador' => 0, 'contato' => 40, 'grupo' => G::EMPRESA_PARCEIROS, 'pontoFocal' => true],
            ['colaborador' => 0, 'contato' => 41, 'grupo' => G::OUTROS, 'pontoFocal' => false],
        ], $this->cenario->vizinhos->pessoasGravadas[self::ID]);
        self::assertSame(['pessoas' => '[]'], $this->cenario->portas->auditoria->unico()->antes());
    }

    #[Test]
    #[TestDox('RF-PRO-001, C02: recusa pessoa repetida, sem ou com os dois lados, o Líder ou o Agente')]
    public function pessoaInvalida(): void
    {
        $linhas = [
            [['colaborador_id' => 32], ['colaborador_id' => 32]],
            [['colaborador_id' => 0, 'contato_id' => 0]],
            [['colaborador_id' => 32, 'contato_id' => 40]],
            [['colaborador_id' => 30]],
            [['colaborador_id' => 31]],
        ];

        foreach ($linhas as $linha) {
            $gravar = fn () => $this->gravar->pessoas(self::ID, $linha, self::USUARIO);
            Recusa::esperar($this, R::PESSOA_INVALIDA, $gravar);
        }

        self::assertSame([], $this->cenario->vizinhos->pessoasGravadas);
    }

    #[Test]
    #[TestDox('RF-PRO-001, C02: quem entra precisa estar ativo; quem já estava fica, mesmo inativado depois')]
    public function pessoaInativa(): void
    {
        $this->cenario->vizinhos->pessoasGravadas[self::ID] = [
            ['colaborador' => 33, 'contato' => 0, 'grupo' => G::ISI_SVP, 'pontoFocal' => false],
        ];

        Recusa::esperar($this, R::PESSOA_INATIVA, fn () => $this->gravar
            ->pessoas(self::ID, [['colaborador_id' => 34]], self::USUARIO));
        Recusa::esperar($this, R::PESSOA_INATIVA, fn () => $this->gravar
            ->pessoas(self::ID, [['contato_id' => 42]], self::USUARIO));
        $this->gravar->pessoas(self::ID, [['colaborador_id' => 33]], self::USUARIO);
        self::assertSame([], $this->cenario->portas->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-PRO-001, C10: a empresa vinculada entra ativa e com papel; a que já estava fica')]
    public function empresas(): void
    {
        $this->gravar->empresas(self::ID, [
            ['empresa_id' => 6, 'papel' => 'parceira'],
            ['empresa_id' => 7, 'papel' => ' cliente '],
        ], self::USUARIO);

        self::assertSame(
            [['empresa' => 6, 'papel' => 'parceira'], ['empresa' => 7, 'papel' => 'cliente']],
            $this->cenario->vizinhos->empresasGravadas[self::ID]
        );
        self::assertCount(1, $this->cenario->portas->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-PRO-001, C10: recusa a principal, a repetida, a sem papel, a inativa e a inexistente')]
    public function empresaInvalida(): void
    {
        $linhas = [
            [['empresa_id' => 5, 'papel' => 'x']],
            [['empresa_id' => 7, 'papel' => 'x'], ['empresa_id' => 7, 'papel' => 'y']],
            [['empresa_id' => 7, 'papel' => ' ']],
            [['empresa_id' => 8, 'papel' => 'x']],
            [['empresa_id' => 99, 'papel' => 'x']],
            [['papel' => 'x']],
        ];

        foreach ($linhas as $linha) {
            $gravar = fn () => $this->gravar->empresas(self::ID, $linha, self::USUARIO);
            Recusa::esperar($this, R::EMPRESA_INVALIDA, $gravar);
        }

        self::assertSame([], $this->cenario->portas->auditoria->eventos);
    }
}
