<?php

namespace Prometheus\Biblioteca\Joomla\Config;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Padrões das Opções de um componente, lidos do config.xml: o instalador do Joomla não os grava, e sem eles o fluxo de
 * trabalho nasce desligado (ADR 0012). O script do pacote os grava só onde o Administrador ainda não mudou nada.
 */
final class PadroesDoConfig
{
    /**
     * @param   string  $caminhoConfigXml  Caminho do config.xml do componente.
     *
     * @return  array<string, string>  Nome do campo => padrão; fora os campos do tipo rules (Permissões) e os de dentro
     *                                 de um subformulário.
     *
     * @throws  \RuntimeException  Arquivo ausente ou XML inválido: quem chama decide, sem abortar a instalação.
     */
    public static function ler(string $caminhoConfigXml): array
    {
        $errosAntes = libxml_use_internal_errors(true);
        $xml        = is_file($caminhoConfigXml) ? simplexml_load_file($caminhoConfigXml) : false;
        libxml_clear_errors();
        libxml_use_internal_errors($errosAntes);

        if ($xml === false) {
            throw new \RuntimeException($caminhoConfigXml);
        }

        $padroes = [];
        $campos  = $xml->xpath('//field[@name and @default and not(@type="rules") and not(ancestor::field)]') ?: [];

        foreach ($campos as $campo) {
            $padroes[(string) $campo['name']] = (string) $campo['default'];
        }

        return $padroes;
    }
}
