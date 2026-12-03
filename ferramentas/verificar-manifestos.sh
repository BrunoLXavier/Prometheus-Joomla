#!/usr/bin/env bash
# Uso: ferramentas/verificar-manifestos.sh
# Falha (saída 1) se algum XML de extensoes/ (manifestos, formulários, access.xml, config.xml, presets) não for
# bem-formado, ou se um preset de menu não seguir o esquema do Joomla (ferramentas/esquemas/menu.xsd).
# O joomla/joomla-cms 6.2.2 só publica esse esquema: manifestos de extensão, de pacote e de biblioteca não têm
# XSD oficial e são conferidos só como XML bem-formado (o build do pacote confere o resto do manifesto).
set -euo pipefail

raiz="$(cd "$(dirname "$0")/.." && pwd)"

if ! command -v xmllint >/dev/null; then
    echo "ERRO: falta a ferramenta xmllint (no Ubuntu, pacote libxml2-utils); nenhum XML foi conferido." >&2
    exit 2
fi
esquema_de_menu="${raiz}/ferramentas/esquemas/menu.xsd"
erros=0

while IFS= read -r -d '' arquivo; do
    relativo="${arquivo#"${raiz}/"}"
    if [[ "$relativo" == */presets/*.xml ]]; then
        if ! saida=$(xmllint --noout --schema "$esquema_de_menu" "$arquivo" 2>&1); then
            echo "$saida" >&2
            erros=1
        fi
    elif ! xmllint --noout "$arquivo"; then
        erros=1
    fi
done < <(find "${raiz}/extensoes" -name '*.xml' -print0 | sort -z)

if [ "$erros" -ne 0 ]; then
    echo "ERRO: há XML inválido em extensoes/." >&2
    exit 1
fi
echo "Manifestos: todo XML de extensoes/ é bem-formado e os presets de menu seguem o esquema do Joomla."
