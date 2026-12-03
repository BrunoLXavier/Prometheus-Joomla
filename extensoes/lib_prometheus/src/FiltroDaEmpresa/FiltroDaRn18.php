<?php

namespace Prometheus\Biblioteca\FiltroDaEmpresa;

/**
 * Remove HH (homem-hora), Risco de P&D e custo por natureza de despesa (RN-18), mais as chaves que cada componente
 * registrar para os campos dele que carregam esses dados. A chave é comparada sem diferenciar maiúsculas, em qualquer
 * nível; linha do banco (stdClass) e objeto JsonSerializable são filtrados pelo que expõem, e outro objeto é recusado:
 * nada sai sem passar pelo filtro.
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
        $chaves          = array_map('mb_strtolower', array_merge(self::CHAVES, $chavesDoComponente));
        $this->proibidas = array_fill_keys($chaves, true);
    }

    public function filtrar(array $dados): array
    {
        $filtrados = [];

        foreach ($dados as $chave => $valor) {
            if (!isset($this->proibidas[mb_strtolower((string) $chave)])) {
                $filtrados[$chave] = $this->valor($valor);
            }
        }

        return $filtrados;
    }

    /**
     * @throws  \InvalidArgumentException  Objeto que o filtro não sabe abrir.
     */
    private function valor(mixed $valor): mixed
    {
        return match (true) {
            \is_array($valor)                  => $this->filtrar($valor),
            $valor instanceof \stdClass        => (object) $this->filtrar(get_object_vars($valor)),
            $valor instanceof \JsonSerializable => $this->valor($valor->jsonSerialize()),
            \is_object($valor)                 => throw new \InvalidArgumentException(
                'RN-18: objeto ' . $valor::class . ' não passa pelo filtro; converta-o em array antes'
            ),
            default                            => $valor,
        };
    }
}
