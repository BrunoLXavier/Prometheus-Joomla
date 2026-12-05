<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das fichas das Empresas. O FormController confere a permissão e faz o check-out em edit(); aqui, só grava quem
 * segura o check-out (o núcleo não confere) e inativo não se edita: abre só para leitura, sem check-out, para quem
 * editaria o registro ativo, e se reativa antes (decisão 1B). Os pedidos JSON da ficha (aviso do CNPJ, buscas)
 * devolvem a resposta e encerram a requisição.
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
     * Só leitura, para quem consulta (core.manage): o inativo (decisão 1B) e, para quem não edita o ativo (o Leitor),
     * qualquer registro (especificação da entrega 2, "consultar: todos os perfis internos").
     */
    protected function abreSoParaLeitura(int $id): bool
    {
        $tabela = $this->getModel()->getTable();

        if (!$tabela->load($id) || !$this->app->getIdentity()->authorise('core.manage', $this->option)) {
            return false;
        }

        return $tabela->situacao === Situacao::Inativo->value || !$this->editaOAtivo($id);
    }

    /**
     * A permissão de editar o registro ativo (a do núcleo, sem a recusa do inativo de allowEdit()).
     */
    protected function editaOAtivo(int $id): bool
    {
        return parent::allowEdit(['id' => $id], 'id');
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
     * A permissão de gravar, conferida antes de qualquer regra do registro, para não contar a quem não pode se um CNPJ
     * ou um número já existe. O id é o da URL, o mesmo que o FormController põe nos dados (a cópia, que o zeraria, é
     * recusada pela ControladorDeFicha). A posse do registro editado o PosseDaFicha confere depois, ao gravar.
     *
     * @param   array<string, mixed>  $dados  Dados enviados.
     */
    protected function podeGravar(int $id, array $dados): bool
    {
        $pode = $id === 0 ? $this->allowAdd($dados) : $this->allowEdit(['id' => $id] + $dados, 'id');

        if (!$pode) {
            $this->setMessage(Text::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'), 'error');
            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
        }

        return $pode;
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
