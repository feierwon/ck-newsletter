<?php
/**
 * Archive page rendering and caching.
 *
 * Intercepts the designated archive page and replaces its content with
 * a paginated list of sent campaigns fetched from the connected platform.
 * Uses transient caching to avoid hitting the API on every page load.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CKN_Archive
 *
 * Handles the newsletter campaign archive page.
 */
class CKN_Archive {

	/**
	 * Singleton instance.
	 *
	 * @var CKN_Archive|null
	 */
	private static ?CKN_Archive $instance = null;

	/**
	 * Transient cache prefix.
	 *
	 * @var string
	 */
	private const CACHE_PREFIX = 'ckn_archive_';

	/**
	 * Cache TTL in seconds (1 hour).
	 *
	 * @var int
	 */
	private const CACHE_TTL = 3600;

	/**
	 * Return the singleton instance.
	 *
	 * @return CKN_Archive
	 */
	public static function get_instance(): CKN_Archive {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		// Intentionally left empty.
	}

	/**
	 * Initialise archive hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'the_content', array( $this, 'filter_archive_content' ) );
		add_action( 'wp_ajax_ckn_clear_archive_cache', array( $this, 'ajax_clear_cache' ) );
	}

	/**
	 * Filter the content of the designated archive page.
	 *
	 * Replaces the page content with the campaign archive list when
	 * viewing the page selected in settings.
	 *
	 * @param string $content The original page content.
	 * @return string Modified content with archive, or original content.
	 */
	public function filter_archive_content( string $content ): string {
		if ( ! is_page() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$archive_page_id = (int) CKN_Settings::get( 'archive_page_id' );

		if ( 0 === $archive_page_id || get_the_ID() !== $archive_page_id ) {
			return $content;
		}

		$provider = CKN_Settings::get_provider();
		if ( null === $provider ) {
			return $content;
		}

		return $this->render_archive();
	}

	/**
	 * Render the campaign archive HTML.
	 *
	 * @return string Archive HTML.
	 */
	private function render_archive(): string {
		$settings = CKN_Settings::get_all();
		$per_page = max( 1, (int) $settings['archive_per_page'] );

		// Get current page from query var.
		$paged = max( 1, (int) get_query_var( 'paged', 1 ) );
		$offset = ( $paged - 1 ) * $per_page;

		// Try cache first.
		$cache_key  = self::CACHE_PREFIX . $paged . '_' . $per_page;
		$campaigns  = get_transient( $cache_key );
		$from_cache = false;

		if ( false === $campaigns ) {
			$provider  = CKN_Settings::get_provider();
			$campaigns = $provider ? $provider->get_campaigns( $per_page, $offset ) : false;

			if ( false !== $campaigns && is_array( $campaigns ) ) {
				set_transient( $cache_key, $campaigns, self::CACHE_TTL );
			}
		} else {
			$from_cache = true;
		}

		// If we still have nothing, show fallback.
		if ( empty( $campaigns ) || ! is_array( $campaigns ) ) {
			return $this->render_fallback();
		}

		$show_date    = $settings['archive_show_date'];
		$show_preview = $settings['archive_show_preview'];

		ob_start();
		?>
		<div class="ck-newsletter-archive">
			<ul class="ck-newsletter-archive__list">
				<?php foreach ( $campaigns as $campaign ) : ?>
					<li class="ck-newsletter-archive__item">
						<a class="ck-newsletter-archive__link"
						   href="<?php echo esc_url( $campaign['url'] ); ?>"
						   target="_blank"
						   rel="noopener noreferrer">
							<?php echo esc_html( $campaign['title'] ); ?>
						</a>

						<?php if ( $show_date && ! empty( $campaign['date'] ) ) : ?>
							<time class="ck-newsletter-archive__date"
								  datetime="<?php echo esc_attr( $campaign['date'] ); ?>">
								<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $campaign['date'] ) ) ); ?>
							</time>
						<?php endif; ?>

						<?php if ( $show_preview && ! empty( $campaign['preview_text'] ) ) : ?>
							<p class="ck-newsletter-archive__preview">
								<?php echo esc_html( $campaign['preview_text'] ); ?>
							</p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php
			// Show pagination if we got a full page of results (there may be more).
			if ( count( $campaigns ) >= $per_page ) :
				$this->render_pagination( $paged );
			endif;
			?>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render pagination links.
	 *
	 * @param int $current_page The current page number.
	 * @return void
	 */
	private function render_pagination( int $current_page ): void {
		$archive_page_id = (int) CKN_Settings::get( 'archive_page_id' );
		$base_url        = get_permalink( $archive_page_id );

		?>
		<nav class="ck-newsletter-archive__pagination" aria-label="<?php esc_attr_e( 'Newsletter archive pagination', 'ck-newsletter' ); ?>">
			<?php if ( $current_page > 1 ) : ?>
				<a class="ck-newsletter-archive__prev"
				   href="<?php echo esc_url( $this->get_page_url( $base_url, $current_page - 1 ) ); ?>">
					<?php esc_html_e( 'Newer issues', 'ck-newsletter' ); ?>
				</a>
			<?php endif; ?>

			<a class="ck-newsletter-archive__next"
			   href="<?php echo esc_url( $this->get_page_url( $base_url, $current_page + 1 ) ); ?>">
				<?php esc_html_e( 'Older issues', 'ck-newsletter' ); ?>
			</a>
		</nav>
		<?php
	}

	/**
	 * Build a paginated URL using WordPress pretty permalinks.
	 *
	 * @param string $base_url The archive page URL.
	 * @param int    $page     The page number.
	 * @return string Paginated URL.
	 */
	private function get_page_url( string $base_url, int $page ): string {
		if ( $page <= 1 ) {
			return $base_url;
		}

		if ( get_option( 'permalink_structure' ) ) {
			return trailingslashit( $base_url ) . 'page/' . $page . '/';
		}

		return add_query_arg( 'paged', $page, $base_url );
	}

	/**
	 * Render fallback content when campaigns can't be loaded.
	 *
	 * @return string Fallback HTML.
	 */
	private function render_fallback(): string {
		return '<div class="ck-newsletter-archive">'
			. '<p class="ck-newsletter-archive__fallback">'
			. esc_html__( 'No newsletters available right now. Check back soon!', 'ck-newsletter' )
			. '</p></div>';
	}

	/**
	 * Clear all archive transient caches.
	 *
	 * @return void
	 */
	public static function clear_cache(): void {
		global $wpdb;

		// Delete all transients matching our prefix.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				'_transient_' . self::CACHE_PREFIX . '%',
				'_transient_timeout_' . self::CACHE_PREFIX . '%'
			)
		);
	}

	/**
	 * AJAX handler: clear the archive cache.
	 *
	 * @return void
	 */
	public function ajax_clear_cache(): void {
		check_ajax_referer( 'ckn_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'ck-newsletter' ) );
		}

		self::clear_cache();
		wp_send_json_success( __( 'Cache cleared.', 'ck-newsletter' ) );
	}
}
