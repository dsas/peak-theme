<?php
use PHPUnit\Framework\TestCase;
use const Peak\Seasons\STEPS;
use function Peak\Seasons\{ step, sun_height, is_snow_day, is_fog_day, state, html_attributes, preview_date, to_css };

final class SeasonsTest extends TestCase {
	private static function d( string $ymd ): \DateTimeImmutable {
		return new \DateTimeImmutable( $ymd, new \DateTimeZone( 'Europe/London' ) );
	}

	/** @return \Generator<\DateTimeImmutable> */
	private static function days( string $from, string $to ): \Generator {
		$end = self::d( $to );
		for ( $day = self::d( $from ); $day <= $end; $day = $day->modify( '+1 day' ) ) {
			yield $day;
		}
	}

	public function test_each_step_starts_on_its_date(): void {
		foreach ( STEPS as $i => [ $start, $name ] ) {
			$first = self::d( "2027-$start" );
			$this->assertSame( $name, step( $first ), "$name starts $start" );
			$before = STEPS[ ( $i + count( STEPS ) - 1 ) % count( STEPS ) ][1];
			$this->assertSame( $before, step( $first->modify( '-1 day' ) ), "day before $name" );
		}
	}

	public function test_step_wraps_across_new_year(): void {
		foreach ( self::days( '2026-12-01', '2027-02-28' ) as $day ) {
			$this->assertSame( 'winter', step( $day ), $day->format( 'Y-m-d' ) );
		}
	}

	public function test_every_day_has_a_step(): void {
		$slugs = array_column( STEPS, 1 );
		foreach ( self::days( '2027-01-01', '2028-12-31' ) as $day ) {
			$this->assertContains( step( $day ), $slugs, $day->format( 'Y-m-d' ) );
		}
	}

	public function test_sun_height_at_solstices_and_equinox(): void {
		$this->assertEqualsWithDelta( 0.0, sun_height( self::d( '2026-12-21' ) ), 0.01 );
		$this->assertEqualsWithDelta( 1.0, sun_height( self::d( '2026-06-21' ) ), 0.01 );
		$equinox = sun_height( self::d( '2026-03-20' ) );
		$this->assertGreaterThan( 0.4, $equinox );
		$this->assertLessThan( 0.6, $equinox );
	}

	public function test_sun_height_changes_every_day(): void {
		$this->assertNotEquals( sun_height( self::d( '2026-04-10' ) ), sun_height( self::d( '2026-04-11' ) ) );
	}

	public function test_no_snow_outside_its_season(): void {
		for ( $year = 2025; $year <= 2034; $year++ ) {
			foreach ( self::days( "$year-03-01", "$year-11-19" ) as $day ) {
				$this->assertFalse( is_snow_day( $day ), $day->format( 'Y-m-d' ) );
			}
		}
	}

	public function test_snow_is_rare(): void {
		$counts = [];
		for ( $year = 2025; $year <= 2074; $year++ ) {
			foreach ( self::days( "$year-01-01", "$year-12-31" ) as $day ) {
				$key = (int) $day->format( 'n' ) === 11 ? ( (int) $day->format( 'j' ) >= 20 ? 'late-nov' : null ) : $day->format( 'n' );
				if ( null === $key ) {
					continue;
				}
				$counts[ $key ]['days'] = ( $counts[ $key ]['days'] ?? 0 ) + 1;
				$counts[ $key ]['snow'] = ( $counts[ $key ]['snow'] ?? 0 ) + ( is_snow_day( $day ) ? 1 : 0 );
			}
		}
		foreach ( [ '1' => 0.10, '12' => 0.07, '2' => 0.07, 'late-nov' => 0.04 ] as $key => $expected ) {
			$this->assertEqualsWithDelta( $expected, $counts[ $key ]['snow'] / $counts[ $key ]['days'], 0.03, "snow $key" );
		}
	}

	public function test_no_fog_on_a_snow_day(): void {
		$snow_days = 0;
		foreach ( self::days( '2025-01-01', '2074-12-31' ) as $day ) {
			if ( is_snow_day( $day ) ) {
				++$snow_days;
				$this->assertFalse( is_fog_day( $day ), $day->format( 'Y-m-d' ) );
			}
		}
		$this->assertGreaterThan( 100, $snow_days );
	}

	public function test_fog_only_october_to_march_about_one_in_ten(): void {
		$days = 0;
		$hits = 0;
		for ( $year = 2025; $year <= 2074; $year++ ) {
			foreach ( self::days( "$year-01-01", "$year-12-31" ) as $day ) {
				$month = (int) $day->format( 'n' );
				if ( $month >= 4 && $month <= 9 ) {
					$this->assertFalse( is_fog_day( $day ), $day->format( 'Y-m-d' ) );
					continue;
				}
				++$days;
				$hits += is_fog_day( $day ) ? 1 : 0;
			}
		}
		$this->assertGreaterThan( 0.06, $hits / $days );
		$this->assertLessThan( 0.14, $hits / $days );
	}

	public function test_steps_with_fog_have_a_fog_colour(): void {
		$json = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/inc/seasons.json' ), true );
		foreach ( self::days( '2027-01-01', '2027-12-31' ) as $day ) {
			$step = step( $day );
			foreach ( [ 'light', 'dark' ] as $scheme ) {
				if ( is_fog_day( $day ) ) {
					$this->assertArrayHasKey( '--peak-fog', $json[ $step ][ $scheme ], "$step $scheme" );
				}
			}
		}
	}

	public function test_state_has_the_expected_shape(): void {
		$state = state( self::d( '2027-08-20' ) );
		$this->assertSame( [ 'step', 'sun', 'snow', 'fog' ], array_keys( $state ) );
		$this->assertSame( 'heather-peak', $state['step'] );
		$this->assertFalse( $state['snow'] );
		$this->assertFalse( $state['fog'] );
	}

	public function test_leap_day_is_winter_and_march_first_has_no_snow(): void {
		$this->assertSame( 'winter', step( self::d( '2028-02-29' ) ) );
		$this->assertFalse( is_snow_day( self::d( '2028-03-01' ) ) );
	}

	public function test_html_attributes_are_valid_xml(): void {
		$attributes = html_attributes( [ 'step' => 'winter', 'snow' => true, 'fog' => true ] );
		$xml        = simplexml_load_string( '<html' . $attributes . '/>' );
		$this->assertNotFalse( $xml );
		$this->assertSame( 'winter', (string) $xml['data-season'] );
		$this->assertTrue( isset( $xml['data-snow'], $xml['data-fog'] ) );
		$this->assertSame( ' data-season="summer"', html_attributes( [ 'step' => 'summer', 'snow' => false, 'fog' => false ] ) );
	}

	public function test_preview_date_honoured(): void {
		$today = self::d( '2026-12-04' );
		$this->assertSame( '2027-08-20', preview_date( '2027-08-20', $today )->format( 'Y-m-d' ) );
		$this->assertSame( $today->getTimezone()->getName(), preview_date( '2027-08-20', $today )->getTimezone()->getName() );
	}

	public function test_preview_date_rejects_invalid_values(): void {
		$today = self::d( '2026-12-04' );
		foreach ( [ '2026-13-45', 'banana', '', null, [ '2027-08-20' ], '2027-02-30' ] as $bad ) {
			$this->assertSame( $today, preview_date( $bad, $today ), var_export( $bad, true ) );
		}
	}

	private const PALETTES = [ 'winter' => [ 'light' => [ '--peak-snow' => '#fff' ], 'dark' => [ '--peak-snow' => '#ccd' ] ] ];
	private const VARIATIONS = [ [ 'slug' => 'peak', 'scheme' => 'light' ], [ 'slug' => 'dusk', 'scheme' => 'dark' ] ];

	public function test_css_targets_each_colourway(): void {
		$css = to_css( self::PALETTES, self::VARIATIONS, 'winter' );
		$this->assertMatchesRegularExpression( '/html\[data-season="winter"\]\[data-style="peak"\][^{]*\{--peak-snow:#fff;\}/', $css );
		$this->assertMatchesRegularExpression( '/html\[data-season="winter"\]\[data-style="dusk"\][^{]*\{--peak-snow:#ccd;\}/', $css );
	}

	public function test_css_covers_day_without_stored_choice(): void {
		$css = to_css( self::PALETTES, self::VARIATIONS, 'winter' );
		$this->assertMatchesRegularExpression( '/(^|\})html\[data-season="winter"\]:not\(\[data-style\]\)[^{]*\{--peak-snow:#fff;\}/', $css );
	}

	public function test_css_covers_prefers_dark_without_stored_choice(): void {
		$css = to_css( self::PALETTES, self::VARIATIONS, 'winter' );
		$this->assertMatchesRegularExpression( '/@media \(prefers-color-scheme: dark\)\{html\[data-season="winter"\]:not\(\[data-style\]\)[^{]*\{--peak-snow:#ccd;\}\}/', $css );
	}

	public function test_css_has_only_the_given_step(): void {
		$palettes = self::PALETTES + [ 'summer' => [ 'light' => [ '--peak-snow' => '#abc' ] ] ];
		$css      = to_css( $palettes, self::VARIATIONS, 'winter' );
		$this->assertStringContainsString( 'data-season="winter"', $css );
		$this->assertStringNotContainsString( 'summer', $css );
		$this->assertSame( '', to_css( $palettes, self::VARIATIONS, 'spring' ) );
	}

	public function test_css_drops_unsafe_values_and_names(): void {
		$css = to_css( [ 'winter' => [ 'light' => [ '--peak-snow' => 'red;}body{display:none', 'Bad Name' => '#000' ] ] ], self::VARIATIONS, 'winter' );
		$this->assertStringNotContainsString( 'display:none', $css );
		$this->assertStringNotContainsString( 'Bad Name', $css );
	}

	public function test_seasons_json_covers_every_step(): void {
		$json    = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/inc/seasons.json' ), true );
		$allowed = [ '--wp--custom--sky--top', '--wp--custom--sky--bottom', '--wp--custom--sky--sun', '--wp--custom--hill--1', '--wp--custom--hill--2', '--peak-heather', '--peak-snow', '--peak-fog' ];
		$this->assertSame( array_column( STEPS, 1 ), array_keys( $json ) );
		foreach ( $json as $slug => $schemes ) {
			$this->assertSame( [ 'light', 'dark' ], array_keys( $schemes ), $slug );
			foreach ( $schemes as $scheme => $vars ) {
				$this->assertSame( [], array_diff( array_keys( $vars ), $allowed ), "$slug $scheme" );
			}
		}
	}
}
