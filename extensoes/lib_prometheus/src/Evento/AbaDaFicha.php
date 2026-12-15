<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Aba que uma extensão acrescenta à ficha de um registro de outra.
 */
final class AbaDaFicha
{
    /** @var list<AcaoDoRequisito> */
    public array $acoes = [];

    /**
     * @param   string  $chave   Identificador da aba (letras, dígitos e sublinhado).
     * @param   string  $titulo  Chave de idioma do título; quem monta a ficha a traduz.
     * @param   int     $ordem   Posição: menor vem antes.
     * @param   string  $html    Conteúdo já escapado por quem o produz.
     */
    public function __construct(
        public readonly string $chave,
        public readonly string $titulo,
        public readonly int $ordem,
        public readonly string $html
    ) {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $chave)) {
            throw new \InvalidArgumentException('chave');
        }
    }

    /**
     * Junta as ações que a extensão oferece ao quadro da etapa; só as que o usuário pode fazer (quem oferece confere a
     * ACL dele).
     *
     * @param   list<AcaoDoRequisito>  $acoes  As ações.
     */
    public function comAcoes(array $acoes): self
    {
        $this->acoes = $acoes;

        return $this;
    }
}
