<?php
/**
 * The About us page: who Roova Holidays is, the group behind it, why a guest
 * should book direct, the promise, the vision and the services.
 *
 * Every word on it is a Customizer setting under "About page" (asked for
 * directly), read through roova_option() like the rest of the theme's copy.
 * The two lists — "Why book direct" and "Our services" — are textareas of one
 * item per line, the shape the contact page's opening hours and the hotel
 * landmarks already use, so a client who has filled one knows how to fill
 * these.
 *
 * Unlike the contact page, the copy ships filled in. It is the handoff's
 * final copy, and nothing in it is a fact a guest turns up on: each claim is
 * something the theme itself does (the 24-hour front desk is the line every
 * results card prints; the VIP floor, cashback and the review rule are all
 * enforced in code).
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * The page itself
 * ---------------------------------------------------------------------- */

/**
 * Make sure there is an About us page, with this template on it.
 *
 * The contact page's check, line for line: adopt what is at /about/, untrash a
 * removed page, create one only when there is nothing to adopt.
 */
function roova_ensure_about_page() {
	$page_id = (int) get_option( 'roova_about_page_id' );

	if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
		if ( 'template-about.php' !== get_page_template_slug( $page_id ) ) {
			update_post_meta( $page_id, '_wp_page_template', 'template-about.php' );
		}
		return;
	}

	$existing = $page_id ? get_post( $page_id ) : null;
	if ( ! $existing ) {
		$existing = get_page_by_path( 'about' );
	}

	if ( $existing && 'page' === $existing->post_type ) {
		if ( 'trash' === $existing->post_status ) {
			wp_untrash_post( $existing->ID );
		}

		if ( 'publish' !== get_post_status( $existing->ID ) ) {
			wp_update_post( array(
				'ID'          => $existing->ID,
				'post_status' => 'publish',
			) );
		}

		update_post_meta( $existing->ID, '_wp_page_template', 'template-about.php' );
		update_option( 'roova_about_page_id', $existing->ID );
		return;
	}

	$new_id = wp_insert_post( array(
		'post_title'     => __( 'About us', 'roova' ),
		'post_name'      => 'about',
		'post_status'    => 'publish',
		'post_type'      => 'page',
		'post_content'   => '',
		'comment_status' => 'closed',
	) );

	if ( $new_id && ! is_wp_error( $new_id ) ) {
		update_post_meta( $new_id, '_wp_page_template', 'template-about.php' );
		update_option( 'roova_about_page_id', $new_id );
	}
}
add_action( 'after_switch_theme', 'roova_ensure_about_page' );

/**
 * Check again on admin load, once per release — `after_switch_theme` never
 * fires for a theme uploaded over a live site.
 */
function roova_maybe_ensure_about_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( get_option( 'roova_about_version' ) === ROOVA_VERSION ) {
		return;
	}

	roova_ensure_about_page();
	update_option( 'roova_about_version', ROOVA_VERSION );
}
add_action( 'admin_init', 'roova_maybe_ensure_about_page' );

/**
 * The About us page, when it is actually published.
 *
 * @return int Page ID, or 0.
 */
function roova_about_page_id() {
	$page_id = (int) get_option( 'roova_about_page_id' );

	if ( $page_id && 'publish' !== get_post_status( $page_id ) ) {
		return 0;
	}

	return $page_id;
}

/**
 * Link to the About us page, or the home page when there isn't one.
 *
 * @return string
 */
function roova_about_url() {
	$page_id = roova_about_page_id();

	return $page_id ? get_permalink( $page_id ) : home_url( '/' );
}

/**
 * Is this the About us page? The template, not the stored ID — the rule the
 * contact, search and auth pages follow.
 *
 * @return bool
 */
function roova_is_about_page() {
	return is_page_template( 'template-about.php' );
}

/* -------------------------------------------------------------------------
 * The copy
 * ---------------------------------------------------------------------- */

/**
 * The stock copy, keyed by setting name (without the `roova_` prefix).
 *
 * One list for both sides: inc/customizer.php registers each setting with this
 * default and roova_about_text() falls back to it, so the two can never
 * disagree — get_theme_mod() falls back to what the caller passes, not to the
 * setting's registered default.
 *
 * @return array<string,string>
 */
function roova_about_defaults() {
	return array(
		'about_title'         => __( 'Roova Holidays: stays worth coming home to', 'roova' ),
		'about_intro'         => __( 'Roova Holidays is a hotel brand powered by ARK DE GLORY Hotels Group. We built it around one idea: booking a hotel should feel as easy as arriving at one.', 'roova' ),
		'about_brand_name'    => __( 'Roova Holidays', 'roova' ),
		'about_group_name'    => __( 'ARK DE GLORY', 'roova' ),
		'about_group_suffix'  => __( 'Hotels Group', 'roova' ),
		'about_who_title'     => __( 'Run by people who know their town', 'roova' ),
		'about_who_text'      => __( 'Every Roova property is run by people who know their town. Some are in the middle of the city and some are a short walk from the places you came to see. They all keep the same promise: a clean, comfortable room, a fair price, and a front desk that is open 24 hours a day, whenever you arrive.', 'roova' ),
		'about_group_title'   => __( 'Backed by ARK DE GLORY Hotels Group', 'roova' ),
		'about_group_text'    => __( 'As part of ARK DE GLORY Hotels Group, Roova has the experience and standards of an established hospitality group behind it. Each stay still feels personal. The group handles how our hotels are run, so our teams can focus on looking after you.', 'roova' ),
		'about_why_title'     => __( 'Why book direct with Roova', 'roova' ),
		'about_why'           => implode( "\n", array(
			__( 'Your room is confirmed when you pay. | Our booking system checks live availability for every night of your stay, so the room you pay for is the room you get.', 'roova' ),
			__( 'Rewards that grow with you. | Every member starts at RoovaVIP Bronze and moves up with each completed stay. Each tier unlocks more benefits.', 'roova' ),
			__( 'Cashback on qualifying stays. | Eligible bookings earn cashback, which you can track in your account.', 'roova' ),
			__( 'Everything in one place. | Your bookings, vouchers, saved hotels and reviews are all in your account.', 'roova' ),
			__( 'Honest reviews. | Only guests who have completed a stay can review a hotel, so every score you see comes from a real guest.', 'roova' ),
		) ),
		'about_promise'       => __( 'We want you to leave already planning your next trip. You might be in town for business, a weekend away or a family holiday. Wherever you\'re headed, Roova Holidays has a room ready for you.', 'roova' ),
		'about_vision'        => __( 'To be the first name travellers think of for a comfortable, welcoming stay, and the brand that makes booking one simple, honest and rewarding.', 'roova' ),
		'about_vision_text'   => __( 'At Roova Holidays, we picture a stay that feels easy from the moment it is booked. Prices are clear, a confirmed room is waiting, and the welcome at the desk is warm at any hour. With the backing of ARK DE GLORY Hotels Group, we want to bring that standard to more places. Wherever a guest travels, there should be a Roova hotel they already know they can trust.', 'roova' ),
		'about_services_title' => __( 'Our services', 'roova' ),
		'about_services'      => implode( "\n", array(
			__( 'bed-double | Hotel stays | Comfortable, well-kept rooms across our hotels, from single rooms to family rooms. They suit business trips, weekend getaways and family holidays alike.', 'roova' ),
			__( 'calendar-check | Easy online booking | Search by destination or hotel, choose your dates and number of guests, and book in a few steps. We check availability for every night of your stay, and your room is confirmed as soon as you pay.', 'roova' ),
			__( 'concierge | 24-hour front desk | Every Roova hotel has a front desk open around the clock. Whether you arrive early, late or in the middle of the night, someone will be there to welcome you.', 'roova' ),
			__( 'crown | RoovaVIP membership | Joining is free, and every member starts at Bronze. Each completed stay moves you closer to the next tier, and higher tiers unlock more benefits.', 'roova' ),
			__( 'wallet | Cashback rewards | Earn cashback on qualifying stays and follow your balance in your account, from pending through to ready to use.', 'roova' ),
			__( 'user | Your account, all in one place | See upcoming and past bookings, print your booking voucher, save hotels you love and book again in a couple of clicks.', 'roova' ),
			__( 'shield-check | Verified guest reviews | Only guests who have completed a stay can review a hotel. Every score you read comes from a real guest, and you can leave your own after you check out.', 'roova' ),
			__( 'pin | Local guidance | Each hotel page lists the landmarks, cafés, malls and attractions nearby, so you can plan your trip around where you\'re staying.', 'roova' ),
			__( 'headset | Guest support | Need help with a booking? Reach our team by phone, WhatsApp or email. Our contact details are on the Contact us page.', 'roova' ),
		) ),
		'about_cta_title'     => __( 'Ready when you are', 'roova' ),
		'about_cta_text'      => __( 'Find a room, or talk to our team about your booking.', 'roova' ),
	);
}

/**
 * One piece of the page's copy: the client's text, or the stock text.
 *
 * @param string $key Setting name without the `roova_` prefix.
 * @return string
 */
function roova_about_text( $key ) {
	$defaults = roova_about_defaults();

	return trim( (string) roova_option( $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' ) );
}

/**
 * Split a list textarea into rows of trimmed, pipe-separated parts.
 *
 * @param string $raw The textarea's value.
 * @return string[][]
 */
function roova_about_rows( $raw ) {
	$rows = array();

	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		$rows[] = array_map( 'trim', explode( '|', $line ) );
	}

	return $rows;
}

/**
 * "Why book direct": one "Title | text" per line.
 *
 * A line with no pipe is a title with nothing under it. Numbered in the order
 * written, so deleting a line renumbers the rest rather than leaving a gap.
 *
 * @param string|null $raw The textarea's value; the setting when null.
 * @return array[] Each: num, title, text.
 */
function roova_about_why( $raw = null ) {
	if ( null === $raw ) {
		$raw = roova_about_text( 'about_why' );
	}

	$items = array();

	foreach ( roova_about_rows( $raw ) as $parts ) {
		$title = $parts[0];
		$text  = isset( $parts[1] ) ? implode( ' | ', array_slice( $parts, 1 ) ) : '';

		if ( '' === $title && '' === $text ) {
			continue;
		}

		$items[] = array(
			'num'   => sprintf( '%02d', count( $items ) + 1 ),
			'title' => $title,
			'text'  => $text,
		);
	}

	return $items;
}

/**
 * "Our services": one "icon | Title | text" per line.
 *
 * The icon is a name from the theme's own icon library (inc/icons.php) and is
 * optional: a line of two parts is "Title | text", and a first part that is
 * not a known icon is read as the title too, so a client who leaves the icon
 * off never loses their heading. Either way the card gets the neutral tick —
 * the fallback roova_amenity_icon() uses, rather than a guessed picture.
 *
 * @param string|null $raw   The textarea's value; the setting when null.
 * @param string[]    $known Known icon names; the library when null.
 * @return array[] Each: icon, title, text.
 */
function roova_about_services( $raw = null, $known = null ) {
	if ( null === $raw ) {
		$raw = roova_about_text( 'about_services' );
	}
	if ( null === $known ) {
		$known = function_exists( 'roova_icon_library' ) ? array_keys( roova_icon_library() ) : array();
	}

	$items = array();

	foreach ( roova_about_rows( $raw ) as $parts ) {
		$icon = 'check-circle';

		$first = strtolower( $parts[0] );

		if ( count( $parts ) >= 2 && in_array( $first, $known, true ) ) {
			$icon = $first;
			array_shift( $parts );
		} elseif ( count( $parts ) >= 3 && '' === $parts[0] ) {
			// "| Title | text" — the icon slot left empty on purpose.
			array_shift( $parts );
		}

		$title = $parts[0];
		$text  = isset( $parts[1] ) ? implode( ' | ', array_slice( $parts, 1 ) ) : '';

		if ( '' === $title && '' === $text ) {
			continue;
		}

		$items[] = array(
			'icon'  => $icon,
			'title' => $title,
			'text'  => $text,
		);
	}

	return $items;
}

/**
 * The brand mark in the hero: the client's upload, or the bundled mark.
 */
function roova_about_logo() {
	$image_id = (int) roova_option( 'about_logo', 0 );
	$alt      = roova_about_text( 'about_brand_name' );

	if ( $image_id && wp_attachment_is_image( $image_id ) ) {
		echo wp_get_attachment_image(
			$image_id,
			'medium',
			false,
			array(
				'class'    => 'roova-ap__mark',
				'alt'      => $alt,
				'loading'  => 'eager',
				'decoding' => 'async',
			)
		);
		return;
	}

	printf(
		'<img class="roova-ap__mark" src="%1$s" alt="%2$s" width="400" height="400" loading="eager" decoding="async" />',
		esc_url( ROOVA_URI . 'assets/images/about-logo.png' ),
		esc_attr( $alt )
	);
}

/* -------------------------------------------------------------------------
 * The page's markup
 * ---------------------------------------------------------------------- */

/**
 * A ruled eyebrow on a light section.
 *
 * Not theme.css's `.roova-eyebrow--ruled`: that one is for dark bands and
 * paints itself cream — the reason the destination and contact pages keep
 * their own. `$dark` switches to the cream version for the navy band.
 *
 * @param string $label Eyebrow text.
 * @param bool   $dark  On a navy band.
 */
function roova_about_eyebrow( $label, $dark = false ) {
	printf(
		'<span class="roova-ap__eyebrow%1$s">%2$s</span>',
		$dark ? ' roova-ap__eyebrow--dark' : '',
		esc_html( $label )
	);
}

/**
 * The hero: the headline and intro on navy, the brand lockup on cream.
 */
function roova_about_hero() {
	$title  = roova_about_text( 'about_title' );
	$intro  = roova_about_text( 'about_intro' );
	$brand  = roova_about_text( 'about_brand_name' );
	$group  = roova_about_text( 'about_group_name' );
	$suffix = roova_about_text( 'about_group_suffix' );
	?>
	<section class="roova-ap__hero">
		<div class="roova-ap__hero-copy">
			<?php roova_about_eyebrow( __( 'About us', 'roova' ), true ); ?>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $intro ) : ?>
				<p class="roova-ap__lede"><?php echo esc_html( $intro ); ?></p>
			<?php endif; ?>
		</div>

		<div class="roova-ap__brand">
			<span class="roova-ap__ring roova-ap__ring--outer" aria-hidden="true"></span>
			<span class="roova-ap__ring roova-ap__ring--inner" aria-hidden="true"></span>
			<span class="roova-ap__glow" aria-hidden="true"></span>

			<div class="roova-ap__lockup">
				<?php roova_about_logo(); ?>
				<?php if ( $brand ) : ?>
					<span class="roova-ap__brand-name"><?php echo esc_html( $brand ); ?></span>
				<?php endif; ?>
				<?php if ( $group ) : ?>
					<span class="roova-ap__powered"><?php esc_html_e( 'Powered by', 'roova' ); ?></span>
					<span class="roova-ap__group"><?php echo esc_html( $group ); ?></span>
					<?php if ( $suffix ) : ?>
						<span class="roova-ap__group-suffix"><?php echo esc_html( $suffix ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
}

/**
 * A textarea split into paragraphs at its blank lines; single line breaks
 * inside a paragraph are folded into spaces.
 *
 * @param string $text Raw text.
 * @return string[]
 */
function roova_about_paragraphs( $text ) {
	$out = array();
	foreach ( preg_split( '/\R\s*\R/u', (string) $text ) as $block ) {
		$block = trim( preg_replace( '/\s*\R\s*/u', ' ', $block ) );
		if ( '' !== $block ) {
			$out[] = $block;
		}
	}
	return $out;
}

/**
 * "Who we are" beside the parent-group card.
 */
function roova_about_who() {
	$title       = roova_about_text( 'about_who_title' );
	$text        = roova_about_text( 'about_who_text' );
	$group_title = roova_about_text( 'about_group_title' );
	$group_text  = roova_about_text( 'about_group_text' );

	if ( ! $title && ! $text && ! $group_title && ! $group_text ) {
		return;
	}
	?>
	<section class="roova-ap__split roova-ap__who">
		<div>
			<?php roova_about_eyebrow( __( 'Who we are', 'roova' ) ); ?>
			<?php if ( $title ) : ?>
				<h2 class="roova-ap__h2"><?php echo esc_html( $title ); ?></h2>
			<?php endif; ?>
			<?php foreach ( roova_about_paragraphs( $text ) as $paragraph ) : ?>
				<p class="roova-ap__body"><?php echo esc_html( $paragraph ); ?></p>
			<?php endforeach; ?>
		</div>

		<?php if ( $group_title || $group_text ) : ?>
			<div class="roova-ap__group-card">
				<div class="roova-ap__group-head">
					<span class="roova-ap__group-icon"><?php roova_the_icon( 'building', 18 ); ?></span>
					<?php roova_about_eyebrow( __( 'Our parent group', 'roova' ) ); ?>
				</div>
				<?php if ( $group_title ) : ?>
					<h3><?php echo esc_html( $group_title ); ?></h3>
				<?php endif; ?>
				<?php if ( $group_text ) : ?>
					<p><?php echo esc_html( $group_text ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * "Why book direct with Roova": the numbered list.
 */
function roova_about_why_section() {
	$items = roova_about_why();

	if ( ! $items ) {
		return;
	}
	?>
	<section class="roova-ap__why">
		<?php roova_about_eyebrow( __( 'Book direct', 'roova' ) ); ?>
		<h2 class="roova-ap__h2"><?php echo esc_html( roova_about_text( 'about_why_title' ) ); ?></h2>

		<ol class="roova-ap__why-list">
			<?php foreach ( $items as $item ) : ?>
				<li class="roova-ap__why-item">
					<span class="roova-ap__why-num" aria-hidden="true"><?php echo esc_html( $item['num'] ); ?></span>
					<div>
						<strong><?php echo esc_html( $item['title'] ); ?></strong>
						<?php if ( $item['text'] ) : ?>
							<p><?php echo esc_html( $item['text'] ); ?></p>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
	<?php
}

/**
 * The navy band: "Our promise" beside "Our vision".
 */
function roova_about_vision() {
	$promise     = roova_about_text( 'about_promise' );
	$vision      = roova_about_text( 'about_vision' );
	$vision_text = roova_about_text( 'about_vision_text' );

	if ( ! $promise && ! $vision && ! $vision_text ) {
		return;
	}
	?>
	<section class="roova-ap__band">
		<div class="roova-ap__inner roova-ap__split roova-ap__split--vision">
			<div>
				<?php if ( $promise ) : ?>
					<?php roova_about_eyebrow( __( 'Our promise', 'roova' ), true ); ?>
					<p class="roova-ap__promise"><?php echo esc_html( $promise ); ?></p>
				<?php endif; ?>
			</div>
			<div>
				<?php if ( $vision || $vision_text ) : ?>
					<?php roova_about_eyebrow( __( 'Our vision', 'roova' ), true ); ?>
					<?php if ( $vision ) : ?>
						<p class="roova-ap__vision"><?php echo esc_html( $vision ); ?></p>
					<?php endif; ?>
					<?php if ( $vision_text ) : ?>
						<p class="roova-ap__vision-text"><?php echo esc_html( $vision_text ); ?></p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
}

/**
 * "Our services": the card grid.
 */
function roova_about_services_section() {
	$items = roova_about_services();

	if ( ! $items ) {
		return;
	}
	?>
	<section class="roova-ap__services">
		<?php roova_about_eyebrow( __( 'What we offer', 'roova' ) ); ?>
		<h2 class="roova-ap__h2"><?php echo esc_html( roova_about_text( 'about_services_title' ) ); ?></h2>

		<div class="roova-ap__service-grid">
			<?php foreach ( $items as $item ) : ?>
				<div class="roova-ap__service">
					<span class="roova-ap__service-icon"><?php roova_the_icon( $item['icon'], 19 ); ?></span>
					<h3><?php echo esc_html( $item['title'] ); ?></h3>
					<?php if ( $item['text'] ) : ?>
						<p><?php echo esc_html( $item['text'] ); ?></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * The closing panel: find a hotel, or contact us.
 *
 * "Contact us" is only drawn when there is a published contact page to go to —
 * roova_contact_url() falls back to the home page, and a button labelled
 * "Contact us" that lands on the homepage is a broken promise.
 */
function roova_about_cta() {
	$title       = roova_about_text( 'about_cta_title' );
	$text        = roova_about_text( 'about_cta_text' );
	$has_contact = function_exists( 'roova_contact_page_id' ) && roova_contact_page_id();
	?>
	<section class="roova-ap__cta">
		<div>
			<?php if ( $title ) : ?>
				<h2><?php echo esc_html( $title ); ?></h2>
			<?php endif; ?>
			<?php if ( $text ) : ?>
				<p><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
		</div>
		<div class="roova-ap__cta-actions">
			<a class="roova-btn" href="<?php echo esc_url( roova_search_url() ); ?>">
				<?php esc_html_e( 'Find a hotel', 'roova' ); ?>
				<?php roova_the_icon( 'arrow-right', 15 ); ?>
			</a>
			<?php if ( $has_contact ) : ?>
				<a class="roova-btn roova-btn--ghost" href="<?php echo esc_url( roova_contact_url() ); ?>"><?php esc_html_e( 'Contact us', 'roova' ); ?></a>
			<?php endif; ?>
			<?php if ( function_exists( 'roova_careers_page_id' ) && roova_careers_page_id() ) : ?>
				<a class="roova-btn roova-btn--ghost" href="<?php echo esc_url( roova_careers_url() ); ?>"><?php esc_html_e( 'Join us', 'roova' ); ?></a>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
