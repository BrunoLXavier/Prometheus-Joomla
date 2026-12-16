<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseDriver;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\FluxoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\Tabelas;

/**
 * A entrada (rodada 3a) com dados fictícios: Líderes nas filas, a prospecção criada pelo serviço das Prospecções (com
 * o estágio inicial do com_workflow) e as transições do quadro. Os plugins que ligam os componentes (o repasse dos
 * eventos do Prometheus e a regra das transições) entram como na requisição de verdade.
 */
trait EntradaFicticia
{
    use CadastrosFicticios;

    private const PROSPECCOES = Tabelas::PROSPECCOES;

    private static function ligarPlugins(): void
    {
        PluginHelper::importPlugin('system', 'prometheusficha');
        PluginHelper::importPlugin('workflow');
    }

    /**
     * Um colaborador apto a conduzir, com a área principal, ligado à conta dada (0: sem conta).
     */
    private function colaborador(string $nome, string $area, int $usuario = 0): int
    {
        $id = $this->inserir('#__prometheus_colaboradores_colaborador', [
            'usuario_id' => $usuario ?: null, 'nome' => $nome, 'apto_conduzir' => 1,
        ]);
        $ligacao = (object) ['colaborador_id' => $id, 'area' => $area, 'principal' => 1];
        $this->db->insertObject('#__prometheus_colaboradores_colaborador_area', $ligacao);

        return $id;
    }

    /**
     * Põe o colaborador na fila de condução da área, na posição dada.
     */
    private function naFila(int $colaborador, string $area, int $posicao): void
    {
        $fila    = (int) $this->db->setQuery(
            "SELECT id FROM #__prometheus_colaboradores_fila WHERE tipo = 'conducao' AND area = "
            . $this->db->quote($area)
        )->loadResult();
        $posicao = (object) ['fila_id' => $fila, 'colaborador_id' => $colaborador, 'posicao' => $posicao,
            'entrada' => self::agora('-1 day')];
        $this->db->insertObject('#__prometheus_colaboradores_fila_posicao', $posicao);
    }

    /**
     * @return  list<int>  Os colaboradores da fila de condução da área, na ordem.
     */
    private function fila(string $area): array
    {
        return array_map('intval', $this->db->setQuery(
            'SELECT p.colaborador_id FROM #__prometheus_colaboradores_fila_posicao p
                JOIN #__prometheus_colaboradores_fila f ON f.id = p.fila_id
                WHERE f.tipo = ' . $this->db->quote('conducao') . ' AND f.area = ' . $this->db->quote($area)
                . ' ORDER BY p.posicao'
        )->loadColumn());
    }

    /**
     * A prospecção em Triagem, criada pelo serviço das Prospecções, com a área gravada.
     */
    private function prospeccao(int $empresa, int $lider, string $area = 'scf'): int
    {
        $id     = self::prospeccoes()->criar(['empresa_id' => $empresa, 'porta_entrada' => 'porta_1',
            'lider_id' => $lider]);
        $campos = (object) ['id' => $id, 'area' => $area];
        $this->db->updateObject(self::PROSPECCOES, $campos, 'id');

        return $id;
    }

    /**
     * @param   array<string, mixed>  $campos
     */
    private function gravarNaProspeccao(int $id, array $campos): void
    {
        $linha = (object) (['id' => $id] + $campos);
        $this->db->updateObject(self::PROSPECCOES, $linha, 'id');
    }

    private function statusDe(int $id): ?string
    {
        return self::prospeccoes()->prospeccao($id)['status'] ?? null;
    }

    private function transicao(string $de, string $para): int
    {
        $db = $this->db;
        \assert($db instanceof DatabaseDriver);

        return (int) (new FluxoJoomla($db, self::prospeccoes()->estagios()))->transicaoDoQuadro($de, $para);
    }

    private function historico(int $id): int
    {
        return $this->contar(
            '#__prometheus_auditoria_status_historico',
            'contexto = ' . $this->db->quote(ProspeccoesComponent::CONTEXTO) . ' AND registro_id = ' . $id
        );
    }

    /**
     * Põe quem age (o Super User) também no grupo do perfil, só dentro da transação do teste.
     */
    private function noGrupo(string $perfil): void
    {
        $grupos = self::componente(ConfiguracaoComponent::class)->gruposDosPerfis();
        $this->comoAdministradorDoPrometheus($grupos[$perfil]);
    }

    private static function prospeccoes(): ProspeccoesComponent
    {
        return self::componente(ProspeccoesComponent::class);
    }
}
