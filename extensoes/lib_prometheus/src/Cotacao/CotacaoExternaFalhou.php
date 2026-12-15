<?php

namespace Prometheus\Biblioteca\Cotacao;

/**
 * A fonte externa de cotação falhou. O motivo é um dos códigos abaixo, que a tela traduz; o texto da exceção é só
 * para o log.
 */
final class CotacaoExternaFalhou extends \RuntimeException
{
    /** Endereço da fonte ausente ou fora de https. */
    public const CONFIGURACAO = 'configuracao';

    /** Erro de rede sem resposta (recusa de conexão, nome que não resolve). */
    public const FORA_DO_AR = 'fora_do_ar';

    /** Sem resposta no tempo limite. */
    public const TEMPO_ESGOTADO = 'tempo_esgotado';

    /** Resposta HTTP que não é 200. */
    public const ERRO_HTTP = 'erro_http';

    /** Resposta que não tem o formato esperado. */
    public const RESPOSTA_INVALIDA = 'resposta_invalida';

    public function __construct(public readonly string $motivo, string $detalhe = '', ?\Throwable $anterior = null)
    {
        parent::__construct($motivo . ($detalhe !== '' ? ': ' . $detalhe : ''), 0, $anterior);
    }
}
