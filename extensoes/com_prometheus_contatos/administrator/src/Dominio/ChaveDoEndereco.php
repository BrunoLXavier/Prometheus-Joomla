<?php

namespace Prometheus\Component\Contatos\Administrator\Dominio;

/**
 * A chave do limite de tentativas por endereço (RS-21): o IPv4 inteiro, e o IPv6 pelo prefixo /64, que é o que um
 * só assinante recebe e dentro do qual troca de endereço à vontade. O IPv6 que carrega um IPv4 (::ffff:a.b.c.d)
 * conta como o IPv4. O que não é endereço válido fica como veio.
 */
final class ChaveDoEndereco
{
    private const IPV4_NO_IPV6 = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    public static function de(string $ip): string
    {
        $binario = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false ? false : inet_pton($ip);

        if ($binario === false) {
            return $ip;
        }

        if (str_starts_with($binario, self::IPV4_NO_IPV6)) {
            return (string) inet_ntop(substr($binario, 12));
        }

        return inet_ntop(substr($binario, 0, 8) . str_repeat("\0", 8)) . '/64';
    }
}
