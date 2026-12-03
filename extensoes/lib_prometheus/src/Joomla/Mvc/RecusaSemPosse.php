<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Joomla\Config\CamposDoFormulario;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Mensagem da gravação recusada por falta de posse (RF-BAS-005, ponto de atenção 1 do plano): quem edita agora, ou que
 * outra pessoa alterou o registro, e os valores atuais dele, campo a campo (os que têm rótulo no formulário do
 * contexto), como estão no banco. Campo da RN-51 (sensivel="rn51") fica de fora. Sai como HTML (a fila de mensagens
 * não escapa): rótulos e valores entram escapados.
 */
final class RecusaSemPosse
{
    /**
     * @param   Posse|null  $posse     Quem tem o registro agora; null se ninguém (então outra pessoa o alterou).
     * @param   string      $contexto  com_prometheus_<capacidade>.<entidade>.
     * @param   Table       $tabela    O registro como está no banco.
     */
    public static function mensagem(?Posse $posse, string $contexto, Table $tabela): string
    {
        Idioma::carregar();

        $motivo = $posse === null
            ? Text::_('LIB_PROMETHEUS_ERRO_ALTERADO_POR_OUTRA_PESSOA')
            : MensagemDaRecusa::de(new SemBloqueio($posse));

        return $motivo . ' ' . Text::_('LIB_PROMETHEUS_ERRO_NAO_GRAVADO') . self::valoresAtuais($contexto, $tabela);
    }

    private static function valoresAtuais(string $contexto, Table $tabela): string
    {
        $sensiveis = CamposDoFormulario::sensiveis($contexto);
        $itens     = [];

        foreach (CamposDoFormulario::rotulos($contexto) as $campo => $rotulo) {
            if ($tabela->hasField($campo) && !\in_array($campo, $sensiveis, true)) {
                $itens[] = '<li>' . self::escapar(Text::_($rotulo)) . ': '
                    . self::escapar((string) $tabela->{$campo}) . '</li>';
            }
        }

        return $itens === [] ? '' : '<ul>' . implode('', $itens) . '</ul>';
    }

    private static function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}
