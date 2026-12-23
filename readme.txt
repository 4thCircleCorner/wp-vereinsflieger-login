=== Vereinsflieger Login ===
Contributors: 4thcirclecorner
Tags: login, authentication, single sign-on, vereinsflieger, aero club
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Lets club members log in to WordPress with their Vereinsflieger.de account.

== Description ==

Vereinsflieger Login checks logins from the WordPress login form against the REST API of [Vereinsflieger.de](https://www.vereinsflieger.de) or Flightcenter Plus.

* Members log in with their Vereinsflieger username (e.g. "AB12345") or email address.
* WordPress users can be created automatically on the first login, with a configurable role, username, slug and display name.
* Existing users are linked by their Vereinsflieger user ID, or found by username, email, slug or ID.
* Any Vereinsflieger attribute (e.g. member number, status, roles) can be stored as user meta data and is updated on every login.
* Single sign-on: members who open the site from the club overview in Vereinsflieger are logged in automatically.
* "Vereinsflieger only" mode: no fallback to WordPress passwords. Administrators can always use their WordPress password.
* Works on single sites and as a network-activated plugin in multisite.

An app key is required. Create it in Vereinsflieger under Settings → REST Interface. Vereinsflieger allows 500 API requests per app key and day; one login takes four requests.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` and activate the plugin.
2. Go to Settings → Vereinsflieger Login, enter the app key (and the club ID if members belong to more than one club) and enable the login.
3. Optional: enter the integration URL shown on the settings page in Vereinsflieger to enable single sign-on.

== Frequently Asked Questions ==

= I locked myself out. What can I do? =

Administrators can always log in with their WordPress password. If that does not help, rename the plugin folder via FTP; WordPress then deactivates the plugin.

= Does two-factor authentication work? =

Not yet. Accounts with two-factor authentication get an error message.

= Why does single sign-on say that no user is linked? =

The Vereinsflieger API does not tell which club an access token belongs to. For safety, single sign-on only works for users that logged in once with their Vereinsflieger username and password.

== External services ==

This plugin connects to the REST API of Vereinsflieger.de (`https://www.vereinsflieger.de/interface/rest/`) or, if selected in the settings, Flightcenter Plus (`https://www.flightcenterplus.de/interface/rest/`). It is needed to check the credentials of club members and to read their profile. No data is sent until the login is enabled in the settings.

* **Login form:** when someone logs in with an email address or a username in the format "AB12345", the plugin sends the username, the MD5 hash of the password, the app key and the club ID to Vereinsflieger. It then reads the profile of the user (user ID, first and last name, member number, email address, status, roles, sectors) and closes the session.
* **Single sign-on:** when a member opens the integration URL from Vereinsflieger, the access token sent by Vereinsflieger is used to read the profile of the member.

Both services are provided by Breitenbach und Otero GbR.

* Vereinsflieger.de: [terms](https://www.vereinsflieger.de/AGB.htm), [privacy policy](https://www.vereinsflieger.de/Datenschutz.htm)
* Flightcenter Plus: [privacy policy](https://www.flightcenterplus.de/Datenschutz), [legal notice](https://www.flightcenterplus.de/Impressum)

== Changelog ==

= 1.0.0 =
* Rewritten according to the WordPress Coding Standards, with namespaced classes and the Settings API.
* Translatable (text domain `vereinsflieger-login`), German translation included.
* Uses the official VereinsfliegerRestInterface client; its requests go through the WordPress HTTP API with SSL certificate verification.
* New setting: Flightcenter Plus as service.
* User meta data is updated on every login instead of only being added once.
* Users are linked by their Vereinsflieger user ID.
* Single sign-on redirects to the site after login and only accepts linked users.
* Fixed: administrators could be locked out in "Vereinsflieger only" mode when Vereinsflieger rejected the login.
* Fixed: the username options "member number" did not work for new users.
* Breaking: the main file is now `vereinsflieger-login.php`, so the plugin has to be activated again after the update. Hooks are renamed from `vfl_*` to `vereinsflieger_login_*`.
