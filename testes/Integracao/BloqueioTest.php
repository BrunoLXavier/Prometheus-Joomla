<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\ExpiracaoDoBloqueio;
use Prometheus\Biblioteca\Joomla\Adaptador\LiberacaoDoBloqueioJoomla;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\PedidoDeEncerramento;
use Prometheus\Component\Auditoria\Administrator\Dominio\BloqueioJaEncerrado;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

/**
 * Bloqueio de edição sobre o check-out do Joomla, com o sinal de vida do plg_system_prometheusbloqueio e o prazo
 * do parâmetro bloqueio.expira_minutos (semente 15).
 */
final class BloqueioTest extends TesteComBanco
{
    private const CONTEXTO = 'com_prometheus_configuracao.dominio';
    private const TABELA   = '#__prometheus_configuracao_dominio';
    private const TABELAS  = [self::CONTEXTO => self::TABELA];

    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->id = $this->inserir(self::TABELA, ['codigo' => 'bloqueio_teste', 'nome_pt_br' => 'Bloqueio de teste']);
    }

    #[Test]
    #[TestDox('RF-BAS-004: o registro aberto mostra quem edita e desde quando')]
    public function quemEdita(): void
    {
        $desde = self::agora('-5 minutes');
        $this->abrir(self::TABELA, $this->id, $desde);
        $bloqueio = new BloqueioJoomla($this->db, self::TABELAS);

        $posse = $bloqueio->de(self::CONTEXTO, $this->id);

        self::assertSame(self::admin(), $posse?->usuarioId);
        self::assertSame($desde, $posse->desde?->format('Y-m-d H:i:s'));
        self::assertSame('UTC', $posse->desde->getTimezone()->getName());
        $bloqueio->exigir(self::CONTEXTO, $this->id, self::admin());
    }

    #[Test]
    #[TestDox('RF-BAS-005: sem sinal de vida além de bloqueio.expira_minutos, a escrita é recusada')]
    public function semSinalVence(): void
    {
        $this->abrir(self::TABELA, $this->id, '-20 minutes');

        $this->expectException(SemBloqueio::class);

        (new BloqueioJoomla($this->db, self::TABELAS))->exigir(self::CONTEXTO, $this->id, self::admin());
    }

    #[Test]
    #[TestDox('RF-BAS-005: o sinal de vida recente mantém o bloqueio aberto há mais tempo')]
    public function sinalDeVidaMantem(): void
    {
        $this->abrir(self::TABELA, $this->id, '-20 minutes');
        $sinal = self::agora('-1 minute');
        $this->sinal($sinal);
        $bloqueio = new BloqueioJoomla($this->db, self::TABELAS);

        $bloqueio->exigir(self::CONTEXTO, $this->id, self::admin());

        $ultimo = $bloqueio->de(self::CONTEXTO, $this->id)?->ultimoSinal;
        self::assertSame($sinal, $ultimo?->format('Y-m-d H:i:s'));
    }

    #[Test]
    #[TestDox('RF-BAS-005: o bloqueio vencido se encerra, sem o sinal, e o encerramento entra na trilha')]
    public function vencidoSeEncerra(): void
    {
        $this->abrir(self::TABELA, $this->id, '-30 minutes');
        $this->sinal('-20 minutes');
        $expiracao = new ExpiracaoDoBloqueio($this->db, self::TABELAS);

        self::assertTrue($expiracao->encerrarSeVencido(self::CONTEXTO, $this->id));

        self::assertNull($this->linha(self::TABELA, $this->id)['checked_out']);
        self::assertSame(0, $this->contar('#__prometheus_bloqueio_sinal', 'registro_id = ' . $this->id));
        $evento = $this->eventos(self::CONTEXTO, $this->id)[0];
        self::assertSame(['encerramento_de_bloqueio', 0], [$evento->acao, (int) $evento->usuario_id]);
        self::assertNotEmpty($evento->motivo);
    }

    #[Test]
    #[TestDox('RF-BAS-005: o bloqueio dentro do prazo não se encerra')]
    public function dentroDoPrazoFica(): void
    {
        $this->abrir(self::TABELA, $this->id, '-5 minutes');

        $expiracao = new ExpiracaoDoBloqueio($this->db, self::TABELAS);
        self::assertFalse($expiracao->encerrarSeVencido(self::CONTEXTO, $this->id));
        self::assertSame(self::admin(), (int) $this->linha(self::TABELA, $this->id)['checked_out']);
    }

    #[Test]
    #[TestDox('RF-BAS-006: o Administrador encerra o bloqueio com motivo, auditado; não se encerra duas vezes')]
    public function administradorEncerra(): void
    {
        $this->abrir(self::TABELA, $this->id, '-5 minutes');
        $pedido = new PedidoDeEncerramento(self::CONTEXTO, $this->id, self::admin(), 'saiu sem gravar');
        $caso   = self::componente(AuditoriaComponent::class)->encerrarBloqueio();

        $caso->executar($pedido);

        self::assertNull($this->linha(self::TABELA, $this->id)['checked_out']);
        $evento = $this->eventos(self::CONTEXTO, $this->id)[0];
        self::assertSame(['encerramento_de_bloqueio', 'saiu sem gravar'], [$evento->acao, $evento->motivo]);
        self::assertSame(self::admin(), json_decode($evento->antes, true)['em_edicao_por']);

        $this->expectException(BloqueioJaEncerrado::class);
        $caso->executar($pedido);
    }

    #[Test]
    #[TestDox('RF-BAS-006: a liberação recusa a posse que mudou desde a leitura (reaberta ou com sinal novo)')]
    public function posseQueMudouNaoSeLibera(): void
    {
        $this->abrir(self::TABELA, $this->id, '-30 minutes');
        $lida = (new BloqueioJoomla($this->db, self::TABELAS))->de(self::CONTEXTO, $this->id);
        $this->sinal('now');

        $liberacao = new LiberacaoDoBloqueioJoomla($this->db, self::TABELAS);
        self::assertFalse($liberacao->liberar(self::CONTEXTO, $this->id, $lida));
        self::assertSame(self::admin(), (int) $this->linha(self::TABELA, $this->id)['checked_out']);
    }

    private function sinal(string $quando): void
    {
        $linha = (object) [
            'contexto' => self::CONTEXTO, 'registro_id' => $this->id, 'usuario_id' => self::admin(),
            'ultimo_sinal' => self::agora($quando),
        ];
        $this->db->insertObject('#__prometheus_bloqueio_sinal', $linha);
    }
}
