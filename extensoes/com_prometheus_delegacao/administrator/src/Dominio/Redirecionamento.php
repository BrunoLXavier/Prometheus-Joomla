<?php

namespace Prometheus\Component\Delegacao\Administrator\Dominio;

/**
 * O redirecionamento da condução (RF-DEL-009, RN-33): quando o questionário grava uma área principal que não é a do
 * Líder, a ficha sugere a condução aos aptos da área; o primeiro que assumir, com carga abaixo do limite, vira Líder.
 * Com a delegação pendente ou a prospecção encerrada, nada se sugere; a área trocada à mão fecha a sugestão aberta.
 */
final class Redirecionamento
{
    public static function deveAbrir(string $area, string $areaDoLider, bool $pendente, bool $encerrada): bool
    {
        return $area !== '' && $areaDoLider !== '' && $area !== $areaDoLider && !$pendente && !$encerrada;
    }

    /**
     * A sugestão aberta vale enquanto a prospecção está aberta e a área é a mesma que a sugestão levou.
     */
    public static function valeAinda(string $areaDaSugestao, string $areaAtual, bool $encerrada): bool
    {
        return $areaDaSugestao === $areaAtual && !$encerrada;
    }
}
