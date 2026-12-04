<?php

namespace Prometheus\Component\Empresas\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das fichas das Empresas: o formulário de mesmo nome, os campos que não mudam depois de criados
 * e nenhuma exclusão pela tarefa padrão.
 */
abstract class FichaDoCadastro extends ModeloDeFicha
{
    protected const string OPCAO = EmpresasComponent::OPCAO;

    /**
     * Formulário em forms/ e entidade da ficha (empresa, contrato).
     */
    protected const string FORMULARIO = '';

    /**
     * Campos que não mudam depois de criados.
     *
     * @var list<string>
     */
    protected const IMUTAVEIS = [];

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm(
            static::OPCAO . '.' . static::FORMULARIO,
            static::FORMULARIO,
            ['control' => 'jform', 'load_data' => $loadData]
        );

        // Ao salvar, o id vem em $data; ao exibir, no formulário já preenchido.
        if ((int) ($data['id'] ?? $form->getValue('id'))) {
            foreach (static::IMUTAVEIS as $campo) {
                $this->imutavel($form, $campo);
            }
        }

        return $form;
    }

    /**
     * Só leitura na tela e fora dos dados gravados: o filtro "unset" tira o campo do que vai para a tabela.
     */
    protected function imutavel(Form $form, string $campo): void
    {
        $form->setFieldAttribute($campo, 'readonly', 'true');
        $form->setFieldAttribute($campo, 'required', 'false');
        $form->setFieldAttribute($campo, 'filter', 'unset');
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        $app   = Factory::getApplication();
        $dados = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState(static::OPCAO . '.edit.' . static::FORMULARIO . '.data', [])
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
     * @return  string|null  O nome de quem criou ou alterou; null sem usuário.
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
}
