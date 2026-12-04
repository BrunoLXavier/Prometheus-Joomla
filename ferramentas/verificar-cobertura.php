<?php

// Script de linha de comando: lê o relatório e decide no mesmo arquivo.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Uso: php ferramentas/verificar-cobertura.php <clover.xml> [mínimo]
 *
 * Falha (saída 1) se as linhas cobertas pelos testes de unidade ficarem abaixo do mínimo (padrão 80%; ADR 0007). O
 * relatório vem de vendor/bin/phpunit -c testes/phpunit.xml.dist --coverage-clover <clover.xml>, que só mede o
 * domínio e os casos de uso (Dominio/, Aplicacao/ e a parte pura da lib_prometheus; <source> do phpunit.xml.dist).
 */

declare(strict_types=1);

$relatorio = $argv[1] ?? '';
$minimo    = (float) ($argv[2] ?? 80);
$xml       = is_file($relatorio) ? simplexml_load_file($relatorio) : false;

if ($xml === false || !isset($xml->project->metrics)) {
    fwrite(STDERR, "Cobertura: relatório Clover ausente ou ilegível ({$relatorio}).\n");
    exit(2);
}

$linhas   = (int) $xml->project->metrics['statements'];
$cobertas = (int) $xml->project->metrics['coveredstatements'];
$taxa     = $linhas > 0 ? 100 * $cobertas / $linhas : 0.0;

printf("Cobertura: %d de %d linhas (%.2f%%); mínimo %g%%.\n", $cobertas, $linhas, $taxa, $minimo);
exit($taxa >= $minimo ? 0 : 1);
