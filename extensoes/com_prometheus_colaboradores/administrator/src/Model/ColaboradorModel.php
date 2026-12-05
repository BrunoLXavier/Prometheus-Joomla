<?php

namespace Prometheus\Component\Colaboradores\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do colaborador (RF-ORG-003, D-18, C34): o formulário, com as áreas, as competências e os setores lidos das
 * tabelas do perfil; a conta de acesso só para leitura para quem não é o Administrador, e o nome só para leitura
 * quando vem da conta. Nenhuma exclusão pela tarefa padrão.
 */
class ColaboradorModel extends ModeloDeFicha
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
        $form = $this->loadForm(
            self::OPCAO . '.colaborador',
            'colaborador',
            ['control' => 'jform', 'load_data' => $loadData]
        );

        if (!$this->componente()->podeLigarConta($this->getCurrentUser())) {
            // Depois de uma recusa, o formulário volta com o digitado: a conta mostrada é sempre a gravada.
            $id     = (int) $form->getValue('id');
            $tabela = $this->getTable();
            $form->setValue('usuario_id', null, $id > 0 && $tabela->load($id) ? $tabela->usuario_id : '');
            $form->setFieldAttribute('usuario_id', 'readonly', 'true');
        }

        if ((int) $form->getValue('usuario_id') > 0) {
            $form->setFieldAttribute('nome', 'readonly', 'true');
        }

        return $form;
    }

    /**
     * @param   int|null  $pk  Colaborador.
     *
     * @return  \stdClass|false
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item === false) {
            return false;
        }

        $perfil             = (int) $item->id > 0
            ? $this->componente()->perfilDe((int) $item->id)
            : ['areas' => [], 'competencias' => [], 'setores' => []];
        $item->areas        = [];
        $item->competencias = $perfil['competencias'];
        $item->setores      = $perfil['setores'];

        foreach ($perfil['areas'] as $i => $area) {
            $item->areas['areas' . $i] = ['area' => $area['area'], 'principal' => (int) $area['principal']];
        }

        return $item;
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        $app   = Factory::getApplication();
        $dados = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState(self::OPCAO . '.edit.colaborador.data', [])
            : [];

        return $dados ?: $this->getItem();
    }

    /**
     * Ninguém apaga registro de negócio (RD-10): a exclusão definitiva é a tarefa excluirDefinitivamente da lista.
     *
     * @param   object  $record  Registro.
     *
     * @return  bool
     */
    protected function canDelete($record)
    {
        return false;
    }

    /**
     * @return  string|null  O nome de quem criou; null sem usuário.
     */
    public function nomeDoUsuario(int $id): ?string
    {
        $db   = $this->getDatabase();
        $nome = $id > 0 ? $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('name'))
                ->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult() : null;

        return $nome === null ? null : (string) $nome;
    }

    private function componente(): ColaboradoresComponent
    {
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);

        if (!$componente instanceof ColaboradoresComponent) {
            throw new \LogicException(self::OPCAO . ': componente inesperado');
        }

        return $componente;
    }
}
