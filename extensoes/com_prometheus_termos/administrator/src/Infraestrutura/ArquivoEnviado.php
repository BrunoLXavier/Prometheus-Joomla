<?php

namespace Prometheus\Component\Termos\Administrator\Infraestrutura;

use Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O dicionario.json enviado pela tela de importação, que é dado não confiável (RF-I18N-005): só lê o arquivo que o PHP
 * recebeu nesta requisição, até MAXIMO bytes, com nome .json, tipo de texto, UTF-8 e JSON válido. Nada é executado nem
 * guardado: o conteúdo decodificado segue para ArquivoDoDicionario, que confere o formato.
 */
final class ArquivoEnviado
{
    /**
     * O dicionario.json versionado tem uns 20 KB; o limite dá folga sem deixar a sessão crescer demais.
     */
    public const MAXIMO = 524288;

    private const TIPOS = ['application/json', 'text/plain'];

    /**
     * Profundidade do dicionario.json: lista > termo > sinonimosProibidos > idioma > sinônimo.
     */
    private const PROFUNDIDADE = 6;

    /**
     * @param   array<string, mixed>  $envio  A entrada do arquivo em $_FILES (name, tmp_name, error, size).
     *
     * @return  mixed  O JSON decodificado em arrays.
     *
     * @throws  ArquivoRecusado
     */
    public static function ler(array $envio): mixed
    {
        $caminho = self::caminho($envio);

        if (!preg_match('/\.json$/i', (string) ($envio['name'] ?? ''))) {
            throw ArquivoRecusado::um(ArquivoRecusado::TIPO);
        }

        if (filesize($caminho) > self::MAXIMO) {
            throw ArquivoRecusado::um(ArquivoRecusado::TAMANHO, 0, (string) (self::MAXIMO / 1024));
        }

        $tipo = (new \finfo(FILEINFO_MIME_TYPE))->file($caminho);

        if (!\in_array($tipo, self::TIPOS, true)) {
            throw ArquivoRecusado::um(ArquivoRecusado::TIPO);
        }

        return self::decodificar((string) file_get_contents($caminho));
    }

    /**
     * @param   array<string, mixed>  $envio  A entrada do arquivo em $_FILES.
     *
     * @throws  ArquivoRecusado
     */
    private static function caminho(array $envio): string
    {
        $erro    = (int) ($envio['error'] ?? UPLOAD_ERR_NO_FILE);
        $caminho = (string) ($envio['tmp_name'] ?? '');

        if (\in_array($erro, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw ArquivoRecusado::um(ArquivoRecusado::TAMANHO, 0, (string) (self::MAXIMO / 1024));
        }

        if ($erro !== UPLOAD_ERR_OK || $caminho === '' || !is_uploaded_file($caminho)) {
            throw ArquivoRecusado::um(ArquivoRecusado::SEM_ARQUIVO);
        }

        return $caminho;
    }

    /**
     * @throws  ArquivoRecusado
     */
    private static function decodificar(string $conteudo): mixed
    {
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo) ?? '';

        if (!mb_check_encoding($conteudo, 'UTF-8')) {
            throw ArquivoRecusado::um(ArquivoRecusado::CODIFICACAO);
        }

        try {
            return json_decode($conteudo, true, self::PROFUNDIDADE, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (\JsonException) {
            throw ArquivoRecusado::um(ArquivoRecusado::JSON);
        }
    }
}
