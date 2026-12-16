<?php

// Servidor https falso do serviço Olinda (PTAX) para o PtaxTest; roda em processo próprio, até ser encerrado.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Responde pelo primeiro segmento do caminho: /ok (um fechamento e uma abertura), /vazio (sem boletim), /erro
 * (HTTP 500), /invalido (corpo que não é JSON) e /lento (6 s, mais que a espera do adaptador). Sempre com
 * Content-Length (sem ele o cURL acusa fim inesperado; AGENTS.md, seção 15). Grava a linha do último pedido no arquivo
 * dado, para o teste conferir o endereço montado. Uso: php servidor-ptax.php <certificado com a chave> <arquivo da
 * porta> <arquivo do pedido>
 */

declare(strict_types=1);

const RESPOSTAS = [
    'ok'       => [200, '{"value":[{"cotacaoCompra":5.4315,"cotacaoVenda":5.4321,"dataHoraCotacao":'
        . '"2026-12-10 13:09:27.123","tipoBoletim":"Fechamento"},{"cotacaoCompra":5.5,"cotacaoVenda":5.6,'
        . '"dataHoraCotacao":"2026-12-11 10:04:00.000","tipoBoletim":"Abertura"}]}'],
    'vazio'    => [200, '{"value":[]}'],
    'erro'     => [500, '{"erro":"falso"}'],
    'invalido' => [200, 'não é JSON'],
];

[, $certificado, $arquivoDaPorta, $arquivoDoPedido] = $argv;
$contexto = stream_context_create(['ssl' => ['local_cert' => $certificado]]);
$opcoes   = STREAM_SERVER_BIND | STREAM_SERVER_LISTEN;
$servidor = stream_socket_server('tls://127.0.0.1:0', $erro, $texto, $opcoes, $contexto) ?: exit(1);
$endereco = 'tcp://' . stream_socket_get_name($servidor, false);
file_put_contents($arquivoDaPorta, (string) parse_url($endereco, PHP_URL_PORT));

// Até o teste encerrar o processo; um minuto sem pedido também encerra.
while (($conexao = @stream_socket_accept($servidor, 60)) !== false) {
    $linha = (string) fgets($conexao);
    while (!in_array(fgets($conexao), ["\r\n", "\n", false], true)) {
        // Descarta os cabeçalhos.
    }

    file_put_contents($arquivoDoPedido, $linha);
    $caminho = explode('/', (string) (explode(' ', $linha)[1] ?? ''))[1] ?? '';

    if ($caminho === 'lento') {
        sleep(6);
    }

    [$codigo, $corpo] = RESPOSTAS[$caminho] ?? [404, ''];
    fwrite($conexao, "HTTP/1.1 {$codigo} X\r\nContent-Type: application/json\r\nContent-Length: " . strlen($corpo)
        . "\r\nConnection: close\r\n\r\n" . $corpo);
    fclose($conexao);
}
