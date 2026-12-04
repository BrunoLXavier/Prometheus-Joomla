<?php

namespace Prometheus\Component\Empresas\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Subclasse da CNAE 2.3 (C06, RF-ORG-007): o código de 7 dígitos que se grava, a máscara que se mostra (2949-2/99) e
 * os domínios que a semente cria.
 */
final class Cnae
{
    /** Domínio das subclasses (não protegidas: o Administrador inativa, renomeia e inclui). */
    public const DOMINIO = 'cnae_subclasse';

    /** Domínio dos segmentos: as seções da CNAE, de A a U, pelo código em minúscula. */
    public const SEGMENTO = 'segmento_cnae';

    /**
     * @return  string  O código com a máscara; o que não tem 7 dígitos fica como está.
     */
    public static function mascarar(string $codigo): string
    {
        return preg_match('/^(\d{4})(\d)(\d{2})$/', $codigo, $partes)
            ? $partes[1] . '-' . $partes[2] . '/' . $partes[3]
            : $codigo;
    }

    /**
     * @return  string  O termo da busca: o código digitado com máscara (62.01-5/01, 6201-5/01) vira só os dígitos; a
     *                  descrição fica como está.
     */
    public static function paraBusca(string $texto): string
    {
        $texto = trim($texto);

        return preg_match('/^[\d\s.\/-]+$/', $texto) ? (string) preg_replace('/\D/', '', $texto) : $texto;
    }

    /**
     * @return  string  A divisão (2 primeiros dígitos), que dá a seção.
     */
    public static function divisao(string $codigo): string
    {
        return substr($codigo, 0, 2);
    }
}
