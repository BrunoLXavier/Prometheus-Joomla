<?php

namespace Prometheus\Component\Termos\Administrator\Extension;

use Prometheus\Component\Termos\Administrator\Aplicacao\SemearDicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoDoDicionario;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lê o dicionario.json versionado que o build copia para o pacote e o entrega ao caso de uso SemearDicionario.
 */
final class SementeDoDicionario
{
    public function __construct(private readonly SemearDicionario $semear)
    {
    }

    /**
     * @throws  \RuntimeException  O arquivo do pacote não existe ou não se lê.
     * @throws  \Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado  O arquivo do pacote é inválido.
     */
    public function semear(string $arquivo): void
    {
        $conteudo = is_file($arquivo) ? file_get_contents($arquivo) : false;

        if ($conteudo === false) {
            throw new \RuntimeException('semente: ' . $arquivo);
        }

        $this->semear->executar(ArquivoDoDicionario::ler(json_decode($conteudo, true, 8, JSON_THROW_ON_ERROR)));
    }
}
