#!/usr/bin/env bash
# Envia o site e o painel para a hospedagem por FTP (curl).
#
# Uso (Git Bash, na raiz do projeto):
#   bash tools/deploy.sh              envia tudo
#   bash tools/deploy.sh --desde REF  envia só o que mudou desde o commit REF
#   bash tools/deploy.sh --teste      só lista o que seria enviado
#
# O acesso fica em .deploy/ftp.local (fora do git):
#   FTP_HOST=ftp.exemplo.com.br   FTP_USER=...   FTP_PASS=...   FTP_DIR=/public_html
# A configuração de produção fica em .deploy/config.php e vai para app/config.php.
set -euo pipefail
cd "$(dirname "$0")/.."

CRED=.deploy/ftp.local
[ -f "$CRED" ] || { echo "Falta $CRED"; exit 1; }
FTP_HOST=$(grep -E '^FTP_HOST=' "$CRED" | cut -d= -f2-)
FTP_USER=$(grep -E '^FTP_USER=' "$CRED" | cut -d= -f2-)
FTP_PASS=$(grep -E '^FTP_PASS=' "$CRED" | cut -d= -f2-)
FTP_DIR=$(grep -E '^FTP_DIR=' "$CRED" | cut -d= -f2-)
FTP_DIR=${FTP_DIR:-/public_html}
[ -n "$FTP_HOST" ] || { echo "Preencha FTP_HOST em $CRED"; exit 1; }

TESTE=0
DESDE=""
while [ $# -gt 0 ]; do
  case "$1" in
    --teste) TESTE=1 ;;
    --desde) DESDE="$2"; shift ;;
  esac
  shift
done

# O que NÃO vai para o servidor
EXCLUIR='^(README\.md|.*\.md|\.gitignore|\.nojekyll|package(-lock)?\.json|tools/|propostas/|reference/)'

if [ -n "$DESDE" ]; then
  LISTA=$(git diff --name-only --diff-filter=ACMR "$DESDE" HEAD; git diff --name-only --diff-filter=ACMR)
else
  LISTA=$(git ls-files)
fi
LISTA=$(printf '%s\n' "$LISTA" | sort -u | grep -Ev "$EXCLUIR" | while read -r f; do [ -f "$f" ] && echo "$f"; done)

TOTAL=$(printf '%s\n' "$LISTA" | grep -c . || true)
echo "Arquivos para enviar: $TOTAL (+ app/config.php de produção)"

if [ "$TESTE" = 1 ]; then
  printf '%s\n' "$LISTA"
  exit 0
fi

ENVIAR_CONFIG=1
if [ ! -f .deploy/config.php ] || grep -q PREENCHER .deploy/config.php; then
  ENVIAR_CONFIG=0
  echo "Aviso: .deploy/config.php sem os dados do banco. O app/config.php do servidor NAO sera enviado (suba-o manualmente)."
fi

enviar() { # origem destino
  curl -sS --ssl --ftp-create-dirs --retry 2 -u "$FTP_USER:$FTP_PASS" \
    -T "$1" "ftp://$FTP_HOST$FTP_DIR/$2"
}

N=0
while read -r f; do
  [ -n "$f" ] || continue
  N=$((N + 1))
  printf '[%d/%d] %s\n' "$N" "$TOTAL" "$f"
  enviar "$f" "$f"
done <<< "$LISTA"

if [ "$ENVIAR_CONFIG" = 1 ]; then
  echo "app/config.php (produção)"
  enviar .deploy/config.php app/config.php
fi
git rev-parse HEAD > .deploy/ultimo-deploy
echo "Pronto. Commit enviado: $(cat .deploy/ultimo-deploy)"
