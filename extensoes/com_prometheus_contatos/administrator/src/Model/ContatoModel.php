<?php

namespace Prometheus\Component\Contatos\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do contato (RD-04): o formulário, com as empresas e os cargos lidos das ligações, e nenhuma exclusão pela
 * tarefa padrão.
 */
class ContatoModel extends ModeloDeFicha
{
    protected const string OPCAO = ContatosComponent::OPCAO;

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        return $this->loadForm(
            self::OPCAO . '.contato',
            'contato',
            ['control' => 'jform', 'load_data' => $loadData]
        );
    }

    /**
     * @param   int|null  $pk  Contato.
     *
     * @return  \stdClass|false
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item === false) {
            return false;
        }

        $id         = (int) $item->id;
        $componente = Factory::getApplication()->bootComponent(self::OPCAO);
        $empresas   = $id > 0 && $componente instanceof ContatosComponent
            ? ($componente->empresasDosContatos([$id])[$id] ?? [])
            : [];
        $linhas     = [];

        foreach ($empresas as $i => $empresa) {
            $linhas['empresas' . $i] = $empresa;
        }

        $item->empresas = $linhas;

        return $item;
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        $app   = Factory::getApplication();
        $dados = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState(self::OPCAO . '.edit.contato.data', [])
            : [];

        if ($dados) {
            return $dados;
        }

        $item = $this->getItem();

        // O Novo do campo de relação numa tela que já tem a empresa (a seção Pessoas da prospecção) a pede preenchida.
        $empresa = $app->getInput()->get('preencher', [], 'array')['empresa'] ?? 0;

        if ($item !== false && (int) $item->id === 0 && (int) $empresa > 0) {
            $item->empresas = ['empresas0' => ['empresa_id' => (int) $empresa, 'cargo' => '']];
        }

        return $item;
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
     * @return  string|null  O nome de quem criou, alterou ou anonimizou; null sem usuário.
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
