# Vereinsflieger Login

WordPress plugin that lets club members log in with their [Vereinsflieger.de](https://www.vereinsflieger.de) account. See [readme.txt](readme.txt) for features, installation and changelog.

Moved from: https://github.com/4thCircleCorner/vereinsflieger-login

## Structure

| File | Purpose |
| --- | --- |
| `vereinsflieger-login.php` | Plugin header and bootstrap |
| `includes/class-plugin.php` | Wires the components together, activation, text domain |
| `includes/class-settings.php` | Settings storage and sanitizing (option `vfl_settings`) |
| `includes/VereinsfliegerRestInterface.php` | Official PHP client of Vereinsflieger, unchanged. Replace it with new versions from Vereinsflieger. In the plugin package, `bin/strip-curl-transport.php` replaces the body of its unused `SendRequest()`, because WordPress.org does not accept its cURL code without SSL verification. |
| `includes/class-rest-interface.php` | Subclass of the official client that sends requests through the WordPress HTTP API (SSL verification, IPv4) |
| `includes/class-api-client.php` | Login and profile on top of the official client, with translated errors |
| `includes/class-authenticator.php` | `authenticate` filter for the login form |
| `includes/class-user-sync.php` | Finds, creates and updates WordPress users |
| `includes/class-sso-endpoint.php` | Single sign-on endpoint `index.php?vfl_api` |
| `includes/class-admin.php` | Settings page (Settings API, single site and network) |
| `includes/class-user-profile.php` | Vereinsflieger IDs in profile and user list |
| `languages/` | Translation template and German translation |
| `docs/` | Official API documentation of Vereinsflieger |

## Hooks

| Hook | Type | Description |
| --- | --- | --- |
| `vereinsflieger_login_setting` | filter | Value of a single setting |
| `vereinsflieger_login_api_url` | filter | REST API base URL |
| `vereinsflieger_login_force_ipv4` | filter | Force IPv4 for API requests (default `true`) |
| `vereinsflieger_login_is_vereinsflieger_username` | filter | Whether a username is checked against Vereinsflieger |
| `vereinsflieger_login_exclusive` | filter | Whether the WordPress password check is skipped |
| `vereinsflieger_login_user_meta_map` | filter | Vereinsflieger attributes stored as user meta |
| `vereinsflieger_login_new_user_data` | filter | Arguments for `wp_insert_user()` |
| `vereinsflieger_login_sso_origins` | filter | Allowed origins for single sign-on |
| `vereinsflieger_login_sso_redirect` | filter | Redirect target after single sign-on |
| `vereinsflieger_login_user_created` | action | A user was created |
| `vereinsflieger_login_auth_success` | action | A user was authenticated |
| `vereinsflieger_login_auth_failure` | action | The sign-in at Vereinsflieger failed |

## Development

The development environment runs in Docker (Linux or WSL 2): WordPress with PHP 8.3 and Xdebug, MariaDB, and a tools container with Composer, PHPCS and WP-CLI. The repository is mounted as the plugin, so changes are live.

```sh
./bin/dev.sh up        # start and set up http://localhost:8080 (admin / admin)
./bin/dev.sh lint      # WordPress Coding Standards
./bin/dev.sh fix       # fix coding standard violations automatically
./bin/dev.sh pot       # update languages/vereinsflieger-login.pot
./bin/dev.sh mo        # compile languages/*.po
./bin/dev.sh log       # follow wp-content/debug.log
./bin/dev.sh wp ...    # WP-CLI, e.g. ./bin/dev.sh wp user list
./bin/dev.sh down      # stop; "reset" also deletes database and WordPress files
```

From Windows PowerShell, run the same commands with `wsl` in front, e.g. `wsl ./bin/dev.sh up`.

### Editor (VS Code / VSCodium)

- **IntelliSense:** `./bin/dev.sh up` installs `php-stubs/wordpress-stubs` to `vendor/`, which Intelephense and DEVSENSE PHP Tools index automatically. Use only one of the two extensions in this workspace (Extensions → gear → "Disable (Workspace)").
- **PHPCS while typing:** the extension `wongjn.php-sniffer` uses `.vscode/bin/phpcs.bat`, which runs PHPCS from `vendor/` with `C:\xampp\php\php.exe`. Set the environment variable `PHP_BINARY` to use another PHP.
- **Xdebug:** start "Xdebug: WordPress in Docker" in the debug view, then open any page with `?XDEBUG_SESSION_START=1` once. The cookie then triggers debugging for all requests, including the login form; `?XDEBUG_SESSION_STOP=1` ends it. The debugger listens on port 9303, because Windows often reserves 9003 for Hyper-V (`netsh interface ipv4 show excludedportrange protocol=tcp`). Use `XDEBUG_CLIENT_PORT` and the `port` in `.vscode/launch.json` to change it.

## Releases

GitHub Actions builds the plugin ZIP from all files not listed in `.distignore` (`bin/build.sh`, `bin/build-zip.sh`, locally `./bin/dev.sh zip`). The build removes the cURL transport of the official client and fails if any cURL call is left, or if `SendRequest()` cannot be found after an update of the official client.

- **Snapshot** ([snapshot.yml](.github/workflows/snapshot.yml)): every push and pull request runs the checks (PHPCS, PHP 7.4–8.4 syntax, translations) and builds `vereinsflieger-login-<version>-dev.<run>.<commit>.zip`, available as artifact of the run for 30 days. Pushes to the default branch also update the pre-release `snapshot` on the releases page.
- **Release** ([release.yml](.github/workflows/release.yml)): pushing a tag `v<version>` runs the checks, verifies that the plugin header, the `VERSION` constant and the `Stable tag` in `readme.txt` match the tag, and publishes a GitHub release with the ZIP. The release notes are taken from the changelog entry in `readme.txt`. Tags with a suffix such as `v1.1.0-beta.1` become pre-releases.

To publish a release, update the three version numbers and the changelog, commit, then:

```sh
git tag v1.0.0
git push origin v1.0.0
```

## WordPress.org

[wordpress-org.yml](.github/workflows/wordpress-org.yml) publishes to the plugin directory via SVN ([10up/action-wordpress-plugin-deploy](https://github.com/10up/action-wordpress-plugin-deploy)), with the same files as the ZIP (`.distignore`). Before the upload, [Plugin Check](https://github.com/WordPress/plugin-check-action) runs on the package and stops the deployment on errors.

- **Release:** after each GitHub release without suffix, `release.yml` calls the workflow.
- **Manually:** Actions → WordPress.org → Run workflow with a tag; "dry run" is preselected.
- **Readme and assets only:** pushes to `master` that change `readme.txt` or `.wordpress-org/` update them without a release, as long as the `Stable tag` is already published.

All jobs are skipped until the repository variable `WPORG_SLUG` is set.

### Setup

1. Submit the plugin once by hand at https://wordpress.org/plugins/developers/add/ (ZIP from a GitHub release) and wait for the review. The slug assigned by the reviewers can differ from `vereinsflieger-login`; then the `Text Domain` header and all text domains in the code must be changed to it.
2. Settings → Environments → New environment `wordpress-org`. Add the secrets `SVN_USERNAME` (WordPress.org username) and `SVN_PASSWORD` (the SVN password from your WordPress.org profile under "Account & Security", not the login password). Optionally require a reviewer, so each deployment waits for your approval.
3. Settings → Secrets and variables → Actions → Variables: `WPORG_SLUG` = the assigned slug.
4. Optional: banner (`banner-772x250.png`, `banner-1544x500.png`), icon (`icon-128x128.png`, `icon-256x256.png`) and screenshots (`screenshot-1.png`, …) in `.wordpress-org/`.

Contributors in `readme.txt` must be WordPress.org usernames.
