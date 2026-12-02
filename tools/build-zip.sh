#!/bin/zsh
# Builds build/recapkit.zip (folder recapkit/) as it would ship: .distignore applied, vendor-prefixed built.
set -e
ROOT=${0:A:h:h}
cd "$ROOT"
[[ -f vendor-prefixed/autoload.php ]] || composer install --no-interaction
rm -rf build && mkdir -p build/recapkit
rsync -a --exclude-from=.distignore ./ build/recapkit/
(cd build && zip -qr recapkit.zip recapkit)
echo "build/recapkit.zip ($(du -h build/recapkit.zip | cut -f1))"
