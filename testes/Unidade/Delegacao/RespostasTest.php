<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Delegacao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\PedidoDeDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada as R;

final class RespostasTest extends TestCase
{
    private const P = CenarioDaDelegacao::PROSPECCAO;

    private const DESIGNADO = 131;

    private const QUEM_DELEGOU = 5;

    private CenarioDaDelegacao $cenario;

    private int $id;

    protected function setUp(): void
    {
        $this->cenario = new CenarioDaDelegacao();
        $pedido        = new PedidoDeDelegacao(self::P, '', 31, '');
        $this->id      = $this->cenario->delegar()->executar($pedido, self::QUEM_DELEGOU);
        $this->cenario->auditoria->eventos = [];
    }

    #[Test]
    #[TestDox('RF-DEL-008: no aceite, quem recebeu vira o Líder da prospecção, e a resposta é auditada')]
    public function aceita(): void
    {
        $this->cenario->aceitar()->executar($this->id, self::DESIGNADO);

        self::assertSame(31, $this->cenario->vizinhos->prospeccoes[self::P]['liderId']);
        self::assertSame(Delegacao::ACEITA, $this->cenario->delegacoes->linhas[$this->id]['situacao']);
        $evento = $this->cenario->auditoria->unico();
        self::assertSame([['situacao' => 'pendente'], ['situacao' => 'aceita', 'motivo' => null]], [
            $evento->antes(), $evento->depois(),
        ]);
    }

    #[Test]
    #[TestDox('RF-DEL-008: só o designado responde; o aceite depois do cancelamento é recusado e o Líder não muda')]
    public function soODesignado(): void
    {
        Recusa::esperar($this, R::NAO_E_O_DESIGNADO, fn () => $this->cenario->aceitar()->executar($this->id, 132));
        Recusa::esperar($this, R::NAO_E_O_DESIGNADO, fn () => $this->cenario->aceitar()->executar($this->id, 0));
        Recusa::esperar($this, R::INEXISTENTE, fn () => $this->cenario->aceitar()->executar(99, self::DESIGNADO));
        $this->cenario->cancelar()->executar($this->id, 'mudou o plano', self::QUEM_DELEGOU, false);
        $aceitar = fn () => $this->cenario->aceitar()->executar($this->id, self::DESIGNADO);
        Recusa::esperar($this, R::NAO_PENDENTE, $aceitar);
        self::assertSame(30, $this->cenario->vizinhos->prospeccoes[self::P]['liderId']);
    }

    #[Test]
    #[TestDox('RF-DEL-008: o aceite na prospecção encerrada é recusado')]
    public function aceiteNaEncerrada(): void
    {
        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['encerrada' => true]);

        Recusa::esperar($this, R::ENCERRADA, fn () => $this->cenario->aceitar()->executar($this->id, self::DESIGNADO));
    }

    #[Test]
    #[TestDox('RF-DEL-008: a recusa exige motivo, mantém o Líder e avisa quem delegou')]
    public function recusa(): void
    {
        $semMotivo = fn () => $this->cenario->recusar()->executar($this->id, ' ', self::DESIGNADO);
        Recusa::esperar($this, R::SEM_MOTIVO, $semMotivo);

        $this->cenario->recusar()->executar($this->id, 'sem agenda', self::DESIGNADO);

        self::assertSame(30, $this->cenario->vizinhos->prospeccoes[self::P]['liderId']);
        self::assertSame(
            [$this->id, Delegacao::RECUSADA, 'sem agenda', self::DESIGNADO],
            $this->cenario->delegacoes->respostas[0]
        );
        self::assertContains('recusada:' . $this->id, $this->cenario->delegacoes->avisos);
    }

    #[Test]
    #[TestDox('RF-DEL-008: quem delegou cancela com motivo e o aviso sai, menos para quem cancelou')]
    public function cancelaQuemDelegou(): void
    {
        $this->cenario->cancelar()->executar($this->id, 'mudou o plano', self::QUEM_DELEGOU, false);

        self::assertSame(Delegacao::CANCELADA, $this->cenario->delegacoes->linhas[$this->id]['situacao']);
        self::assertContains('cancelada:' . $this->id . ':' . self::QUEM_DELEGOU, $this->cenario->delegacoes->avisos);
    }

    #[Test]
    #[TestDox('RF-DEL-008: só quem delegou ou a Coordenação cancela, sempre com motivo')]
    public function recusaCancelamento(): void
    {
        $cancelar = $this->cenario->cancelar();

        Recusa::esperar($this, R::NAO_PODE_CANCELAR, fn () => $cancelar->executar($this->id, 'x', 9, false));
        Recusa::esperar($this, R::SEM_MOTIVO, fn () => $cancelar->executar($this->id, '', 9, true));
        Recusa::esperar($this, R::INEXISTENTE, fn () => $cancelar->executar(99, 'x', 9, true));
        $cancelar->executar($this->id, 'pela Coordenação', 9, true);
        Recusa::esperar($this, R::NAO_PENDENTE, fn () => $cancelar->executar($this->id, 'de novo', 9, true));
    }

    #[Test]
    #[TestDox('RF-DEL-009: a sugestão não se responde como delegação')]
    public function sugestaoNaoSeResponde(): void
    {
        $this->cenario->cancelar()->executar($this->id, 'x', self::QUEM_DELEGOU, false);
        $sugestao = $this->cenario->delegacoes->inserir(['prospeccao_id' => self::P, 'area' => 'dados',
            'situacao' => Delegacao::SUGERIDA, 'origem' => Delegacao::REDIRECIONADA]);

        $aceitar = fn () => $this->cenario->aceitar()->executar($sugestao, self::DESIGNADO);
        Recusa::esperar($this, R::INEXISTENTE, $aceitar);
        Recusa::esperar($this, R::INEXISTENTE, fn () => $this->cenario->cancelar()->executar($sugestao, 'x', 1, true));
    }
}
