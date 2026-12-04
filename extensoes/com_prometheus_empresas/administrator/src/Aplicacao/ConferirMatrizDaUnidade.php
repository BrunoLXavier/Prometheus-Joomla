<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\CadastroDeEmpresas;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;

/**
 * "Nova unidade desta matriz" (RF-ORG-002): só de uma matriz (ordem 0001) ativa; com a matriz inativa, o endereço
 * direto também é recusado.
 */
final class ConferirMatrizDaUnidade
{
    public function __construct(private readonly CadastroDeEmpresas $empresas)
    {
    }

    /**
     * @return  array{raiz: string, ordem: string, razaoSocial: string}  A identificação da matriz.
     *
     * @throws  EmpresaRecusada  NAO_E_MATRIZ (também se não existe) ou MATRIZ_INATIVA.
     */
    public function executar(int $matrizId): array
    {
        $matriz = $this->empresas->identificacao($matrizId);

        if ($matriz === null || $matriz['ordem'] !== Cnpj::ORDEM_DA_MATRIZ) {
            throw new EmpresaRecusada(EmpresaRecusada::NAO_E_MATRIZ);
        }

        return $this->empresas->ativa($matrizId) ? $matriz : throw new EmpresaRecusada(EmpresaRecusada::MATRIZ_INATIVA);
    }
}
