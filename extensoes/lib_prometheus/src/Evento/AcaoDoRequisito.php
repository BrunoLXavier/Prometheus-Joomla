<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * A ação que uma extensão oferece para cumprir um requisito do quadro da ficha de outra (por exemplo, "Responder" o
 * questionário, que é das Demandas): o quadro a mostra ao lado da pendência, sem escrever a URL nem conferir a ACL
 * do dono.
 */
final class AcaoDoRequisito
{
    /** Se o botão sai como o primário da linha; "Ver" de algo já feito por outro sai como botão comum. */
    public bool $primaria = true;

    /**
     * @param   string  $requisito  O código do requisito que a ação cumpre.
     * @param   string  $url        O endereço interno da tela, aberta na janela (sem o tmpl).
     * @param   string  $titulo     O título da janela, já traduzido.
     * @param   string  $rotulo     O texto do botão, já traduzido.
     */
    public function __construct(
        public readonly string $requisito,
        public readonly string $url,
        public readonly string $titulo,
        public readonly string $rotulo
    ) {
    }

    /**
     * A ação como botão comum, não primário.
     */
    public function secundaria(): self
    {
        $this->primaria = false;

        return $this;
    }
}
