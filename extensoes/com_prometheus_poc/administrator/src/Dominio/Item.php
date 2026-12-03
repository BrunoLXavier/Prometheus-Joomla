<?php

namespace Prometheus\Component\Poc\Administrator\Dominio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Item da prova de conceito: um título e a situação, que é o estágio do fluxo de trabalho.
 */
final class Item
{
    /**
     * @param   int       $id            Identificador.
     * @param   string    $titulo        Título.
     * @param   string    $situacao      Chave de idioma do estágio atual; vazia se o item não tem estágio.
     * @param   int|null  $bloqueadoPor  Usuário que segura o check-out, ou null.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $titulo,
        public readonly string $situacao,
        public readonly ?int $bloqueadoPor
    ) {
    }

    /**
     * Escrita só com o bloqueio de quem escreve (AGENTS.md, seção 12); o núcleo não confere isso.
     *
     * @param   int  $usuario  Quem age.
     *
     * @return  void
     *
     * @throws  RegraViolada
     */
    public function garantirBloqueioDe(int $usuario): void
    {
        if ($this->bloqueadoPor !== $usuario) {
            throw new RegraViolada(RegraViolada::ITEM_SEM_BLOQUEIO_DO_USUARIO);
        }
    }
}
