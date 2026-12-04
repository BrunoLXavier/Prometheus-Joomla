<?php

namespace Prometheus\Component\Pocsatelite\Administrator\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\Component;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveAbasDaFicha;
use Prometheus\Biblioteca\Evento\OuveRequisitosDaTransicao;
use Prometheus\Biblioteca\Evento\RequisitoDaTransicao;
use Prometheus\Biblioteca\Evento\RequisitosDaTransicaoEvent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Satélite da prova de conceito: acrescenta uma aba à ficha do item e impõe um requisito às transições dele, sem ler
 * as tabelas do com_prometheus_poc (recebe só o contexto e o id).
 */
final class PocsateliteComponent extends Component implements OuveAbasDaFicha, OuveRequisitosDaTransicao
{
    public const OPCAO = 'com_prometheus_pocsatelite';

    /**
     * Contexto que o satélite atende: o item do com_prometheus_poc, como o com_workflow o nomeia.
     */
    private const CONTEXTO_ATENDIDO = Contexto::POC_ITEM;

    /**
     * Onde se cumpre o requisito: as Opções do satélite.
     */
    /**
     * Códigos de requisito que o satélite sabe conferir => método da conferência. Código pedido fora da lista fica
     * sem resposta, e a regra das transições recusa ("não foi possível conferir").
     */
    private const CONFERENCIAS = ['satelite.opcao' => 'requisitoCumprido'];

    private const LINK_DO_REQUISITO = 'index.php?option=com_config&view=component&component=' . self::OPCAO;

    /**
     * @param   AbasDaFichaEvent  $event  Pedido das abas.
     *
     * @return  void
     */
    public function abasDaFicha(AbasDaFichaEvent $event): void
    {
        $usuario = Factory::getApplication()->getIdentity();

        if ($event->getContexto() !== self::CONTEXTO_ATENDIDO || !$usuario->authorise('core.manage', self::OPCAO)) {
            return;
        }

        $this->carregarIdioma();

        $html = LayoutHelper::render(
            'aba',
            [
                'idDoRegistro' => $event->getIdDoRegistro(),
                'cumprido'     => $this->requisitoCumprido(),
                'link'         => $usuario->authorise('core.options', self::OPCAO) ? self::LINK_DO_REQUISITO : '',
            ],
            JPATH_ADMINISTRATOR . '/components/' . self::OPCAO . '/layouts'
        );

        $event->addResult(new AbaDaFicha('pocsatelite', 'COM_PROMETHEUS_POCSATELITE_ABA_TITULO', 100, $html));
    }

    /**
     * Responde aos requisitos que o com_prometheus_regras lhe pede e que ele sabe conferir; o critério vale para
     * todo usuário: a regra não depende de quem pede a transição.
     *
     * @param   RequisitosDaTransicaoEvent  $event  Pedido dos requisitos.
     *
     * @return  void
     */
    public function requisitosDaTransicao(RequisitosDaTransicaoEvent $event): void
    {
        if ($event->getContexto() !== self::CONTEXTO_ATENDIDO) {
            return;
        }

        $this->carregarIdioma();

        foreach (array_intersect($event->codigosDe(self::OPCAO), array_keys(self::CONFERENCIAS)) as $codigo) {
            $event->addResult(
                new RequisitoDaTransicao(
                    $codigo,
                    Text::_('COM_PROMETHEUS_POCSATELITE_REQUISITO_DESCRICAO'),
                    $this->{self::CONFERENCIAS[$codigo]}(),
                    self::LINK_DO_REQUISITO
                )
            );
        }
    }

    /**
     * Critério da prova: uma opção do satélite. O instalador não grava o padrão (params vazio), então vale 0.
     *
     * @return  bool
     */
    private function requisitoCumprido(): bool
    {
        return (bool) ComponentHelper::getParams(self::OPCAO)->get('requisito_cumprido', 0);
    }

    /**
     * @return  void
     */
    private function carregarIdioma(): void
    {
        Factory::getApplication()->getLanguage()
            ->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
    }
}
