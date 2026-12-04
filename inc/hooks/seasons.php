<?php
/**
 * Puts today's season on every page: data attributes on <html>, the sun's height,
 * and the season's colours for each colourway. Anyone can preview any date with
 * ?peak_date=YYYY-MM-DD; those pages are cached only briefly and aren't indexed.
 *
 * @package Peak
 */

namespace Peak\Seasons;

/** @return array{date: \DateTimeImmutable, previewing: bool} */
function today(): array {
	static $today = null;
	if ( null === $today ) {
		$now     = current_datetime();
		$param   = isset( $_GET['peak_date'] ) ? wp_unslash( $_GET['peak_date'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview.
		$date    = preview_date( $param, $now );
		$today   = [
			'date'       => $date,
			'previewing' => $date !== $now,
		];
	}
	return $today;
}

function current_state(): array {
	static $state = null;
	return $state ??= state( today()['date'] );
}

add_filter(
	'language_attributes',
	function ( $output ) {
		if ( is_admin() ) {
			return $output;
		}
		return $output . html_attributes( current_state() );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$state    = current_state();
		$palettes = wp_json_file_decode( get_theme_file_path( 'inc/seasons.json' ), [ 'associative' => true ] ) ?: [];
		// Its own handle: "peak-seasons" is assets/css/seasons.css. Printed after the colourways' CSS.
		wp_register_style( 'peak-seasons-palette', false, [ 'peak-variations' ], \Peak\VERSION );
		wp_enqueue_style( 'peak-seasons-palette' );
		wp_add_inline_style(
			'peak-seasons-palette',
			sprintf( ':root{--peak-sun:%.3F}', $state['sun'] ) . to_css( $palettes, \Peak\Variations\load(), $state['step'] )
		);
	},
	21
);

/*
 * A preview always renders the same page for its date, so it's safe to cache. A short cache
 * keeps a shared link from rendering the page afresh on every request.
 */
add_action(
	'send_headers',
	function () {
		if ( today()['previewing'] ) {
			header( 'Cache-Control: public, max-age=300' );
		}
	}
);

/* Previews are the same pages on other dates: keep them out of search results. */
add_filter(
	'wp_robots',
	function ( array $robots ): array {
		if ( today()['previewing'] ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);
