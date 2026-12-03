#!/usr/bin/env bash
# Uso: ferramentas/verificar-atualizacoes-sql.sh [pasta-do-componente...]
# Sem argumento, confere os componentes que o pacote lista (extensoes/pkg_prometheus/pkg_prometheus.xml).
# Falha (saída 1) se um componente não declara <update><schemas><schemapath type="mysql"> ou não tem, nessa pasta,
# o arquivo <versão>.sql da versão do manifesto (vazio quando a versão não muda o banco). Sem ele, o Joomla não
# registra a versão do esquema e a atualização seguinte não roda os scripts (plano de desenvolvimento, ponto 1).
set -euo pipefail

raiz="$(cd "$(dirname "$0")/.." && pwd)"

if [ $# -gt 0 ]; then
    pastas=("$@")
else
    # O PHP roda antes do mapfile: numa substituição de processo, a falha dele passaria em silêncio.
    # shellcheck disable=SC2016  # o trecho entre aspas simples é PHP, não shell
    listados=$(php -r '
        $xml = simplexml_load_file($argv[1]);
        if ($xml === false) { exit(1); }
        foreach ($xml->files->file as $f) {
            if ((string) $f["type"] === "component") { echo $argv[2], "/", basename(trim((string) $f), ".zip"), PHP_EOL; }
        }
    ' "${raiz}/extensoes/pkg_prometheus/pkg_prometheus.xml" "${raiz}/extensoes") || {
        echo "ERRO: não foi possível ler extensoes/pkg_prometheus/pkg_prometheus.xml." >&2
        exit 1
    }
    pastas=()
    [ -z "$listados" ] || mapfile -t pastas <<< "$listados"
fi

erros=0
conferidos=0
for pasta in "${pastas[@]}"; do
    nome="$(basename "$pasta")"
    # shellcheck disable=SC2016
    lido=$(php -r '
        foreach (glob($argv[1] . "/*.xml") ?: [] as $arquivo) {
            $xml = simplexml_load_file($arquivo);
            if ($xml === false || $xml->getName() !== "extension" || (string) $xml["type"] !== "component") { continue; }
            $caminho = $xml->xpath("update/schemas/schemapath[@type=\"mysql\"]");
            $files   = $xml->xpath("administration/files[@folder]");
            echo trim((string) $xml->version), "|", $caminho ? trim((string) $caminho[0]) : "", "|",
                $files ? (string) $files[0]["folder"] : "", PHP_EOL;
            exit(0);
        }
        exit(1);
    ' "$pasta") || { echo "ERRO: ${nome} não tem manifesto de componente." >&2; erros=1; continue; }

    IFS='|' read -r versao caminho admin <<< "$lido"
    if [ -z "$caminho" ]; then
        echo "ERRO: ${nome} não declara <update><schemas><schemapath type=\"mysql\">." >&2
        erros=1
        continue
    fi
    arquivo="${pasta}/${admin:+${admin}/}${caminho}/${versao}.sql"
    if [ ! -f "$arquivo" ]; then
        echo "ERRO: falta ${arquivo#"${raiz}/"} para a versão ${versao} de ${nome}." >&2
        erros=1
        continue
    fi
    conferidos=$((conferidos + 1))
done

[ "$erros" -eq 0 ] || exit 1
echo "Atualizações SQL: ${conferidos} componente(s) com o script da versão do manifesto."
