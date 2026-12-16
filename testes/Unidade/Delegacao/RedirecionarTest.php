<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Delegacao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\PedidoDeDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada as R;

final class RedirecionarTest extends TestCase
{
    private const P = CenarioDaDelegacao::PROSPECCAO;

    private CenarioDaDelegacao $cenario;

    protected function setUp(): void
    {
        $this->cenario = new CenarioDaDelegacao();
    }

    #[Test]
    #[TestDox('RF-DEL-009: o questionário com área diferente da do Líder abre a sugestão, uma vez só')]
    public function abre(): void
    {
        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);
        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);

        self::assertCount(1, $this->cenario->delegacoes->linhas);
        self::assertSame(Delegacao::SUGERIDA, $this->cenario->redirecionar()->aberta(self::P)['situacao'] ?? null);
        self::assertCount(1, $this->cenario->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-DEL-009: com a área do Líder, com pendente ou sem prospecção, nada se abre')]
    public function naoAbre(): void
    {
        $this->cenario->redirecionar()->depoisDoQuestionario(99, 5);
        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['area' => 'simulacao']);
        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);
        self::assertSame([], $this->cenario->delegacoes->linhas);

        $this->cenario->vizinhos->prospeccaoAberta(self::P);
        $this->cenario->delegar()->executar(new PedidoDeDelegacao(self::P, '', 31, ''), 1);
        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);
        self::assertCount(1, $this->cenario->delegacoes->linhas);
        self::assertNull($this->cenario->redirecionar()->aberta(self::P));
        self::assertNull($this->cenario->redirecionar()->aberta(99));
    }

    #[Test]
    #[TestDox('RF-DEL-009: o questionário com outra área fecha a sugestão, com o motivo do sistema, e abre a nova')]
    public function trocaDeArea(): void
    {
        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);
        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['area' => 'manufatura']);

        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);

        self::assertSame(Delegacao::CANCELADA, $this->cenario->delegacoes->linhas[1]['situacao']);
        self::assertSame('sugestao_area: manufatura', $this->cenario->delegacoes->respostas[0][2]);
        self::assertSame('manufatura', $this->cenario->delegacoes->linhas[2]['area']);
    }

    #[Test]
    #[TestDox('RF-DEL-009: a sugestão que perde a corrida para uma pendente não abre')]
    public function perdeACorrida(): void
    {
        $this->cenario->delegacoes->inserir(['prospeccao_id' => self::P, 'area' => 'dados', 'colaborador_id' => 32,
            'situacao' => Delegacao::PENDENTE, 'origem' => Delegacao::DELEGADA]);
        $this->cenario->vizinhos->colaboradores[30]['area'] = '';

        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);

        self::assertCount(1, $this->cenario->delegacoes->linhas);
    }

    #[Test]
    #[TestDox('RF-DEL-008: a prospecção encerrada cancela a pendente com o motivo do sistema e avisa o designado')]
    public function cancelamentoAutomatico(): void
    {
        $id = $this->cenario->delegar()->executar(new PedidoDeDelegacao(self::P, '', 31, ''), 1);
        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['encerrada' => true, 'nomeDoStatus' => 'Não aderente']);

        $this->cenario->redirecionar()->depoisDaMudanca(self::P, 5);

        self::assertSame(Delegacao::CANCELADA, $this->cenario->delegacoes->linhas[$id]['situacao']);
        self::assertSame(
            [$id, Delegacao::CANCELADA, 'pendente_encerrada: Não aderente', 5],
            $this->cenario->delegacoes->respostas[0]
        );
        self::assertContains('automatica:' . $id, $this->cenario->delegacoes->avisos);
    }

    #[Test]
    #[TestDox('RF-DEL-009: a mudança fecha a sugestão encerrada ou de outra área e mantém a que vale')]
    public function mudancaNaSugestao(): void
    {
        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);
        $this->cenario->redirecionar()->depoisDaMudanca(self::P, 5);
        $this->cenario->redirecionar()->depoisDaMudanca(99, 5);
        self::assertSame(Delegacao::SUGERIDA, $this->cenario->delegacoes->linhas[1]['situacao']);

        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['encerrada' => true]);
        $this->cenario->redirecionar()->depoisDaMudanca(self::P, 5);

        self::assertSame('sugestao_encerrada', $this->cenario->delegacoes->respostas[0][2]);
        self::assertSame([], $this->cenario->delegacoes->avisos);
    }

    #[Test]
    #[TestDox('RF-DEL-008: a pendente segue com a prospecção aberta; a mudança simultânea é recusada')]
    public function pendenteQueVale(): void
    {
        $id = $this->cenario->delegar()->executar(new PedidoDeDelegacao(self::P, '', 31, ''), 1);

        $this->cenario->redirecionar()->depoisDaMudanca(self::P, 5);
        self::assertSame(Delegacao::PENDENTE, $this->cenario->delegacoes->linhas[$id]['situacao']);

        $this->cenario->delegacoes->simultanea = true;
        Recusa::esperar($this, R::SIMULTANEA, fn () => $this->cenario->redirecionar()->depoisDaMudanca(self::P, 5));
    }

    #[Test]
    #[TestDox('RF-DEL-009: o primeiro apto da fila da área assume a sugestão, vira Líder e vai ao fim da fila')]
    public function assume(): void
    {
        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);

        $this->cenario->assumir()->executar(1, 132);

        self::assertSame(32, $this->cenario->vizinhos->prospeccoes[self::P]['liderId']);
        self::assertSame([31, 33, 32], $this->cenario->vizinhos->filas['dados']);
        self::assertSame(32, $this->cenario->delegacoes->linhas[1]['colaborador_id']);
        Recusa::esperar($this, R::SUGESTAO_ENCERRADA, fn () => $this->cenario->assumir()->executar(1, 131));
    }

    #[Test]
    #[TestDox('RN-34: não assume quem não é da fila, quem já é o Líder ou quem está com a carga cheia')]
    public function recusaAssumir(): void
    {
        $this->cenario->redirecionar()->depoisDoQuestionario(self::P, 5);
        $this->cenario->vizinhos->filas['dados'][] = 30;
        $this->cenario->vizinhos->conducao         = [32 => 2];
        $assumir                                   = $this->cenario->assumir();

        Recusa::esperar($this, R::NAO_APTO, fn () => $assumir->executar(1, 133));
        Recusa::esperar($this, R::NAO_APTO, fn () => $assumir->executar(1, 999));
        Recusa::esperar($this, R::JA_E_LIDER, fn () => $assumir->executar(1, 130));
        Recusa::esperar($this, R::CARGA_CHEIA, fn () => $assumir->executar(1, 132));
        Recusa::esperar($this, R::INEXISTENTE, fn () => $assumir->executar(9, 131));
        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['area' => 'manufatura']);
        Recusa::esperar($this, R::SUGESTAO_ENCERRADA, fn () => $assumir->executar(1, 131));
    }
}
