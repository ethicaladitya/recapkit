#!/bin/zsh
# Copies the plugin (as shipped: .distignore applied) to a test site. Test sites only, never a live one.
# Usage: tools/deploy.sh <ssh-host> <wp-path-on-host>   e.g. tools/deploy.sh staging sites/example/public_html
set -e
[[ $# -eq 2 ]] || { echo "usage: tools/deploy.sh <ssh-host> <wp-path-on-host>"; exit 1; }
HOST=$1
WP=$2
ROOT=${0:A:h:h}
rsync -az -e 'ssh -q' --delete --delete-excluded --exclude-from="$ROOT/.distignore" "$ROOT/" "$HOST:$WP/wp-content/plugins/recapkit/"
echo "deployed to $HOST:$WP"
