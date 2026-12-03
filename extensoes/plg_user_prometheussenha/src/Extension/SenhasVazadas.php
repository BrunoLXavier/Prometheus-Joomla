<?php

namespace Prometheus\Plugin\User\Senha\Extension;

use Joomla\CMS\Http\HttpFactory;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Consulta de senha vazada (RS-02) por k-anonimato: só os 5 primeiros caracteres do SHA-1 da senha saem do servidor; o
 * serviço devolve os finais dos hashes vazados com aquele começo, e a comparação é feita aqui. Com o cabeçalho de
 * preenchimento, a resposta tem sempre o mesmo tamanho (os finais fictícios vêm com contagem 0).
 */
final class SenhasVazadas
{
    private const SERVICO = 'https://api.pwnedpasswords.com/range/';

    /** Segundos de espera pelo serviço; sem resposta nesse tempo, a consulta falhou. */
    private const ESPERA = 5;

    /**
     * @return  bool  Se a senha está entre as vazadas.
     *
     * @throws  \RuntimeException  O serviço não respondeu ou respondeu com erro: quem chama recusa a senha.
     */
    public function vazada(string $senha): bool
    {
        $hash = strtoupper(sha1($senha));

        try {
            $resposta = HttpFactory::getHttp()->get(
                self::SERVICO . substr($hash, 0, 5),
                ['Add-Padding' => 'true', 'User-Agent' => 'Prometheus'],
                self::ESPERA
            );
        } catch (\Throwable $erro) {
            throw new \RuntimeException('senhas vazadas: ' . $erro->getMessage(), 0, $erro);
        }

        if ($resposta->getStatusCode() !== 200) {
            throw new \RuntimeException('senhas vazadas: HTTP ' . $resposta->getStatusCode());
        }

        return self::achou(substr($hash, 5), (string) $resposta->getBody());
    }

    /**
     * @param   string  $final     Os 35 caracteres finais do SHA-1, em maiúsculas.
     * @param   string  $resposta  Uma linha por hash: "FINAL:CONTAGEM".
     */
    private static function achou(string $final, string $resposta): bool
    {
        foreach (preg_split('/\R/', $resposta) ?: [] as $linha) {
            [$outro, $contagem] = array_pad(explode(':', trim($linha), 2), 2, '0');

            if (strtoupper($outro) === $final && (int) $contagem > 0) {
                return true;
            }
        }

        return false;
    }
}
