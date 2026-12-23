#!/usr/bin/env bash
# Builds the plugin package into a directory: all files not listed in
# .distignore, without the cURL transport of the official client.
#
# Usage: ./bin/build.sh <target-dir> [version]
# A given version is written into the plugin header and the VERSION constant,
# so snapshots can be told apart in the plugin list.
set -euo pipefail

cd "$(dirname "$0")/.."

TARGET="${1:?Usage: ./bin/build.sh <target-dir> [version]}"
VERSION="${2:-}"
MAIN="vereinsflieger-login.php"

rm -rf "${TARGET}"
mkdir -p "${TARGET}"
rsync -a --exclude-from=.distignore --exclude=/dist --exclude=/build ./ "${TARGET}/"

if [ -n "${VERSION}" ]; then
	if ! [[ "${VERSION}" =~ ^[0-9A-Za-z.+-]+$ ]]; then
		echo "Invalid version '${VERSION}'" >&2
		exit 1
	fi
	sed -i \
		-e "s/^\( \* Version: *\).*/\1${VERSION}/" \
		-e "s/^\(const VERSION *= \)'[^']*'/\1'${VERSION}'/" \
		"${TARGET}/${MAIN}"
fi

php bin/strip-curl-transport.php "${TARGET}/includes/VereinsfliegerRestInterface.php" > /dev/null
php -l "${TARGET}/includes/VereinsfliegerRestInterface.php" > /dev/null
