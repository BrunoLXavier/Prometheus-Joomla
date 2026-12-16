<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

/**
 * Os avisos por e-mail (decisão 3B), depois da gravação: a falha do envio vai para o log e não desfaz nada. E o texto
 * que o sistema grava sozinho como motivo (decisão 10A).
 */
interface AvisosDaDelegacao
{
    /** A pendente cancelada porque a prospecção se encerrou; o dado é o status. */
    public const MOTIVO_PENDENTE_ENCERRADA = 'pendente_encerrada';

    /** A sugestão fechada porque a área principal mudou; o dado é o código da área. */
    public const MOTIVO_SUGESTAO_AREA = 'sugestao_area';

    /** A sugestão fechada porque a prospecção se encerrou. */
    public const MOTIVO_SUGESTAO_ENCERRADA = 'sugestao_encerrada';

    /** A quem recebeu a delegação. */
    public function recebida(int $delegacaoId): void;

    /** A quem delegou, com o motivo. */
    public function recusada(int $delegacaoId): void;

    /** A quem recebeu e a quem delegou, menos quem cancelou. */
    public function cancelada(int $delegacaoId, int $usuarioId): void;

    /** Só ao designado da pendente que o encerramento da prospecção cancelou (a sugestão não tem designado). */
    public function canceladaAutomatica(int $delegacaoId): void;

    /**
     * O motivo que o sistema grava sozinho, no idioma padrão da administração (queda para o pt-BR).
     *
     * @param   string  $motivo  Um dos MOTIVO_*.
     * @param   string  $dado    O código do que o texto cita (o status ou a área), traduzido no idioma do motivo.
     */
    public function motivoAutomatico(string $motivo, string $dado = ''): string;
}
