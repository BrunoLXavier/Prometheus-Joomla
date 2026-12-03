<?php

namespace Prometheus\Component\Poc\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Prometheus\Component\Poc\Administrator\Aplicacao\ComandoMudarSituacao;
use Prometheus\Component\Poc\Administrator\Dominio\RegraViolada;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do item. O FormController confere core.create e core.edit e faz o check-out em edit().
 */
class ItemController extends FormController
{
    /**
     * Ver PocComponent::OPCAO.
     *
     * @var string
     */
    protected $option = PocComponent::OPCAO;

    /**
     * O inflector do Joomla é inglês: o plural de "item" não sai "itens" sozinho.
     *
     * @var string
     */
    protected $view_list = 'itens';

    /**
     * Só grava quem segura o check-out: o núcleo não confere isso ao salvar.
     *
     * @param   array   $data  Dados.
     * @param   string  $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowSave($data, $key = 'id')
    {
        if (!parent::allowSave($data, $key)) {
            return false;
        }

        $id = (int) ($data[$key] ?? 0);

        if ($id === 0) {
            return true;
        }

        $tabela = $this->getModel()->getTable();

        return $tabela->load($id) && (int) $tabela->checked_out === (int) $this->app->getIdentity()->id;
    }

    /**
     * A transição escolhida na ficha vai para o caso de uso, enquanto o item ainda está bloqueado por quem age.
     *
     * @param   BaseDatabaseModel  $model      Modelo.
     * @param   array              $validData  Dados validados.
     *
     * @return  array
     */
    protected function preSaveHook(BaseDatabaseModel $model, array $validData = []): array
    {
        $transicao = (int) ($validData['transition'] ?? 0);
        $id        = (int) ($validData['id'] ?? 0);

        if ($transicao === 0 || $id === 0) {
            return $validData;
        }

        $comando = new ComandoMudarSituacao($id, $transicao, (int) $this->app->getIdentity()->id);

        try {
            $this->app->bootComponent($this->option)->mudarSituacao()->executar($comando);
        } catch (RegraViolada $e) {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_POC_ERRO_' . $e->codigo), 'warning');
        }

        return $validData;
    }
}
