<?php

namespace Prometheus\Biblioteca\FiltroDaEmpresa;

/**
 * Remove HH (homem-hora), Risco de P&D e custo por natureza de despesa (RN-18), mais as chaves que cada componente
 * registrar para os campos dele que carregam esses dados.
 */
final class FiltroDaRn18 implements FiltroDaEmpresa
{
    /**
     * Chaves proibidas em todo componente.
     */
    public const CHAVES = ['hh', 'risco_pd', 'custo_por_natureza'];

    /**
     * @var array<string, true>
     */
    private readonly array $proibidas;

    /**
     * @param   list<string>  $chavesDoComponente  Outras chaves do componente que carregam HH, risco ou custo.
     */
    public function __construct(array $chavesDoComponente = [])
    {
        $this->proibidas = array_fill_keys(array_merge(self::CHAVES, $chavesDoComponente), true);
    }

    public function filtrar(array $dados): array
    {
        $filtrados = [];

        foreach ($dados as $chave => $valor) {
            if (isset($this->proibidas[(string) $chave])) {
                continue;
            }

            $filtrados[$chave] = match (true) {
                \is_array($valor)          => $this->filtrar($valor),
                $valor instanceof \stdClass => (object) $this->filtrar((array) $valor),
                default                    => $valor,
            };
        }

        return $filtrados;
    }
}
