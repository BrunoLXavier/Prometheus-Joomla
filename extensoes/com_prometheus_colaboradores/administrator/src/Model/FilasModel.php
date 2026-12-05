<?php

namespace Prometheus\Component\Colaboradores\Administrator\Model;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Filas por área (RN-37, decisão 3A): as duas filas da área escolhida (a primeira área ativa, se nenhuma), cada uma
 * com os membros na ordem guardada. Sem paginação: a fila inteira é a lista.
 */
class FilasModel extends ModeloDeLista
{
    protected const string OPCAO = ColaboradoresComponent::OPCAO;

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering, $direction);

        // O getState() aqui chamaria o populateState() de novo: o estado ainda não está marcado como montado.
        if ((string) $this->state->get('filter.area') === '') {
            $fonte = Fontes::dosCampos();
            $ativa = $fonte === null ? [] : $fonte->valoresAtivos('area');
            $this->setState('filter.area', $ativa === [] ? '' : $ativa[0]->codigo());
        }
    }

    /**
     * @return  array<string, \stdClass|null>  Tipo => a fila (id, versao, checked_out, checked_out_time, limite da
     *                                         carga e membros, cada um com a carga);
     *                                         null se a área ainda não tem aquela fila.
     */
    public function getItems()
    {
        $area       = (string) $this->getState('filter.area');
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);
        $filas      = [];

        foreach (array_keys(ColaboradoresComponent::TIPOS_DE_FILA) as $tipo) {
            $fila = $area !== '' && $componente instanceof ColaboradoresComponent
                ? $componente->consulta()->fila($area, $tipo)
                : null;

            if ($fila !== null) {
                $fila->membros = $componente->consulta()->membros((int) $fila->id);
                $fila->limite  = $componente->limites()[$tipo] ?? null;
                $cargas        = $componente->cargas(
                    array_map(fn (\stdClass $m) => (int) $m->colaborador_id, $fila->membros)
                );

                foreach ($fila->membros as $membro) {
                    $membro->carga = $cargas[(int) $membro->colaborador_id][$tipo] ?? null;
                }
            }

            $filas[$tipo] = $fila;
        }

        return $filas;
    }
}
