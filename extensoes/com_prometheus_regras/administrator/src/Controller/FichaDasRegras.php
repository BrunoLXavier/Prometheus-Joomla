<?php

namespace Prometheus\Component\Regras\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das fichas das Regras. O FormController confere core.create e core.edit e faz o check-out em edit(); aqui, só
 * grava quem segura o check-out (o núcleo não confere) e inativo não se edita: reativa-se antes.
 */
abstract class FichaDasRegras extends ControladorDeFicha
{
    protected const string OPCAO = RegrasComponent::OPCAO;

    /**
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowEdit($data = [], $key = 'id')
    {
        if (!parent::allowEdit($data, $key)) {
            return false;
        }

        $tabela = $this->getModel()->getTable();

        if ($tabela->load((int) ($data[$key] ?? 0)) && $tabela->situacao === Situacao::Inativo->value) {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_REGRAS_ERRO_INATIVO_NAO_SE_EDITA'), 'error');

            return false;
        }

        return true;
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowSave($data, $key = 'id')
    {
        $id = (int) ($data[$key] ?? 0);

        if ($id === 0) {
            return $this->allowAdd($data);
        }

        if (!$this->allowEdit($data, $key)) {
            return false;
        }

        $tabela = $this->getModel()->getTable();

        return $tabela->load($id) && (int) $tabela->checked_out === (int) $this->app->getIdentity()->id;
    }

    /**
     * Sem lote: recusa com 403 (o núcleo daria 500).
     *
     * @param   mixed  $model  Modelo.
     *
     * @return  never
     */
    public function batch($model = null)
    {
        $this->negar();
    }

    /**
     * @return  never
     *
     * @throws  NotAllowed
     */
    protected function negar(): never
    {
        throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }
}
