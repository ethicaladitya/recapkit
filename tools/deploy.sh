#!/bin/zsh
# Copies the plugin (as shipped: .distignore applied) to a test site. Test sites only, never a live one.
# Usage: tools/deploy.sh [ssh-host] [wp-path-on-host]   (default: ocl, sites/2ewe/public_html)
set -e
HOST=${1:-ocl}
WP=${2:-sites/2ewe/public_html}
ROOT=${0:A:h:h}
rsync -az -e 'ssh -q' --delete --delete-excluded --exclude-from="$ROOT/.distignore" "$ROOT/" "$HOST:$WP/wp-content/plugins/handover-reports/"
echo "deployed to $HOST:$WP"
