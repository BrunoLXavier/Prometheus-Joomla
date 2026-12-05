#!/usr/bin/env bash
# Uso: ferramentas/montar-pacote-anterior.sh
# Monta build/pkg_prometheus-anterior.zip: o pkg_prometheus 1.0.0, o da entrega 1 instalado na AL_XAVIER, a partir
# do histórico do Git (precisa do commit no clone; no CI, checkout com fetch-depth 0). O preparar-integracao.sh o
# instala antes do pacote atual quando recebe PACOTE_ANTERIOR, para o teste da atualização (AtualizacaoTest, RR-03).
# Roda fora do contêiner do Joomla, onde há git, bash e PHP com a extensão zip.
set -euo pipefail

# Fim da entrega 1 (docs: entrega 1 concluída, #34): o pacote 1.0.0.
readonly COMMIT=ba5737a9e65fddebf713a05bb29c7ad2aba59aec
readonly VERSAO=1.0.0

raiz="$(cd "$(dirname "$0")/.." && pwd)"
arvore="$(mktemp -d)"
trap 'rm -rf "$arvore"' EXIT

git -C "$raiz" archive "$COMMIT" | tar -x -C "$arvore"
(cd "$arvore" && ferramentas/montar-pacote.sh "$VERSAO" > /dev/null)
mkdir -p "$raiz/build"
cp "$arvore/build/pkg_prometheus-${VERSAO}.zip" "$raiz/build/pkg_prometheus-anterior.zip"
echo "Pacote anterior: build/pkg_prometheus-anterior.zip (${VERSAO}, ${COMMIT:0:7})."
