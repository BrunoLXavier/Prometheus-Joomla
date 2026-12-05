<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * O que põe o colaborador nas filas (RN-37, manual 7.2.16, regra 4): ativo, apto e ligado à área, principal ou de
 * apoio. Apto a conduzir entra na fila de condução de cada área dele; apto a executar, na de execução.
 */
final class PerfilDoColaborador
{
    public function __construct(
        public readonly bool $ativo,
        public readonly bool $aptoConduzir,
        public readonly bool $aptoExecutar,
        public readonly AreasDoColaborador $areas
    ) {
    }

    /**
     * @return  array<string, ChaveDaFila>  As filas em que ele deve estar, pelo texto da chave.
     */
    public function filas(): array
    {
        if (!$this->ativo) {
            return [];
        }

        $filas = [];

        foreach ($this->areas->codigos() as $area) {
            foreach ($this->tipos() as $tipo) {
                $chave                   = new ChaveDaFila($area, $tipo);
                $filas[$chave->texto()] = $chave;
            }
        }

        return $filas;
    }

    /**
     * @return  list<TipoDeFila>
     */
    private function tipos(): array
    {
        $tipos = [];

        if ($this->aptoConduzir) {
            $tipos[] = TipoDeFila::Conducao;
        }

        if ($this->aptoExecutar) {
            $tipos[] = TipoDeFila::Execucao;
        }

        return $tipos;
    }
}
