#!/usr/bin/env bash
# Uso: PREPARAR_INTEGRACAO_APAGAR=sim PACOTE_ANTERIOR=build/pkg_prometheus-anterior.zip \
#          ferramentas/preparar-integracao.sh
#      (dentro do contêiner joomla:6.2-php8.4-apache, como www-data e com umask 022, na raiz do repositório; o
#      pacote anterior sai do ferramentas/montar-pacote-anterior.sh, rodado antes, fora do contêiner)
# Prepara o Joomla limpo dos testes de integração (ADR 0007): instala o Joomla da imagem pela CLI no banco
# BD_HOST (usuário root, senha BD_SENHA, banco BD_NOME), instala o pacote anterior (PACOTE_ANTERIOR), guarda a foto
# dos dados que o teste da atualização compara (testes/Integracao/versao-anterior.php), monta o pkg_prometheus da
# versão do manifesto e o instala pela CLI, como a atualização da AL_XAVIER. Só para o Joomla descartável do CI ou
# do contêiner da nuvem: apaga o banco BD_NOME e o que houver em JOOMLA_RAIZ (padrão /var/www/html), por isso exige
# PREPARAR_INTEGRACAO_APAGAR=sim e recusa o banco prometheus, o da AL_XAVIER.
set -euo pipefail

: "${BD_HOST:?defina BD_HOST}" "${BD_SENHA:?defina BD_SENHA}" "${PACOTE_ANTERIOR:?defina PACOTE_ANTERIOR}"
bd_nome="${BD_NOME:-joomla}"

if [ "${PREPARAR_INTEGRACAO_APAGAR:-}" != sim ]; then
    echo "ERRO: este script apaga o banco ${bd_nome} e o site; confirme com PREPARAR_INTEGRACAO_APAGAR=sim." >&2
    exit 2
fi
if [ "$bd_nome" = prometheus ]; then
    echo "ERRO: o banco prometheus é o da AL_XAVIER; use um banco descartável em BD_NOME." >&2
    exit 2
fi
raiz="${JOOMLA_RAIZ:-/var/www/html}"
repositorio="$(cd "$(dirname "$0")/.." && pwd)"
# Senha descartável, só deste Joomla de teste; ninguém entra nele.
senha="$(head -c 24 /dev/urandom | base64 | tr -d '/+=')"

# Banco vazio: o instalador do Joomla não sobrescreve tabelas de outra instalação.
php -r '$c = new mysqli($argv[1], "root", $argv[2]); $c->query("DROP DATABASE IF EXISTS `" . $argv[3] . "`");
    $c->query("CREATE DATABASE `" . $argv[3] . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");' \
    "$BD_HOST" "$BD_SENHA" "$bd_nome"

find "$raiz" -mindepth 1 -delete
cp -a /usr/src/joomla/. "$raiz/"
cd "$raiz"

php installation/joomla.php install -n --site-name=Prometheus --admin-user='Administrador de teste' \
    --admin-username=admin --admin-password="$senha" --admin-email=admin@exemplo.invalid \
    --db-type=mysqli --db-host="$BD_HOST" --db-user=root --db-pass="$BD_SENHA" --db-name="$bd_nome" \
    --db-prefix=jos_
# A CLI do instalador sai com 0 mesmo quando falha.
[ -s configuration.php ] || { echo "ERRO: o Joomla não foi instalado." >&2; exit 1; }

saida="$(mktemp)"
trap 'rm -f "$saida"' EXIT
instalar() {
    php cli/joomla.php extension:install --path="$1" | tee "$saida"
    if grep -q '\[ERROR\]' "$saida"; then
        echo "ERRO: a instalação de $(basename "$1") falhou." >&2
        exit 1
    fi
}

anterior="$(cd "$repositorio" && realpath "$PACOTE_ANTERIOR")"
instalar "$anterior"
php "$repositorio/testes/Integracao/versao-anterior.php" "$BD_HOST" "$BD_SENHA" "$bd_nome" \
    "$raiz/tmp/prometheus-versao-anterior.json"

versao=$(php -r 'echo trim((string) simplexml_load_file($argv[1])->version);' \
    "$repositorio/extensoes/pkg_prometheus/pkg_prometheus.xml")
(cd "$repositorio" && ferramentas/montar-pacote.sh "$versao" > /dev/null)

instalar "$repositorio/build/pkg_prometheus-${versao}.zip"
php cli/joomla.php extension:list --type=package | grep -q "PKG_PROMETHEUS .* ${versao} " ||
    { echo "ERRO: o pkg_prometheus ${versao} não aparece instalado." >&2; exit 1; }
echo "Integração: Joomla $(php cli/joomla.php --version | cut -d' ' -f2) com o pkg_prometheus ${versao} em ${raiz}."
