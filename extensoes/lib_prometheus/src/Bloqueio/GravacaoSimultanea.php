<?php

namespace Prometheus\Biblioteca\Bloqueio;

/**
 * Outra transação gravou, no meio desta, o que esta lê travado para escrever (leitura desatualizada, 1020, ou
 * impasse, 1213 e 40001), e o banco desfez esta transação inteira. Quem ouve a mudança de um registro
 * (onPrometheusRegistroMudou) a lança para quem pediu a gravação recusá-la com esse motivo, e não como falha de quem
 * ouve.
 */
final class GravacaoSimultanea extends \RuntimeException
{
}
