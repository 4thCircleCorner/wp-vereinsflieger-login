#!/usr/bin/env bash
# Builds dist/vereinsflieger-login-<version>.zip (see bin/build.sh).
#
# Usage: ./bin/build-zip.sh [version]
# Without a version, the version from the plugin header is used.
set -euo pipefail

cd "$(dirname "$0")/.."

SLUG="vereinsflieger-login"
VERSION="${1:-$(sed -n 's/^ \* Version: *//p' "${SLUG}.php")}"

if ! [[ "${VERSION}" =~ ^[0-9A-Za-z.+-]+$ ]]; then
	echo "Invalid or missing version '${VERSION}'" >&2
	exit 1
fi

BUILD="$(mktemp -d)"
trap 'rm -rf "${BUILD}"' EXIT

./bin/build.sh "${BUILD}/${SLUG}" "${VERSION}"

mkdir -p dist
ZIP="$(pwd)/dist/${SLUG}-${VERSION}.zip"
rm -f "${ZIP}"
(cd "${BUILD}" && zip -rq "${ZIP}" "${SLUG}")

echo "dist/${SLUG}-${VERSION}.zip"
