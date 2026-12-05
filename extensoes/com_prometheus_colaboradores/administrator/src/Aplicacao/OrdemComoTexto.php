<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CadastroDeColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;

/**
 * A ordem de uma fila como a trilha a guarda: "1. Nome (nº 12); 2. Nome (nº 7)". O nome é do colaborador da equipe,
 * não de contato de empresa; o número segura a leitura mesmo depois de uma troca de nome.
 */
final class OrdemComoTexto
{
    public function __construct(private readonly CadastroDeColaboradores $cadastro)
    {
    }

    public function de(Fila $fila): string
    {
        $membros = $fila->membros();
        $nomes   = $this->cadastro->nomes($membros);
        $partes  = [];

        foreach ($membros as $indice => $id) {
            $partes[] = ($indice + 1) . '. ' . ($nomes[$id] ?? '') . ' (nº ' . $id . ')';
        }

        return implode('; ', $partes);
    }
}
