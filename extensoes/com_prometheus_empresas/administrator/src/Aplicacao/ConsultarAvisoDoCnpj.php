<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\CadastroDeEmpresas;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;

/**
 * O aviso sob o CNPJ digitado de uma empresa nova (RF-ORG-005): só com o número completo e válido, com ou sem máscara e
 * mesmo colado com espaços; incompleto ou inválido não consulta nada (ponto de atenção 1).
 */
final class ConsultarAvisoDoCnpj
{
    public function __construct(private readonly CadastroDeEmpresas $empresas)
    {
    }

    public function executar(string $texto): AvisoDoCnpj
    {
        $cnpj = Cnpj::talvez($texto);

        if ($cnpj === null) {
            return new AvisoDoCnpj(AvisoDoCnpj::NENHUM);
        }

        $existente = $this->empresas->idDoCnpj($cnpj->digitos);

        if ($existente !== null) {
            return new AvisoDoCnpj(AvisoDoCnpj::JA_CADASTRADA, $existente);
        }

        $matriz = $cnpj->ehMatriz() ? null : $this->empresas->matrizDaRaiz($cnpj->raiz());

        return $matriz === null
            ? new AvisoDoCnpj(AvisoDoCnpj::NENHUM)
            : new AvisoDoCnpj(AvisoDoCnpj::MATRIZ_ENCONTRADA, $matriz);
    }
}
