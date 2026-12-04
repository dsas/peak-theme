<?php
/**
 * Seasonal hills: what the hills look like on a given date. Pure functions.
 *
 * The calendar follows Dean's moorland hills, not round-number seasons. Each
 * step starts on its MM-DD date and lasts until the next one; dates before the
 * first start belong to the last step (winter runs over New Year). Tune the
 * dates here.
 *
 * @package Peak
 */

namespace Peak\Seasons;

const STEPS = [
	[ '03-01', 'late-winter' ],
	[ '04-10', 'spring' ],
	[ '05-15', 'late-spring' ],
	[ '06-10', 'summer' ],
	[ '07-15', 'heather-coming' ],
	[ '08-10', 'heather-peak' ],
	[ '08-31', 'heather-fading' ],
	[ '09-20', 'bracken' ],
	[ '11-01', 'late-autumn' ],
	[ '12-01', 'winter' ],
];

function step( \DateTimeImmutable $date ): string {
	$md   = $date->format( 'm-d' );
	$slug = STEPS[ count( STEPS ) - 1 ][1];
	foreach ( STEPS as [ $start, $name ] ) {
		if ( $md >= $start ) {
			$slug = $name;
		}
	}
	return $slug;
}

/** 0 at the winter solstice (21 December), 1 at the summer solstice, changing a little every day. */
function sun_height( \DateTimeImmutable $date ): float {
	$day      = $date->setTime( 0, 0 );
	$solstice = $day->setDate( (int) $day->format( 'Y' ), 12, 21 );
	if ( $solstice > $day ) {
		$solstice = $solstice->modify( '-1 year' );
	}
	$days = (int) $solstice->diff( $day )->days;
	return ( 1 - cos( 2 * M_PI * $days / 365.25 ) ) / 2;
}

/** Deterministic dice roll per date, independent for each kind of weather. */
function roll( string $kind, \DateTimeImmutable $date ): float {
	return ( crc32( $kind . ':' . $date->format( 'Y-m-d' ) ) % 1000 ) / 1000;
}

/** Snow is rare: possible from 20 November to the end of February, most often in January. Never in March. */
function snow_chance( \DateTimeImmutable $date ): float {
	switch ( (int) $date->format( 'n' ) ) {
		case 11:
			return (int) $date->format( 'j' ) >= 20 ? 0.04 : 0.0;
		case 12:
		case 2:
			return 0.07;
		case 1:
			return 0.10;
		default:
			return 0.0;
	}
}

function is_snow_day( \DateTimeImmutable $date ): bool {
	return roll( 'snow', $date ) < snow_chance( $date );
}

/** Fog: about one day in ten from October to March, but not on snow days. */
function is_fog_day( \DateTimeImmutable $date ): bool {
	$month  = (int) $date->format( 'n' );
	$chance = ( $month >= 10 || $month <= 3 ) ? 0.10 : 0.0;
	return roll( 'fog', $date ) < $chance && ! is_snow_day( $date );
}

/** @return array{step: string, sun: float, snow: bool, fog: bool} */
function state( \DateTimeImmutable $date ): array {
	return [
		'step'      => step( $date ),
		'sun'       => sun_height( $date ),
		'snow'      => is_snow_day( $date ),
		'fog'       => is_fog_day( $date ),
	];
}

/**
 * The season state as attributes for <html>. Every attribute has a value: core also prints
 * language_attributes into the sitemap stylesheets, which are XML.
 *
 * @param array{step: string, snow: bool, fog: bool} $state
 */
function html_attributes( array $state ): string {
	$out = ' data-season="' . htmlspecialchars( $state['step'], ENT_QUOTES ) . '"';
	if ( $state['snow'] ) {
		$out .= ' data-snow=""';
	}
	if ( $state['fog'] ) {
		$out .= ' data-fog=""';
	}
	return $out;
}

/** A ?peak_date=YYYY-MM-DD preview, honoured only for a real date. */
function preview_date( mixed $param, \DateTimeImmutable $today ): \DateTimeImmutable {
	if ( ! is_string( $param ) ) {
		return $today;
	}
	$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $param, $today->getTimezone() );
	return ( $date && $date->format( 'Y-m-d' ) === $param ) ? $date : $today;
}

/** "--name:value;" pairs, skipping anything that isn't a plain custom property or could break out of the rule. */
function declarations( array $vars ): string {
	$out = '';
	foreach ( $vars as $name => $value ) {
		if ( ! preg_match( '/^--[a-z0-9-]+$/', (string) $name ) || preg_match( '/[;{}<>]/', (string) $value ) ) {
			continue;
		}
		$out .= $name . ':' . $value . ';';
	}
	return $out;
}

/**
 * Seasonal colour overrides for one step, for every colourway, mirroring how inc/lib/variations.php
 * applies them: a stored choice sets html[data-style]; with none, the first light colourway applies,
 * or the first dark one when the system prefers dark.
 *
 * @param array<string,array{light?:array,dark?:array}> $palettes   inc/seasons.json, keyed by step slug.
 * @param array<int,array{slug:string,scheme:string}>   $variations From Peak\Variations\collect().
 * @param string                                        $step       The step to emit; the others never match the page.
 */
function to_css( array $palettes, array $variations, string $step ): string {
	$palettes  = array_intersect_key( $palettes, [ $step => true ] );
	$schemes   = array_column( $variations, 'scheme' );
	$has_light = in_array( 'light', $schemes, true );
	$has_dark  = in_array( 'dark', $schemes, true );
	$css       = '';
	foreach ( $palettes as $slug => $palette ) {
		if ( ! preg_match( '/^[a-z0-9-]+$/', (string) $slug ) ) {
			continue;
		}
		$season = 'html[data-season="' . $slug . '"]';
		foreach ( $variations as $v ) {
			$decls = declarations( $palette[ 'dark' === $v['scheme'] ? 'dark' : 'light' ] ?? [] );
			if ( '' !== $decls ) {
				$sel  = $season . '[data-style="' . $v['slug'] . '"]';
				$css .= $sel . ',' . $sel . ' body{' . $decls . '}';
			}
		}
		$unset = $season . ':not([data-style])';
		$light = $has_light ? declarations( $palette['light'] ?? [] ) : '';
		if ( '' !== $light ) {
			$css .= $unset . ',' . $unset . ' body{' . $light . '}';
		}
		$dark = $has_dark ? declarations( $palette['dark'] ?? [] ) : '';
		if ( '' !== $dark ) {
			$css .= '@media (prefers-color-scheme: dark){' . $unset . ',' . $unset . ' body{' . $dark . '}}';
		}
	}
	return $css;
}
