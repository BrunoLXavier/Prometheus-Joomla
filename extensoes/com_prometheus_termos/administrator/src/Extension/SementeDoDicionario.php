<?php

namespace Prometheus\Component\Termos\Administrator\Extension;

use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoDoDicionario;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente do dicionário (RF-I18N-006): os termos do dicionario.json versionado que o cadastro ainda não tem, pelo
 * código. O termo que já existe fica como o Administrador o deixou, com os sinônimos dele: o que se grava no sistema
 * vence o arquivo. Os que vieram depois pela importação são os mesmos que a semente criaria.
 */
final class SementeDoDicionario
{
    public function __construct(private readonly Dicionario $dicionario)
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

        $existentes = $this->dicionario->porCodigo();

        foreach (ArquivoDoDicionario::ler(json_decode($conteudo, true, 8, JSON_THROW_ON_ERROR)) as $termo) {
            if (!isset($existentes[$termo->codigo])) {
                $this->dicionario->criarDoArquivo($termo);
            }
        }
    }
}
