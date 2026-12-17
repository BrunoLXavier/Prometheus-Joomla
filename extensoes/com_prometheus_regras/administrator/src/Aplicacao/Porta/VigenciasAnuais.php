<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao\Porta;

use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;

/**
 * Os parâmetros que valem por ano civil e se copiam para o ano seguinte (RN-11, decisão 7D), como a rotina diária os
 * lê e grava.
 */
interface VigenciasAnuais
{
    /**
     * @return  list<string>  Os códigos dos parâmetros ativos com a marca de renovação anual.
     */
    public function codigos(): array;

    /**
     * Trava o parâmetro até o fim da transação (releitura travada): duas execuções simultâneas da rotina não copiam a
     * mesma vigência duas vezes. Chamado primeiro na transação, antes de ler as vigências.
     *
     * @return  int  O id do parâmetro.
     *
     * @throws  \RuntimeException  O parâmetro não existe.
     */
    public function travar(string $codigo): int;

    public function parametro(string $codigo): Parametro;

    /**
     * Grava a vigência copiada como do Sistema (usuário 0), sem mexer nas outras.
     */
    public function acrescentarPeloSistema(int $parametroId, Vigencia $vigencia): void;
}
