#!/usr/bin/env bash
# Deploy a git ref to shortlinks.moosecodes.net, from your Mac.
#
#   deploy/deploy.sh v1.0.0                             # deploy a tag (the usual case)
#   deploy/deploy.sh v1.0.0 --env deploy/shortlinks.env       # also install/replace the secrets file
#   deploy/deploy.sh                                    # deploy HEAD
#
# Uploads `git archive` of the ref to the deploy user's home over the `yesterbox`
# SSH alias (override with DEPLOY_HOST), then runs deploy/remote-deploy.sh with
# sudo. You'll be asked for the deploy user's sudo password once.
# $UPLOADS is expanded by the remote shell on purpose (~ is the deploy user's home there).
# shellcheck disable=SC2088,SC2029
set -euo pipefail

REF="${1:-HEAD}"
shift || true
ENV_FILE=""
if [ "${1:-}" = "--env" ]; then
  ENV_FILE="${2:?--env needs a path}"
  [ -f "$ENV_FILE" ] || { echo "No such file: $ENV_FILE"; exit 1; }
fi

HOST="${DEPLOY_HOST:-yesterbox}"   # SSH alias or user@host
cd "$(git rev-parse --show-toplevel)"
git rev-parse --verify --quiet "$REF^{commit}" >/dev/null || { echo "Unknown ref: $REF"; exit 1; }
SHA="$(git rev-parse --short "$REF^{commit}")"  # the commit, not an annotated tag object
if [[ "$REF" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
  NAME="$REF-$SHA"
else
  NAME="$(git describe --tags --always "$REF" | tr -c 'A-Za-z0-9._\n-' '-')-$SHA"
fi
UPLOADS='~/shortlinks-uploads'

if [ "$REF" = "HEAD" ] && [ -n "$(git status --porcelain)" ]; then
  echo "Note: uncommitted changes are NOT deployed (git archive uses the commit)."
fi

echo "Uploading $NAME to $HOST"
ssh "$HOST" "mkdir -p $UPLOADS && chmod 700 $UPLOADS"
git archive --format=tar.gz "$REF" | ssh "$HOST" "cat > $UPLOADS/$NAME.tar.gz"
git show "$REF:deploy/remote-deploy.sh" | ssh "$HOST" "cat > $UPLOADS/remote-deploy.sh"
if [ -n "$ENV_FILE" ]; then
  echo "Uploading the secrets file"
  ssh "$HOST" "umask 077 && cat > $UPLOADS/shortlinks.env" < "$ENV_FILE"
fi

echo "Running the deploy on $HOST (sudo password needed)"
ssh -t "$HOST" "sudo bash $UPLOADS/remote-deploy.sh '$NAME' \$HOME/shortlinks-uploads/$NAME.tar.gz"
