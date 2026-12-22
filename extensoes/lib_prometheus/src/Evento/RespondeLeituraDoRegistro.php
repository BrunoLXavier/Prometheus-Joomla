<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Ficha\RegraDaFicha;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A resposta do dono à LeituraDoRegistroEvent (OuveLeituraDoRegistro): a constante FICHAS_COM_HISTORICO lista as
 * entidades (<opção>.<entidade>) cuja ficha tem a aba Histórico, e quem responde é o controlador da ficha
 * (<Entidade>Controller), pela mesma regra com que ele a abre (RegraDaFicha::abreAFicha()).
 */
trait RespondeLeituraDoRegistro
{
    public function leituraDoRegistro(LeituraDoRegistroEvent $event): void
    {
        [$opcao, $entidade] = explode('.', $event->getContexto() . '.', 3);

        if ($opcao !== static::OPCAO || !\in_array($entidade, static::FICHAS_COM_HISTORICO, true)) {
            return;
        }

        $app = Factory::getApplication();

        // A regra do controlador lê quem está na sessão: a pergunta por outra pessoa não se responde com ela.
        if ((int) $app->getIdentity()?->id !== (int) $event->getUsuario()->id) {
            $event->addResult(false);

            return;
        }

        $controlador = $this->getMVCFactory()
            ->createController(ucfirst($entidade), 'Administrator', [], $app, $app->getInput());

        $event->addResult(
            $controlador instanceof RegraDaFicha && $controlador->abreAFicha($event->getIdDoRegistro())
        );
    }
}
