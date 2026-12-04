<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das fichas das Empresas. O FormController confere a permissão e faz o check-out em edit(); aqui, só grava quem
 * segura o check-out (o núcleo não confere) e inativo não se edita: reativa-se antes. Os pedidos JSON da ficha
 * (aviso do CNPJ, buscas) devolvem a resposta e encerram a requisição.
 */
abstract class FichaDoCadastro extends ControladorDeFicha
{
    protected const string OPCAO = EmpresasComponent::OPCAO;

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
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_EMPRESAS_ERRO_INATIVO_NAO_SE_EDITA'), 'error');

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
     * Recusa a gravação com a mensagem, guarda o digitado e volta à ficha.
     *
     * @param   string                $mensagem  Mensagem já traduzida (HTML escapado).
     * @param   array<string, mixed>  $digitado  O formulário enviado.
     */
    protected function recusar(string $mensagem, array $digitado, int $id): bool
    {
        $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', $digitado);
        $this->setMessage($mensagem, 'error');
        $this->setRedirect($this->getRedirectUrlToItem($id ?: null, 'id'));

        return false;
    }

    /**
     * Responde em JSON e encerra a requisição.
     */
    protected function responderJson(mixed $resposta): void
    {
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->app->close();
    }

    /**
     * Os pedidos JSON da ficha: token na URL e quem consulta empresas (core.manage).
     */
    protected function conferirPedidoJson(): void
    {
        $this->checkToken('get');

        if (!$this->app->getIdentity()->authorise('core.manage', $this->option)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
