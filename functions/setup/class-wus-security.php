<?php
defined('ABSPATH') || exit;

/**
 * WUS_Security
 * User-Enumeration unterbinden:
 * - REST API: /wp/v2/users Endpunkte für nicht eingeloggte Besucher entfernen
 * - ?author=1 und Autorenarchive: Redirect auf die Startseite
 * - Core-Sitemap: User-Provider entfernen (/wp-sitemap-users-1.xml)
 * - oEmbed: Autorname/-URL aus der Antwort entfernen
 * - Login-Fehlermeldung vereinheitlichen (kein Rückschluss auf gültigen Benutzernamen)
 */
class WUS_Security
{
	/**
	 * Boot: registriert alle Hooks/Filter dieses Moduls.
	 */
	public static function init(): void
	{
		add_filter('rest_endpoints', [__CLASS__, 'remove_users_rest_endpoint']);
		add_action('template_redirect', [__CLASS__, 'block_author_requests']);
		add_filter('wp_sitemaps_add_provider', [__CLASS__, 'remove_users_sitemap_provider'], 10, 2);
		add_filter('oembed_response_data', [__CLASS__, 'strip_oembed_author']);
		add_filter('login_errors', [__CLASS__, 'generic_login_error']);
	}

	/**
	 * REST API: Users-Endpunkte für nicht eingeloggte Besucher entfernen.
	 * Effekt: /wp-json/wp/v2/users und /wp-json/wp/v2/users/<id> liefern 404 statt Benutzerdaten.
	 */
	public static function remove_users_rest_endpoint(array $endpoints): array
	{
		if (!is_user_logged_in()) {
			unset($endpoints['/wp/v2/users']);
			unset($endpoints['/wp/v2/users/(?P<id>[\d]+)']);
		}
		return $endpoints;
	}

	/**
	 * ?author=1 und Autorenarchive: Redirect auf die Startseite.
	 * Effekt: Username-Slug lässt sich nicht mehr über das Autorenarchiv erraten.
	 */
	public static function block_author_requests(): void
	{
		if (is_admin()) {
			return;
		}

		if (isset($_GET['author']) || is_author()) {
			wp_safe_redirect(home_url('/'), 301);
			exit;
		}
	}

	/**
	 * Core-Sitemap: User-Provider entfernen.
	 * Effekt: /wp-sitemap-users-1.xml existiert nicht mehr.
	 */
	public static function remove_users_sitemap_provider($provider, string $name)
	{
		return ('users' === $name) ? false : $provider;
	}

	/**
	 * oEmbed: Autorname und -URL aus der Antwort entfernen.
	 * Effekt: /wp-json/oembed/1.0/embed liefert keine Autoreninfos mehr.
	 */
	public static function strip_oembed_author(array $data): array
	{
		unset($data['author_name'], $data['author_url']);
		return $data;
	}

	/**
	 * Login-Fehlermeldung vereinheitlichen.
	 * Effekt: "Benutzername unbekannt" und "Passwort falsch" liefern dieselbe Meldung,
	 * damit sich gültige Benutzernamen nicht per Brute-Force am Login-Formular erraten lassen.
	 */
	public static function generic_login_error(): string
	{
		return __('Login fehlgeschlagen: Benutzername oder Passwort ist falsch.', 'webundso');
	}
}
