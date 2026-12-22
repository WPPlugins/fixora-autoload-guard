<?php
/**
 * Site Health integration for Fixora Autoload Guard.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fixoaugu_Site_Health {

	/**
	 * Register the direct Site Health test.
	 *
	 * @param array $tests Registered tests.
	 * @return array
	 */
	public static function register_test( $tests ) {
		$tests['direct']['fixoaugu_autoload_size'] = array(
			'label' => __( 'Autoloaded options size', 'fixora-autoload-guard' ),
			'test'  => array( __CLASS__, 'test_autoload_size' ),
		);

		return $tests;
	}

	/**
	 * Report autoload size in Tools -> Site Health.
	 *
	 * @return array Test result.
	 */
	public static function test_autoload_size() {
		$stats = Fixoaugu_Scanner::get_stats();
		$size  = $stats['total_size'];
		$url   = admin_url( 'tools.php?page=fixoaugu-autoload-guard' );

		$result = array(
			'label'       => sprintf(
				/* translators: %s: formatted byte size */
				__( 'Autoloaded data is %s', 'fixora-autoload-guard' ),
				size_format( $size )
			),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Performance', 'fixora-autoload-guard' ),
				'color' => 'blue',
			),
			'description' => sprintf(
				'<p>%s</p>',
				sprintf(
					/* translators: %s: formatted byte size */
					__( '%s of options data loads into memory on every page view. Autoload Guard keeps this lean.', 'fixora-autoload-guard' ),
					size_format( $size )
				)
			),
			'actions'     => sprintf(
				'<p><a href="%s">%s</a></p>',
				esc_url( $url ),
				esc_html__( 'Open Autoload Guard', 'fixora-autoload-guard' )
			),
			'test'        => 'fixoaugu_autoload_size',
		);

		if ( $size >= FIXOAUGU_THRESHOLD_CRITICAL ) {
			$result['status']      = 'critical';
			$result['label']       = sprintf(
				/* translators: %s: formatted byte size */
				__( 'Autoloaded data is too large (%s)', 'fixora-autoload-guard' ),
				size_format( $size )
			);
			$result['description'] = sprintf(
				'<p>%s</p>',
				__( 'Your autoloaded options exceed the healthy threshold. Every page view loads all of this into memory. Open Autoload Guard to switch off autoload on the heaviest options.', 'fixora-autoload-guard' )
			);
		} elseif ( $size >= FIXOAUGU_THRESHOLD_WARNING ) {
			$result['status']      = 'recommended';
			$result['label']       = sprintf(
				/* translators: %s: formatted byte size */
				__( 'Autoloaded data is getting heavy (%s)', 'fixora-autoload-guard' ),
				size_format( $size )
			);
			$result['description'] = sprintf(
				'<p>%s</p>',
				__( 'Your autoloaded options are growing. Review the heaviest ones in Autoload Guard before they start slowing down the site.', 'fixora-autoload-guard' )
			);
		}

		return $result;
	}
}
