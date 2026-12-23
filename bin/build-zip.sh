#!/usr/bin/env bash
# Builds dist/vereinsflieger-login-<version>.zip with all files not listed in .distignore.
#
# Usage: ./bin/build-zip.sh [version]
# Without a version, the version from the plugin header is used. A given
# version is written into the plugin header and the VERSION constant of the
# packaged copy, so snapshots can be told apart in the plugin list.
set -euo pipefail

cd "$(dirname "$0")/.."

SLUG="vereinsflieger-login"
MAIN="${SLUG}.php"
VERSION="${1:-$(sed -n 's/^ \* Version: *//p' "${MAIN}")}"

if ! [[ "${VERSION}" =~ ^[0-9A-Za-z.+-]+$ ]]; then
	echo "Invalid or missing version '${VERSION}'" >&2
	exit 1
fi

BUILD="$(mktemp -d)"
trap 'rm -rf "${BUILD}"' EXIT

rsync -a --exclude-from=.distignore --exclude=/dist ./ "${BUILD}/${SLUG}/"

sed -i \
	-e "s/^\( \* Version: *\).*/\1${VERSION}/" \
	-e "s/^\(const VERSION *= \)'[^']*'/\1'${VERSION}'/" \
	"${BUILD}/${SLUG}/${MAIN}"

mkdir -p dist
ZIP="$(pwd)/dist/${SLUG}-${VERSION}.zip"
rm -f "${ZIP}"
(cd "${BUILD}" && zip -rq "${ZIP}" "${SLUG}")

echo "dist/${SLUG}-${VERSION}.zip"
