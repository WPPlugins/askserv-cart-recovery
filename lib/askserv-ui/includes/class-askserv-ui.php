<?php
/**
 * ASKSERV UI: shared admin screens for ASKSERV plugins.
 *
 * Usage inside a plugin screen:
 *
 *     ASKSERV_UI::enqueue();               // on admin_enqueue_scripts, for your screen only
 *     ASKSERV_UI::open( array(
 *         'name'     => 'Cart Recovery',    // official English name, always shown
 *         'subtitle' => __( 'Abandoned cart recovery', 'my-domain' ),
 *         'status'   => array( 'Running', 'ok' ),
 *         'tabs'     => array( 'dash' => array( 'Results', 'chart', $url ), ... ),
 *         'current'  => 'dash',
 *     ) );
 *     ... your panels, built from .asui-* classes and the helpers below ...
 *     ASKSERV_UI::close();
 *
 * @package ASKSERV\UI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render helpers and asset loading.
 */
final class ASKSERV_UI {

	/**
	 * Loaded version.
	 *
	 * @var string
	 */
	private static $version = '';

	/**
	 * Folder of the loaded copy.
	 *
	 * @var string
	 */
	private static $dir = '';

	/**
	 * URL of the loaded copy.
	 *
	 * @var string
	 */
	private static $url = '';

	/**
	 * Called once by the bootstrap with the newest copy.
	 *
	 * @param string $version Version.
	 * @param string $dir     Folder.
	 * @param string $url     URL.
	 */
	public static function boot( $version, $dir, $url ) {
		self::$version = $version;
		self::$dir     = untrailingslashit( $dir );
		self::$url     = trailingslashit( $url );
		add_action( 'wp_ajax_asui_theme', array( __CLASS__, 'ajax_theme' ) );
		add_action( 'wp_ajax_asui_review', array( __CLASS__, 'ajax_review' ) );
	}

	/**
	 * Loaded library version.
	 *
	 * @return string
	 */
	public static function version() {
		return self::$version;
	}

	/**
	 * Loads the styles and script. Call it only on your own screens.
	 */
	public static function enqueue() {
		wp_enqueue_style( 'askserv-ui', self::$url . 'assets/askserv-ui.css', array(), self::$version );
		wp_enqueue_script( 'askserv-ui', self::$url . 'assets/askserv-ui.js', array(), self::$version, true );
		wp_localize_script(
			'askserv-ui',
			'asuiConfig',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'themeNonce'  => wp_create_nonce( 'asui_theme' ),
				'reviewNonce' => wp_create_nonce( 'asui_review' ),
			)
		);
	}

	/**
	 * The current user's appearance: light, dark or auto.
	 *
	 * @return string
	 */
	public static function theme() {
		$theme = (string) get_user_meta( get_current_user_id(), 'askserv_ui_theme', true );
		return in_array( $theme, array( 'light', 'dark', 'auto' ), true ) ? $theme : 'light';
	}

	/**
	 * Saves the appearance choice of the current user.
	 */
	public static function ajax_theme() {
		check_ajax_referer( 'asui_theme', 'nonce' );
		$theme = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : 'light';
		if ( is_user_logged_in() && in_array( $theme, array( 'light', 'dark', 'auto' ), true ) ) {
			update_user_meta( get_current_user_id(), 'askserv_ui_theme', $theme );
		}
		wp_send_json_success();
	}

	/**
	 * Allowed SVG markup for icons and the logo.
	 *
	 * @return array
	 */
	public static function svg_kses() {
		$common = array(
			'fill'            => true,
			'fill-rule'       => true,
			'fill-opacity'    => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'd'               => true,
			'x'               => true,
			'y'               => true,
			'transform'       => true,
			'class'           => true,
		);
		return array(
			'svg'    => array(
				'xmlns'        => true,
				'xmlns:xlink'  => true,
				'viewbox'      => true,
				'class'        => true,
				'role'         => true,
				'aria-label'   => true,
				'aria-hidden'  => true,
				'focusable'    => true,
				'fill'         => true,
				'stroke'       => true,
				'stroke-width' => true,
				'width'        => true,
				'height'       => true,
			),
			'g'      => array_merge( $common, array( 'id' => true ) ),
			'defs'   => array(),
			'path'   => $common,
			'use'    => array_merge(
				$common,
				array(
					'xlink:href' => true,
					'href'       => true,
				)
			),
			'circle' => array_merge(
				$common,
				array(
					'cx' => true,
					'cy' => true,
					'r'  => true,
				)
			),
			'rect'   => array_merge(
				$common,
				array(
					'width'  => true,
					'height' => true,
					'rx'     => true,
				)
			),
		);
	}

	/**
	 * Icon paths (24x24, stroked).
	 *
	 * @return array name => inner SVG.
	 */
	private static function icons() {
		return array(
			'chart'  => '<path d="M4 19V5M4 19h16M8 15l3-4 3 2 4-6"/>',
			'cart'   => '<path d="M3 4h2l2.4 11a1.5 1.5 0 0 0 1.5 1.2h8.2a1.5 1.5 0 0 0 1.5-1.1L20 8H6.2"/><circle cx="9.5" cy="20" r="1.2"/><circle cx="17" cy="20" r="1.2"/>',
			'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
			'tag'    => '<path d="M20 12 12 20l-8-8V4h8z"/><circle cx="8.5" cy="8.5" r="1.5"/>',
			'chat'   => '<path d="M4 20l1.3-3.8A8 8 0 1 1 8 19z"/><path d="M9 9.5c.3 2.2 2.3 4.2 4.5 4.6l1.2-1.1 1.8.8c-.2 1.2-1.1 1.9-2.3 1.9-3.3 0-6.5-3.2-6.5-6.5 0-1.2.7-2.1 1.9-2.3l.8 1.8z"/>',
			'phone'  => '<rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10 18.5h4"/>',
			'shield' => '<path d="M12 3 4.5 6v6c0 4.5 3.2 7.9 7.5 9 4.3-1.1 7.5-4.5 7.5-9V6z"/><path d="m9 12 2 2 4-4"/>',
			'pulse'  => '<path d="M3 12h4l2-6 4 12 2-6h6"/>',
			'star'   => '<path d="m12 3 2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/>',
			'check'  => '<path d="m5 12 4.5 4.5L19 7"/>',
			'clock'  => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
			'alert'  => '<path d="M12 4 2.8 19.5h18.4z"/><path d="M12 10v4M12 17h.01"/>',
			'lock'   => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
			'layers' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
			'split'  => '<path d="M7 4v6a5 5 0 0 0 5 5h5M17 4v16"/><path d="m14 12 3 3-3 3"/>',
			'globe'  => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.6 2.5 14.4 0 17M12 3.5c-2.5 2.6-2.5 14.4 0 17"/>',
			'send'   => '<path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/>',
			'bars'   => '<path d="M5 20V10M12 20V4M19 20v-7"/>',
			'sun'    => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/>',
			'moon'   => '<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/>',
			'screen' => '<rect x="3" y="4.5" width="18" height="12" rx="2"/><path d="M9 20h6M12 16.5V20"/>',
			'gear'   => '<circle cx="12" cy="12" r="3"/><path d="M12 2.8v2.4M12 18.8v2.4M4.2 7.5l2.1 1.2M17.7 15.3l2.1 1.2M4.2 16.5l2.1-1.2M17.7 8.7l2.1-1.2"/>',
		);
	}

	/**
	 * An icon as safe SVG markup.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	public static function icon( $name ) {
		$icons = self::icons();
		if ( ! isset( $icons[ $name ] ) ) {
			return '';
		}
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
	}

	/**
	 * Prints an icon.
	 *
	 * @param string $name Icon name.
	 */
	public static function the_icon( $name ) {
		echo wp_kses( self::icon( $name ), self::svg_kses() );
	}

	/**
	 * The ASKSERV logo (navy follows the text colour, so it turns white in dark mode).
	 *
	 * @return string
	 */
	public static function logo() {
		static $svg = null;
		if ( null === $svg ) {
			$file = self::$dir . '/brand/askserv-logo-current.svg';
			$svg  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file shipped with the plugin.
			$svg  = preg_replace( '/<svg /', '<svg class="asui-logo" ', $svg, 1 );
		}
		return $svg;
	}

	/**
	 * Menu slug of the first entry of the shared ASKSERV menu ('' until a plugin adds one).
	 *
	 * @var string
	 */
	private static $menu_parent = '';

	/**
	 * Adds a plugin screen to the one shared "ASKSERV" admin menu. Call it from an admin_menu callback.
	 * The first ASKSERV plugin the current user may open becomes the menu's first entry; the others join under it,
	 * whatever order the plugins load in.
	 *
	 * @param string   $title      Screen and menu title (the plugin's official English name).
	 * @param string   $capability Capability needed.
	 * @param string   $slug       Page slug (admin.php?page=slug).
	 * @param callable $callback   Renders the screen.
	 * @return string Screen hook suffix, or '' when the current user may not open it.
	 */
	public static function add_page( $title, $capability, $slug, $callback ) {
		if ( ! current_user_can( $capability ) ) {
			return '';
		}
		if ( '' === self::$menu_parent ) {
			add_menu_page( $title, 'ASKSERV', $capability, $slug, $callback, self::menu_icon(), 56 );
			self::$menu_parent = $slug;
		}
		return (string) add_submenu_page( self::$menu_parent, $title, $title, $capability, $slug, $callback );
	}

	/**
	 * URL of the slash icon, for admin menus.
	 *
	 * @return string
	 */
	public static function menu_icon() {
		$file = self::$dir . '/brand/askserv-menu.svg'; // Slash only: WordPress paints menu icons in the admin colour scheme.
		if ( ! is_readable( $file ) ) {
			return 'dashicons-admin-generic';
		}
		return 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- WordPress menus take SVG icons as base64 data URIs.
	}

	/**
	 * Opens a screen: wrapper, header and tabs.
	 *
	 * @param array $args name, subtitle, status ( text, kind ), actions (safe HTML), tabs ( key => label, icon, url, tag ), current, flash ( text, kind ), sample (array for live previews).
	 */
	public static function open( array $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'name'     => '',
				'subtitle' => '',
				'status'   => array(),
				'actions'  => '',
				'tabs'     => array(),
				'current'  => '',
				'flash'    => array(),
				'sample'   => array(),
			)
		);

		$attrs = ' data-theme="' . esc_attr( self::theme() ) . '"';
		if ( ! empty( $args['flash'][0] ) ) {
			$attrs .= ' data-asui-flash="' . esc_attr( $args['flash'][0] ) . '" data-asui-flash-kind="' . esc_attr( isset( $args['flash'][1] ) ? $args['flash'][1] : '' ) . '"';
		}
		if ( $args['sample'] ) {
			$attrs .= ' data-asui-sample="' . esc_attr( wp_json_encode( $args['sample'] ) ) . '"';
		}

		echo '<div class="asui"' . $attrs . '><div class="asui-wrap">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped above.
		echo '<header class="asui-header"><div class="asui-brand">';
		echo wp_kses( self::logo(), self::svg_kses() );
		echo '<span class="asui-divider" aria-hidden="true"></span><div class="asui-pname"><h1 dir="ltr" lang="en">' . esc_html( $args['name'] ) . '</h1>';
		if ( '' !== $args['subtitle'] ) {
			echo '<span>' . esc_html( $args['subtitle'] ) . '</span>';
		}
		echo '</div></div><div class="asui-actions">';
		if ( ! empty( $args['status'][0] ) ) {
			self::pill( $args['status'][0], isset( $args['status'][1] ) ? $args['status'][1] : '' );
		}
		self::theme_switch();
		echo wp_kses_post( $args['actions'] );
		echo '</div></header>';

		if ( $args['tabs'] ) {
			echo '<nav class="asui-tabs" aria-label="' . esc_attr( $args['name'] ) . '">';
			foreach ( $args['tabs'] as $key => $tab ) {
				$on = (string) $key === (string) $args['current'];
				echo '<a class="asui-tab' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( $tab[2] ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>';
				if ( ! empty( $tab[1] ) ) {
					self::the_icon( $tab[1] );
				}
				echo esc_html( $tab[0] );
				if ( ! empty( $tab[3] ) ) {
					echo '<span class="asui-tag">' . esc_html( $tab[3] ) . '</span>';
				}
				echo '</a>';
			}
			echo '</nav>';
		}
	}

	/**
	 * Closes the screen and prints the save bar, backdrop and toast holder.
	 *
	 * @param array $labels unsaved, save, discard texts.
	 */
	public static function close( array $labels = array() ) {
		$labels = wp_parse_args(
			$labels,
			array(
				'unsaved' => 'You have unsaved changes.',
				'save'    => 'Save changes',
				'discard' => 'Discard',
			)
		);
		echo '</div>';
		echo '<div class="asui-savebar" hidden><span>' . esc_html( $labels['unsaved'] ) . '</span><button type="button" class="asui-btn is-ghost" data-asui-discard>' . esc_html( $labels['discard'] ) . '</button><button type="button" class="asui-btn" data-asui-save>' . esc_html( $labels['save'] ) . '</button></div>';
		echo '<div class="asui-backdrop" hidden></div><div class="asui-toast" role="status" hidden></div>';
		echo '</div>';
	}

	/**
	 * The light / dark / device switch.
	 */
	public static function theme_switch() {
		$labels = array(
			'light' => array( 'sun', 'Light' ),
			'dark'  => array( 'moon', 'Dark' ),
			'auto'  => array( 'screen', 'Match device' ),
		);
		/**
		 * Filters the labels of the appearance switch (for translation by the host plugin).
		 *
		 * @since 1.0.0
		 * @param array $labels mode => array( icon, label ).
		 */
		$labels  = (array) apply_filters( 'askserv_ui_theme_labels', $labels );
		$current = self::theme();
		echo '<div class="asui-theme" role="group">';
		foreach ( $labels as $mode => $item ) {
			echo '<button type="button" data-asui-theme="' . esc_attr( $mode ) . '" title="' . esc_attr( $item[1] ) . '" aria-label="' . esc_attr( $item[1] ) . '" aria-pressed="' . ( $mode === $current ? 'true' : 'false' ) . '" class="' . ( $mode === $current ? 'is-on' : '' ) . '">';
			self::the_icon( $item[0] );
			echo '</button>';
		}
		echo '</div>';
	}

	/**
	 * A status pill.
	 *
	 * @param string $text Text.
	 * @param string $kind ok | warn | bad | info | pro | ''.
	 */
	public static function pill( $text, $kind = '' ) {
		echo '<span class="asui-pill' . ( $kind ? ' is-' . esc_attr( $kind ) : '' ) . '">' . esc_html( $text ) . '</span>';
	}

	/**
	 * Opens a card with its title (the pink slash comes from the stylesheet).
	 *
	 * @param string $title    Title.
	 * @param string $subtitle Line under the title.
	 * @param string $classes  Extra classes.
	 */
	public static function card_open( $title = '', $subtitle = '', $classes = '' ) {
		echo '<section class="asui-card ' . esc_attr( $classes ) . '">';
		if ( '' !== $title ) {
			echo '<h2 class="asui-card-title">' . esc_html( $title ) . '</h2>';
		}
		if ( '' !== $subtitle ) {
			echo '<p class="asui-sub">' . esc_html( $subtitle ) . '</p>';
		}
	}

	/**
	 * Closes a card.
	 */
	public static function card_close() {
		echo '</section>';
	}

	/**
	 * A number tile.
	 *
	 * @param string $label Label.
	 * @param string $value Value, already formatted.
	 * @param string $note  Small line under it.
	 * @param bool   $hero  Navy highlighted tile.
	 */
	public static function kpi( $label, $value, $note = '', $hero = false ) {
		echo '<div class="asui-card asui-kpi' . ( $hero ? ' is-hero' : '' ) . '"><span>' . esc_html( $label ) . '</span><b>' . esc_html( $value ) . '</b>';
		if ( '' !== $note ) {
			echo '<small>' . esc_html( $note ) . '</small>';
		}
		echo '</div>';
	}

	/**
	 * An on/off switch bound to a form field.
	 *
	 * @param string $name    Field name.
	 * @param bool   $checked On.
	 * @param string $id      Element id.
	 * @param string $label   Accessible label.
	 */
	public static function switch_input( $name, $checked, $id, $label ) {
		echo '<span class="asui-switch"><input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" role="switch" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" aria-label="' . esc_attr( $label ) . '"' . checked( $checked, true, false ) . '><span></span></span>';
	}

	/**
	 * A setup step row.
	 *
	 * @param int    $number Step number.
	 * @param string $title  Title.
	 * @param string $detail Detail line.
	 * @param string $state  done | wait | ''.
	 * @param string $action Safe HTML on the end side (a button).
	 */
	public static function step( $number, $title, $detail, $state = '', $action = '' ) {
		echo '<div class="asui-step' . ( $state ? ' is-' . esc_attr( $state ) : '' ) . '"><span class="asui-step-n">';
		if ( 'done' === $state ) {
			self::the_icon( 'check' );
		} else {
			echo esc_html( number_format_i18n( $number ) );
		}
		echo '</span><div><b>' . esc_html( $title ) . '</b><span>' . esc_html( $detail ) . '</span></div><div>' . wp_kses_post( $action ) . '</div></div>';
	}

	/**
	 * A health row on the status screen.
	 *
	 * @param string $title  Title.
	 * @param string $detail Detail.
	 * @param string $state  ok | warn | bad | ''.
	 * @param string $pill   Pill text.
	 */
	public static function health( $title, $detail, $state, $pill ) {
		$icons = array(
			'ok'   => 'check',
			'warn' => 'clock',
			'bad'  => 'alert',
		);
		echo '<div class="asui-hrow"><span class="asui-ic' . ( $state ? ' is-' . esc_attr( $state ) : '' ) . '">';
		self::the_icon( isset( $icons[ $state ] ) ? $icons[ $state ] : 'pulse' );
		echo '</span><div><b>' . esc_html( $title ) . '</b><br><span class="asui-help">' . esc_html( $detail ) . '</span></div>';
		self::pill( $pill, $state );
		echo '</div>';
	}

	/**
	 * A horizontal bar row (funnels, channel results).
	 *
	 * @param string $label Label.
	 * @param float  $share Bar length, 0 to 1.
	 * @param string $value Text at the end.
	 */
	public static function bar( $label, $share, $value ) {
		$width = max( 1, min( 100, round( (float) $share * 100 ) ) );
		echo '<div class="asui-bar-row"><span>' . esc_html( $label ) . '</span><div class="asui-bar"><i style="width:' . esc_attr( $width ) . '%"></i></div><span class="asui-num">' . esc_html( $value ) . '</span></div>';
	}

	/**
	 * An empty state.
	 *
	 * @param string $title  Title.
	 * @param string $detail What to do next.
	 */
	public static function empty_state( $title, $detail = '' ) {
		echo '<div class="asui-empty"><span class="asui-slash"></span><b>' . esc_html( $title ) . '</b>';
		if ( '' !== $detail ) {
			echo '<span>' . esc_html( $detail ) . '</span>';
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------ reviews */

	/**
	 * Review choices of the current user, per plugin slug.
	 *
	 * @return array slug => array( state => later|done, until => timestamp ).
	 */
	private static function review_states() {
		$states = get_user_meta( get_current_user_id(), 'askserv_ui_review', true );
		return is_array( $states ) ? $states : array();
	}

	/**
	 * Whether the review card may show for a plugin: not rated yet and not snoozed.
	 *
	 * @param string $slug WordPress.org slug.
	 * @return bool
	 */
	public static function review_due( $slug ) {
		$states = self::review_states();
		if ( empty( $states[ $slug ] ) ) {
			return true;
		}
		$state = $states[ $slug ];
		if ( isset( $state['state'] ) && 'done' === $state['state'] ) {
			return false;
		}
		return empty( $state['until'] ) || time() >= (int) $state['until'];
	}

	/**
	 * WordPress.org review and support links for a slug.
	 *
	 * @param string $slug Slug.
	 * @return array review, support.
	 */
	private static function review_links( $slug ) {
		$base = 'https://wordpress.org/support/plugin/' . rawurlencode( $slug ) . '/';
		return array(
			'review'  => $base . 'reviews/#new-post',
			'support' => $base,
		);
	}

	/**
	 * The review card: shown once at a moment the plugin chooses (call it only when review_due() is true).
	 * The card itself does not decide when; it only prints and records the answer.
	 *
	 * @param array $args slug, title, figure, figure_note, text, rate, later, done, issue, support, close, thanks_later, thanks_done, thanks_rate, art (SVG markup, optional).
	 */
	public static function review_card( array $args ) {
		$a = wp_parse_args(
			$args,
			array(
				'slug'         => '',
				'title'        => 'Enjoying this plugin?',
				'figure'       => '',
				'figure_note'  => '',
				'text'         => 'A review on WordPress.org helps other store owners find it. It takes about a minute.',
				'rate'         => 'Leave a review',
				'later'        => 'Maybe later',
				'done'         => 'I already did',
				'issue'        => 'Something not working?',
				'support'      => 'Open a support topic',
				'close'        => 'Close',
				'thanks_later' => 'We will remind you in two weeks.',
				'thanks_done'  => 'Thank you! We won’t ask again.',
				'thanks_rate'  => 'Thank you! The review page is open.',
				'art'          => '',
			)
		);
		if ( '' === $a['slug'] ) {
			return;
		}
		$links = self::review_links( $a['slug'] );
		$art   = '' !== $a['art'] ? $a['art'] : '<svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="56" class="asui-review-ring"/><path class="asui-review-star" d="M60 30l8.8 18 19.8 2.9-14.3 13.9 3.4 19.7L60 75.2l-17.7 9.3 3.4-19.7-14.3-13.9 19.8-2.9z"/></svg>';

		echo '<section class="asui-card asui-review" data-asui-review="' . esc_attr( $a['slug'] ) . '" data-asui-thanks-later="' . esc_attr( $a['thanks_later'] ) . '" data-asui-thanks-done="' . esc_attr( $a['thanks_done'] ) . '" data-asui-thanks-rate="' . esc_attr( $a['thanks_rate'] ) . '">';
		echo '<button type="button" class="asui-review-x" data-asui-review-act="later" aria-label="' . esc_attr( $a['close'] ) . '">&times;</button>';
		echo '<div class="asui-review-art">' . wp_kses( $art, self::svg_kses() ) . '</div><div class="asui-review-main">';
		echo '<h2 class="asui-card-title">' . esc_html( $a['title'] ) . '</h2>';
		if ( '' !== $a['figure'] ) {
			echo '<p class="asui-review-fig"><b>' . esc_html( $a['figure'] ) . '</b> ' . esc_html( $a['figure_note'] ) . '</p>';
		}
		echo '<p class="asui-review-text">' . esc_html( $a['text'] ) . '</p><div class="asui-review-actions">';
		echo '<a class="asui-btn is-accent" href="' . esc_url( $links['review'] ) . '" target="_blank" rel="noopener noreferrer" data-asui-review-act="rate"><span class="asui-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span> ' . esc_html( $a['rate'] ) . '</a>';
		echo '<button type="button" class="asui-btn is-ghost" data-asui-review-act="later">' . esc_html( $a['later'] ) . '</button>';
		echo '<button type="button" class="asui-btn is-ghost" data-asui-review-act="done">' . esc_html( $a['done'] ) . '</button>';
		echo '</div><p class="asui-review-help">' . esc_html( $a['issue'] ) . ' <a href="' . esc_url( $links['support'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $a['support'] ) . '</a></p>';
		echo '</div></section>';
	}

	/**
	 * The slim review strip, shown on every screen of the plugin from day one. Call it just before close().
	 *
	 * @param array $args slug, text, button.
	 */
	public static function review_strip( array $args ) {
		$a = wp_parse_args(
			$args,
			array(
				'slug'   => '',
				'text'   => 'Enjoying this plugin? A quick review helps a lot.',
				'button' => 'Rate on WordPress.org',
			)
		);
		if ( '' === $a['slug'] ) {
			return;
		}
		$links = self::review_links( $a['slug'] );
		echo '<div class="asui-rate-strip"><span class="asui-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span><span class="asui-rate-text">' . esc_html( $a['text'] ) . '</span>';
		echo '<a class="asui-rate-link" href="' . esc_url( $links['review'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $a['button'] ) . '</a></div>';
	}

	/**
	 * Records the review answer of the current user: later (two weeks) or done (rated, never ask again).
	 */
	public static function ajax_review() {
		check_ajax_referer( 'asui_review', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error();
		}
		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
		$act  = isset( $_POST['act'] ) ? sanitize_key( wp_unslash( $_POST['act'] ) ) : '';
		if ( '' === $slug || ! in_array( $act, array( 'later', 'done', 'rate' ), true ) ) {
			wp_send_json_error();
		}
		$states          = self::review_states();
		$states[ $slug ] = 'later' === $act ? array(
			'state' => 'later',
			'until' => time() + 14 * DAY_IN_SECONDS,
		) : array(
			'state' => 'done',
			'until' => 0,
		);
		update_user_meta( get_current_user_id(), 'askserv_ui_review', $states );
		wp_send_json_success();
	}
}
