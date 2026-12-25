<?php
/**
 * JSON-LD Structured Data Generator.
 *
 * @package KUR_AEO_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class KUR_AEO_Schema
 */
class KUR_AEO_Schema {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_json_ld' ), 5 );
	}

	/**
	 * Output validated JSON-LD structured data in the document head.
	 *
	 * @return void
	 */
	public function output_json_ld() {
		$options = get_option( KUR_AEO_Settings::OPTION_KEY, array() );
		if ( isset( $options['enable_json'] ) && 0 === absint( $options['enable_json'] ) ) {
			return;
		}

		/**
		 * Filter whether to print the JSON-LD block.
		 *
		 * Off by default when an SEO plugin that prints its own schema is active.
		 *
		 * @param bool $enabled Whether to print the schema.
		 */
		if ( ! apply_filters( 'kur_aeo_output_schema', '' === self::get_active_seo_plugin() ) ) {
			return;
		}

		$brand_name = ! empty( $options['org_name'] ) ? $options['org_name'] : get_bloginfo( 'name' );
		$site_url   = home_url( '/' );

		$graph = array();

		$organization = array(
			'@type' => 'Organization',
			'@id'   => esc_url_raw( $site_url . '#organization' ),
			'name'  => kur_aeo_plain_text( $brand_name ),
			'url'   => esc_url_raw( $site_url ),
		);

		$logo_url = $this->get_logo_url( $options );
		if ( '' !== $logo_url ) {
			$organization['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => esc_url_raw( $logo_url ),
			);
		}

		if ( ! empty( $options['social_urls'] ) && is_array( $options['social_urls'] ) ) {
			$organization['sameAs'] = array_values( array_map( 'esc_url_raw', $options['social_urls'] ) );
		}

		$graph[] = $organization;

		$graph[] = array(
			'@type'     => 'WebSite',
			'@id'       => esc_url_raw( $site_url . '#website' ),
			'url'       => esc_url_raw( $site_url ),
			'name'      => kur_aeo_plain_text( $brand_name ),
			'publisher' => array(
				'@id' => esc_url_raw( $site_url . '#organization' ),
			),
		);

		if ( is_singular( 'post' ) ) {
			$post_id = get_queried_object_id();
			$article = array(
				'@type'            => 'Article',
				'@id'              => esc_url_raw( get_permalink( $post_id ) . '#article' ),
				'mainEntityOfPage' => esc_url_raw( get_permalink( $post_id ) ),
				'headline'         => kur_aeo_plain_text( get_the_title( $post_id ) ),
				'datePublished'    => get_the_date( DATE_W3C, $post_id ),
				'dateModified'     => get_the_modified_date( DATE_W3C, $post_id ),
				'author'           => array(
					'@type' => 'Person',
					'name'  => kur_aeo_plain_text( get_the_author_meta( 'display_name', get_post_field( 'post_author', $post_id ) ) ),
				),
				'publisher'        => array(
					'@id' => esc_url_raw( $site_url . '#organization' ),
				),
			);

			$image_url = post_password_required( $post_id ) ? false : get_the_post_thumbnail_url( $post_id, 'full' );
			if ( $image_url ) {
				$article['image'] = array( esc_url_raw( $image_url ) );
			}

			$graph[] = $article;
		}

		/**
		 * Filter the JSON-LD @graph entities before encoding.
		 *
		 * @param array $graph Schema graph items.
		 */
		$graph = apply_filters( 'kur_aeo_schema_graph', $graph );

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		// JSON_HEX_TAG stops any value from closing the script element early.
		$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
		if ( ! $json ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG above.
		echo "\n" . '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}

	/**
	 * Get the name of an active SEO plugin that prints its own schema.
	 *
	 * @return string Plugin name, or an empty string if none is active.
	 */
	public static function get_active_seo_plugin() {
		$plugins = array(
			'WPSEO_VERSION'             => 'Yoast SEO',
			'RANK_MATH_VERSION'         => 'Rank Math',
			'AIOSEO_VERSION'            => 'All in One SEO',
			'SEOPRESS_VERSION'          => 'SEOPress',
			'THE_SEO_FRAMEWORK_VERSION' => 'The SEO Framework',
		);

		foreach ( $plugins as $constant => $name ) {
			if ( defined( $constant ) ) {
				return $name;
			}
		}

		return '';
	}

	/**
	 * Get the logo: the saved URL, then the theme logo, then the site icon.
	 *
	 * @param array $options Plugin options.
	 * @return string
	 */
	private function get_logo_url( $options ) {
		if ( ! empty( $options['logo_url'] ) ) {
			return $options['logo_url'];
		}

		$logo_id = absint( get_theme_mod( 'custom_logo' ) );
		$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';

		return $logo ? $logo : (string) get_site_icon_url();
	}
}
