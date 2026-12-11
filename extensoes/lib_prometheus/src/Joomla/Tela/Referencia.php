<?php

namespace Prometheus\Biblioteca\Joomla\Tela;

use Joomla\CMS\Layout\LayoutHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Referência a um registro do sistema mostrada numa tela (ADR 0016 e 0018): o layout prometheus.registro.link da
 * biblioteca, que dá o link para consultá-lo (na página ou, de dentro de uma ficha, na janela) só a quem pode entrar
 * no componente dono.
 */
final class Referencia
{
    /**
     * @param   array{nome: string, opcao: string, ficha: string, id: int, janela?: bool, pagina?: string}  $registro
     *          nome: do registro, sem escape; opcao: componente dono (com_prometheus_<x>); ficha: a visão da ficha
     *          (empresa, contato, colaborador); id: o registro; janela: abre a consulta na janela; pagina: endereço
     *          interno da página do registro, se não for index.php?option=<opcao>&task=<ficha>.edit&id=<id>.
     *
     * @return  string  HTML escapado.
     */
    public static function link(array $registro): string
    {
        return LayoutHelper::render('prometheus.registro.link', $registro, JPATH_LIBRARIES . '/prometheus/layouts');
    }
}
