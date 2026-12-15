<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Evento\RequisitoDaTransicao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\FotoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaTriagem;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoEncerramento;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os requisitos das transições que as Prospecções conferem, juntos: a seção de cada um, se está cumprido no registro
 * gravado e aonde leva o "→ Ir" da recusa.
 */
final class RequisitosDasTransicoes
{
    /** Código do requisito => seção da ficha onde se cumpre. */
    public const SECOES = RequisitosDaTriagem::SECOES + RequisitosDaApresentacao::SECOES
        + RequisitosDoEncerramento::SECOES;

    /**
     * @return  array<string, bool>  Código => cumprido; nenhum sem a prospecção.
     */
    public static function cumpridos(?FotoDaProspeccao $foto): array
    {
        return $foto === null ? [] : RequisitosDaTriagem::cumpridos($foto)
            + RequisitosDaApresentacao::cumpridos($foto) + RequisitosDoEncerramento::cumpridos($foto);
    }

    /**
     * O requisito do encerramento vai ao campo, na janela da seção, de onde a decisão foi gravada; os outros, à
     * pendência no quadro da ficha, onde fica o "Preencher".
     */
    public static function link(int $id, string $codigo): string
    {
        $campo = RequisitosDoEncerramento::CAMPOS[$codigo] ?? '';

        return $campo !== '' ? '#jform_' . $campo
            : 'index.php?option=' . ProspeccoesComponent::OPCAO . '&view=ficha&id=' . $id . '#prometheus-requisito-'
                . $codigo;
    }

    /**
     * A resposta ao evento dos requisitos: o texto, o ⓘ e a linha que explica, nos três idiomas.
     */
    public static function resposta(int $id, string $codigo, bool $cumprido): RequisitoDaTransicao
    {
        $chave      = ChavesDosTextos::REQUISITOS[$codigo] ?? '';
        $explicacao = ChavesDosTextos::explicacao($codigo);

        return (new RequisitoDaTransicao(
            $codigo,
            $chave === '' ? $codigo : Text::_($chave),
            $cumprido,
            self::link($id, $codigo)
        ))->comDica($chave === '' ? '' : Text::_($chave . '_DICA'))
            ->comExplicacao($explicacao === '' ? '' : Text::_($explicacao));
    }
}
