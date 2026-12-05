<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ColaboradorConferido;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PedidoDeColaborador;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PedidoDeReordenacao;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\FilasDasAreasJoomla;

/**
 * As filas das áreas no banco: a gravação do colaborador e a reserva da fila (RN-37; ponto de atenção 5 do plano).
 */
final class ColaboradoresTest extends TesteComBanco
{
    private const FILAS    = '#__prometheus_colaboradores_fila';
    private const POSICOES = '#__prometheus_colaboradores_fila_posicao';
    private const AREAS    = '#__prometheus_colaboradores_colaborador_area';

    private int $colaborador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->colaborador = $this->inserir('#__prometheus_colaboradores_colaborador', [
            'usuario_id' => self::admin(), 'nome' => 'Pessoa Fictícia', 'apto_conduzir' => 1,
        ]);
        $area = (object) ['colaborador_id' => $this->colaborador, 'area' => 'scf', 'principal' => 1];
        $this->db->insertObject(self::AREAS, $area);
    }

    #[Test]
    #[TestDox('RN-37: gravar colaborador que mudaria fila reservada por outra pessoa é recusado sem gravar nada')]
    public function filaReservadaRecusaSemGravar(): void
    {
        // Conferido antes da reserva, como a ficha aberta quando outra pessoa reserva a fila.
        $conferido = $this->conferir();
        $this->reservar('iac', self::admin() + 1000, 'now');

        foreach ([fn () => $this->conferir(), fn () => $this->gravarNaTransacao($conferido)] as $tentativa) {
            try {
                $tentativa();
                self::fail('Aceitou mudar a fila reservada por outra pessoa');
            } catch (FilaReservada $e) {
                self::assertSame('iac.conducao', $e->chave->texto());
            }
        }

        self::assertSame(['scf'], $this->areas());
        self::assertSame(0, $this->contar(self::POSICOES));
        self::assertSame([], $this->eventos(ColaboradoresComponent::CONTEXTO, $this->colaborador));
    }

    #[Test]
    #[TestDox('RF-BAS-005: a reserva da fila que venceu não impede; o colaborador entra no fim de cada fila nova')]
    public function reservaVencidaEntraNasFilas(): void
    {
        $this->reservar('iac', self::admin() + 1000, '-2 hours');

        $this->gravar($this->conferir());

        self::assertSame(['scf', 'iac'], $this->areas());

        foreach (['scf', 'iac'] as $area) {
            $fila = $this->fila($area);
            self::assertSame([$this->colaborador], $this->membros((int) $fila['id']), $area);
            self::assertSame(1, (int) $fila['versao'], $area);
            self::assertSame(
                AcaoAuditada::ENTRADA_NA_FILA,
                $this->eventos(ColaboradoresComponent::CONTEXTO_FILA, (int) $fila['id'])[0]->acao
            );
        }
    }

    #[Test]
    #[TestDox('RN-37: reordenar com a versão lida antes de outra gravação é recusado sem mudar a fila')]
    public function reordenarComVersaoAntiga(): void
    {
        $this->gravar($this->conferir());
        $fila = $this->fila('scf');
        $this->abrir(self::FILAS, (int) $fila['id']);
        $reordenar = self::componente(ColaboradoresComponent::class)->casos()->reordenarFila();

        try {
            $pedido = new PedidoDeReordenacao((int) $fila['id'], [$this->colaborador], 0, 'motivo');
            $reordenar->executar($pedido, self::admin());
            self::fail('Reordenou sobre versão antiga');
        } catch (FilaRecusada $e) {
            self::assertSame(FilaRecusada::VERSAO_DESATUALIZADA, $e->codigo);
        }

        self::assertSame(1, (int) $this->fila('scf')['versao']);
    }

    #[Test]
    #[TestDox('RN-37: a gravação da fila lida antes de outra mudança no banco é recusada pela versão')]
    public function gravacaoConcorrenteDaFila(): void
    {
        $filas = new FilasDasAreasJoomla($this->db);
        $lida  = $filas->porId((int) $this->fila('scf')['id']);
        $this->db->setQuery('UPDATE ' . self::FILAS . ' SET versao = versao + 1 WHERE id = ' . $lida->id)->execute();

        try {
            $filas->gravar($lida->comEntrada($this->colaborador, new \DateTimeImmutable()));
            self::fail('Gravou sobre a versão antiga');
        } catch (FilaRecusada $e) {
            self::assertSame(FilaRecusada::VERSAO_DESATUALIZADA, $e->codigo);
        }

        self::assertSame(0, $this->contar(self::POSICOES, 'fila_id = ' . $lida->id));
    }

    private function conferir(): ColaboradorConferido
    {
        $perfil = ['areas' => [['area' => 'scf', 'principal' => 1], ['area' => 'iac']]];

        return self::componente(ColaboradoresComponent::class)->casos()->conferirColaborador()->executar(
            new PedidoDeColaborador($this->colaborador, ['apto_conduzir' => 1], $perfil, false),
            self::admin()
        );
    }

    private function gravar(ColaboradorConferido $conferido): void
    {
        self::componente(ColaboradoresComponent::class)->casos()->gravarPerfil()
            ->executar($this->colaborador, self::admin(), $conferido);
    }

    private function gravarNaTransacao(ColaboradorConferido $conferido): void
    {
        self::componente(ColaboradoresComponent::class)->casos()->transacao()->executar(
            fn () => $this->gravar($conferido)
        );
    }

    private function reservar(string $area, int $usuario, string $desde): void
    {
        $this->db->setQuery(
            'UPDATE ' . self::FILAS . ' SET checked_out = ' . $usuario . ', checked_out_time = '
            . $this->db->quote(self::agora($desde)) . ' WHERE tipo = ' . $this->db->quote('conducao')
            . ' AND area = ' . $this->db->quote($area)
        )->execute();
    }

    /**
     * @return  array<string, mixed>
     */
    private function fila(string $area): array
    {
        return $this->db->setQuery(
            'SELECT * FROM ' . self::FILAS . " WHERE tipo = 'conducao' AND area = " . $this->db->quote($area)
        )->loadAssoc();
    }

    /**
     * @return  list<int>
     */
    private function membros(int $filaId): array
    {
        return array_map('intval', $this->db->setQuery(
            'SELECT colaborador_id FROM ' . self::POSICOES . ' WHERE fila_id = ' . $filaId . ' ORDER BY posicao'
        )->loadColumn());
    }

    /**
     * @return  list<string>
     */
    private function areas(): array
    {
        return $this->db->setQuery(
            'SELECT area FROM ' . self::AREAS . ' WHERE colaborador_id = ' . $this->colaborador
            . ' ORDER BY principal DESC, area'
        )->loadColumn();
    }
}
