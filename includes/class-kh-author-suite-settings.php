<?php
/**
 * Plugin settings and the Settings → KH Author Suite screen.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers, sanitizes, and renders plugin options.
 */
class KH_Author_Suite_Settings {

	public const OPTION = 'kh_author_suite_settings';

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Cached settings.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $cache = null;

	/**
	 * Get the singleton.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Default option values. All feature modules start enabled.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'enable_dark_blocksy'     => 1,
			'enable_book_covers'      => 1,
			'enable_review_carousel'  => 1,
			'enable_short_stories'    => 1,
			'enable_accessibility'    => 1,
			'review_pull_quotes'      => 1,
			'show_review_count'       => 0,
			'carousel_interval'       => 4500,
			'stories_slug'            => 'stories',
			'enable_header_autohide'  => 1,
			'header_selector'         => 'header#header.ct-header, .site-header',
			'enable_post_hero'        => 1,
			'enable_books_series_cols'=> 1,
		);
	}

	/**
	 * Hook admin UI.
	 */
	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
		add_filter( 'plugin_action_links_' . KH_AUTHOR_SUITE_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Return merged settings.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		if ( null !== $this->cache ) {
			return $this->cache;
		}

		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$this->cache = array_merge( self::defaults(), $stored );
		return $this->cache;
	}

	/**
	 * Read one setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public function get( string $key ): mixed {
		$all = $this->all();
		return $all[ $key ] ?? null;
	}

	/**
	 * Whether a feature module is enabled.
	 *
	 * @param string $key Setting key such as enable_book_covers.
	 */
	public function enabled( string $key ): bool {
		return 1 === (int) $this->get( $key );
	}

	/**
	 * Persist defaults on first activation.
	 */
	public function maybe_seed(): void {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
		update_option( 'kh_author_suite_stories_slug', $this->get( 'stories_slug' ) );
		$this->cache = null;
	}

	/**
	 * Register the setting with the Settings API.
	 */
	public function register(): void {
		register_setting(
			'kh_author_suite',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize submitted settings and flush rewrites when the archive slug changes.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize( mixed $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$previous = $this->all();
		$clean    = self::defaults();

		$clean['enable_dark_blocksy']    = KH_Author_Suite_Helpers::sanitize_toggle( $input['enable_dark_blocksy'] ?? 0 );
		$clean['enable_book_covers']     = KH_Author_Suite_Helpers::sanitize_toggle( $input['enable_book_covers'] ?? 0 );
		$clean['enable_review_carousel'] = KH_Author_Suite_Helpers::sanitize_toggle( $input['enable_review_carousel'] ?? 0 );
		$clean['enable_short_stories']   = KH_Author_Suite_Helpers::sanitize_toggle( $input['enable_short_stories'] ?? 0 );
		$clean['enable_accessibility']   = KH_Author_Suite_Helpers::sanitize_toggle( $input['enable_accessibility'] ?? 0 );
		$clean['review_pull_quotes']     = KH_Author_Suite_Helpers::sanitize_toggle( $input['review_pull_quotes'] ?? 0 );
		$clean['show_review_count']      = KH_Author_Suite_Helpers::sanitize_toggle( $input['show_review_count'] ?? 0 );
		$clean['carousel_interval']      = KH_Author_Suite_Helpers::sanitize_interval( $input['carousel_interval'] ?? 4500 );
		$clean['stories_slug']           = KH_Author_Suite_Helpers::sanitize_slug( $input['stories_slug'] ?? 'stories' );
		$clean['enable_header_autohide'] = KH_Author_Suite_Helpers::sanitize_toggle( $input['enable_header_autohide'] ?? 0 );
		$clean['header_selector']        = KH_Author_Suite_Site_Polish::sanitize_selector( $input['header_selector'] ?? '' );
		$clean['enable_post_hero']       = KH_Author_Suite_Helpers::sanitize_toggle( $input['enable_post_hero'] ?? 0 );
		$clean['enable_books_series_cols'] = KH_Author_Suite_Helpers::sanitize_toggle( $input['enable_books_series_cols'] ?? 0 );

		$slug_changed    = (string) $previous['stories_slug'] !== (string) $clean['stories_slug'];
		$module_changed  = (int) $previous['enable_short_stories'] !== (int) $clean['enable_short_stories'];

		if ( $slug_changed || $module_changed ) {
			update_option( 'kh_author_suite_stories_slug', $clean['stories_slug'] );
			// Prime cache so register_post_type() reads the slug being saved, not the prior request cache.
			$this->cache = $clean;
			if ( (int) $clean['enable_short_stories'] === 1 && class_exists( KH_Author_Suite_Short_Stories::class ) ) {
				if ( post_type_exists( KH_Author_Suite_Short_Stories::POST_TYPE ) ) {
					unregister_post_type( KH_Author_Suite_Short_Stories::POST_TYPE );
				}
				KH_Author_Suite_Short_Stories::register_post_type();
			}
			delete_option( 'rewrite_rules' );
			flush_rewrite_rules( true );
		}

		$this->cache = $clean;
		return $clean;
	}

	/**
	 * Add the settings page under Settings.
	 */
	public function add_menu(): void {
		add_options_page(
			__( 'KH Author Suite', 'kh-author-suite' ),
			__( 'KH Author Suite', 'kh-author-suite' ),
			'manage_options',
			'kh-author-suite',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Settings page assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin( string $hook ): void {
		if ( 'settings_page_kh-author-suite' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'kh-author-suite-admin',
			KH_AUTHOR_SUITE_URL . 'assets/css/admin.css',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/css/admin.css' )
		);
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array<int, string> $links Existing links.
	 * @return array<int, string>
	 */
	public function action_links( array $links ): array {
		$url = admin_url( 'options-general.php?page=kh-author-suite' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'kh-author-suite' ) . '</a>' );
		return $links;
	}

	/**
	 * Render the settings page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = $this->all();
		?>
		<div class="wrap kh-author-suite-settings">
			<h1><?php echo esc_html__( 'KH Author Suite', 'kh-author-suite' ); ?></h1>
			<p class="kh-author-suite-lead">
				<?php echo esc_html__( 'Toggle individual modules for this site. All modules are enabled by default so an author site can switch from inline Additional CSS to the plugin with no visual change.', 'kh-author-suite' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'kh_author_suite' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Feature modules', 'kh-author-suite' ); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_dark_blocksy]" value="1" <?php checked( (int) $settings['enable_dark_blocksy'], 1 ); ?> />
									<?php echo esc_html__( 'Dark-Mode Blocksy & Sticky Header Styles', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Site-wide dark palette, sticky translucent header, blog cards, forms, and footer colors.', 'kh-author-suite' ); ?></p>

								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_book_covers]" value="1" <?php checked( (int) $settings['enable_book_covers'], 1 ); ?> />
									<?php echo esc_html__( '3D Interactive Book Covers', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Hover-to-spine and click-to-flip covers. Supports existing .kh-book-stage markup, the [kh_book_cover] shortcode, and the 3D Book Cover block.', 'kh-author-suite' ); ?></p>

								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_review_carousel]" value="1" <?php checked( (int) $settings['enable_review_carousel'], 1 ); ?> />
									<?php echo esc_html__( 'Reader Review Carousel', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Horizontal review carousel with borderless arrows, hover pause, and a See more toggle only when a review actually overflows.', 'kh-author-suite' ); ?></p>

								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_short_stories]" value="1" <?php checked( (int) $settings['enable_short_stories'], 1 ); ?> />
									<?php echo esc_html__( 'Short Story E-Reader (Custom Post Type)', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Registers Short Stories, a public archive, and the in-browser reading view.', 'kh-author-suite' ); ?></p>

								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_accessibility]" value="1" <?php checked( (int) $settings['enable_accessibility'], 1 ); ?> />
									<?php echo esc_html__( 'Accessibility Enhancements', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'WCAG 2.1 AA helpers: visible focus rings, stronger form borders, underlined footer links, reduced-motion support, and cleaner ARIA on books and carousels.', 'kh-author-suite' ); ?></p>

								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_header_autohide]" value="1" <?php checked( (int) $settings['enable_header_autohide'], 1 ); ?> />
									<?php echo esc_html__( 'Auto-Hide Sticky Header', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Hide the sticky header when scrolling down, and reveal it when scrolling up or near the top. Stays visible for keyboard focus, open menus, and reduced motion.', 'kh-author-suite' ); ?></p>

								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_post_hero]" value="1" <?php checked( (int) $settings['enable_post_hero'], 1 ); ?> />
									<?php echo esc_html__( 'Uncropped Single-Post Hero', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Show the featured image at its natural aspect ratio, with the title on the image and the meta row centered below it.', 'kh-author-suite' ); ?></p>

								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_books_series_cols]" value="1" <?php checked( (int) $settings['enable_books_series_cols'], 1 ); ?> />
									<?php echo esc_html__( 'Aligned Books & Series Columns', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Keep book and series cards top-aligned and pin each column’s buttons to the bottom. Use the kh-books-series-cols class or the Books & Series columns block style.', 'kh-author-suite' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Review quotes', 'kh-author-suite' ); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[review_pull_quotes]" value="1" <?php checked( (int) $settings['review_pull_quotes'], 1 ); ?> />
									<?php echo esc_html__( 'Pull-quote mode', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'On by default. Shortcodes and the Review Carousel block show the first one or two sentences. Turn this off to use expandable full quotes with See more.', 'kh-author-suite' ); ?></p>
								<p class="description"><?php echo esc_html__( 'Use short verbatim pull-quotes, or reader testimonials you have permission to publish. Link out to Amazon or Goodreads for the full review.', 'kh-author-suite' ); ?></p>

								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[show_review_count]" value="1" <?php checked( (int) $settings['show_review_count'], 1 ); ?> />
									<?php echo esc_html__( 'Show review counts', 'kh-author-suite' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Off by default. When enabled, the carousel shows the current review number, such as 1 / 4.', 'kh-author-suite' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="kh-header-selector"><?php echo esc_html__( 'Header selector', 'kh-author-suite' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="kh-header-selector"
								name="<?php echo esc_attr( self::OPTION ); ?>[header_selector]"
								value="<?php echo esc_attr( (string) $settings['header_selector'] ); ?>"
								class="regular-text"
							/>
							<p class="description"><?php echo esc_html__( 'CSS selector for the sticky header. Default: header#header.ct-header, .site-header', 'kh-author-suite' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="kh-carousel-interval"><?php echo esc_html__( 'Carousel interval (ms)', 'kh-author-suite' ); ?></label>
						</th>
						<td>
							<input
								type="number"
								id="kh-carousel-interval"
								name="<?php echo esc_attr( self::OPTION ); ?>[carousel_interval]"
								value="<?php echo esc_attr( (string) $settings['carousel_interval'] ); ?>"
								min="1500"
								max="30000"
								step="100"
							/>
							<p class="description"><?php echo esc_html__( 'How long each review stays on screen before the next slide. Default: 4500.', 'kh-author-suite' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="kh-stories-slug"><?php echo esc_html__( 'Short story archive slug', 'kh-author-suite' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="kh-stories-slug"
								name="<?php echo esc_attr( self::OPTION ); ?>[stories_slug]"
								value="<?php echo esc_attr( (string) $settings['stories_slug'] ); ?>"
								class="regular-text"
							/>
							<p class="description"><?php echo esc_html__( 'Public archive path, for example /stories/. Rewrite rules flush automatically when this slug changes.', 'kh-author-suite' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<div class="kh-author-suite-notes">
				<h2><?php echo esc_html__( 'Migrating from inline styles', 'kh-author-suite' ); ?></h2>
				<p><?php echo esc_html__( 'If this site currently loads dark Blocksy CSS, 3D book covers, or the review carousel from Additional CSS or a synced pattern, enable the matching modules here, then remove the old inline CSS and script so rules are not applied twice.', 'kh-author-suite' ); ?></p>
				<h2><?php echo esc_html__( 'Shortcodes', 'kh-author-suite' ); ?></h2>
				<p><code>[kh_book_cover front="…" spine="…" back="…" title="…" alt="…" url="…" button_label="…" id="…"]</code></p>
				<p><?php echo esc_html__( 'Or insert the 3D Book Cover block and choose one Amazon KDP paperback full-wrap image.', 'kh-author-suite' ); ?></p>
				<p><code>[kh_review_carousel][kh_review stars="5" title="…" attr="— Reader, Amazon"]Review text[/kh_review][/kh_review_carousel]</code></p>
			</div>
		</div>
		<?php
	}
}
