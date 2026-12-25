<?php
/**
 * The featured resort: the homepage's "#avani" section under the hotels grid
 * and the small promo card fixed in the bottom-left corner of every public
 * page. Both point at one hotel product, AVANI Sepang Goldcoast Resort on
 * the live site, chosen in the Customizer under "Featured resort".
 *
 * The popup opens on every page load (asked for directly: "appears every
 * time the browser or website is refreshed"), so nothing remembers that it
 * was closed. It is left off the resort's own page, where it would advertise
 * the page the guest is already reading, and off checkout, the account pages
 * and the two sign-in pages, where it would sit on top of a form.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * The stock copy, keyed by setting (without the roova_ prefix):
 * label, default, control type. inc/customizer.php loops over this to
 * register the settings, and roova_avani_text() falls back to it, so the
 * default lives in one place.
 *
 * @return array<string, array{0:string,1:string,2:string}>
 */
function roova_avani_defaults() {
	return array(
		'avani_pill'          => array( __( 'Location pill on the photo', 'roova' ), __( 'Sepang · Selangor', 'roova' ), 'text' ),
		'avani_eyebrow'       => array( __( 'Section eyebrow', 'roova' ), __( 'Our waterfront resort', 'roova' ), 'text' ),
		'avani_title'         => array( __( 'Title (leave empty to use the hotel\'s name)', 'roova' ), '', 'text' ),
		'avani_text'          => array( __( 'Description', 'roova' ), __( 'Overwater villas on the Strait of Malacca and an infinity pool that runs out to meet the sea — all about an hour from Kuala Lumpur. Wake up over the water, swim at sunrise, and watch the sun go down from your own balcony.', 'roova' ), 'textarea' ),
		'avani_highlights'    => array(
			__( 'Highlights, one per line as "icon | text"', 'roova' ),
			implode(
				"\n",
				array(
					'waves | ' . __( 'Villas built on stilts over the sea', 'roova' ),
					'sunset | ' . __( 'Sea-view balconies for sunset', 'roova' ),
					'car | ' . __( 'About an hour\'s drive from Kuala Lumpur', 'roova' ),
				)
			),
			'textarea',
		),
		'avani_button'        => array( __( 'Button text', 'roova' ), __( 'View resort', 'roova' ), 'text' ),
		'avani_popup_eyebrow' => array( __( 'Popup: line above the name', 'roova' ), __( 'Check our waterfront resort', 'roova' ), 'text' ),
		'avani_popup_link'    => array( __( 'Popup: link text', 'roova' ), __( 'View resort', 'roova' ), 'text' ),
	);
}

/**
 * One line of copy. A stored empty string hides the line.
 *
 * @param string $key Setting key, without the roova_ prefix.
 * @return string
 */
function roova_avani_text( $key ) {
	$defaults = roova_avani_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ][1] : '';

	return trim( (string) roova_option( $key, $default ) );
}

/**
 * The featured hotel's product ID, or 0.
 *
 * The Customizer's choice first; with none, the first published hotel whose
 * name contains "AVANI", so the live site needs no setup. A choice that is no
 * longer a published hotel counts as no choice.
 *
 * @return int
 */
function roova_avani_hotel_id() {
	static $cached = null;

	if ( null !== $cached ) {
		return $cached;
	}

	$id = absint( roova_option( 'avani_hotel', 0 ) );

	if ( ! $id || 'publish' !== get_post_status( $id ) || ! roova_is_hotel( $id ) ) {
		$id = 0;
		foreach ( roova_get_hotel_ids() as $hotel_id ) {
			if ( false !== stripos( get_the_title( $hotel_id ), 'avani' ) ) {
				$id = (int) $hotel_id;
				break;
			}
		}
	}

	$cached = (int) apply_filters( 'roova_avani_hotel_id', $id );

	return $cached;
}

/**
 * The resort's name: the title setting, otherwise the hotel's own.
 *
 * @return string
 */
function roova_avani_title() {
	$title = roova_avani_text( 'avani_title' );

	if ( '' === $title && roova_avani_hotel_id() ) {
		$title = get_the_title( roova_avani_hotel_id() );
	}

	return $title;
}

/**
 * Where both "View resort" links go. The guest's dates travel with the click,
 * the way they do from every hotel card.
 *
 * @return string
 */
function roova_avani_url() {
	$id = roova_avani_hotel_id();

	return $id ? roova_criteria_url( get_permalink( $id ) ) : '';
}

/**
 * The photo: the Customizer image, then the bundled one from the handoff.
 *
 * @param string $alt     Alt text.
 * @param string $loading lazy|eager.
 */
function roova_avani_image( $alt, $loading = 'lazy' ) {
	$image_id = absint( roova_option( 'avani_image', 0 ) );

	if ( $image_id && wp_attachment_is_image( $image_id ) ) {
		echo wp_get_attachment_image(
			$image_id,
			'large',
			false,
			array(
				'alt'      => $alt,
				'loading'  => $loading,
				'decoding' => 'async',
			)
		);
		return;
	}

	printf(
		'<img src="%1$s" alt="%2$s" width="1200" height="1200" loading="%3$s" decoding="async" />',
		esc_url( ROOVA_URI . 'assets/images/avani-resort.jpg' ),
		esc_attr( $alt ),
		esc_attr( $loading )
	);
}

/**
 * Parse the highlights textarea: "icon | text" per line. The icon is only
 * taken as one when it names an icon in the library; otherwise the whole line
 * is the text and the neutral tick stands in, so a typo never eats a line.
 *
 * @param string $raw Textarea value.
 * @return array<int, array{icon:string,text:string}>
 */
function roova_avani_parse_highlights( $raw ) {
	$items   = array();
	$library = function_exists( 'roova_icon_library' ) ? roova_icon_library() : array();

	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}

		$icon  = 'check-circle';
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );

		if ( 2 === count( $parts ) && '' !== $parts[1] ) {
			$key = sanitize_key( $parts[0] );
			if ( '' === $parts[0] ) {
				$line = $parts[1];
			} elseif ( isset( $library[ $key ] ) ) {
				$icon = $key;
				$line = $parts[1];
			}
		}

		$items[] = array(
			'icon' => $icon,
			'text' => $line,
		);
	}

	return $items;
}

/**
 * Is the section on? Needs the switch and a hotel to link to.
 *
 * @return bool
 */
function roova_avani_section_enabled() {
	return (bool) roova_option( 'avani_show', true ) && roova_avani_hotel_id();
}

/**
 * The homepage feature: photo on the left, the pitch on the right.
 */
function roova_avani_section() {
	if ( ! roova_avani_section_enabled() ) {
		return;
	}

	$url        = roova_avani_url();
	$title      = roova_avani_title();
	$pill       = roova_avani_text( 'avani_pill' );
	$eyebrow    = roova_avani_text( 'avani_eyebrow' );
	$text       = roova_avani_text( 'avani_text' );
	$button     = roova_avani_text( 'avani_button' );
	$highlights = roova_avani_parse_highlights( roova_avani_text( 'avani_highlights' ) );
	?>
	<section class="roova-section roova-section--avani" id="avani">
		<div class="wrap">
			<div class="roova-avani" data-roova-reveal>
				<a class="roova-avani__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
					<?php
					/* translators: %s: resort name */
					roova_avani_image( sprintf( __( 'Overwater villas and infinity pool at %s', 'roova' ), $title ) );
					?>
					<?php if ( '' !== $pill ) : ?>
						<span class="roova-avani__pill"><?php echo esc_html( $pill ); ?></span>
					<?php endif; ?>
				</a>

				<div class="roova-avani__body">
					<?php if ( '' !== $eyebrow ) : ?>
						<span class="roova-avani__eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
					<?php endif; ?>

					<h2 class="roova-avani__title"><?php echo esc_html( $title ); ?></h2>

					<?php if ( '' !== $text ) : ?>
						<p class="roova-avani__text"><?php echo esc_html( $text ); ?></p>
					<?php endif; ?>

					<?php if ( $highlights ) : ?>
						<ul class="roova-avani__list">
							<?php foreach ( $highlights as $item ) : ?>
								<li><?php echo roova_icon( $item['icon'], 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php echo esc_html( $item['text'] ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( '' !== $button ) : ?>
						<a class="roova-avani__cta" href="<?php echo esc_url( $url ); ?>">
							<?php echo esc_html( $button ); ?>
							<?php echo roova_icon( 'arrow-right', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Should this request carry the popup?
 *
 * @return bool
 */
function roova_avani_popup_enabled() {
	if ( is_admin() ) {
		return false;
	}

	$show = (bool) roova_option( 'avani_popup_show', true );
	$id   = roova_avani_hotel_id();

	if ( ! $show || ! $id ) {
		return false;
	}

	// Already on the resort's page: nothing to advertise.
	if ( is_singular( 'product' ) && (int) get_queried_object_id() === $id ) {
		$show = false;
	}

	// Never over a form the guest is filling in.
	if (
		( function_exists( 'is_checkout' ) && is_checkout() ) ||
		( function_exists( 'is_account_page' ) && is_account_page() ) ||
		( function_exists( 'roova_is_auth_page' ) && roova_is_auth_page() ) ||
		( function_exists( 'roova_is_careers_page' ) && roova_is_careers_page() )
	) {
		$show = false;
	}

	return (bool) apply_filters( 'roova_avani_popup_enabled', $show, $id );
}

/**
 * The popup's script, only where the popup is printed.
 */
function roova_avani_popup_assets() {
	if ( ! roova_avani_popup_enabled() ) {
		return;
	}

	wp_enqueue_script( 'roova-avani-promo', ROOVA_URI . 'assets/js/avani-promo.js', array(), ROOVA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'roova_avani_popup_assets' );

/**
 * The popup itself. Printed `hidden`; avani-promo.js opens it after a short
 * delay on every page load, and closes it on × or Esc. With the script
 * blocked it simply never appears.
 */
function roova_avani_popup() {
	if ( ! roova_avani_popup_enabled() ) {
		return;
	}

	$url     = roova_avani_url();
	$title   = roova_avani_title();
	$eyebrow = roova_avani_text( 'avani_popup_eyebrow' );
	$link    = roova_avani_text( 'avani_popup_link' );
	$delay   = (int) apply_filters( 'roova_avani_popup_delay', 1200 );
	?>
	<aside class="roova-promo" role="dialog" aria-labelledby="roova-promo-title" data-roova-promo data-delay="<?php echo esc_attr( max( 0, $delay ) ); ?>" hidden>
		<a class="roova-promo__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
			<?php
			/* translators: %s: resort name */
			roova_avani_image( sprintf( __( 'Overwater villa at %s', 'roova' ), $title ) );
			?>
		</a>
		<div class="roova-promo__body">
			<?php if ( '' !== $eyebrow ) : ?>
				<span class="roova-promo__eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
			<?php endif; ?>
			<h2 class="roova-promo__title" id="roova-promo-title"><?php echo esc_html( $title ); ?></h2>
			<a class="roova-promo__link" href="<?php echo esc_url( $url ); ?>">
				<?php echo esc_html( '' !== $link ? $link : __( 'View resort', 'roova' ) ); ?>
				<?php echo roova_icon( 'arrow-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			</a>
		</div>
		<button type="button" class="roova-promo__close" aria-label="<?php esc_attr_e( 'Close', 'roova' ); ?>" data-roova-promo-close>
			<?php echo roova_icon( 'close', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
		</button>
	</aside>
	<?php
}
add_action( 'wp_footer', 'roova_avani_popup', 5 );
