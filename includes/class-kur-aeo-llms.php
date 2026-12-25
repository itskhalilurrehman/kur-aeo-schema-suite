<?php
/**
 * Dynamic /llms.txt Endpoint Handler.
 *
 * @package KUR_AEO_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class KUR_AEO_LLMS
 */
class KUR_AEO_LLMS {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'register_query_var' ) );
		// Priority 0 runs before redirect_canonical(), which would add a trailing slash.
		add_action( 'template_redirect', array( $this, 'render_llms_txt' ), 0 );
	}

	/**
	 * Add custom rewrite rule for /llms.txt.
	 *
	 * @return void
	 */
	public static function add_rewrite_rules() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?kur_llms_txt=1', 'top' );
	}

	/**
	 * Register custom query variable.
	 *
	 * @param array $vars Existing query vars.
	 * @return array
	 */
	public function register_query_var( $vars ) {
		$vars[] = 'kur_llms_txt';
		return $vars;
	}

	/**
	 * Output plain-text Markdown response when /llms.txt is requested.
	 *
	 * @return void
	 */
	public function render_llms_txt() {
		if ( 1 !== absint( get_query_var( 'kur_llms_txt' ) ) ) {
			return;
		}

		$options = get_option( KUR_AEO_Settings::OPTION_KEY, array() );
		if ( isset( $options['enable_llms'] ) && 0 === absint( $options['enable_llms'] ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		$brand_name = ! empty( $options['org_name'] ) ? $options['org_name'] : get_bloginfo( 'name' );
		$summary    = ! empty( $options['org_summary'] ) ? $options['org_summary'] : get_bloginfo( 'description' );

		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'X-Content-Type-Options: nosniff' );

		$output   = array();
		$output[] = '# ' . kur_aeo_plain_text( $brand_name );
		$output[] = '';

		$summary = kur_aeo_plain_text( $summary );
		if ( '' !== $summary ) {
			$output[] = '> ' . $summary;
			$output[] = '';
		}

		$output[] = '## Core Pages';

		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'has_password'   => false,
				'post__not_in'   => $this->get_excluded_page_ids(),
				'posts_per_page' => 15,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		foreach ( $pages as $page ) {
			$output[] = sprintf(
				'- [%s](%s)',
				$this->get_link_text( $page ),
				esc_url_raw( get_permalink( $page ) )
			);
		}

		$output[] = '';
		$output[] = '## Recent Articles';

		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => 20,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		foreach ( $posts as $post ) {
			$line    = sprintf(
				'- [%s](%s)',
				$this->get_link_text( $post ),
				esc_url_raw( get_permalink( $post ) )
			);
			$summary = $this->get_post_summary( $post );

			$output[] = '' !== $summary ? $line . ': ' . $summary : $line;
		}

		/**
		 * Filter the final llms.txt plain text lines before output.
		 *
		 * @param array $output Lines of Markdown text.
		 */
		$output = apply_filters( 'kur_aeo_llms_txt_lines', $output );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text response with Content-Type: text/plain.
		echo implode( "\n", $output ) . "\n";
		exit;
	}

	/**
	 * Get a post title that is safe to use as Markdown link text.
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	private function get_link_text( $post ) {
		$title = kur_aeo_plain_text( get_the_title( $post ) );

		return str_replace( array( '[', ']' ), array( '\\[', '\\]' ), $title );
	}

	/**
	 * Get a short plain-text summary without shortcodes.
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	private function get_post_summary( $post ) {
		$text = '' !== trim( $post->post_excerpt )
			? $post->post_excerpt
			: wp_trim_words( strip_shortcodes( $post->post_content ), 22 );

		return kur_aeo_plain_text( strip_shortcodes( $text ) );
	}

	/**
	 * Get pages with no value to a reader of llms.txt, such as the cart.
	 *
	 * @return int[]
	 */
	private function get_excluded_page_ids() {
		$ids = array();

		if ( function_exists( 'wc_get_page_id' ) ) {
			$ids = array(
				wc_get_page_id( 'cart' ),
				wc_get_page_id( 'checkout' ),
				wc_get_page_id( 'myaccount' ),
			);
		}

		/**
		 * Filter the page IDs left out of llms.txt.
		 *
		 * @param int[] $ids Page IDs.
		 */
		$ids = (array) apply_filters( 'kur_aeo_llms_excluded_page_ids', $ids );

		return array_values( array_filter( array_map( 'intval', $ids ), static fn( $id ) => $id > 0 ) );
	}
}
