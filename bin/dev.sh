#!/usr/bin/env bash
# Local development environment (Docker in WSL or Linux).
#
# Usage: ./bin/dev.sh <command> [args]
# From Windows PowerShell in the repository folder: wsl ./bin/dev.sh <command>
set -euo pipefail

cd "$(dirname "$0")/.."

WP_PORT="${WP_PORT:-8080}"
WP_URL="http://localhost:${WP_PORT}"

export WP_PORT
export HOST_UID="$(id -u)"
export HOST_GID="$(id -g)"

# Xdebug connects from the container to the editor on Windows. In WSL's NAT
# mode, Windows is the default gateway; it changes after a reboot.
if [ -z "${XDEBUG_CLIENT_HOST:-}" ] && grep -qi microsoft /proc/version 2>/dev/null; then
	if [ "$(wslinfo --networking-mode 2>/dev/null || echo nat)" = "nat" ]; then
		XDEBUG_CLIENT_HOST="$(ip route show default | awk '{print $3; exit}')"
		export XDEBUG_CLIENT_HOST
	fi
fi

compose() {
	docker compose "$@"
}

# WP-CLI runs as www-data (uid 33), the owner of the WordPress files.
wp() {
	compose run --rm --user 33:33 tools wp "$@"
}

composer() {
	compose run --rm tools composer "$@"
}

wait_for_wordpress() {
	echo "Waiting for WordPress files ..."
	for _ in $(seq 1 60); do
		if compose exec -T wordpress test -f /var/www/html/wp-config.php 2>/dev/null; then
			return 0
		fi
		sleep 2
	done
	echo "WordPress did not start, see: docker compose logs wordpress" >&2
	exit 1
}

setup() {
	wait_for_wordpress

	if ! wp core is-installed 2>/dev/null; then
		wp core install \
			--url="${WP_URL}" \
			--title="Vereinsflieger Login Dev" \
			--admin_user=admin \
			--admin_password=admin \
			--admin_email=admin@example.com \
			--skip-email
		wp language core install de_DE --activate
		wp rewrite structure '/%postname%/' --hard
	fi

	wp plugin activate vereinsflieger-login

	if [ ! -d vendor ]; then
		composer install
	fi

	echo
	echo "WordPress:  ${WP_URL}/wp-admin/ (admin / admin)"
	echo "Debug log:  ./bin/dev.sh log"
	echo "Xdebug:     host ${XDEBUG_CLIENT_HOST:-host.docker.internal}:${XDEBUG_CLIENT_PORT:-9303}"
}

case "${1:-help}" in
	up)
		compose up -d --build
		setup
		;;
	setup)
		setup
		;;
	down)
		compose down
		;;
	reset)
		# Removes the database and WordPress files, keeps the repository.
		compose down --volumes
		;;
	wp)
		shift
		wp "$@"
		;;
	composer)
		shift
		composer "$@"
		;;
	lint)
		shift
		composer lint -- "$@"
		;;
	fix)
		shift
		composer lint:fix -- "$@"
		;;
	pot)
		wp i18n make-pot . languages/vereinsflieger-login.pot --exclude=docs,vendor,.docker
		;;
	mo)
		wp i18n make-mo languages
		;;
	zip)
		shift
		compose run --rm tools ./bin/build-zip.sh "$@"
		;;
	log)
		compose exec wordpress sh -c 'touch wp-content/debug.log && tail -n 50 -f wp-content/debug.log'
		;;
	shell)
		compose run --rm tools sh
		;;
	*)
		cat <<-EOF
		Usage: ./bin/dev.sh <command>

		  up        Build, start and set up WordPress on ${WP_URL}
		  down      Stop the containers
		  reset     Stop and delete database and WordPress files
		  setup     Install WordPress and activate the plugin (runs with "up")
		  wp ...    Run WP-CLI, e.g. ./bin/dev.sh wp user list
		  composer  Run Composer
		  lint      Check the WordPress Coding Standards
		  fix       Fix coding standard violations automatically
		  pot       Update languages/vereinsflieger-login.pot
		  mo        Compile the .po files in languages/
		  zip [ver] Build dist/vereinsflieger-login-<version>.zip
		  log       Follow wp-content/debug.log
		  shell     Open a shell in the tools container
		EOF
		;;
esac
