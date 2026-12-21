<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O filtro Minhas da lista (RF-PRO-002, RF-ACO-001): as prospecções em que o colaborador da conta é o Líder ou o
 * responsável pela execução, ou que a própria conta registrou. O colaborador vem do serviço dos Colaboradores; a conta
 * que não é de um colaborador ativo vê só as que registrou.
 */
final class MinhasNaConsulta
{
    /** O valor do filtro que restringe a lista; vazio mostra todas. */
    public const SO_AS_MINHAS = 'so_minhas';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function filtrar(QueryInterface $consulta, string $filtro): void
    {
        if ($filtro !== self::SO_AS_MINHAS) {
            return;
        }

        $db            = $this->db;
        $contaId       = (int) Factory::getApplication()->getIdentity()->id;
        $colaboradorId = $this->colaboradorDaConta($contaId);
        $condicoes     = [$db->quoteName('a.created_by') . ' = ' . $contaId];

        if ($colaboradorId > 0) {
            $condicoes[] = $db->quoteName('a.lider_id') . ' = ' . $colaboradorId;
            $condicoes[] = $db->quoteName('a.responsavel_execucao_id') . ' = ' . $colaboradorId;
        }

        $consulta->where($contaId > 0 ? '(' . implode(' OR ', $condicoes) . ')' : '1 = 0');
    }

    private function colaboradorDaConta(int $contaId): int
    {
        $servico = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        if (!$servico instanceof ColaboradoresService) {
            return 0;
        }

        $id = $servico->doUsuario($contaId);

        return $id > 0 && ($servico->colaborador($id)['situacao'] ?? '') === 'ativo' ? $id : 0;
    }
}
