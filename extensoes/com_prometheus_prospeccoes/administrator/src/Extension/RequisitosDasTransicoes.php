<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Evento\RequisitoDaTransicao;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Biblioteca\Evento\RequisitosDaTransicaoEvent;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\FotoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaProposta;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaSolucaoTecnica;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaTriagem;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoAceite;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoComercial;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoEncerramento;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os requisitos das transições que as Prospecções conferem, juntos: a seção de cada um, se está cumprido no registro
 * gravado e aonde leva o "→ Ir" da recusa. O requisito que não se aplica (RN-12, a visita on-line) e o que a trilha
 * simplificada dispensa (a marca do requisito nas Regras, RN-67) contam como cumpridos, com o motivo na linha que
 * explica, que o quadro mostra entre os feitos; nenhuma dispensa se cria.
 */
final class RequisitosDasTransicoes
{
    /** Código do requisito => seção da ficha onde se cumpre. */
    public const SECOES = RequisitosDaTriagem::SECOES + RequisitosDaApresentacao::SECOES
        + RequisitosDoEncerramento::SECOES + RequisitosDaSolucaoTecnica::SECOES + RequisitosDoComercial::SECOES
        + RequisitosDaProposta::SECOES + RequisitosDoAceite::SECOES;

    /** Código => campo da janela de onde a gravação veio, aonde leva o "→ Ir" da recusa. */
    private const CAMPOS = RequisitosDoEncerramento::CAMPOS + RequisitosDoAceite::CAMPOS;

    /** O motivo do requisito dispensado pela trilha simplificada. */
    public const TRILHA = 'COM_PROMETHEUS_PROSPECCOES_FEITO_TRILHA';

    /** Requisito => o motivo por que não se aplica. */
    private const NAO_SE_APLICA = [
        RequisitosDaApresentacao::VISITA_E_AMBIENTES =>
            'COM_PROMETHEUS_PROSPECCOES_FEITO_VISITA_NAO_SE_APLICA',
        RequisitosDaSolucaoTecnica::JUSTIFICATIVA_ESTRATEGICA =>
            'COM_PROMETHEUS_PROSPECCOES_FEITO_JUSTIFICATIVA_NAO_SE_APLICA',
        RequisitosDaProposta::CLAUSULA_DE_PI =>
            'COM_PROMETHEUS_PROSPECCOES_FEITO_CLAUSULA_NAO_SE_APLICA',
    ];

    /** Os que não se aplicam e que o quadro nem mostra (a cláusula com o potencial fora de Sim, decisão 9D). */
    public const OCULTOS_QUANDO_NAO_SE_APLICAM = [RequisitosDaProposta::CLAUSULA_DE_PI];

    /**
     * @return  array<string, bool>  Código => cumprido; nenhum sem a prospecção.
     */
    public static function cumpridos(?FotoDaProspeccao $foto): array
    {
        return $foto === null ? [] : RequisitosDaTriagem::cumpridos($foto)
            + RequisitosDaApresentacao::cumpridos($foto) + RequisitosDoEncerramento::cumpridos($foto)
            + RequisitosDaSolucaoTecnica::cumpridos($foto) + RequisitosDoComercial::cumpridos($foto)
            + RequisitosDaProposta::cumpridos($foto) + RequisitosDoAceite::cumpridos($foto);
    }

    /**
     * @return  list<string>  Os requisitos que o quadro não mostra nesta prospecção: os que não se aplicam a ela e só
     *                        existem quando se aplicam.
     */
    public static function ocultos(?FotoDaProspeccao $foto): array
    {
        return $foto === null ? [] : array_values(array_intersect(
            self::OCULTOS_QUANDO_NAO_SE_APLICAM,
            RequisitosDaProposta::naoSeAplicam($foto)
        ));
    }

    /**
     * Responde ao evento os requisitos pedidos a este componente.
     */
    public static function responder(RequisitosDaTransicaoEvent $event, int $id, ?FotoDaProspeccao $foto): void
    {
        $cumpridos = self::cumpridos($foto);
        $motivos   = self::motivos($foto, $event->getTransicao());

        foreach ($event->codigosDe(ProspeccoesComponent::OPCAO) as $codigo) {
            $motivo   = $motivos[$codigo] ?? '';
            $cumprido = $motivo !== '' || ($cumpridos[$codigo] ?? false);
            $resposta = self::resposta($id, $codigo, $cumprido, $motivo);
            $event->addResult(
                $cumprido || $codigo !== RequisitosDoComercial::VALOR_POR_FONTE || $foto === null
                    ? $resposta : $resposta->comDetalhe(self::detalheDasFontes($foto))
            );
        }
    }

    /**
     * Por que a soma das fontes não confere, com os valores na moeda base (RN-28), para a recusa da transição.
     */
    private static function detalheDasFontes(FotoDaProspeccao $foto): string
    {
        $valor  = $foto->solucaoTecnica?->valor();
        $fontes = $foto->comercial->fontes ?? [];

        if ($valor === null || $valor->valor === null) {
            return Text::_('COM_PROMETHEUS_PROSPECCOES_DETALHE_FONTES_SEM_VALOR');
        }

        $soma = $foto->comercial?->somaNaBase($valor->base);

        if ($soma === null) {
            return Text::_($fontes === []
                ? 'COM_PROMETHEUS_PROSPECCOES_DETALHE_FONTES_NENHUMA'
                : 'COM_PROMETHEUS_PROSPECCOES_DETALHE_FONTES_SEM_COTACAO');
        }

        return Text::sprintf(
            bccomp($soma, $valor->valor, 4) < 0
                ? 'COM_PROMETHEUS_PROSPECCOES_DETALHE_FONTES_MENOR' : 'COM_PROMETHEUS_PROSPECCOES_DETALHE_FONTES_MAIOR',
            DinheiroNaTela::formatar($soma, $valor->base),
            DinheiroNaTela::formatar($valor->valor, $valor->base)
        );
    }

    /**
     * @return  array<string, string>  Código => a chave do motivo por que conta como feito sem o dado.
     */
    private static function motivos(?FotoDaProspeccao $foto, int $transicao): array
    {
        if ($foto === null) {
            return [];
        }

        $naoSeAplicam = [
            ...RequisitosDaApresentacao::naoSeAplicam($foto),
            ...RequisitosDaSolucaoTecnica::naoSeAplicam($foto),
            ...RequisitosDaProposta::naoSeAplicam($foto),
        ];
        $motivos      = array_intersect_key(self::NAO_SE_APLICA, array_flip($naoSeAplicam));

        if ($foto->solucaoTecnica?->trilha->atende()) {
            $motivos = array_fill_keys(self::dispensaveisPelaTrilha($transicao), self::TRILHA) + $motivos;
        }

        return $motivos;
    }

    /**
     * @return  list<string>  Os requisitos da transição com a marca "dispensável pela trilha"; nenhum sem as Regras.
     */
    public static function dispensaveisPelaTrilha(int $transicao): array
    {
        $regras = ComponentHelper::isEnabled('com_prometheus_regras')
            ? Factory::getApplication()->bootComponent('com_prometheus_regras') : null;

        if (!$regras instanceof RegrasService) {
            return [];
        }

        $marcados = array_filter($regras->requisitos($transicao), fn (array $r) => $r['dispensavelPelaTrilha']);

        return array_values(array_map(fn (array $r) => $r['codigo'], $marcados));
    }

    /**
     * O requisito do encerramento e o do aceite vão ao campo, na janela de onde a decisão ou o aceite foi gravado; os
     * outros, à pendência no quadro da ficha, onde fica o "Preencher".
     */
    public static function link(int $id, string $codigo): string
    {
        $campo = self::CAMPOS[$codigo] ?? '';

        return $campo !== '' ? '#jform_' . $campo
            : 'index.php?option=' . ProspeccoesComponent::OPCAO . '&view=ficha&id=' . $id . '#prometheus-requisito-'
                . $codigo;
    }

    /**
     * A resposta ao evento dos requisitos: o texto, o ⓘ e a linha que explica (ou, no que conta como feito sem o
     * dado, o motivo), nos três idiomas.
     */
    public static function resposta(int $id, string $codigo, bool $cumprido, string $motivo = ''): RequisitoDaTransicao
    {
        $chave      = ChavesDosTextos::REQUISITOS[$codigo] ?? '';
        $explicacao = $motivo !== '' ? $motivo : ChavesDosTextos::explicacao($codigo);

        return (new RequisitoDaTransicao(
            $codigo,
            $chave === '' ? $codigo : Text::_($chave),
            $cumprido,
            self::link($id, $codigo)
        ))->comDica($chave === '' ? '' : Text::_($chave . '_DICA'))
            ->comExplicacao($explicacao === '' ? '' : Text::_($explicacao));
    }
}
