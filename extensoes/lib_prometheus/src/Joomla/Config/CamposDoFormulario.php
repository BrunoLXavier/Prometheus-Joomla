<?php

namespace Prometheus\Biblioteca\Joomla\Config;

use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que a auditoria lê do formulário de edição de um registro do Prometheus: os campos marcados sensivel="rn51"
 * (documento societário, CPF, signatário; RN-51) ou sensivel="pessoal" (dado pessoal), que entram mascarados, e o
 * rótulo de cada campo, para o detalhe do evento. O formulário do contexto com_prometheus_<capacidade>.<entidade> é
 * forms/<entidade>.xml do componente, como o AdminModel o carrega.
 */
final class CamposDoFormulario
{
    private const CONTEXTO = '/^(com_prometheus_[a-z0-9_]+)\.([a-z0-9_]+)$/';

    /**
     * @var array<string, \SimpleXMLElement|false>  Formulário de cada contexto já lido nesta requisição.
     */
    private static array $lidos = [];

    /**
     * @return  array<string, string>  Campo => máscara (a da RN-51 ou a do dado pessoal); vazio se o contexto não é do
     *                                  Prometheus ou não tem formulário.
     */
    public static function sensiveis(string $contexto): array
    {
        $xml  = self::formulario($contexto);
        $mapa = [];

        foreach ($xml === false ? [] : ($xml->xpath('//field[@name and @sensivel]') ?: []) as $campo) {
            // Valor desconhecido (erro de digitação) vale como rn51, a máscara mais restritiva: nunca falha aberta.
            $mapa[(string) $campo['name']] = (string) $campo['sensivel'] === 'pessoal'
                ? EventoDeAuditoria::MASCARA_PESSOAL
                : EventoDeAuditoria::MASCARA;
        }

        return $mapa;
    }

    /**
     * @return  array<string, string>  Campo => chave de idioma do rótulo.
     */
    public static function rotulos(string $contexto): array
    {
        $xml     = self::formulario($contexto);
        $rotulos = [];

        foreach ($xml === false ? [] : ($xml->xpath('//field[@name and @label]') ?: []) as $campo) {
            $rotulos[(string) $campo['name']] = (string) $campo['label'];
        }

        return $rotulos;
    }

    /**
     * @return  \SimpleXMLElement|null  O primeiro campo com o nome no formulário do contexto; null se não há.
     */
    public static function campo(string $contexto, string $nome): ?\SimpleXMLElement
    {
        $xml = self::formulario($contexto);

        if ($xml === false || !preg_match('/^[a-z0-9_]+$/', $nome)) {
            return null;
        }

        return ($xml->xpath('//field[@name="' . $nome . '"]') ?: [null])[0];
    }

    /**
     * O componente dono do contexto, se for do Prometheus (com_prometheus_<capacidade>); senão null.
     */
    public static function componente(string $contexto): ?string
    {
        return preg_match(self::CONTEXTO, $contexto, $partes) ? $partes[1] : null;
    }

    private static function formulario(string $contexto): \SimpleXMLElement|false
    {
        if (\array_key_exists($contexto, self::$lidos)) {
            return self::$lidos[$contexto];
        }

        $xml = false;

        if (preg_match(self::CONTEXTO, $contexto, $partes)) {
            $arquivo    = JPATH_ADMINISTRATOR . '/components/' . $partes[1] . '/forms/' . $partes[2] . '.xml';
            $errosAntes = libxml_use_internal_errors(true);
            $xml        = is_file($arquivo) ? simplexml_load_file($arquivo) : false;
            libxml_clear_errors();
            libxml_use_internal_errors($errosAntes);
        }

        return self::$lidos[$contexto] = $xml;
    }
}
