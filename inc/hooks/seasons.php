<?php
/**
 * Puts today's season on every page: data attributes on <html>, the sun's height,
 * and the season's colours for each colourway. Anyone can preview any date with
 * ?peak_date=YYYY-MM-DD; those pages aren't cached.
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

function current(): array {
	static $state = null;
	return $state ??= state( today()['date'] );
}

add_filter(
	'language_attributes',
	function ( $output ) {
		if ( is_admin() ) {
			return $output;
		}
		$state   = current();
		$output .= ' data-season="' . esc_attr( $state['step'] ) . '"';
		if ( $state['snow'] ) {
			$output .= ' data-snow';
		}
		if ( $state['fog'] ) {
			$output .= ' data-fog';
		}
		return $output;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$palettes = wp_json_file_decode( get_theme_file_path( 'inc/seasons.json' ), [ 'associative' => true ] ) ?: [];
		wp_register_style( 'peak-seasons', false, [ 'peak-variations' ], \Peak\VERSION );
		wp_enqueue_style( 'peak-seasons' );
		wp_add_inline_style(
			'peak-seasons',
			sprintf( ':root{--peak-sun:%.3F}', current()['sun'] ) . to_css( $palettes, \Peak\Variations\load() )
		);
	},
	21
);

add_action(
	'send_headers',
	function () {
		if ( today()['previewing'] ) {
			nocache_headers();
		}
	}
);
