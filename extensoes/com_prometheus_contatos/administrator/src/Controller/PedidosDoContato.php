<?php

namespace Prometheus\Component\Contatos\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PedidoDeVinculo;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os pedidos que chegam à ficha do contato de fora dela: a busca do contato (campo de relação, JSON) e o "Vincular
 * contato existente" da ficha da empresa.
 */
trait PedidosDoContato
{
    /** Quantas opções a busca devolve. */
    private const LIMITE_DA_BUSCA = 30;

    /**
     * Busca dos contatos ativos para o campo de relação (RelacaoField): [{value, text}]. Token na URL e quem consulta
     * contatos (core.manage).
     */
    public function buscar(): void
    {
        $this->checkToken('get');

        if (!$this->app->getIdentity()->authorise('core.manage', $this->option)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $achados = $this->componente()->buscar($this->input->getString('busca', ''), self::LIMITE_DA_BUSCA);

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo json_encode(
            array_map(fn (array $c) => ['value' => $c['id'], 'text' => $c['rotulo']], $achados),
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
        $this->app->close();
    }

    /**
     * "Vincular contato existente" (aba Contatos da ficha da empresa): o formulário da ficha da empresa, enviado aqui,
     * com o contato e o cargo escolhidos; volta à ficha da empresa, que continua aberta para quem a edita.
     */
    public function vincular(): void
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.edit', $this->option)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $empresa = (int) $this->input->getInt('empresa_id');
        $dados   = (array) $this->input->post->get('vincular', [], 'array');
        $this->setRedirect(Route::_(
            'index.php?option=com_prometheus_empresas&view=empresa&layout=edit&id=' . $empresa,
            false
        ));

        try {
            $this->componente()->vincular(new PedidoDeVinculo(
                (int) ($dados['contato_id'] ?? 0),
                $empresa,
                (string) ($dados['cargo'] ?? ''),
                (int) $this->app->getIdentity()->id
            ));
            $this->setMessage(Text::_('COM_PROMETHEUS_CONTATOS_VINCULADO'));
        } catch (\DomainException $e) {
            $this->setMessage($this->mensagemDaRecusa($e), 'error');
        }
    }
}
