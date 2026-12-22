<?php

namespace Prometheus\Biblioteca\Evento;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A resposta do dono à LeituraDoRegistroEvent (OuveLeituraDoRegistro), para o componente cujo despachante exige
 * core.manage: a constante FICHAS_COM_HISTORICO dá, pela entidade do contexto (<opção>.<entidade>), a ação a mais que
 * o controlador exige para abrir a ficha ('' quando não exige). O registro tem de existir na tabela <Entidade>Table.
 */
trait RespondeLeituraDoRegistro
{
    public function leituraDoRegistro(LeituraDoRegistroEvent $event): void
    {
        [$opcao, $entidade] = explode('.', $event->getContexto() . '.', 3);
        $acao               = static::FICHAS_COM_HISTORICO[$entidade] ?? null;

        if ($opcao !== static::OPCAO || $acao === null) {
            return;
        }

        $usuario  = $event->getUsuario();
        $id       = $event->getIdDoRegistro();
        $registro = $this->getMVCFactory()->createTable(ucfirst($entidade), 'Administrator');

        $event->addResult(
            (bool) $usuario->authorise('core.manage', $opcao)
            && ($acao === '' || (bool) $usuario->authorise($acao, $opcao))
            && $id > 0 && $registro->load($id)
        );
    }
}
