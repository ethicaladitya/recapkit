#!/bin/zsh
# Builds build/handover-reports.zip (folder handover-reports/) as it would ship: .distignore applied, vendor-prefixed built.
set -e
ROOT=${0:A:h:h}
cd "$ROOT"
[[ -f vendor-prefixed/autoload.php ]] || composer install --no-interaction
rm -rf build && mkdir -p build/handover-reports
rsync -a --exclude-from=.distignore ./ build/handover-reports/
(cd build && zip -qr handover-reports.zip handover-reports)
echo "build/handover-reports.zip ($(du -h build/handover-reports.zip | cut -f1))"
