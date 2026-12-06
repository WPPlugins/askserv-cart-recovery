<?php
/**
 * The tabs of the Cart Recovery screen, built with ASKSERV UI.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

use ASKSERV_UI as UI;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters and navigation on an admin screen.

/**
 * Renders each tab.
 */
class Screens {

	/**
	 * Example values for live previews.
	 *
	 * @return array placeholder => example.
	 */
	public static function sample() {
		$product = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => 2,
			)
		);
		$names   = array_map(
			static function ( $p ) {
				return $p->get_name();
			},
			$product
		);
		$first   = $names ? $names[0] : __( 'Leather bag', 'askserv-cart-recovery' );
		return array(
			'first_name'    => __( 'Sara', 'askserv-cart-recovery' ),
			'product'       => $first,
			/* translators: 1: product name, 2: product name. */
			'products'      => count( $names ) > 1 ? sprintf( __( '%1$s and %2$s', 'askserv-cart-recovery' ), $names[0], $names[1] ) : $first,
			'store'         => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'cart_total'    => wp_strip_all_tags( wc_price( 480 ) ),
			'discount'      => Coupons::discount_label(),
			'coupon'        => 'CR-7KQ2M9XD',
			'coupon_expiry' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), time() + (int) Settings::get( 'coupon_hours' ) * HOUR_IN_SECONDS ),
			'link'          => wp_parse_url( home_url(), PHP_URL_HOST ) . '/…',
		);
	}

	/**
	 * An unsaved cart for test emails.
	 *
	 * @param string $email      Email.
	 * @param string $first_name First name.
	 * @return object|null
	 */
	public static function sample_cart( $email, $first_name ) {
		$products = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => 1,
				'return' => 'ids',
			)
		);
		if ( ! $products ) {
			return null;
		}
		return (object) array(
			'id'            => 0,
			'email'         => Contact::email( $email ),
			'phone'         => '',
			'phone_consent' => 0,
			'first_name'    => $first_name,
			'items'         => wp_json_encode(
				array(
					array(
						'product_id'   => (int) $products[0],
						'variation_id' => 0,
						'quantity'     => 1,
					),
				)
			),
			'cart_total'    => 0,
			'currency'      => get_woocommerce_currency(),
			'token'         => str_repeat( '0', 32 ),
			'coupon'        => 'CR-EXAMPLE',
			'page_url'      => '',
			'created_at'    => Carts::now(),
		);
	}

	/* ------------------------------------------------------------------ helpers */

	/**
	 * Opens the settings form of a tab.
	 *
	 * @param string $tab   Tab.
	 * @param array  $extra Extra hidden fields.
	 */
	private static function form_open( $tab, array $extra = array() ) {
		echo '<form id="askserv-cr-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-asui-form>';
		wp_nonce_field( 'askserv_cr_save' );
		echo '<input type="hidden" name="action" value="askserv_cr_save"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
		foreach ( $extra as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
	}

	/**
	 * A small form that runs a tool.
	 *
	 * @param string $tool   Tool.
	 * @param string $label  Button text.
	 * @param string $tab    Tab to return to.
	 * @param array  $fields Extra hidden fields.
	 * @param string $before Safe HTML before the button (an input).
	 * @param string $kind   Button style.
	 */
	private static function tool( $tool, $label, $tab, array $fields = array(), $before = '', $kind = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="asui-row" style="gap:8px">';
		wp_nonce_field( 'askserv_cr_action' );
		echo '<input type="hidden" name="action" value="askserv_cr_action"><input type="hidden" name="do" value="' . esc_attr( $tool ) . '"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
		foreach ( $fields as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo wp_kses( $before, self::input_kses() );
		echo '<button type="submit" class="asui-btn' . ( $kind ? ' is-' . esc_attr( $kind ) : '' ) . '">' . esc_html( $label ) . '</button></form>';
	}

	/**
	 * Allowed markup for inputs placed in tool forms.
	 *
	 * @return array
	 */
	private static function input_kses() {
		return array(
			'input' => array(
				'type'        => true,
				'name'        => true,
				'id'          => true,
				'class'       => true,
				'placeholder' => true,
				'dir'         => true,
				'aria-label'  => true,
			),
		);
	}

	/**
	 * A text field.
	 *
	 * @param string $key   Setting.
	 * @param string $label Label.
	 * @param array  $o     type, help, placeholder, dir, min, step, value.
	 */
	private static function input( $key, $label, array $o = array() ) {
		$o     = wp_parse_args(
			$o,
			array(
				'type'        => 'text',
				'help'        => '',
				'placeholder' => '',
				'dir'         => '',
				'min'         => '',
				'step'        => '',
				'value'       => Settings::get( $key ),
			)
		);
		$id    = 'askserv-cr-' . str_replace( '_', '-', $key );
		$attrs = '';
		foreach ( array( 'min', 'step', 'dir', 'placeholder' ) as $attr ) {
			if ( '' !== (string) $o[ $attr ] ) {
				$attrs .= ' ' . $attr . '="' . esc_attr( $o[ $attr ] ) . '"';
			}
		}
		echo '<div class="asui-field"><label class="asui-label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		echo '<input class="asui-input" type="' . esc_attr( $o['type'] ) . '" id="' . esc_attr( $id ) . '" name="askserv_cr[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $o['value'] ) . '"' . $attrs . ' autocomplete="off">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped above.
		if ( '' !== $o['help'] ) {
			echo '<span class="asui-help">' . esc_html( $o['help'] ) . '</span>';
		}
		echo '</div>';
	}

	/**
	 * A labelled switch row.
	 *
	 * @param string $key    Setting.
	 * @param string $title  Title.
	 * @param string $detail Detail.
	 */
	private static function switch_row( $key, $title, $detail = '' ) {
		echo '<div class="asui-switch-row"><div><b>' . esc_html( $title ) . '</b>';
		if ( '' !== $detail ) {
			echo '<br><span class="asui-help">' . esc_html( $detail ) . '</span>';
		}
		echo '</div>';
		UI::switch_input( 'askserv_cr[' . $key . ']', ! empty( Settings::get( $key ) ), 'askserv-cr-' . str_replace( '_', '-', $key ), $title );
		echo '</div>';
	}

	/**
	 * A segmented choice.
	 *
	 * @param string $key     Setting.
	 * @param string $label   Label.
	 * @param array  $options value => label.
	 */
	private static function choice( $key, $label, array $options ) {
		echo '<div class="asui-field"><span class="asui-label">' . esc_html( $label ) . '</span><div class="asui-seg" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $value => $text ) {
			echo '<label><input type="radio" name="askserv_cr[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '"' . checked( (string) Settings::get( $key ), (string) $value, false ) . '> ' . esc_html( $text ) . '</label>';
		}
		echo '</div></div>';
	}


	/**
	 * Period pills.
	 *
	 * @param string $tab  Tab.
	 * @param int    $days Current days.
	 * @param array  $keep Query args to keep.
	 */
	private static function periods( $tab, $days, array $keep = array() ) {
		echo '<div class="asui-seg" role="group" aria-label="' . esc_attr__( 'Period', 'askserv-cart-recovery' ) . '">';
		foreach ( array( 7, 30, 90 ) as $option ) {
			$url = Admin::url( $tab, array_merge( $keep, array( 'days' => $option ) ) );
			/* translators: %s: number of days. */
			echo '<a href="' . esc_url( $url ) . '" class="' . ( $option === $days ? 'is-on' : '' ) . '">' . esc_html( sprintf( __( 'Last %s days', 'askserv-cart-recovery' ), number_format_i18n( $option ) ) ) . '</a>';
		}
		echo '</div>';
	}

	/**
	 * Days from the query.
	 *
	 * @return int
	 */
	private static function days() {
		$days = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view filter on a screen that checks the capability.
		return in_array( $days, array( 7, 30, 90 ), true ) ? $days : 30;
	}

	/**
	 * Daily revenue chart as SVG.
	 *
	 * @param array $series Y-m-d => amount.
	 * @return string
	 */
	private static function chart( array $series ) {
		$values = array_values( $series );
		$count  = count( $values );
		$w      = 720;
		$h      = 220;
		$pl     = 56;
		$pr     = 12;
		$pt     = 16;
		$pb     = 30;
		$max    = max( 1, max( $values ) ) * 1.15;
		$x      = static function ( $i ) use ( $count, $w, $pl, $pr ) {
			return $pl + ( $count > 1 ? $i * ( $w - $pl - $pr ) / ( $count - 1 ) : 0 );
		};
		$y      = static function ( $v ) use ( $max, $h, $pt, $pb ) {
			return $pt + ( 1 - $v / $max ) * ( $h - $pt - $pb );
		};
		$line   = '';
		foreach ( $values as $i => $v ) {
			$line .= ( $i ? 'L' : 'M' ) . round( $x( $i ), 1 ) . ' ' . round( $y( $v ), 1 );
		}
		$area = $line . 'L' . round( $x( $count - 1 ), 1 ) . ' ' . ( $h - $pb ) . 'L' . $pl . ' ' . ( $h - $pb ) . 'Z';
		$grid = '';
		foreach ( array( 0, 0.5, 1 ) as $f ) {
			$gy    = round( $y( $max * $f / 1.15 ), 1 );
			$grid .= '<line x1="' . $pl . '" x2="' . ( $w - $pr ) . '" y1="' . $gy . '" y2="' . $gy . '" stroke="var(--asui-line)"/><text x="' . ( $pl - 8 ) . '" y="' . ( $gy + 4 ) . '" text-anchor="end">' . esc_html( number_format_i18n( round( $max * $f / 1.15 ) ) ) . '</text>';
		}
		$days  = array_keys( $series );
		$first = wp_date( 'j M', strtotime( $days[0] ) );
		$last  = wp_date( 'j M', strtotime( end( $days ) ) );
		$lx    = round( $x( $count - 1 ), 1 );
		$ly    = round( $y( end( $values ) ), 1 );
		return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr__( 'Recovered revenue per day', 'askserv-cart-recovery' ) . '">'
			. $grid
			. '<path d="' . $area . '" fill="var(--asui-accent)" fill-opacity="0.12"/>'
			. '<path d="' . $line . '" fill="none" stroke="var(--asui-accent)" stroke-width="2.2"/>'
			. '<circle cx="' . $lx . '" cy="' . $ly . '" r="4.5" fill="var(--asui-accent)" stroke="var(--asui-panel)" stroke-width="2"/>'
			. '<text x="' . $pl . '" y="' . ( $h - 8 ) . '">' . esc_html( $first ) . '</text><text x="' . ( $w - $pr ) . '" y="' . ( $h - 8 ) . '" text-anchor="end">' . esc_html( $last ) . '</text></svg>';
	}

	/**
	 * Allowed markup for the chart.
	 *
	 * @return array
	 */
	private static function chart_kses() {
		$base = array(
			'fill'         => true,
			'fill-opacity' => true,
			'stroke'       => true,
			'stroke-width' => true,
			'd'            => true,
			'x'            => true,
			'y'            => true,
			'x1'           => true,
			'x2'           => true,
			'y1'           => true,
			'y2'           => true,
			'cx'           => true,
			'cy'           => true,
			'r'            => true,
			'text-anchor'  => true,
		);
		return array(
			'svg'    => array(
				'viewbox'    => true,
				'role'       => true,
				'aria-label' => true,
			),
			'path'   => $base,
			'line'   => $base,
			'circle' => $base,
			'text'   => $base,
		);
	}

	/* ------------------------------------------------------------------ tabs */

	/**
	 * Results.
	 */
	public static function tab_dash() {
		$days   = self::days();
		$t      = Reports::totals( $days );
		$change = null === $t['change'] ? __( 'No earlier period to compare yet', 'askserv-cart-recovery' ) : ( $t['change'] >= 0 ? '▲ ' : '▼ ' ) . sprintf(
			/* translators: %s: percentage change. */
			__( '%s%% compared with the previous period', 'askserv-cart-recovery' ),
			number_format_i18n( abs( $t['change'] ) )
		);

		echo '<div class="asui-between">';
		self::periods( 'dash', $days );
		echo '</div>';

		echo '<div class="asui-grid asui-g4">';
		UI::kpi( __( 'Revenue recovered', 'askserv-cart-recovery' ), Reports::money_text( $t['money'] ), $change, true );
		/* translators: %s: number of orders with the coupon. */
		UI::kpi( __( 'Orders recovered', 'askserv-cart-recovery' ), number_format_i18n( $t['recovered'] ), sprintf( __( '%s with the coupon', 'askserv-cart-recovery' ), number_format_i18n( $t['with_coupon'] ) ) );
		UI::kpi( __( 'Recovery rate', 'askserv-cart-recovery' ), number_format_i18n( $t['rate'] ) . '%', __( 'Of carts that got a reminder', 'askserv-cart-recovery' ) );
		/* translators: %s: number of reminders sent. */
		UI::kpi( __( 'Carts saved', 'askserv-cart-recovery' ), number_format_i18n( $t['captured'] ), sprintf( __( '%s reminders sent', 'askserv-cart-recovery' ), number_format_i18n( $t['sent'] ) ) );
		echo '</div>';

		echo '<div class="asui-grid asui-gside">';
		UI::card_open( __( 'Recovered revenue per day', 'askserv-cart-recovery' ), __( 'Orders paid after a reminder, in the store currency.', 'askserv-cart-recovery' ), 'asui-chart' );
		$series = Reports::daily( $days );
		if ( array_sum( $series ) > 0 ) {
			echo wp_kses( self::chart( $series ), self::chart_kses() );
		} else {
			UI::empty_state( __( 'No recovered revenue in this period yet', 'askserv-cart-recovery' ), __( 'The chart fills in as customers pay after a reminder.', 'askserv-cart-recovery' ) );
		}
		UI::card_close();
		UI::card_open( __( 'Step by step', 'askserv-cart-recovery' ), __( 'From a saved cart to a paid order.', 'askserv-cart-recovery' ) );
		$steps = array(
			array( __( 'Carts saved', 'askserv-cart-recovery' ), $t['captured'] ),
			array( __( 'Got a reminder', 'askserv-cart-recovery' ), $t['reminded'] ),
			array( __( 'Opened the link', 'askserv-cart-recovery' ), $t['clicked'] ),
			array( __( 'Recovered', 'askserv-cart-recovery' ), $t['recovered'] ),
		);
		echo '<div class="asui-bars">';
		foreach ( $steps as $i => $step ) {
			$share = $t['captured'] ? $step[1] / $t['captured'] : 0;
			$text  = $i && $steps[ $i - 1 ][1] ? number_format_i18n( round( $step[1] / $steps[ $i - 1 ][1] * 100 ) ) . '%' : number_format_i18n( $step[1] );
			UI::bar( $step[0], $share, $text );
		}
		echo '</div>';
		UI::card_close();
		echo '</div>';

		echo '<div class="asui-grid asui-g2">';
		UI::card_open( __( 'Latest recovered orders', 'askserv-cart-recovery' ), __( 'And the message that brought the customer back.', 'askserv-cart-recovery' ) );
		$recent = Reports::recent( 6 );
		if ( ! $recent ) {
			UI::empty_state( __( 'No recovered orders yet', 'askserv-cart-recovery' ), __( 'They appear here when a customer pays after a reminder.', 'askserv-cart-recovery' ) );
		} else {
			echo '<div class="asui-list">';
			foreach ( $recent as $row ) {
				$who = '' !== $row->first_name ? $row->first_name : ( $row->email ? $row->email : $row->phone );
				echo '<div class="asui-list-row"><div><b>' . esc_html( $who ) . '</b><br><span class="asui-help">' . esc_html( implode( ', ', Carts::product_names( $row ) ) ) . ' · ' . esc_html( wp_date( 'j M', strtotime( $row->won_at . ' UTC' ) ) ) . '</span></div><div class="asui-row" style="gap:8px">';
				UI::pill( Reports::source_label( $row->src_channel, $row->src_step ) );
				echo '<b class="asui-num">' . esc_html( wp_strip_all_tags( wc_price( (float) $row->amount, array( 'currency' => $row->currency ) ) ) ) . '</b></div></div>';
			}
			echo '</div>';
		}
		UI::card_close();
		UI::card_open( __( 'Results by message', 'askserv-cart-recovery' ), __( 'Recovered orders by the message that was clicked.', 'askserv-cart-recovery' ) );
		$channels = Reports::channels( $days );
		$top      = max( 1, max( wp_list_pluck( $channels, 1 ) ) );
		echo '<div class="asui-bars">';
		foreach ( $channels as $item ) {
			UI::bar( $item[0], $item[1] / $top, number_format_i18n( $item[1] ) );
		}
		echo '</div>';
		UI::card_close();
		echo '</div>';
	}

	/**
	 * Carts list with a side panel per cart.
	 */
	public static function tab_carts() {
		$days     = self::days();
		$status   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view filter.
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view filter.
		$statuses = Reports::statuses();
		$rows     = Reports::carts( $days, $status, $search );
		$format   = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

		UI::card_open();
		echo '<form method="get" class="asui-toolbar"><input type="hidden" name="page" value="' . esc_attr( Admin::SLUG ) . '"><input type="hidden" name="tab" value="carts"><input type="hidden" name="days" value="' . esc_attr( $days ) . '">';
		echo '<input class="asui-input" type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search by email, phone or name', 'askserv-cart-recovery' ) . '" aria-label="' . esc_attr__( 'Search', 'askserv-cart-recovery' ) . '">';
		echo '<select class="asui-select" name="status" aria-label="' . esc_attr__( 'Result', 'askserv-cart-recovery' ) . '"><option value="">' . esc_html__( 'All results', 'askserv-cart-recovery' ) . '</option>';
		foreach ( $statuses as $key => $item ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $status, $key, false ) . '>' . esc_html( $item[0] ) . '</option>';
		}
		echo '</select><button type="submit" class="asui-btn">' . esc_html__( 'Filter', 'askserv-cart-recovery' ) . '</button>';
		self::periods( 'carts', $days, array_filter( array( 'status' => $status, 's' => $search ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		echo '</form>';

		if ( ! $rows ) {
			UI::empty_state( __( 'No carts in this period', 'askserv-cart-recovery' ), __( 'A cart appears here when a customer enters an email or phone at checkout.', 'askserv-cart-recovery' ) );
			UI::card_close();
			return;
		}
		echo '<div class="asui-table-box"><table class="asui-table"><thead><tr>';
		foreach ( array( __( 'Customer', 'askserv-cart-recovery' ), __( 'Products', 'askserv-cart-recovery' ), __( 'Cart total', 'askserv-cart-recovery' ), __( 'Last activity', 'askserv-cart-recovery' ), __( 'Reminders', 'askserv-cart-recovery' ), __( 'Result', 'askserv-cart-recovery' ) ) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $cart ) {
			$info   = isset( $statuses[ $cart->status ] ) ? $statuses[ $cart->status ] : array( $cart->status, '' );
			$who    = '' !== $cart->first_name ? $cart->first_name : ( $cart->email ? $cart->email : $cart->phone );
			$order  = $cart->order_id ? wc_get_order( $cart->order_id ) : null;
			$detail = array(
				'name'     => $who,
				'contact'  => trim( $cart->email . '  ' . $cart->phone ),
				'status'   => $info[0],
				'kind'     => $info[1],
				'products' => implode( ', ', Carts::product_names( $cart ) ),
				'total'    => wp_strip_all_tags( wc_price( (float) $cart->cart_total, array( 'currency' => $cart->currency ) ) ),
				'coupon'   => $cart->coupon,
				'order'    => $order ? array( '#' . $order->get_order_number(), $order->get_edit_order_url() ) : null,
				'steps'    => Reports::timeline( $cart ),
			);
			echo '<tr class="is-link" tabindex="0" data-askserv-cart-id="' . esc_attr( $cart->id ) . '" data-askserv-cart="' . esc_attr( wp_json_encode( $detail ) ) . '">';
			echo '<td><b>' . esc_html( $who ) . '</b><br><span class="asui-help">' . esc_html( $cart->email ? $cart->email : $cart->phone ) . '</span></td>';
			echo '<td>' . esc_html( $detail['products'] ) . '</td><td class="asui-num">' . esc_html( $detail['total'] ) . '</td>';
			echo '<td>' . esc_html( wp_date( $format, strtotime( $cart->updated_at . ' UTC' ) ) ) . '</td>';
			echo '<td class="asui-num">' . esc_html( number_format_i18n( (int) $cart->sent ) ) . '</td><td>';
			UI::pill( $info[0], $info[1] );
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
		UI::card_close();

		echo '<aside class="asui-drawer" id="askserv-cr-drawer" hidden aria-label="' . esc_attr__( 'Cart details', 'askserv-cart-recovery' ) . '"><div class="asui-between"><h2 class="asui-card-title" data-cr="name" style="margin:0"></h2><button type="button" class="asui-btn" data-asui-close>' . esc_html__( 'Close', 'askserv-cart-recovery' ) . '</button></div>';
		echo '<div class="asui-row"><span class="asui-pill" data-cr="status"></span><span class="asui-help" data-cr="contact"></span></div>';
		echo '<section class="asui-card" style="box-shadow:none"><div class="asui-list"><div class="asui-list-row"><span data-cr="products"></span><b class="asui-num" data-cr="total"></b></div><div class="asui-list-row" data-cr-row="coupon"><span>' . esc_html__( 'Coupon', 'askserv-cart-recovery' ) . '</span><span class="asui-code" data-cr="coupon"></span></div><div class="asui-list-row" data-cr-row="order"><span>' . esc_html__( 'Order', 'askserv-cart-recovery' ) . '</span><a data-cr="order" href="#"></a></div></div></section>';
		echo '<b>' . esc_html__( 'What happened with this cart', 'askserv-cart-recovery' ) . '</b><div class="asui-timeline" data-cr="steps"></div></aside>';
	}

	/**
	 * Messages: the sequence, the editor and a live preview.
	 */
	public static function tab_messages() {
		$current = isset( $_GET['msg'] ) ? max( 1, min( 3, absint( $_GET['msg'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: which message to show.
		$when    = array(
			1 => __( '15 minutes after the last activity', 'askserv-cart-recovery' ),
			2 => __( '6 hours after the last activity, with the coupon', 'askserv-cart-recovery' ),
			3 => __( '24 hours after the last activity', 'askserv-cart-recovery' ),
		);
		$sample  = self::sample();
		$fill    = static function ( $text ) use ( $sample ) {
			return preg_replace_callback(
				'/\{([a-z_]+)\}/',
				static function ( $m ) use ( $sample ) {
					return isset( $sample[ $m[1] ] ) ? $sample[ $m[1] ] : $m[0];
				},
				$text
			);
		};

		echo '<div class="asui-grid asui-gside"><div class="asui-stack">';
		UI::card_open( __( 'Reminder sequence', 'askserv-cart-recovery' ), __( 'Three messages, counted from the customer\'s last activity. They stop as soon as the customer orders.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-stack" style="gap:10px">';
		foreach ( $when as $step => $text ) {
			$on = ! empty( Settings::get( 'step' . $step . '_enabled' ) );
			echo '<a href="' . esc_url( Admin::url( 'messages', array( 'msg' => $step ) ) ) . '" class="asui-card" style="padding:12px 14px;text-decoration:none;color:inherit;box-shadow:none;' . ( $step === $current ? 'border-color:var(--asui-brand);box-shadow:inset 0 0 0 1px var(--asui-brand);' : '' ) . ( $on ? '' : 'opacity:.6;' ) . '"><div class="asui-between"><span class="asui-help">' . esc_html( $text ) . '</span>';
			UI::pill( $on ? __( 'On', 'askserv-cart-recovery' ) : __( 'Off', 'askserv-cart-recovery' ), $on ? 'ok' : '' );
			echo '</div><b>' . esc_html( $fill( Settings::subject( $step ) ) ) . '</b></a>';
		}
		echo '</div>';
		UI::card_close();

		UI::card_open( '', '', 'asui-stack' );
		self::form_open( 'messages', array( 'msg' => $current ) );
		echo '<div class="asui-stack">';
		/* translators: %s: message number. */
		self::switch_row( 'step' . $current . '_enabled', sprintf( __( 'Message %s', 'askserv-cart-recovery' ), number_format_i18n( $current ) ), $when[ $current ] );
		self::input( 'step' . $current . '_subject', __( 'Subject', 'askserv-cart-recovery' ), array( 'value' => Settings::subject( $current ) ) );
		echo '<div class="asui-field"><label class="asui-label" for="askserv-cr-step' . esc_attr( $current ) . '-body">' . esc_html__( 'Text', 'askserv-cart-recovery' ) . '</label><textarea class="asui-textarea" id="askserv-cr-step' . esc_attr( $current ) . '-body" name="askserv_cr[step' . esc_attr( $current ) . '_body]">' . esc_textarea( Settings::body( $current ) ) . '</textarea>';
		echo '<span class="asui-help">' . esc_html__( 'Click a field to add it where the cursor is:', 'askserv-cart-recovery' ) . '</span><div class="asui-chips">';
		foreach ( array( 'first_name', 'product', 'products', 'cart_total', 'discount', 'coupon', 'coupon_expiry', 'store' ) as $key ) {
			echo '<button type="button" class="asui-chip" data-asui-insert="{' . esc_attr( $key ) . '}" data-asui-target="#askserv-cr-step' . esc_attr( $current ) . '-body" dir="ltr">{' . esc_html( $key ) . '}</button>';
		}
		echo '</div></div>';
		echo '<div class="asui-row"><button type="submit" class="asui-btn is-primary">' . esc_html__( 'Save changes', 'askserv-cart-recovery' ) . '</button></div>';
		echo '</div></form>';
		echo '<div class="asui-row">';
		/* translators: %s: message number. */
		self::tool( 'test_email', sprintf( __( 'Send me a test of message %s', 'askserv-cart-recovery' ), number_format_i18n( $current ) ), 'messages', array( 'step' => $current ) );
		echo '</div>';
		UI::card_close();
		echo '</div>';

		$coupon = $current >= Settings::coupon_step() && Settings::get( 'coupon_enabled' );
		UI::card_open( __( 'Live preview', 'askserv-cart-recovery' ), __( 'How the email reaches a customer. It changes as you type.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-preview"><div class="asui-mail"><div class="asui-mail-subject">' . esc_html__( 'Subject:', 'askserv-cart-recovery' ) . ' <b data-asui-mirror="#askserv-cr-step' . esc_attr( $current ) . '-subject">' . esc_html( $fill( Settings::subject( $current ) ) ) . '</b></div>';
		echo '<div class="asui-mail-head">' . esc_html( $sample['store'] ) . '</div><div class="asui-mail-body"><span data-asui-mirror="#askserv-cr-step' . esc_attr( $current ) . '-body">' . esc_html( $fill( Settings::body( $current ) ) ) . '</span>';
		if ( $coupon ) {
			echo '<div class="asui-mail-coupon"><span>' . esc_html__( 'Your discount code', 'askserv-cart-recovery' ) . '</span><b>' . esc_html( $sample['coupon'] ) . '</b></div>';
		}
		echo '<div><span class="asui-mail-btn">' . esc_html( $coupon ? __( 'Complete my order with the discount', 'askserv-cart-recovery' ) : __( 'Complete my order', 'askserv-cart-recovery' ) ) . '</span></div></div>';
		/* translators: %s: store name. */
		echo '<div class="asui-mail-foot">' . esc_html( sprintf( __( 'You received this email because you started an order at %s.', 'askserv-cart-recovery' ), $sample['store'] ) ) . ' <u>' . esc_html__( 'Do not send me order reminders', 'askserv-cart-recovery' ) . '</u></div></div></div>';
		UI::card_close();
		echo '</div>';
	}

	/**
	 * Coupon settings and a preview.
	 */
	public static function tab_coupon() {
		$label = 'fixed_cart' === Settings::get( 'coupon_type' ) ? wp_strip_all_tags( wc_price( (float) Settings::get( 'coupon_amount' ) ) ) : number_format_i18n( (float) Settings::get( 'coupon_amount' ) ) . '%';
		echo '<div class="asui-grid asui-gside">';
		UI::card_open( '', '', 'asui-stack' );
		self::form_open( 'coupon' );
		echo '<div class="asui-stack">';
		self::switch_row( 'coupon_enabled', __( 'Personal coupon', 'askserv-cart-recovery' ), __( 'Created with message 2, for the customer\'s email only, single use.', 'askserv-cart-recovery' ) );
		self::choice(
			'coupon_type',
			__( 'Discount type', 'askserv-cart-recovery' ),
			array(
				'percent'    => __( 'Percentage', 'askserv-cart-recovery' ),
				'fixed_cart' => __( 'Fixed amount', 'askserv-cart-recovery' ),
			)
		);
		echo '<div class="asui-grid asui-g2">';
		self::input( 'coupon_amount', __( 'Amount', 'askserv-cart-recovery' ), array( 'type' => 'number', 'min' => '0', 'step' => '0.01' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		self::input( 'coupon_hours', __( 'Valid for (hours)', 'askserv-cart-recovery' ), array( 'type' => 'number', 'min' => '1' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		echo '</div>';
		self::input( 'coupon_min_total', __( 'Minimum cart total', 'askserv-cart-recovery' ), array( 'type' => 'number', 'min' => '0', 'step' => '0.01', 'help' => __( '0 means no minimum.', 'askserv-cart-recovery' ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		self::switch_row( 'coupon_exclude_sale', __( 'Leave sale items out', 'askserv-cart-recovery' ), __( 'Items that are already discounted keep their price.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-row"><button type="submit" class="asui-btn is-primary">' . esc_html__( 'Save changes', 'askserv-cart-recovery' ) . '</button></div></div></form>';
		UI::card_close();

		UI::card_open( __( 'Coupon preview', 'askserv-cart-recovery' ), __( 'Applied automatically when the customer opens the link.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-ticket"><div class="asui-ticket-l"><b>' . esc_html( $label ) . '</b><span>' . esc_html__( 'off', 'askserv-cart-recovery' ) . '</span></div><div class="asui-ticket-r"><span class="asui-help">' . esc_html__( 'Your discount code', 'askserv-cart-recovery' ) . '</span><span class="asui-code" style="font-size:16px">CR-7KQ2M9XD</span>';
		/* translators: %s: number of hours. */
		echo '<span class="asui-help">' . esc_html( sprintf( __( 'Valid %s hours · single use', 'askserv-cart-recovery' ), number_format_i18n( (int) Settings::get( 'coupon_hours' ) ) ) ) . '</span></div></div>';
		echo '<div class="asui-list" style="margin-top:18px"><div class="asui-list-row"><span>' . esc_html__( 'Unused expired coupons', 'askserv-cart-recovery' ) . '</span><span class="asui-help">' . esc_html__( 'Moved to the trash 7 days after they expire', 'askserv-cart-recovery' ) . '</span></div></div>';
		UI::card_close();
		echo '</div>';
	}

	/**
	 * Readable WhatsApp template status.
	 *
	 * @param string $status Meta status.
	 * @return string
	 */
	public static function wa_status_label( $status ) {
		$labels = array(
			'APPROVED'  => __( 'Approved', 'askserv-cart-recovery' ),
			'PENDING'   => __( 'In review', 'askserv-cart-recovery' ),
			'REJECTED'  => __( 'Rejected', 'askserv-cart-recovery' ),
			'PAUSED'    => __( 'Paused by Meta', 'askserv-cart-recovery' ),
			'NOT_FOUND' => __( 'Not found', 'askserv-cart-recovery' ),
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : __( 'Not sent yet', 'askserv-cart-recovery' );
	}

	/**
	 * WhatsApp setup.
	 */
	public static function tab_whatsapp() {
		$details = Settings::get( 'wa_phone_id' ) && Settings::get( 'wa_waba_id' ) && Settings::get( 'wa_token' );
		$status  = (string) Settings::get( 'wa_status' );
		$ar      = 'ar' === Settings::get( 'wa_language' );
		$sample  = self::sample();

		echo '<div class="asui-grid asui-gside"><div class="asui-stack">';
		UI::card_open( __( 'WhatsApp reminder', 'askserv-cart-recovery' ), __( 'Sent with the messages you pick below, only to customers who tick the WhatsApp checkbox. Sent from your own WhatsApp Business account on Meta.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-steps">';
		UI::step( 1, __( 'Account details', 'askserv-cart-recovery' ), $details ? __( 'Saved', 'askserv-cart-recovery' ) : __( 'Add the phone number ID, business account ID and token below', 'askserv-cart-recovery' ), $details ? 'done' : '' );
		/* translators: %s: WhatsApp number. */
		UI::step( 2, __( 'Connection', 'askserv-cart-recovery' ), Settings::get( 'wa_connected' ) ? sprintf( __( 'Connected to %s', 'askserv-cart-recovery' ), Settings::get( 'wa_connected' ) ) : __( 'Check the connection after saving', 'askserv-cart-recovery' ), Settings::get( 'wa_connected' ) ? 'done' : '' );
		UI::step( 3, __( 'Template approved by Meta', 'askserv-cart-recovery' ), self::wa_status_label( $status ), 'APPROVED' === $status ? 'done' : ( 'PENDING' === $status ? 'wait' : '' ) );
		UI::step( 4, __( 'Sending', 'askserv-cart-recovery' ), Channel_Whatsapp::ready() ? __( 'On', 'askserv-cart-recovery' ) : __( 'Off until the steps above are done and the switch is on', 'askserv-cart-recovery' ), Channel_Whatsapp::ready() ? 'done' : '' );
		echo '</div>';
		UI::card_close();

		UI::card_open( __( 'Connection details', 'askserv-cart-recovery' ), '', 'asui-stack' );
		self::form_open( 'whatsapp' );
		echo '<div class="asui-stack">';
		self::switch_row( 'wa_enabled', __( 'Send WhatsApp reminders', 'askserv-cart-recovery' ) );
		echo '<div class="asui-grid asui-g2">';
		self::input( 'wa_phone_id', __( 'Phone number ID', 'askserv-cart-recovery' ), array( 'dir' => 'ltr' ) );
		self::input( 'wa_waba_id', __( 'Business account ID', 'askserv-cart-recovery' ), array( 'dir' => 'ltr' ) );
		echo '</div>';
		self::input(
			'wa_token',
			__( 'Permanent access token', 'askserv-cart-recovery' ),
			array(
				'type'  => 'password',
				'dir'   => 'ltr',
				'value' => Settings::get( 'wa_token' ) ? '••••••••••••' : '',
				'help'  => __( 'Leave as is to keep the saved token.', 'askserv-cart-recovery' ),
			)
		);
		self::choice(
			'wa_language',
			__( 'Message language', 'askserv-cart-recovery' ),
			array(
				'ar' => 'العربية',
				'en' => 'English',
			)
		);
		self::input( 'wa_template', __( 'Template name', 'askserv-cart-recovery' ), array( 'dir' => 'ltr' ) );
		$wa_steps = array_map( 'intval', (array) Settings::get( 'wa_steps' ) );
		echo '<div class="asui-field"><span class="asui-label">' . esc_html__( 'Send with', 'askserv-cart-recovery' ) . '</span><div class="asui-chips"><input type="hidden" name="askserv_cr[wa_steps][]" value="0">';
		foreach ( array( 1, 2, 3 ) as $step ) {
			/* translators: %s: message number. */
			echo '<label class="asui-chip"><input type="checkbox" name="askserv_cr[wa_steps][]" value="' . esc_attr( $step ) . '"' . checked( in_array( $step, $wa_steps, true ), true, false ) . '>' . esc_html( sprintf( __( 'Message %s', 'askserv-cart-recovery' ), number_format_i18n( $step ) ) ) . '</label>';
		}
		echo '</div></div>';
		echo '<div class="asui-row"><button type="submit" class="asui-btn is-primary">' . esc_html__( 'Save changes', 'askserv-cart-recovery' ) . '</button></div></div></form>';
		echo '<div class="asui-row">';
		self::tool( 'wa_test', __( 'Check the connection', 'askserv-cart-recovery' ), 'whatsapp' );
		self::tool( 'wa_submit', __( 'Send the template for review', 'askserv-cart-recovery' ), 'whatsapp' );
		self::tool( 'wa_status', __( 'Refresh the review status', 'askserv-cart-recovery' ), 'whatsapp' );
		echo '</div>';
		UI::card_close();
		echo '</div>';

		UI::card_open( __( 'On the customer\'s phone', 'askserv-cart-recovery' ), __( 'The text Meta reviews and approves.', 'askserv-cart-recovery' ) );
		$body = $ar ? 'مرحبًا ' . $sample['first_name'] . '، طلبك ' . $sample['product'] . ' ما زال بانتظارك. يمكنك إتمامه من الزر التالي.' : 'Hi ' . $sample['first_name'] . ', your order for ' . $sample['product'] . ' is still waiting. You can complete it from the button below.';
		echo '<div class="asui-phone"><div class="asui-phone-screen"><div class="asui-phone-bar">' . esc_html( $sample['store'] ) . '</div><div class="asui-phone-chat"><div class="asui-bubble" dir="' . ( $ar ? 'rtl' : 'ltr' ) . '">' . esc_html( $body ) . '<div class="asui-bubble-btn">' . esc_html( $ar ? 'إتمام الطلب' : 'Complete my order' ) . '</div><div class="asui-bubble-btn">' . esc_html( $ar ? 'إيقاف التذكيرات' : 'Stop reminders' ) . '</div></div></div></div></div>';
		UI::card_close();
		echo '</div>';
	}

	/**
	 * SMS setup.
	 */
	public static function tab_sms() {
		$steps = array_map( 'intval', (array) Settings::get( 'sms_steps' ) );
		echo '<div class="asui-grid asui-gside">';
		UI::card_open( __( 'SMS reminders', 'askserv-cart-recovery' ), __( 'Sent with your Twilio account to customers who agreed to reminders by message.', 'askserv-cart-recovery' ), 'asui-stack' );
		if ( ! Channel_Sms::ready() ) {
			echo '<div class="asui-notice is-warn">' . esc_html__( 'Off until you add your Twilio details and switch it on.', 'askserv-cart-recovery' ) . '</div>';
		}
		self::form_open( 'sms' );
		echo '<div class="asui-stack">';
		self::switch_row( 'sms_enabled', __( 'Send SMS reminders', 'askserv-cart-recovery' ) );
		echo '<div class="asui-grid asui-g2">';
		self::input( 'sms_sid', __( 'Account SID', 'askserv-cart-recovery' ), array( 'dir' => 'ltr', 'placeholder' => 'AC…' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		self::input( 'sms_from', __( 'Sender number or name', 'askserv-cart-recovery' ), array( 'dir' => 'ltr', 'placeholder' => '+15551234567' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		echo '</div>';
		self::input(
			'sms_token',
			__( 'Auth token', 'askserv-cart-recovery' ),
			array(
				'type'  => 'password',
				'dir'   => 'ltr',
				'value' => Settings::get( 'sms_token' ) ? '••••••••••••' : '',
				'help'  => __( 'Leave as is to keep the saved token.', 'askserv-cart-recovery' ),
			)
		);
		echo '<div class="asui-field"><span class="asui-label">' . esc_html__( 'Send with', 'askserv-cart-recovery' ) . '</span><div class="asui-chips"><input type="hidden" name="askserv_cr[sms_steps][]" value="0">';
		foreach ( array( 1, 2, 3 ) as $step ) {
			/* translators: %s: message number. */
			echo '<label class="asui-chip"><input type="checkbox" name="askserv_cr[sms_steps][]" value="' . esc_attr( $step ) . '"' . checked( in_array( $step, $steps, true ), true, false ) . '>' . esc_html( sprintf( __( 'Message %s', 'askserv-cart-recovery' ), number_format_i18n( $step ) ) ) . '</label>';
		}
		echo '</div></div>';
		echo '<div class="asui-field"><label class="asui-label" for="askserv-cr-sms-text">' . esc_html__( 'Message text', 'askserv-cart-recovery' ) . '</label><textarea class="asui-textarea" style="min-height:90px" id="askserv-cr-sms-text" name="askserv_cr[sms_text]">' . esc_textarea( Settings::sms_text() ) . '</textarea>';
		/* translators: %s: number of characters (filled in live). */
		echo '<span class="asui-help">' . wp_kses( sprintf( __( '%s characters. A link to stop reminders is added at the end.', 'askserv-cart-recovery' ), '<span data-asui-count="#askserv-cr-sms-text"></span>' ), array( 'span' => array( 'data-asui-count' => true ) ) ) . '</span></div>';
		echo '<div class="asui-row"><button type="submit" class="asui-btn is-primary">' . esc_html__( 'Save changes', 'askserv-cart-recovery' ) . '</button></div></div></form>';
		self::tool( 'sms_test', __( 'Send a test', 'askserv-cart-recovery' ), 'sms', array(), '<input type="tel" name="to" class="asui-input" dir="ltr" placeholder="+201234567890" aria-label="' . esc_attr__( 'Test phone number', 'askserv-cart-recovery' ) . '">' );
		UI::card_close();

		UI::card_open( __( 'Preview', 'askserv-cart-recovery' ), __( 'Longer texts cost more with Twilio.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-phone is-sms"><div class="asui-phone-screen" style="min-height:240px"><div class="asui-phone-bar">' . esc_html( self::sample()['store'] ) . '</div><div class="asui-phone-chat"><div class="asui-bubble" data-asui-mirror="#askserv-cr-sms-text"></div></div></div></div>';
		UI::card_close();
		echo '</div>';
	}

	/**
	 * Consent and privacy.
	 */
	public static function tab_privacy() {
		$checkbox = 'checkbox' === Settings::get( 'consent_mode' );
		echo '<div class="asui-grid asui-gside">';
		UI::card_open( __( 'At the email field', 'askserv-cart-recovery' ), '', 'asui-stack' );
		self::form_open( 'privacy' );
		echo '<div class="asui-stack">';
		self::choice(
			'consent_mode',
			__( 'How customers are told', 'askserv-cart-recovery' ),
			array(
				'notice'   => __( 'A short note', 'askserv-cart-recovery' ),
				'checkbox' => __( 'A checkbox', 'askserv-cart-recovery' ),
			)
		);
		echo '<span class="asui-help">' . esc_html__( 'With a note, the cart is saved when the email is typed. With a checkbox, only when the customer ticks it.', 'askserv-cart-recovery' ) . '</span>';
		echo '<div class="asui-grid asui-g2">';
		self::input( 'cooldown_days', __( 'One reminder series per customer every (days)', 'askserv-cart-recovery' ), array( 'type' => 'number', 'min' => '0', 'help' => __( '0 turns this off.', 'askserv-cart-recovery' ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		self::input( 'retention_days', __( 'Delete saved carts after (days)', 'askserv-cart-recovery' ), array( 'type' => 'number', 'min' => '7' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		echo '</div>';
		self::switch_row( 'delete_on_uninstall', __( 'When the plugin is deleted', 'askserv-cart-recovery' ), __( 'Delete its tables and settings too.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-row"><button type="submit" class="asui-btn is-primary">' . esc_html__( 'Save changes', 'askserv-cart-recovery' ) . '</button></div></div></form>';
		echo '<div class="asui-list"><div class="asui-list-row"><span>' . esc_html__( 'Connected to the WordPress personal data export and erase tools', 'askserv-cart-recovery' ) . '</span>';
		UI::pill( __( 'On', 'askserv-cart-recovery' ), 'ok' );
		echo '</div><div class="asui-list-row"><span>' . esc_html__( 'Suggested text added to the privacy policy guide', 'askserv-cart-recovery' ) . '</span>';
		UI::pill( __( 'On', 'askserv-cart-recovery' ), 'ok' );
		echo '</div></div>';
		UI::card_close();

		UI::card_open( __( 'Checkout preview', 'askserv-cart-recovery' ), __( 'What the customer sees, with the saved choice.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-preview"><div class="asui-checkout"><b>' . esc_html__( 'Contact information', 'askserv-cart-recovery' ) . '</b><div class="asui-checkout-field">sara@example.com</div>';
		if ( $checkbox ) {
			echo '<label><input type="checkbox" disabled> ' . esc_html__( 'Send me a reminder if I do not finish my order', 'askserv-cart-recovery' ) . '</label>';
		} else {
			echo '<span class="asui-help">' . esc_html( Capture::notice_text() ) . '</span>';
		}
		if ( Capture::phone_channels_on() ) {
			echo '<div class="asui-checkout-field">+966 55 123 4567</div><label><input type="checkbox" checked disabled> ' . esc_html( Capture::phone_consent_label() ) . '</label>';
		}
		echo '</div></div>';
		UI::card_close();
		echo '</div>';
	}

	/**
	 * Status and tools.
	 */
	public static function tab_status() {
		global $wpdb;
		$last      = (int) get_option( 'askserv_cr_last_tick', 0 );
		$sent      = Carts::last_event_any( 'sent' );
		$checkout  = wc_get_page_id( 'checkout' );
		$is_block  = $checkout > 0 && has_block( 'woocommerce/checkout', $checkout );
		$table     = esc_sql( Install::table( 'carts' ) );
		$count     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wa_status = (string) Settings::get( 'wa_status' );

		echo '<div class="asui-grid asui-gside">';
		UI::card_open( __( 'Health', 'askserv-cart-recovery' ), __( 'Everything reminders need to go out on time.', 'askserv-cart-recovery' ) );
		echo '<div class="asui-health">';
		if ( ! $last ) {
			UI::health( __( 'Reminder schedule', 'askserv-cart-recovery' ), __( 'Waiting for the first run (within a few minutes)', 'askserv-cart-recovery' ), 'warn', __( 'Starting', 'askserv-cart-recovery' ) );
		} else {
			/* translators: %s: time ago. */
			UI::health( __( 'Reminder schedule', 'askserv-cart-recovery' ), sprintf( __( 'Last run %s ago', 'askserv-cart-recovery' ), human_time_diff( $last ) ), Scheduler::looks_stuck() ? 'bad' : 'ok', Scheduler::looks_stuck() ? __( 'Stopped', 'askserv-cart-recovery' ) : __( 'Running', 'askserv-cart-recovery' ) );
		}
		/* translators: %s: time ago. */
		UI::health( __( 'Emails', 'askserv-cart-recovery' ), $sent ? sprintf( __( 'Last reminder sent %s ago', 'askserv-cart-recovery' ), human_time_diff( strtotime( $sent->created_at . ' UTC' ) ) ) : __( 'No reminder sent yet', 'askserv-cart-recovery' ), 'ok', __( 'Ready', 'askserv-cart-recovery' ) );
		if ( Settings::get( 'wa_enabled' ) ) {
			UI::health( __( 'WhatsApp', 'askserv-cart-recovery' ), self::wa_status_label( $wa_status ), Channel_Whatsapp::ready() ? 'ok' : ( 'PENDING' === $wa_status ? 'warn' : 'bad' ), Channel_Whatsapp::ready() ? __( 'Ready', 'askserv-cart-recovery' ) : __( 'Needs attention', 'askserv-cart-recovery' ) );
		} else {
			UI::health( __( 'WhatsApp', 'askserv-cart-recovery' ), __( 'Switched off', 'askserv-cart-recovery' ), '', __( 'Off', 'askserv-cart-recovery' ) );
		}
		UI::health( __( 'SMS', 'askserv-cart-recovery' ), Channel_Sms::ready() ? __( 'Twilio connected', 'askserv-cart-recovery' ) : __( 'No Twilio details yet', 'askserv-cart-recovery' ), Channel_Sms::ready() ? 'ok' : '', Channel_Sms::ready() ? __( 'Ready', 'askserv-cart-recovery' ) : __( 'Off', 'askserv-cart-recovery' ) );
		/* translators: %s: number of saved carts. */
		UI::health( __( 'Database', 'askserv-cart-recovery' ), sprintf( __( '%s saved carts, cleaned up daily', 'askserv-cart-recovery' ), number_format_i18n( $count ) ), 'ok', __( 'Healthy', 'askserv-cart-recovery' ) );
		UI::health( __( 'Checkout page', 'askserv-cart-recovery' ), $is_block ? __( 'Checkout block found', 'askserv-cart-recovery' ) : __( 'Classic checkout found', 'askserv-cart-recovery' ), 'ok', __( 'Supported', 'askserv-cart-recovery' ) );
		echo '</div>';
		UI::card_close();

		UI::card_open( __( 'Tools', 'askserv-cart-recovery' ), '', 'asui-stack' );
		self::tool( 'test_email', __( 'Send me a test of message 2', 'askserv-cart-recovery' ), 'status', array( 'step' => 2 ) );
		self::tool( 'run_now', __( 'Run the reminder check now', 'askserv-cart-recovery' ), 'status' );
		self::tool( 'cleanup_now', __( 'Clean up now', 'askserv-cart-recovery' ), 'status' );
		echo '<div class="asui-list"><div class="asui-list-row"><span class="asui-help">' . esc_html__( 'Plugin version', 'askserv-cart-recovery' ) . '</span><span class="asui-code">' . esc_html( ASKSERV_CR_VERSION ) . '</span></div>';
		echo '<div class="asui-list-row"><span class="asui-help">WooCommerce</span><span class="asui-code">' . esc_html( WC()->version ) . '</span></div>';
		echo '<div class="asui-list-row"><span class="asui-help">ASKSERV UI</span><span class="asui-code">' . esc_html( UI::version() ) . '</span></div></div>';
		UI::card_close();
		echo '</div>';
	}


	/**
	 * Setup guide in a dialog.
	 */
	public static function guide() {
		echo '<div class="asui-modal" id="askserv-cr-guide" hidden role="dialog" aria-label="' . esc_attr__( 'Setup guide', 'askserv-cart-recovery' ) . '">';
		echo '<h2>' . esc_html__( 'Ready in three steps', 'askserv-cart-recovery' ) . '</h2><p class="asui-help" style="margin:0;font-size:14px">' . esc_html__( 'The plugin already works with sensible defaults. These steps make it yours.', 'askserv-cart-recovery' ) . '</p><div class="asui-steps">';
		$texts = Settings::get( 'step1_subject' ) || Settings::get( 'step1_body' ) || Settings::get( 'step2_body' );
		UI::step( 1, __( 'Read the three messages', 'askserv-cart-recovery' ), __( 'Change any text, or keep the defaults.', 'askserv-cart-recovery' ), $texts ? 'done' : '', '<a class="asui-btn" href="' . esc_url( Admin::url( 'messages' ) ) . '">' . esc_html__( 'Open', 'askserv-cart-recovery' ) . '</a>' );
		UI::step( 2, __( 'Check the coupon', 'askserv-cart-recovery' ), Coupons::discount_label() . ' · ' . sprintf( /* translators: %s: hours. */ __( '%s hours', 'askserv-cart-recovery' ), number_format_i18n( (int) Settings::get( 'coupon_hours' ) ) ), '', '<a class="asui-btn" href="' . esc_url( Admin::url( 'coupon' ) ) . '">' . esc_html__( 'Open', 'askserv-cart-recovery' ) . '</a>' );
		UI::step( 3, __( 'Send yourself a test', 'askserv-cart-recovery' ), __( 'Message 2 arrives in your inbox as customers will see it.', 'askserv-cart-recovery' ), '' );
		echo '</div><div class="asui-between">';
		self::tool( 'test_email', __( 'Send me the test', 'askserv-cart-recovery' ), 'dash', array( 'step' => 2 ), '', 'accent' );
		echo '<button type="button" class="asui-btn" data-asui-close>' . esc_html__( 'Close', 'askserv-cart-recovery' ) . '</button></div></div>';
	}
}
