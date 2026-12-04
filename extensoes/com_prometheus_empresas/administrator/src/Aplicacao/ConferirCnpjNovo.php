<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\CadastroDeEmpresas;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;

/**
 * Antes de gravar uma empresa nova (RF-ORG-001): o CNPJ normalizado e válido, e ainda não cadastrado. O índice único
 * do banco segura a corrida entre duas gravações do mesmo CNPJ.
 */
final class ConferirCnpjNovo
{
    public function __construct(private readonly CadastroDeEmpresas $empresas)
    {
    }

    /**
     * @param   string  $texto  O CNPJ como digitado, com ou sem máscara.
     *
     * @throws  EmpresaRecusada  CNPJ_INVALIDO ou CNPJ_REPETIDO (com a empresa que já o tem).
     */
    public function executar(string $texto): Cnpj
    {
        $cnpj       = Cnpj::de($texto);
        $existente  = $this->empresas->idDoCnpj($cnpj->digitos);

        return $existente === null ? $cnpj : throw new EmpresaRecusada(EmpresaRecusada::CNPJ_REPETIDO, $existente);
    }
}
