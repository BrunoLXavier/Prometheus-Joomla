<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das fichas das Regras: o formulário de mesmo nome, os campos que não mudam depois de criados e nenhuma exclusão
 * pela tarefa padrão.
 */
abstract class FichaDasRegras extends ModeloDeFicha
{
    protected const string OPCAO = RegrasComponent::OPCAO;

    /**
     * Formulário em forms/ e entidade da ficha (parametro, requisito).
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
                // Só leitura na tela e fora dos dados gravados: o filtro "unset" tira o campo do que vai para a tabela.
                $form->setFieldAttribute($campo, 'readonly', 'true');
                $form->setFieldAttribute($campo, 'required', 'false');
                $form->setFieldAttribute($campo, 'filter', 'unset');
            }
        }

        return $form;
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
}
