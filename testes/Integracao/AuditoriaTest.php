<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

/**
 * Trilha de auditoria e histórico de status gravados no banco pelo com_prometheus_auditoria.
 */
final class AuditoriaTest extends TesteComBanco
{
    private const CONTEXTO = 'com_prometheus_configuracao.valor';

    #[Test]
    #[TestDox('RD-12: a alteração grava antes e depois só dos campos que mudaram, em JSON com acentos')]
    public function gravaAntesEDepois(): void
    {
        $evento = (new EventoDeAuditoria(self::CONTEXTO, 901, AcaoAuditada::ALTERACAO, self::admin()))
            ->comValores(
                ['rotulo_pt_br' => 'Médio', 'ordem' => 1, 'modified' => '2026-12-03 10:00:00'],
                ['rotulo_pt_br' => 'Médio porte', 'ordem' => '1', 'modified' => '2026-12-04 10:00:00']
            );

        self::componente(AuditoriaComponent::class)->registrarMudanca($evento);

        $gravado = $this->eventos(self::CONTEXTO, 901)[0];
        self::assertSame('{"rotulo_pt_br":"Médio"}', $gravado->antes);
        self::assertSame('{"rotulo_pt_br":"Médio porte"}', $gravado->depois);
        self::assertSame([AcaoAuditada::ALTERACAO, self::admin()], [$gravado->acao, (int) $gravado->usuario_id]);
        self::assertNull($gravado->motivo);
    }

    #[Test]
    #[TestDox('RD-12: gravar sem mudar nada não entra na trilha')]
    public function semMudancaNaoGrava(): void
    {
        $evento = (new EventoDeAuditoria(self::CONTEXTO, 902, AcaoAuditada::ALTERACAO, self::admin()))
            ->comValores(['ordem' => 1], ['ordem' => 1]);

        self::componente(AuditoriaComponent::class)->registrarMudanca($evento);

        self::assertSame([], $this->eventos(self::CONTEXTO, 902));
    }

    #[Test]
    #[TestDox('RD-06: o instante do evento é gravado em UTC')]
    public function instanteEmUtc(): void
    {
        (new AuditoriaJoomla($this->db, new RelogioDoSistema()))
            ->registrar(new EventoDeAuditoria(self::CONTEXTO, 903, AcaoAuditada::CRIACAO, self::admin()));

        $criado = new \DateTimeImmutable($this->eventos(self::CONTEXTO, 903)[0]->criado, new \DateTimeZone('UTC'));
        self::assertLessThan(60, abs(time() - $criado->getTimestamp()));
    }

    #[Test]
    #[TestDox('RN-73: a mudança de status grava o histórico e a trilha juntos')]
    public function historicoDeStatus(): void
    {
        $mudanca = (new MudancaDeStatus(self::CONTEXTO, 904, 7, self::admin()))->entre(1, 2);

        self::componente(AuditoriaComponent::class)->registrarMudancaDeStatus($mudanca);

        $historico = $this->db->setQuery(
            'SELECT * FROM #__prometheus_auditoria_status_historico WHERE registro_id = 904'
        )->loadObject();
        self::assertSame([1, 2, 7, self::admin()], [
            (int) $historico->de_estagio_id, (int) $historico->para_estagio_id, (int) $historico->transicao_id,
            (int) $historico->usuario_id,
        ]);
        self::assertSame(AcaoAuditada::MUDANCA_DE_STATUS, $this->eventos(self::CONTEXTO, 904)[0]->acao);
    }

    #[Test]
    #[TestDox('RN-73: se a trilha não grava, o histórico de status também não fica')]
    public function historicoSemTrilhaSeDesfaz(): void
    {
        // Uma tabela temporária com o nome da trilha a esconde só nesta conexão; ao contrário do RENAME TABLE, criar
        // e apagar tabela temporária não confirma a transação do teste.
        $this->db->setQuery('CREATE TEMPORARY TABLE #__prometheus_auditoria_evento (id INT NOT NULL)')->execute();

        try {
            self::componente(AuditoriaComponent::class)
                ->registrarMudancaDeStatus((new MudancaDeStatus(self::CONTEXTO, 905, 7, self::admin()))->entre(1, 2));
            self::fail('Gravou o histórico sem a trilha');
        } catch (\RuntimeException) {
            self::assertSame(0, $this->contar('#__prometheus_auditoria_status_historico', 'registro_id = 905'));
        } finally {
            $this->db->setQuery('DROP TEMPORARY TABLE #__prometheus_auditoria_evento')->execute();
        }
    }
}
