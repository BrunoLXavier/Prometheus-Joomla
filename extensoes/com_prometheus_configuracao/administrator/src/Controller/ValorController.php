<?php

namespace Prometheus\Component\Configuracao\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do valor (ver FichaDoCadastro). O valor novo entra no domínio do pedido (valor.add&dominio_id=, que a lista
 * envia), nunca no da sessão, e só em domínio ativo.
 */
class ValorController extends FichaDoCadastro
{
    protected const string LISTA = 'valores';

    /**
     * @return  bool
     */
    public function add()
    {
        if (!$this->dominioAtivo((int) $this->input->getInt('dominio_id'))) {
            $this->setMessage(Text::_('COM_PROMETHEUS_CONFIGURACAO_ERRO_DOMINIO_DO_VALOR'), 'error');
            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));

            return false;
        }

        return parent::add();
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowSave($data, $key = 'id')
    {
        if ((int) ($data[$key] ?? 0) === 0 && !$this->dominioAtivo((int) ($data['dominio_id'] ?? 0))) {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_CONFIGURACAO_ERRO_DOMINIO_DO_VALOR'), 'error');

            return false;
        }

        return parent::allowSave($data, $key);
    }

    /**
     * O valor novo leva o domínio na URL da ficha, também na volta de uma gravação recusada.
     *
     * @param   int|null  $recordId  Registro.
     * @param   string    $urlVar    Nome do id na URL.
     *
     * @return  string
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
    {
        $append = parent::getRedirectToItemAppend($recordId, $urlVar);

        if ($recordId) {
            return $append;
        }

        $formulario = (array) $this->input->post->get('jform', [], 'array');
        $dominio    = (int) $this->input->getInt('dominio_id') ?: (int) ($formulario['dominio_id'] ?? 0);

        return $append . '&dominio_id=' . $dominio;
    }

    private function dominioAtivo(int $id): bool
    {
        $dominio = $this->factory->createTable('Dominio', 'Administrator');

        return $id > 0 && $dominio->load($id) && $dominio->situacao === Situacao::Ativo->value;
    }
}
