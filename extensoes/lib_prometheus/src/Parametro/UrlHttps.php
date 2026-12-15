<?php

namespace Prometheus\Biblioteca\Parametro;

/**
 * Valor de parâmetro em endereço https (tipo url_https do com_prometheus_regras), como o da PTAX: só `https`, host com
 * nome (nada de IP literal, de usuário e senha ou de barra invertida), sem `?` nem `#`. O mesmo formato vale para a
 * conferência ao gravar a vigência e para quem lê o parâmetro.
 */
final class UrlHttps
{
    private const HOST = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/i';

    /**
     * @return  string  O endereço, aparado e sem a barra final.
     *
     * @throws  \DomainException  Fora do formato.
     */
    public static function doTexto(string $texto): string
    {
        $url = trim($texto);

        if (preg_match('/[\s\\\\?#]/', $url) === 1 || !str_starts_with(strtolower($url), 'https://')) {
            throw new \DomainException('url_https');
        }

        $partes = parse_url($url);
        $host   = \is_array($partes) ? (string) ($partes['host'] ?? '') : '';

        if (
            !\is_array($partes) || isset($partes['user']) || isset($partes['pass'])
            || $host === '' || preg_match(self::HOST, $host) !== 1
        ) {
            throw new \DomainException('url_https');
        }

        return rtrim($url, '/');
    }
}
