<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Aba que uma extensão acrescenta à ficha de um registro de outra.
 */
final class AbaDaFicha
{
    /** @var list<AcaoDoRequisito> */
    public array $acoes = [];

    /** @var array<string, string> Código do requisito => o que a aba mostra do que o cumpriu (já escapado). */
    public array $feitos = [];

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

    /**
     * O que cumpriu cada requisito que a extensão confere ou conhece (por exemplo, "Versão 2, em 03/12/2026 por Ana"),
     * para a linha do item feito no quadro; a aba abre pelo "Ver" ao lado dela.
     *
     * @param   array<string, string>  $feitos  Código do requisito => texto já escapado.
     */
    public function comFeitos(array $feitos): self
    {
        $this->feitos = $feitos;

        return $this;
    }
}
