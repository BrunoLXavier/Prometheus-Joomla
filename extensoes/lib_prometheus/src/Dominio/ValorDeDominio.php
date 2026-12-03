<?php

namespace Prometheus\Biblioteca\Dominio;

use Prometheus\Biblioteca\Valor\Motivo;

/**
 * Valor de um domínio, a lista de um campo de seleção (RD-19). Os rótulos nos três idiomas são da tela, não daqui.
 */
final class ValorDeDominio
{
    /**
     * @param   string  $dominio    Código do domínio (por exemplo origem_recurso).
     * @param   string  $codigo     Código do valor, estável (por exemplo obrigacao_legal).
     * @param   bool    $protegido  Se o código depende do valor.
     * @param   bool    $ativo      Se aparece para escolha.
     */
    public function __construct(
        public readonly string $dominio,
        private readonly string $codigo,
        private readonly bool $protegido,
        private readonly bool $ativo
    ) {
        if ($dominio === '' || $codigo === '') {
            throw new \InvalidArgumentException('codigo');
        }
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function protegido(): bool
    {
        return $this->protegido;
    }

    public function ativo(): bool
    {
        return $this->ativo;
    }

    /**
     * @param   Motivo  $m  Por que sai da lista (RD-10); quem grava o leva para a auditoria.
     *
     * @return  self  O mesmo valor, inativo.
     *
     * @throws  ValorProtegido
     */
    public function inativar(Motivo $m): self
    {
        if ($this->protegido) {
            throw new ValorProtegido();
        }

        return new self($this->dominio, $this->codigo, false, false);
    }
}
