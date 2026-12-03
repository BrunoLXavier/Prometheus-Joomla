<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\SubscriberInterface;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\DinheiroEmOutraMoedaEvent;
use Prometheus\Biblioteca\Evento\OuveAbasDaFicha;
use Prometheus\Biblioteca\Evento\OuveDinheiroEmOutraMoeda;
use Prometheus\Biblioteca\Evento\OuveRequisitosDaTransicao;
use Prometheus\Biblioteca\Evento\OuveUsoDoValor;
use Prometheus\Biblioteca\Evento\RequisitosDaTransicaoEvent;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ponte entre os componentes do Prometheus: o Joomla só entrega eventos a plugins, então este plugin ouve os eventos
 * do Prometheus e os repassa aos componentes ligados que os ouvem.
 */
final class Ficha extends CMSPlugin implements SubscriberInterface
{
    private const PREFIXO = 'com_prometheus_';

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterInitialise'              => 'carregarAuditoria',
            'onAfterRoute'                   => 'carregarIdiomaDoFluxo',
            AbasDaFichaEvent::NOME           => 'abasDaFicha',
            RequisitosDaTransicaoEvent::NOME => 'requisitosDaTransicao',
            UsoDoValorEvent::NOME            => 'usoDoValor',
            DinheiroEmOutraMoedaEvent::NOME  => 'dinheiroEmOutraMoeda',
        ];
    }

    /**
     * Carrega o plugin da auditoria em toda requisição: a gravação da ACL pelo AJAX das permissões (com_config) só
     * carrega os plugins de sistema, e sem isto a mudança de permissão ficaria fora da trilha.
     *
     * @return  void
     */
    public function carregarAuditoria(): void
    {
        PluginHelper::importPlugin('content', 'prometheusauditoria', true, $this->getApplication()->getDispatcher());
    }

    /**
     * @param   AbasDaFichaEvent  $event  Pedido das abas.
     *
     * @return  void
     */
    public function abasDaFicha(AbasDaFichaEvent $event): void
    {
        foreach ($this->componentesQue(OuveAbasDaFicha::class) as $componente) {
            $componente->abasDaFicha($event);
        }
    }

    /**
     * @param   RequisitosDaTransicaoEvent  $event  Pedido dos requisitos.
     *
     * @return  void
     */
    public function requisitosDaTransicao(RequisitosDaTransicaoEvent $event): void
    {
        foreach ($this->componentesQue(OuveRequisitosDaTransicao::class) as $componente) {
            $componente->requisitosDaTransicao($event);
        }
    }

    /**
     * @param   UsoDoValorEvent  $event  Pergunta de quem usa um valor de domínio ou uma moeda.
     *
     * @return  void
     */
    public function usoDoValor(UsoDoValorEvent $event): void
    {
        foreach ($this->componentesQue(OuveUsoDoValor::class) as $componente) {
            $componente->usoDoValor($event);
        }
    }

    /**
     * @param   DinheiroEmOutraMoedaEvent  $event  Pergunta de quem guarda dinheiro fora da moeda base.
     *
     * @return  void
     */
    public function dinheiroEmOutraMoeda(DinheiroEmOutraMoedaEvent $event): void
    {
        foreach ($this->componentesQue(OuveDinheiroEmOutraMoeda::class) as $componente) {
            $componente->dinheiroEmOutraMoeda($event);
        }
    }

    /**
     * As telas do com_workflow traduzem os títulos do fluxo, dos estágios e das transições sem carregar o idioma da
     * extensão dona; os nossos ficam no .sys.ini do componente.
     *
     * @return  void
     */
    public function carregarIdiomaDoFluxo(): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('administrator') || $app->getInput()->getCmd('option') !== 'com_workflow') {
            return;
        }

        $opcao = explode('.', $app->getInput()->getCmd('extension', ''))[0];

        if (preg_match('/^' . self::PREFIXO . '[a-z0-9_]+$/', $opcao)) {
            $app->getLanguage()->load($opcao . '.sys', JPATH_ADMINISTRATOR . '/components/' . $opcao);
        }
    }

    /**
     * Componentes do Prometheus ligados que implementam a interface. Desligado no Gerenciador de Extensões fica fora,
     * porque o ComponentHelper só lista os ligados.
     *
     * @param   string  $interface  Interface do ouvinte.
     *
     * @return  object[]
     */
    private function componentesQue(string $interface): array
    {
        $componentes = [];

        foreach (array_keys(ComponentHelper::getComponents()) as $opcao) {
            if (!str_starts_with($opcao, self::PREFIXO)) {
                continue;
            }

            $componente = $this->getApplication()->bootComponent($opcao);

            if ($componente instanceof $interface) {
                $componentes[] = $componente;
            }
        }

        return $componentes;
    }
}
