<?php

namespace Prometheus\Component\Auditoria\Administrator\Controller;

use Joomla\CMS\MVC\Controller\BaseController;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: exibe a trilha, o detalhe de um evento e os bloqueios ativos. O despachante exige core.manage
 * (consultar a trilha: Administrador e Coordenação, pela semente do pacote), menos no detalhe do evento, que a visão
 * confere por evento (LeituraDoHistorico); nenhuma tela grava.
 */
class DisplayController extends BaseController
{
    /**
     * Ver AuditoriaComponent::OPCAO.
     *
     * @var string
     */
    protected $option = AuditoriaComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'eventos';
}
