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
 * O filtro Minhas da lista (RF-PRO-002): só as prospecções em que o colaborador da conta é o Líder ou o responsável
 * pela execução. O colaborador vem do serviço dos Colaboradores; a conta que não é de um colaborador ativo não vê
 * nenhuma.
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
        $colaboradorId = $this->colaboradorDaConta();
        $consulta->where(
            $colaboradorId > 0
                ? '(' . $db->quoteName('a.lider_id') . ' = ' . $colaboradorId . ' OR '
                    . $db->quoteName('a.responsavel_execucao_id') . ' = ' . $colaboradorId . ')'
                : '1 = 0'
        );
    }

    private function colaboradorDaConta(): int
    {
        $app     = Factory::getApplication();
        $servico = $app->bootComponent('com_prometheus_colaboradores');

        if (!$servico instanceof ColaboradoresService) {
            return 0;
        }

        $id = $servico->doUsuario((int) $app->getIdentity()->id);

        return $id > 0 && ($servico->colaborador($id)['situacao'] ?? '') === 'ativo' ? $id : 0;
    }
}
