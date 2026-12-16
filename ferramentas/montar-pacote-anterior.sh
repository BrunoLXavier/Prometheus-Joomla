#!/usr/bin/env bash
# Uso: ferramentas/montar-pacote-anterior.sh
# Monta build/pkg_prometheus-anterior.zip: o pkg_prometheus 1.2.0, o da rodada 3a da entrega 3 instalado na AL_XAVIER,
# a partir do histórico do Git (precisa do commit no clone; no CI, checkout com fetch-depth 0). O preparar-integracao.sh o
# instala antes do pacote atual quando recebe PACOTE_ANTERIOR, para o teste da atualização (AtualizacaoTest, RR-03).
# Roda fora do contêiner do Joomla, onde há git, bash e PHP com a extensão zip.
set -euo pipefail

# Fim da rodada 3a da entrega 3 (tarefas 3.1 a 3.9, verificada pelo Bruno em 14/12/2026): o pacote 1.2.0. A
# atualização testada no CI parte dele (escolha 13 da especificação do acabamento da 3a).
readonly COMMIT=0a549901d4c592957d3669a44bc9f586dfd5c5de
readonly VERSAO=1.2.0

raiz="$(cd "$(dirname "$0")/.." && pwd)"
arvore="$(mktemp -d)"
trap 'rm -rf "$arvore"' EXIT

git -C "$raiz" archive "$COMMIT" | tar -x -C "$arvore"
(cd "$arvore" && ferramentas/montar-pacote.sh "$VERSAO" > /dev/null)
mkdir -p "$raiz/build"
cp "$arvore/build/pkg_prometheus-${VERSAO}.zip" "$raiz/build/pkg_prometheus-anterior.zip"
echo "Pacote anterior: build/pkg_prometheus-anterior.zip (${VERSAO}, ${COMMIT:0:7})."
