<?php
/**
 * Amazon KDP paperback full-wrap geometry.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calculates back / spine / front slices from one KDP wrap file.
 */
class KH_Author_Suite_KDP {

	public const BLEED_IN = 0.125;

	/**
	 * Inches of spine per page, keyed by paper type.
	 *
	 * @return array<string, float>
	 */
	public static function paper_thickness(): array {
		return array(
			'white' => 0.002252,
			'cream' => 0.0025,
			'color' => 0.002347,
		);
	}

	/**
	 * Named trim presets in inches.
	 *
	 * @return array<string, array{w: float, h: float, label: string}>
	 */
	public static function trim_presets(): array {
		return array(
			'5x8'     => array(
				'w'     => 5.0,
				'h'     => 8.0,
				'label' => '5" × 8"',
			),
			'5.25x8'  => array(
				'w'     => 5.25,
				'h'     => 8.0,
				'label' => '5.25" × 8"',
			),
			'5.5x8.5' => array(
				'w'     => 5.5,
				'h'     => 8.5,
				'label' => '5.5" × 8.5"',
			),
			'6x9'     => array(
				'w'     => 6.0,
				'h'     => 9.0,
				'label' => '6" × 9"',
			),
			'custom'  => array(
				'w'     => 6.0,
				'h'     => 9.0,
				'label' => 'Custom',
			),
		);
	}

	/**
	 * Resolve trim width and height from block attributes.
	 *
	 * @param array<string, mixed> $atts Block attributes.
	 * @return array{w: float, h: float}
	 */
	public static function trim_size( array $atts ): array {
		$preset = isset( $atts['trimPreset'] ) ? (string) $atts['trimPreset'] : '6x9';
		$presets = self::trim_presets();

		if ( 'custom' === $preset ) {
			$w = isset( $atts['trimWidth'] ) ? (float) $atts['trimWidth'] : 6.0;
			$h = isset( $atts['trimHeight'] ) ? (float) $atts['trimHeight'] : 9.0;
			return array(
				'w' => max( 1.0, $w ),
				'h' => max( 1.0, $h ),
			);
		}

		if ( isset( $presets[ $preset ] ) ) {
			return array(
				'w' => $presets[ $preset ]['w'],
				'h' => $presets[ $preset ]['h'],
			);
		}

		return array(
			'w' => 6.0,
			'h' => 9.0,
		);
	}

	/**
	 * Spine width in inches from page count and paper type.
	 *
	 * @param int    $pages Page count.
	 * @param string $paper white|cream|color.
	 */
	public static function spine_from_pages( int $pages, string $paper ): float {
		$map = self::paper_thickness();
		$ppi = $map[ $paper ] ?? $map['cream'];
		return max( 0.0, $pages ) * $ppi;
	}

	/**
	 * Build slice geometry for a wrap cover.
	 *
	 * Units are inches when the image size is unknown, and pixels when the
	 * Media Library width/height are available. CSS only needs the ratios.
	 *
	 * @param array<string, mixed> $atts Block attributes.
	 * @return array<string, float|string>
	 */
	public static function geometry( array $atts ): array {
		$trim   = self::trim_size( $atts );
		$paper  = isset( $atts['paperType'] ) ? (string) $atts['paperType'] : 'cream';
		$pages  = isset( $atts['pageCount'] ) ? (int) $atts['pageCount'] : 0;
		$mode   = isset( $atts['sliceMode'] ) ? (string) $atts['sliceMode'] : 'kdp';
		$img_w  = isset( $atts['wrapWidth'] ) ? (float) $atts['wrapWidth'] : 0.0;
		$img_h  = isset( $atts['wrapHeight'] ) ? (float) $atts['wrapHeight'] : 0.0;
		$bleed  = self::BLEED_IN;
		$spine  = self::spine_from_pages( $pages, $paper );

		if ( $spine <= 0 ) {
			$spine = 0.08 * $trim['h'];
		}

		$full_w = ( 2 * $bleed ) + ( 2 * $trim['w'] ) + $spine;
		$full_h = ( 2 * $bleed ) + $trim['h'];
		$unit   = 'in';

		if ( $img_w > 0 && $img_h > 0 ) {
			$unit  = 'px';
			$scale = $img_h / $full_h;
			$full_w = $img_w;
			$full_h = $img_h;
			$bleed  = self::BLEED_IN * $scale;
			$trim_w = $trim['w'] * $scale;
			$trim_h = $trim['h'] * $scale;

			if ( 'manual' === $mode ) {
				$bleed_pct = isset( $atts['bleedPercent'] ) ? (float) $atts['bleedPercent'] : ( $bleed / $img_w * 100 );
				$spine_pct = isset( $atts['spinePercent'] ) ? (float) $atts['spinePercent'] : ( max( 0.5, $spine * $scale ) / $img_w * 100 );
				$bleed     = max( 0.0, min( 20.0, $bleed_pct ) ) / 100 * $img_w;
				$spine     = max( 0.4, min( 30.0, $spine_pct ) ) / 100 * $img_w;
				$trim_w    = max( 1.0, ( $img_w - ( 2 * $bleed ) - $spine ) / 2 );
				$trim_h    = max( 1.0, $img_h - ( 2 * $bleed ) );
			} else {
				// Prefer the uploaded wrap: leftover width after trim + bleed is the spine.
				$measured = $img_w - ( 2 * $bleed ) - ( 2 * $trim_w );
				if ( $measured > 1 ) {
					$spine = $measured;
				} else {
					$spine = max( 1.0, $spine * $scale );
				}
			}

			return self::pack( $full_w, $full_h, $trim_w, $trim_h, $bleed, $spine, $unit );
		}

		if ( 'manual' === $mode ) {
			$bleed_pct = isset( $atts['bleedPercent'] ) ? (float) $atts['bleedPercent'] : 1.0;
			$spine_pct = isset( $atts['spinePercent'] ) ? (float) $atts['spinePercent'] : 6.0;
			$full_w    = 100.0;
			$full_h    = 100.0 * ( $trim['h'] + 2 * self::BLEED_IN ) / ( ( 2 * $trim['w'] ) + 2 * self::BLEED_IN + $spine );
			$bleed     = max( 0.0, min( 20.0, $bleed_pct ) );
			$spine     = max( 0.4, min( 30.0, $spine_pct ) );
			$trim_w    = max( 1.0, ( $full_w - ( 2 * $bleed ) - $spine ) / 2 );
			$trim_h    = max( 1.0, $full_h - ( 2 * ( $bleed / $full_w ) * $full_h ) );
			return self::pack( $full_w, $full_h, $trim_w, $trim_h, $bleed, $spine, 'pct' );
		}

		return self::pack( $full_w, $full_h, $trim['w'], $trim['h'], $bleed, $spine, $unit );
	}

	/**
	 * Normalize geometry values used by CSS custom properties.
	 *
	 * @param float  $full_w Full wrap width.
	 * @param float  $full_h Full wrap height.
	 * @param float  $trim_w Trim width.
	 * @param float  $trim_h Trim height.
	 * @param float  $bleed  Outer bleed.
	 * @param float  $spine  Spine width.
	 * @param string $unit   Unit label.
	 * @return array<string, float|string>
	 */
	private static function pack( float $full_w, float $full_h, float $trim_w, float $trim_h, float $bleed, float $spine, string $unit ): array {
		$spine_x = $bleed + $trim_w;
		$front_x = $bleed + $trim_w + $spine;

		return array(
			'full_w'      => $full_w,
			'full_h'      => $full_h,
			'trim_w'      => $trim_w,
			'trim_h'      => $trim_h,
			'bleed'       => $bleed,
			'spine'       => $spine,
			'spine_x'     => $spine_x,
			'front_x'     => $front_x,
			'spine_ratio' => $trim_h > 0 ? $spine / $trim_h : 0.1,
			'unit'        => $unit,
		);
	}

	/**
	 * Inline style attribute containing the CSS variables for a wrap slice.
	 *
	 * @param array<string, float|string> $geo Geometry from geometry().
	 */
	public static function css_vars( array $geo ): string {
		$vars = array(
			'--kdp-full-w'    => $geo['full_w'],
			'--kdp-full-h'    => $geo['full_h'],
			'--kdp-trim-w'    => $geo['trim_w'],
			'--kdp-trim-h'    => $geo['trim_h'],
			'--kdp-bleed'     => $geo['bleed'],
			'--kdp-spine'     => $geo['spine'],
			'--kdp-spine-x'   => $geo['spine_x'],
			'--kdp-front-x'   => $geo['front_x'],
			'--spine-ratio'   => $geo['spine_ratio'],
		);

		$parts = array();
		foreach ( $vars as $name => $value ) {
			$parts[] = $name . ':' . round( (float) $value, 4 );
		}

		return implode( ';', $parts );
	}
}
