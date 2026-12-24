<?php
/**
 * Short Stories custom post type, meta, and templates.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers kh_short_story and its classic meta box.
 */
class KH_Author_Suite_Short_Stories {

	public const POST_TYPE = 'kh_short_story';

	public const META_SERIES           = '_kh_series';
	public const META_SUBTITLE         = '_kh_subtitle';
	public const META_CONTENT_NOTE     = '_kh_content_note';
	public const META_READING_TIME     = '_kh_reading_time';
	public const META_COMPANION_URL    = '_kh_companion_url';
	public const META_COMPANION_LABEL  = '_kh_companion_label';

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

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
	 * Current archive slug from settings.
	 */
	public static function archive_slug(): string {
		$slug = (string) KH_Author_Suite_Settings::instance()->get( 'stories_slug' );
		return KH_Author_Suite_Helpers::sanitize_slug( $slug );
	}

	/**
	 * Register the custom post type. Safe to call on activation.
	 */
	public static function register_post_type(): void {
		$slug = self::archive_slug();

		$labels = array(
			'name'               => __( 'Short Stories', 'kh-author-suite' ),
			'singular_name'      => __( 'Short Story', 'kh-author-suite' ),
			'add_new'            => __( 'Add New', 'kh-author-suite' ),
			'add_new_item'       => __( 'Add New Short Story', 'kh-author-suite' ),
			'edit_item'          => __( 'Edit Short Story', 'kh-author-suite' ),
			'new_item'           => __( 'New Short Story', 'kh-author-suite' ),
			'view_item'          => __( 'View Short Story', 'kh-author-suite' ),
			'search_items'       => __( 'Search Short Stories', 'kh-author-suite' ),
			'not_found'          => __( 'No short stories found.', 'kh-author-suite' ),
			'not_found_in_trash' => __( 'No short stories found in Trash.', 'kh-author-suite' ),
			'all_items'          => __( 'All Short Stories', 'kh-author-suite' ),
			'menu_name'          => __( 'Short Stories', 'kh-author-suite' ),
			'archives'           => __( 'Short Story Archives', 'kh-author-suite' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => $labels,
				'public'             => true,
				'show_in_rest'       => true,
				'has_archive'        => $slug,
				'rewrite'            => array(
					'slug'         => $slug,
					'with_front'   => false,
					'hierarchical' => true,
				),
				'menu_icon'          => 'dashicons-book-alt',
				'menu_position'      => 21,
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes', 'custom-fields' ),
				'capability_type'    => 'post',
				'hierarchical'       => true,
				'exclude_from_search'=> false,
			)
		);
	}

	/**
	 * Hook CPT, meta, admin UI, and templates.
	 */
	public function hooks(): void {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_meta' ), 10, 2 );
		add_filter( 'single_template', array( $this, 'single_template' ) );
		add_filter( 'archive_template', array( $this, 'archive_template' ) );
		add_action( 'pre_get_posts', array( $this, 'archive_order' ) );
		add_filter( 'get_the_excerpt', array( $this, 'filter_excerpt' ), 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_list' ) );
		add_filter( 'post_class', array( $this, 'admin_list_post_class' ), 10, 3 );
	}

	/**
	 * Collapsible chapter accordion assets for All Short Stories only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_list( string $hook ): void {
		if ( 'edit.php' !== $hook ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style(
			'kh-author-suite-admin-short-stories',
			KH_AUTHOR_SUITE_URL . 'assets/css/admin-short-stories.css',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/css/admin-short-stories.css' )
		);

		wp_enqueue_script(
			'kh-author-suite-admin-short-stories',
			KH_AUTHOR_SUITE_URL . 'assets/js/admin-short-stories.js',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/js/admin-short-stories.js' ),
			true
		);
	}

	/**
	 * Mark parent/child relationships on admin list rows (works when hierarchy display is flat).
	 *
	 * @param string[]     $classes   Post classes.
	 * @param string|string[] $css_class Additional classes from the caller.
	 * @param int          $post_id   Post ID.
	 * @return string[]
	 */
	public function admin_list_post_class( array $classes, $css_class = '', int $post_id = 0 ): array {
		if ( ! is_admin() || $post_id <= 0 ) {
			return $classes;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return $classes;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type ) {
			return $classes;
		}

		$parent_id = (int) $post->post_parent;
		if ( $parent_id > 0 ) {
			$classes[] = 'kh-chapter-child';
			$classes[] = 'kh-child-of-' . $parent_id;
			return $classes;
		}

		if ( self::has_child_chapters( $post_id ) ) {
			$classes[] = 'kh-chapter-parent';
		}

		return $classes;
	}

	/**
	 * Register post meta for REST and the block editor.
	 */
	public function register_meta(): void {
		$fields = array(
			self::META_SERIES          => 'string',
			self::META_SUBTITLE        => 'string',
			self::META_CONTENT_NOTE    => 'string',
			self::META_READING_TIME    => 'integer',
			self::META_COMPANION_URL   => 'string',
			self::META_COMPANION_LABEL => 'string',
		);

		foreach ( $fields as $key => $type ) {
			register_post_meta(
				self::POST_TYPE,
				$key,
				array(
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => true,
					'auth_callback'     => static function () {
						return current_user_can( 'edit_posts' );
					},
					'sanitize_callback' => array( $this, 'sanitize_meta_value' ),
				)
			);
		}
	}

	/**
	 * Sanitize a meta value based on its key. Used as a generic callback.
	 *
	 * @param mixed  $value     Raw value.
	 * @param string $meta_key  Meta key.
	 * @return mixed
	 */
	public function sanitize_meta_value( mixed $value, string $meta_key = '' ): mixed {
		if ( self::META_READING_TIME === $meta_key ) {
			$minutes = (int) $value;
			return $minutes > 0 ? $minutes : 0;
		}
		if ( self::META_COMPANION_URL === $meta_key ) {
			return esc_url_raw( (string) $value );
		}
		return sanitize_text_field( (string) $value );
	}

	/**
	 * Classic meta box so the fields work in every editor.
	 */
	public function add_meta_box(): void {
		add_meta_box(
			'kh-short-story-details',
			__( 'Short Story Details', 'kh-author-suite' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Render the meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'kh_short_story_meta', 'kh_short_story_meta_nonce' );

		$series     = (string) get_post_meta( $post->ID, self::META_SERIES, true );
		$subtitle   = (string) get_post_meta( $post->ID, self::META_SUBTITLE, true );
		$note       = (string) get_post_meta( $post->ID, self::META_CONTENT_NOTE, true );
		$reading    = (string) get_post_meta( $post->ID, self::META_READING_TIME, true );
		$url        = (string) get_post_meta( $post->ID, self::META_COMPANION_URL, true );
		$label      = (string) get_post_meta( $post->ID, self::META_COMPANION_LABEL, true );
		$auto_mins  = self::computed_reading_minutes( $post );
		?>
		<p>
			<label for="kh_series"><strong><?php echo esc_html__( 'Series / Collection', 'kh-author-suite' ); ?></strong></label>
			<input type="text" class="widefat" id="kh_series" name="kh_series" value="<?php echo esc_attr( $series ); ?>" />
		</p>
		<p>
			<label for="kh_subtitle"><strong><?php echo esc_html__( 'Subtitle / Hook', 'kh-author-suite' ); ?></strong></label>
			<input type="text" class="widefat" id="kh_subtitle" name="kh_subtitle" value="<?php echo esc_attr( $subtitle ); ?>" />
		</p>
		<p>
			<label for="kh_content_note"><strong><?php echo esc_html__( 'Content Note', 'kh-author-suite' ); ?></strong></label>
			<textarea class="widefat" id="kh_content_note" name="kh_content_note" rows="3"><?php echo esc_textarea( $note ); ?></textarea>
		</p>
		<p>
			<label for="kh_reading_time"><strong><?php echo esc_html__( 'Reading Time override (minutes)', 'kh-author-suite' ); ?></strong></label>
			<input type="number" class="widefat" id="kh_reading_time" name="kh_reading_time" min="0" step="1" value="<?php echo esc_attr( $reading ); ?>" />
			<span class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: estimated minutes */
						__( 'Leave blank to auto-calculate from word count at about 230 words per minute. Current estimate: %d min.', 'kh-author-suite' ),
						$auto_mins
					)
				);
				?>
			</span>
		</p>
		<p>
			<label for="kh_companion_url"><strong><?php echo esc_html__( 'Companion Book URL', 'kh-author-suite' ); ?></strong></label>
			<input type="url" class="widefat" id="kh_companion_url" name="kh_companion_url" value="<?php echo esc_attr( $url ); ?>" />
		</p>
		<p>
			<label for="kh_companion_label"><strong><?php echo esc_html__( 'Companion Book Label', 'kh-author-suite' ); ?></strong></label>
			<input type="text" class="widefat" id="kh_companion_label" name="kh_companion_label" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php echo esc_attr__( 'Read the full novel', 'kh-author-suite' ); ?>" />
		</p>
		<?php
	}

	/**
	 * Save meta box fields.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save_meta( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['kh_short_story_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kh_short_story_meta_nonce'] ) ), 'kh_short_story_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( self::POST_TYPE !== $post->post_type ) {
			return;
		}

		$map = array(
			'kh_series'           => self::META_SERIES,
			'kh_subtitle'         => self::META_SUBTITLE,
			'kh_content_note'     => self::META_CONTENT_NOTE,
			'kh_companion_label'  => self::META_COMPANION_LABEL,
		);

		foreach ( $map as $field => $meta_key ) {
			$raw = isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
			update_post_meta( $post_id, $meta_key, sanitize_text_field( (string) $raw ) );
		}

		$url = isset( $_POST['kh_companion_url'] ) ? esc_url_raw( wp_unslash( (string) $_POST['kh_companion_url'] ) ) : '';
		update_post_meta( $post_id, self::META_COMPANION_URL, $url );

		$reading_raw = isset( $_POST['kh_reading_time'] ) ? (int) $_POST['kh_reading_time'] : 0;
		if ( $reading_raw > 0 ) {
			update_post_meta( $post_id, self::META_READING_TIME, $reading_raw );
		} else {
			delete_post_meta( $post_id, self::META_READING_TIME );
		}
	}

	/**
	 * Use the plugin single template.
	 *
	 * @param string $template Theme template path.
	 */
	public function single_template( string $template ): string {
		if ( is_singular( self::POST_TYPE ) ) {
			$custom = KH_AUTHOR_SUITE_DIR . 'templates/single-kh_short_story.php';
			if ( is_readable( $custom ) ) {
				return $custom;
			}
		}
		return $template;
	}

	/**
	 * Order the public archive the same way previous/next navigation does.
	 *
	 * @param WP_Query $query Main query.
	 */
	public function archive_order( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( self::POST_TYPE ) ) {
			return;
		}
		$query->set( 'post_parent', 0 );
		$query->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			)
		);
	}

	/**
	 * Keep scene-break markers out of archive excerpts.
	 *
	 * @param string  $excerpt Excerpt text.
	 * @param WP_Post $post    Post object.
	 */
	public function filter_excerpt( string $excerpt, WP_Post $post ): string {
		if ( self::POST_TYPE !== $post->post_type ) {
			return $excerpt;
		}
		$clean = preg_replace( '/\s*(?:-{3,}|\*{3,}|(?:\*\s+){2,}\*|—|–)\s*/u', ' ', $excerpt );
		return is_string( $clean ) ? trim( preg_replace( '/\s+/u', ' ', $clean ) ?? $clean ) : $excerpt;
	}

	/**
	 * Use the plugin archive template.
	 *
	 * @param string $template Theme template path.
	 */
	public function archive_template( string $template ): string {
		if ( is_post_type_archive( self::POST_TYPE ) ) {
			$custom = KH_AUTHOR_SUITE_DIR . 'templates/archive-kh_short_story.php';
			if ( is_readable( $custom ) ) {
				return $custom;
			}
		}
		return $template;
	}

	/**
	 * Word count for a story.
	 *
	 * @param WP_Post $post Story post.
	 */
	public static function word_count( WP_Post $post ): int {
		return KH_Author_Suite_Helpers::word_count( (string) $post->post_content );
	}

	/**
	 * Auto-calculated reading minutes, ignoring any override.
	 *
	 * @param WP_Post $post Story post.
	 */
	public static function computed_reading_minutes( WP_Post $post ): int {
		return KH_Author_Suite_Helpers::reading_minutes( self::word_count( $post ) );
	}

	/**
	 * Reading minutes, honoring a positive override.
	 *
	 * @param WP_Post $post Story post.
	 */
	public static function reading_minutes( WP_Post $post ): int {
		$override = (int) get_post_meta( $post->ID, self::META_READING_TIME, true );
		if ( $override > 0 ) {
			return $override;
		}
		return self::computed_reading_minutes( $post );
	}

	/**
	 * Whether a story has published (or preview-visible) child chapters.
	 *
	 * @param int $post_id Parent or any story ID.
	 */
	public static function has_child_chapters( int $post_id ): bool {
		return count( self::get_chapters( $post_id ) ) > 0;
	}

	/**
	 * Post statuses visible on the public site, in an editor preview, or in wp-admin.
	 *
	 * Public frontend queries stay publish-only. Editors who can edit the post also
	 * see draft, pending, future, and private chapters while previewing or in admin
	 * (e.g. All Short Stories Reading time column).
	 *
	 * @param int $context_post_id Post ID used for capability checks.
	 * @return string[]
	 */
	public static function visible_chapter_statuses( int $context_post_id ): array {
		$statuses = array( 'publish' );
		$can_edit = current_user_can( 'edit_post', $context_post_id );
		if ( $can_edit && ( is_preview() || is_admin() ) ) {
			$statuses = array( 'publish', 'draft', 'pending', 'future', 'private' );
		}
		return $statuses;
	}

	/**
	 * Ordered child chapters for a serialized parent story.
	 *
	 * @param int $parent_id Parent story ID.
	 * @return WP_Post[]
	 */
	public static function get_chapters( int $parent_id ): array {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => self::visible_chapter_statuses( $parent_id ),
				'post_parent'    => $parent_id,
				'posts_per_page' => 200,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'ASC',
				),
				'order'          => 'ASC',
			)
		);

		return array_values(
			array_filter(
				$posts,
				static fn ( $post ): bool => $post instanceof WP_Post
			)
		);
	}

	/**
	 * Chapter count and total reading minutes for archive cards.
	 *
	 * @param WP_Post $parent Top-level serialized parent.
	 * @return array{count:int, minutes:int}
	 */
	public static function serialized_reading_summary( WP_Post $parent ): array {
		$chapters = self::get_chapters( (int) $parent->ID );
		$minutes  = 0;
		foreach ( $chapters as $chapter ) {
			$minutes += self::reading_minutes( $chapter );
		}
		return array(
			'count'   => count( $chapters ),
			'minutes' => max( 0, $minutes ),
		);
	}

	/**
	 * Adjacent top-level story for standalone e-reader navigation.
	 *
	 * @param int  $post_id Current story ID.
	 * @param bool $next    True for next, false for previous.
	 */
	public static function adjacent_story( int $post_id, bool $next ): ?WP_Post {
		$stories = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'post_parent'    => 0,
				'posts_per_page' => 200,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'ASC',
				),
				'order'          => 'ASC',
			)
		);

		$ids = array_map(
			static fn ( WP_Post $story ): int => (int) $story->ID,
			$stories
		);

		$neighbor = KH_Author_Suite_Helpers::adjacent_id_in_list( $ids, $post_id, $next );
		if ( null === $neighbor ) {
			return null;
		}

		foreach ( $stories as $story ) {
			if ( (int) $story->ID === $neighbor ) {
				return $story;
			}
		}
		return null;
	}

	/**
	 * Adjacent sibling chapter under the same parent.
	 *
	 * @param int  $post_id Chapter post ID.
	 * @param bool $next    True for next, false for previous.
	 */
	public static function adjacent_chapter( int $post_id, bool $next ): ?WP_Post {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type || (int) $post->post_parent <= 0 ) {
			return null;
		}

		$chapters = self::get_chapters( (int) $post->post_parent );
		$ids      = array_map(
			static fn ( WP_Post $chapter ): int => (int) $chapter->ID,
			$chapters
		);
		$neighbor = KH_Author_Suite_Helpers::adjacent_id_in_list( $ids, $post_id, $next );
		if ( null === $neighbor ) {
			return null;
		}

		foreach ( $chapters as $chapter ) {
			if ( (int) $chapter->ID === $neighbor ) {
				return $chapter;
			}
		}
		return null;
	}

	/**
	 * View mode for the single-story template.
	 *
	 * @param WP_Post $post Current story.
	 * @return string One of toc, chapter, standalone.
	 */
	public static function single_view_mode( WP_Post $post ): string {
		if ( (int) $post->post_parent > 0 ) {
			return 'chapter';
		}
		if ( self::has_child_chapters( (int) $post->ID ) ) {
			return 'toc';
		}
		return 'standalone';
	}

	/**
	 * Extra admin columns.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function columns( array $columns ): array {
		$columns['kh_series']  = __( 'Series', 'kh-author-suite' );
		$columns['kh_reading'] = __( 'Reading time', 'kh-author-suite' );
		return $columns;
	}

	/**
	 * Render extra admin columns.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function column_content( string $column, int $post_id ): void {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( 'kh_series' === $column ) {
			echo esc_html( (string) get_post_meta( $post_id, self::META_SERIES, true ) );
		}
		if ( 'kh_reading' === $column ) {
			if ( (int) $post->post_parent <= 0 && self::has_child_chapters( (int) $post->ID ) ) {
				$summary = self::serialized_reading_summary( $post );
				if ( $summary['count'] > 0 ) {
					echo esc_html(
						sprintf(
							/* translators: 1: chapter count, 2: total minutes */
							_n( '%1$d ch · %2$d min', '%1$d ch · %2$d min', $summary['count'], 'kh-author-suite' ),
							$summary['count'],
							$summary['minutes']
						)
					);
					return;
				}
			}

			$minutes = self::reading_minutes( $post );
			echo esc_html(
				sprintf(
					/* translators: %d: minutes */
					_n( '%d min', '%d min', $minutes, 'kh-author-suite' ),
					$minutes
				)
			);
		}
	}
}
