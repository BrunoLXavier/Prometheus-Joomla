#!/usr/bin/env bash
# Uso: ferramentas/comparar-nucleo.sh <versao-do-joomla> <pasta-instalada>
# Baixa o pacote completo oficial da versão nos lançamentos do joomla/joomla-cms
# no GitHub, confere a soma SHA-256 e compara arquivo a arquivo com a instalação
# (ADR 0006). Saída 0: núcleo intocado; 1: há diferenças; 2: não deu para comparar.
# A soma vem do campo "digest" do arquivo na API de lançamentos do GitHub; sem
# acesso à API, passe-a em SHA256_OFICIAL (docs/operacao/instalacao-do-pacote.md).
# Precisa de bash, curl, tar, gzip, sha256sum, awk e PHP (para ler o JSON da API).
set -euo pipefail

if [ $# -ne 2 ] || ! [[ "$1" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    echo "Uso: $0 <versao-do-joomla> <pasta-instalada>   (por exemplo 6.2.2 /var/www/html)" >&2
    exit 2
fi
versao="$1"
instalado="${2%/}"

if [ ! -f "${instalado}/libraries/src/Version.php" ]; then
    echo "ERRO: '${instalado}' não parece uma instalação do Joomla (falta libraries/src/Version.php)." >&2
    exit 2
fi

arquivo="Joomla_${versao}-Stable-Full_Package.tar.gz"
url="https://github.com/joomla/joomla-cms/releases/download/${versao}/${arquivo}"
api="https://api.github.com/repos/joomla/joomla-cms/releases/tags/${versao}"

# Dados e configuração do site e arquivos gerados em uso, nos dois lados. A instalação apaga installation/,
# troca robots.txt.dist por robots.txt e a imagem Docker cria o .htaccess a partir do htaccess.txt.
ignorados='^((configuration\.php|robots\.txt|robots\.txt\.dist|\.htaccess)$'
ignorados+='|(images|tmp|cache|administrator/cache|administrator/logs|installation)/)'

temporaria="$(mktemp -d)"
trap 'rm -rf "$temporaria"' EXIT

parar() {
    echo "ERRO: $1" >&2
    exit 2
}

soma_publicada() {
    local cabecalhos=(-H 'Accept: application/vnd.github+json')
    if [ -n "${GITHUB_TOKEN:-}" ]; then
        cabecalhos+=(-H "Authorization: Bearer ${GITHUB_TOKEN}")
    fi
    curl -fsSL "${cabecalhos[@]}" -o "${temporaria}/lancamento.json" "$api" ||
        parar "não foi possível ler ${api}. Sem acesso à API, passe a soma em SHA256_OFICIAL."
    # shellcheck disable=SC2016  # o trecho entre aspas simples é PHP, não shell
    php -r '
        $lancamento = json_decode(file_get_contents($argv[1]), true);
        foreach ($lancamento["assets"] ?? [] as $item) {
            if ($item["name"] === $argv[2] && preg_match("/^sha256:([0-9a-f]{64})$/", $item["digest"] ?? "", $m)) {
                echo $m[1];
                exit(0);
            }
        }
        exit(1);
    ' "${temporaria}/lancamento.json" "$arquivo" ||
        parar "o lançamento ${versao} não publica a soma SHA-256 de ${arquivo}."
}

# O pacote completo do Joomla 6.2 tem cerca de 9.800 arquivos (uns 9.500 fora dos ignorados). Menos de 5.000 de
# um dos lados é extração incompleta, volume errado ou montagem vazia, não um núcleo para comparar.
minimo_de_arquivos=5000

# Lista "soma<TAB>caminho" dos arquivos de uma pasta, sem os ignorados. Falha de leitura para o script; só o
# grep sem nenhuma linha (saída 1) é tolerado.
listar() {
    local somas
    somas="$(cd "$1" && find . -type f -print0 | LC_ALL=C sort -z | xargs -0 -r sha256sum)" ||
        parar "não foi possível ler e somar os arquivos de '$1'."
    # shellcheck disable=SC2001  # troca por linha numa lista de milhares de linhas: sed, não expansão do bash
    sed -e 's|^\([0-9a-f]*\)  \./|\1\t|' <<< "$somas" | { grep -Ev $'\t'"${ignorados#^}" || [ $? -eq 1 ]; }
}

conferir_tamanho() {
    local quantos
    quantos=$(wc -l < "$1")
    if [ "$quantos" -lt "$minimo_de_arquivos" ]; then
        parar "a lista $2 tem só ${quantos} arquivos (mínimo ${minimo_de_arquivos}); confira a pasta e o download."
    fi
}

if [ -n "${SHA256_OFICIAL:-}" ]; then
    esperado="$SHA256_OFICIAL"
    origem="informada em SHA256_OFICIAL"
else
    esperado="$(soma_publicada)"
    origem="publicada no lançamento ${versao} do GitHub"
fi

echo "Baixando ${url}"
curl -fsSL -o "${temporaria}/${arquivo}" "$url" || parar "não foi possível baixar ${url}."
calculado="$(sha256sum "${temporaria}/${arquivo}" | cut -d' ' -f1)"
if [ "$calculado" != "$esperado" ]; then
    parar "a soma SHA-256 de ${arquivo} (${calculado}) não é a ${origem} (${esperado}). O pacote não é confiável."
fi
echo "Soma SHA-256 conferida (${origem}): ${calculado}"

mkdir "${temporaria}/oficial"
tar -xzf "${temporaria}/${arquivo}" -C "${temporaria}/oficial"
listar "${temporaria}/oficial" > "${temporaria}/oficial.lst"
listar "$instalado" > "${temporaria}/instalado.lst"
conferir_tamanho "${temporaria}/oficial.lst" "do pacote oficial"
conferir_tamanho "${temporaria}/instalado.lst" "da instalação"

awk -F '\t' -f "$(dirname "$0")/comparar-nucleo.awk" \
    "${temporaria}/oficial.lst" "${temporaria}/instalado.lst"
