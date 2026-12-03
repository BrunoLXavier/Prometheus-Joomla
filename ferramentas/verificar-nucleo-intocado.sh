#!/usr/bin/env bash
# Uso: verificar-nucleo-intocado.sh <ref-base>
# Falha (saída 1) se o diff contra a base tocar algo fora das pastas e arquivos
# previstos, ou se uma pasta de extensoes/ não seguir o prefixo oficial (ADR 0006).
set -euo pipefail

if [ $# -ne 1 ]; then
    echo "Uso: $0 <ref-base>" >&2
    exit 2
fi
base="$1"

pastas_permitidas="extensoes ferramentas testes docs .github .claude"
arquivos_raiz="AGENTS.md CLAUDE.md README.md compose.yaml .gitignore .gitattributes .env.exemplo composer.json composer.lock phpcs.xml phpstan.neon deptrac.yaml phpmd.xml phpunit.xml"
prefixos_extensao="pkg_ lib_ com_prometheus_ plg_ mod_prometheus_ tpl_prometheus_"

erros=0
falha() {
    echo "ERRO: $1" >&2
    erros=1
}

contem() {
    local item
    for item in $2; do
        [ "$item" = "$1" ] && return 0
    done
    return 1
}

if ! alterados=$(git diff --name-only "${base}...HEAD"); then
    echo "ERRO: não foi possível comparar com '${base}'." >&2
    exit 2
fi

while IFS= read -r arquivo; do
    [ -z "$arquivo" ] && continue
    if [[ "$arquivo" != */* ]]; then
        contem "$arquivo" "$arquivos_raiz" ||
            falha "'${arquivo}' está na raiz e não é um arquivo previsto; o núcleo do Joomla não pode ser alterado."
        continue
    fi
    pasta="${arquivo%%/*}"
    contem "$pasta" "$pastas_permitidas" ||
        falha "'${arquivo}' está fora das pastas previstas (${pastas_permitidas}); o núcleo do Joomla não pode ser alterado."

    if [ "$pasta" = "extensoes" ]; then
        resto="${arquivo#extensoes/}"
        [[ "$resto" == */* ]] || continue
        extensao="${resto%%/*}"
        valido=1
        for prefixo in $prefixos_extensao; do
            [[ "$extensao" == "$prefixo"* ]] && valido=0
        done
        [ "$valido" -eq 0 ] ||
            falha "'extensoes/${extensao}' não começa por nenhum prefixo oficial (${prefixos_extensao})."
    fi
done <<< "$alterados"

if [ "$erros" -eq 0 ]; then
    echo "Núcleo intocado: nenhum arquivo fora do previsto em ${base}...HEAD."
fi
exit "$erros"
