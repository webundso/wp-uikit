<?php
/**
 * Eigene UIkit-Icons: alle SVGs aus /assets/icons/ registrieren.
 * Dateiname = Icon-Name (logo-mark.svg → uk-icon="logo-mark").
 */

defined('ABSPATH') || exit;

function WUS_get_custom_icons(): array
{
		$icons = [];

		foreach (glob(get_theme_file_path('assets/icons') . '/*.svg') ?: [] as $file) {
				$svg = (string) file_get_contents($file);

				// Alles vor <svg> (XML-Prolog, Doctype, Kommentare) abschneiden.
				$start = stripos($svg, '<svg');
				if (false === $start) {
						continue;
				}
				$svg = trim(substr($svg, $start));

				// Schwarz als Wort oder rgb() → #000, damit UIkit es durch currentColor ersetzt.
				$svg = preg_replace('/\b(fill|stroke)=(["\'])(?:black|rgb\(0,\s*0,\s*0\))\2/i', '$1="#000"', $svg);

				// Grösse normalisieren: 20px hoch, Breite proportional zur viewBox.
				$svg = preg_replace_callback('/^<svg\b[^>]*>/i', static function (array $m): string {
						if (!preg_match('/\sviewBox=["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/', $m[0], $box) || (float) $box[2] <= 0) {
								return $m[0];
						}
						$tag   = preg_replace('/\s(?:width|height)=(["\']).*?\1/i', '', $m[0]);
						$width = round(20 * (float) $box[1] / (float) $box[2], 2);

						return preg_replace('/^<svg/i', '<svg width="' . $width . '" height="20"', $tag);
				}, $svg);

				$icons[basename($file, '.svg')] = $svg;
		}

		return $icons;
}

// Sucht den Handle, unter dem uikit.js bzw. uikit.min.js enqueued ist.
function WUS_get_uikit_handle(): ?string
{
		foreach (wp_scripts()->registered as $handle => $script) {
				$path = (string) parse_url((string) $script->src, PHP_URL_PATH);

				if (preg_match('~(?:^|/)uikit(?:\.min)?\.js$~', $path) && wp_script_is($handle, 'enqueued')) {
						return $handle;
				}
		}

		return null;
}

function WUS_add_custom_icons(): void
{
		$icons = WUS_get_custom_icons();

		$handle = WUS_get_uikit_handle();

		if ($icons && $handle) {
				wp_add_inline_script($handle, 'UIkit.icon.add(' . wp_json_encode($icons) . ');');
		}
}

// Frontend (Editor-iframe bewusst ausgenommen - UIkit-JS läuft dort nicht).
add_action('wp_enqueue_scripts', 'WUS_add_custom_icons', 100);
