#!/bin/zsh
# Releases the plugin to WordPress.org SVN (after the plugin is approved).
#   tools/svn-release.sh            stage trunk, the version tag and assets in build/svn, then show what changed
#   tools/svn-release.sh --commit   the same, then commit (asks for your WordPress.org SVN password)
# The version comes from the plugin header and must match "Stable tag" in readme.txt.
set -e
ROOT=${0:A:h:h}; cd "$ROOT"
SLUG=handover-reports
SVN_URL=https://plugins.svn.wordpress.org/$SLUG
VERSION=$(sed -n 's/^ \* Version: *//p' handover-reports.php | tr -d '[:space:]')
STABLE=$(sed -n 's/^Stable tag: *//p' readme.txt | tr -d '[:space:]')
[[ "$VERSION" == "$STABLE" ]] || { echo "Version $VERSION in the plugin header but Stable tag $STABLE in readme.txt"; exit 1; }
command -v svn >/dev/null || { echo "svn is not installed (brew install subversion)"; exit 1; }

tools/build-zip.sh
mkdir -p build && cd build
[[ -d svn/.svn ]] && svn update -q svn || svn checkout -q --depth immediates "$SVN_URL" svn
svn update -q --set-depth infinity svn/trunk svn/assets
[[ -d svn/tags/$VERSION ]] && { echo "tags/$VERSION already exists in SVN: bump the version first"; exit 1; }

rsync -a --delete --exclude .svn handover-reports/ svn/trunk/
rsync -a --delete --exclude .svn "$ROOT/.wordpress-org/" svn/assets/
cd svn
svn status | awk '/^\?/{print $2}' | xargs -r svn add -q
svn status | awk '/^!/{print $2}' | xargs -r svn rm -q
for f in assets/*.png(N); do svn propset -q svn:mime-type image/png "$f"; done
svn copy -q trunk "tags/$VERSION"
svn status
if [[ "$1" == "--commit" ]]; then
	svn commit -m "Release $VERSION"
	echo "Released $VERSION: https://wordpress.org/plugins/$SLUG/"
else
	echo "\nStaged $VERSION in build/svn. Check the list above, then run: tools/svn-release.sh --commit"
fi
