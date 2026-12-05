<?php

namespace Prometheus\Component\Colaboradores\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A fila aberta para reordenar (RN-37, decisão 4A): a área, o tipo, a versão lida e os membros na ordem guardada. A
 * ficha só pega e devolve a reserva (check-out); a ordem nova grava pelo caso de uso ReordenarFila.
 */
class FilaModel extends ModeloDeFicha
{
    protected const string OPCAO = ColaboradoresComponent::OPCAO;

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        return $this->loadForm(self::OPCAO . '.fila', 'fila', ['control' => 'jform', 'load_data' => $loadData]);
    }

    /**
     * @param   int|null  $pk  Fila.
     *
     * @return  \stdClass|false  Com membros (ColaboradoresComponent::consulta()->membros()), cada um com a posição
     *                          na ordem automática (a partir de 0).
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item === false) {
            return false;
        }

        $componente    = Factory::getApplication()->bootComponent(self::OPCAO);
        $comFila       = (int) $item->id > 0 && $componente instanceof ColaboradoresComponent;
        $item->membros = $comFila ? $componente->consulta()->membros((int) $item->id) : [];
        $automatica    = $comFila ? array_flip($componente->ordemAutomatica((int) $item->id)) : [];

        foreach ($item->membros as $membro) {
            $membro->automatica = $automatica[(int) $membro->colaborador_id] ?? 0;
        }

        return $item;
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        return $this->getItem();
    }

    /**
     * @param   object  $record  Registro.
     *
     * @return  bool
     */
    protected function canDelete($record)
    {
        return false;
    }
}
