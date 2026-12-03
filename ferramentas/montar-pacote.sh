#!/usr/bin/env bash
# Uso: ferramentas/montar-pacote.sh <versao>
# Monta build/pkg_prometheus-<versao>.zip com um zip por extensão listada em
# extensoes/pkg_prometheus/pkg_prometheus.xml. Saída 1 se faltar manifesto, se o
# pacote listar extensão que não existe ou se uma pasta de extensoes/ ficar fora
# do pacote (fora as de FORA_DO_PACOTE), se a versão não for a do <version> do
# pkg_prometheus.xml ou se faltar o script SQL da versão de um componente
# (ferramentas/verificar-atualizacoes-sql.sh).
# Precisa de bash e de PHP com a extensão zip (no Windows, rode num contêiner:
# docs/operacao/instalacao-do-pacote.md).
set -euo pipefail

if [ $# -ne 1 ] || ! [[ "$1" =~ ^[0-9]+\.[0-9]+\.[0-9]+([-+.][0-9A-Za-z.-]+)?$ ]]; then
    echo "Uso: $0 <versao>   (por exemplo 0.0.1)" >&2
    exit 2
fi
versao="$1"

raiz="$(cd "$(dirname "$0")/.." && pwd)"
pacote="${raiz}/extensoes/pkg_prometheus"
manifesto="${pacote}/pkg_prometheus.xml"
montagem="${raiz}/build/montagem"
saida="${raiz}/build/pkg_prometheus-${versao}.zip"
zipar="${raiz}/ferramentas/zipar-extensao.php"

# A data das entradas do zip é gravada no fuso local; UTC fixo dá o mesmo zip em qualquer máquina.
export TZ=UTC

if [ ! -f "$manifesto" ]; then
    echo "ERRO: falta o manifesto do pacote (${manifesto#"${raiz}/"})." >&2
    exit 1
fi

# shellcheck disable=SC2016  # o trecho entre aspas simples é PHP, não shell
lido=$(php -r '
    $xml = simplexml_load_file($argv[1]);
    if ($xml === false) { exit(1); }
    echo trim((string) $xml->version), PHP_EOL;
    foreach ($xml->files->file as $f) { echo basename(trim((string) $f), ".zip"), PHP_EOL; }
' "$manifesto") || {
    echo "ERRO: não foi possível ler ${manifesto#"${raiz}/"}." >&2
    exit 1
}
versao_do_manifesto="$(head -n 1 <<< "$lido")"
listados="$(tail -n +2 <<< "$lido")"

if [ "$versao" != "$versao_do_manifesto" ]; then
    echo "ERRO: a versão pedida (${versao}) não é a do pkg_prometheus.xml (${versao_do_manifesto})." >&2
    exit 1
fi

# A prova de conceito saiu do pacote na tarefa 1.4, mas fica no repositório como molde dos componentes da Base
# (plano da entrega 1 e skill joomla-prometheus) até que eles existam; o script do pacote a desinstala de quem a tem.
FORA_DO_PACOTE=(com_prometheus_poc com_prometheus_pocsatelite)

erros=0
for pasta in "${raiz}"/extensoes/*/; do
    extensao="$(basename "$pasta")"
    [ "$extensao" = "pkg_prometheus" ] && continue
    printf '%s\n' "${FORA_DO_PACOTE[@]}" | grep -qxF "$extensao" && continue
    if ! grep -qxF "$extensao" <<< "$listados"; then
        echo "ERRO: extensoes/${extensao} não está no manifesto do pacote." >&2
        erros=1
    fi
done
[ "$erros" -eq 0 ] || exit 1
"${raiz}/ferramentas/verificar-atualizacoes-sql.sh"

rm -rf "$montagem"
trap 'rm -rf "$montagem"' EXIT
mkdir -p "${montagem}/packages"
cp "$manifesto" "${pacote}/script.php" "$montagem/"
cp -R "${pacote}/language" "$montagem/"

while IFS= read -r extensao; do
    if [ ! -d "${raiz}/extensoes/${extensao}" ]; then
        echo "ERRO: o pacote lista ${extensao}.zip, mas extensoes/${extensao} não existe." >&2
        exit 1
    fi
    origem="${raiz}/extensoes/${extensao}"
    if [ "$extensao" = "com_prometheus_termos" ]; then
        # A semente do dicionário é o docs/termos/dicionario.json versionado, copiado no build (RF-I18N-006).
        origem="${montagem}/com_prometheus_termos"
        cp -R "${raiz}/extensoes/com_prometheus_termos" "$origem"
        mkdir -p "${origem}/administrator/semente"
        cp "${raiz}/docs/termos/dicionario.json" "${origem}/administrator/semente/dicionario.json"
    fi
    php "$zipar" "$origem" "${montagem}/packages/${extensao}.zip"
    echo "ok  ${extensao}.zip"
done <<< "$listados"

rm -f "$saida"
php "$zipar" "$montagem" "$saida"
echo "Pacote montado: ${saida#"${raiz}/"}"
