<?php
/**
 * The site footer: brand, three link columns, guest support and a legal bar.
 *
 * One function, roova_site_footer(), draws it. footer.php calls it, and so do
 * the search results and contact pages, which print their own documents — so
 * every public page wears the same footer rather than a copy of it.
 *
 * Every word is a Customizer setting (Footer section). The phone, WhatsApp,
 * email and social links are the Contact page's and Social links' own, so the
 * footer can never print a different number from the contact page.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stock copy, in one place: inc/customizer.php registers its settings from
 * this, and roova_footer_text() falls back to it, so the two defaults cannot
 * drift apart (the get_theme_mod() double-default trap).
 *
 * @return array key => array( label, default, type ).
 */
function roova_footer_defaults() {
	return array(
		'footer_brand'           => array( __( 'Brand name', 'roova' ), __( 'Roova Holidays', 'roova' ), 'text' ),
		'footer_brand_tagline'   => array( __( 'Line under the brand name', 'roova' ), __( 'Powered by ARK DE GLORY', 'roova' ), 'text' ),
		'footer_tagline'         => array( __( 'Short description', 'roova' ), __( 'Clean, comfortable rooms at a fair price, with a front desk open 24 hours a day.', 'roova' ), 'textarea' ),
		'footer_heading_1'       => array( __( 'Column 1 heading', 'roova' ), __( 'Explore', 'roova' ), 'text' ),
		'footer_heading_2'       => array( __( 'Column 2 heading', 'roova' ), __( 'Company', 'roova' ), 'text' ),
		'footer_heading_3'       => array( __( 'Column 3 heading', 'roova' ), __( 'Your account', 'roova' ), 'text' ),
		'footer_heading_support' => array( __( 'Guest support heading', 'roova' ), __( 'Guest support', 'roova' ), 'text' ),
		'footer_whatsapp_label'  => array( __( 'WhatsApp link text', 'roova' ), __( 'WhatsApp us', 'roova' ), 'text' ),
		'footer_status'          => array( __( 'Status line (green dot)', 'roova' ), __( 'Hotel front desks open 24/7', 'roova' ), 'text' ),
		'footer_copyright'       => array( __( 'Copyright line (after "© year")', 'roova' ), __( 'Roova Holidays · ARK DE GLORY Hotels Group', 'roova' ), 'text' ),
		'footer_terms_label'     => array( __( 'Legal link 1 text', 'roova' ), __( 'Terms of use', 'roova' ), 'text' ),
		'footer_terms_url'       => array( __( 'Legal link 1 URL', 'roova' ), '', 'url' ),
		'footer_privacy_label'   => array( __( 'Legal link 2 text', 'roova' ), __( 'Privacy policy', 'roova' ), 'text' ),
		'footer_privacy_url'     => array( __( 'Legal link 2 URL', 'roova' ), '', 'url' ),
		'footer_cookies_label'   => array( __( 'Legal link 3 text', 'roova' ), __( 'Cookie settings', 'roova' ), 'text' ),
		'footer_cookies_url'     => array( __( 'Legal link 3 URL', 'roova' ), '', 'url' ),
	);
}

/**
 * One footer setting, trimmed. A stored empty string wins over the default,
 * so clearing a field removes its line.
 *
 * @param string $key Setting key without the roova_ prefix.
 * @return string
 */
function roova_footer_text( $key ) {
	$defaults = roova_footer_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ][1] : '';

	return trim( (string) roova_option( $key, $default ) );
}

/**
 * The logo in the cream tile: the Customizer's, else the bundled R mark.
 *
 * @return string URL.
 */
function roova_footer_logo_url() {
	$id  = absint( roova_option( 'footer_logo', 0 ) );
	$url = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';

	return $url ? $url : ROOVA_URI . 'assets/images/roova-mark.png';
}

/**
 * The links a column shows when no menu is assigned to its location.
 *
 * Each points at the theme's own page, and a link whose page does not exist
 * (or whose feature is switched off) is left out rather than sent home.
 *
 * @param string $location Menu location.
 * @return array[] Each: label, url.
 */
function roova_footer_fallback_links( $location ) {
	$links = array();

	switch ( $location ) {
		case 'footer':
			$links[] = array( __( 'Find a hotel', 'roova' ), roova_search_url() );
			if ( function_exists( 'roova_destination_page_url' ) && roova_destination_page_url() ) {
				$links[] = array( __( 'Destinations', 'roova' ), roova_destination_page_url() );
			}
			// The featured resort (inc/avani.php); no hotel, no link.
			if ( function_exists( 'roova_avani_url' ) && roova_avani_url() ) {
				$links[] = array( __( 'AVANI Resort', 'roova' ), roova_avani_url() );
			}
			break;

		case 'footer-2':
			if ( roova_about_page_id() ) {
				$links[] = array( __( 'About us', 'roova' ), roova_about_url() );
			}
			if ( function_exists( 'roova_careers_page_id' ) && roova_careers_page_id() ) {
				$links[] = array( __( 'Careers', 'roova' ), roova_careers_url() );
			}
			if ( roova_contact_page_id() ) {
				$links[] = array( __( 'Contact us', 'roova' ), roova_contact_url() );
			}
			break;

		case 'footer-3':
			$tab = function_exists( 'roova_account_tab_url' );

			if ( ! is_user_logged_in() ) {
				$links[] = array( __( 'Sign in', 'roova' ), roova_signin_url() );
				if ( roova_registration_open() ) {
					$links[] = array( __( 'Create account', 'roova' ), roova_signup_url() );
				}
			}
			$links[] = array( __( 'My bookings', 'roova' ), $tab ? roova_account_tab_url( 'bookings' ) : roova_account_url() );
			if ( $tab && function_exists( 'roova_vip_enabled' ) && roova_vip_enabled() ) {
				$links[] = array( __( 'RoovaVIP', 'roova' ), roova_account_tab_url( 'vip' ) );
			}
			if ( $tab && function_exists( 'roova_cashback_enabled' ) && roova_cashback_enabled() ) {
				$links[] = array( __( 'Cashback rewards', 'roova' ), roova_account_tab_url( 'cashback' ) );
			}
			break;
	}

	$out = array();
	foreach ( $links as $link ) {
		if ( $link[1] ) {
			$out[] = array(
				'label' => $link[0],
				'url'   => $link[1],
			);
		}
	}

	/**
	 * Filter a footer column's fallback links.
	 *
	 * @param array[] $out      Each: label, url.
	 * @param string  $location Menu location.
	 */
	return apply_filters( 'roova_footer_fallback_links', $out, $location );
}

/**
 * Guest support links: the Contact page's phone, WhatsApp and email.
 *
 * @return array[] Each: icon, label, href, external.
 */
function roova_footer_contacts() {
	$out = array();

	foreach ( roova_contact_channels() as $channel ) {
		if ( ! $channel['href'] ) {
			continue;
		}

		$label = $channel['value'];
		if ( 'whatsapp' === $channel['key'] ) {
			$label = roova_footer_text( 'footer_whatsapp_label' );
			$label = $label ? $label : $channel['value'];
		}

		$out[] = array(
			'icon'     => $channel['icon'],
			'label'    => $label,
			'href'     => $channel['href'],
			'external' => $channel['external'],
		);
	}

	return $out;
}

/**
 * The bottom bar's legal links. A link with no URL is not drawn.
 *
 * @return array[] Each: label, url.
 */
function roova_footer_legal_links() {
	$out = array();

	foreach ( array( 'terms', 'privacy', 'cookies' ) as $key ) {
		$label = roova_footer_text( 'footer_' . $key . '_label' );
		$url   = roova_footer_text( 'footer_' . $key . '_url' );

		if ( $label && $url ) {
			$out[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}

	return $out;
}

/**
 * Draw the footer.
 */
function roova_site_footer() {
	$brand    = roova_footer_text( 'footer_brand' );
	$brand    = $brand ? $brand : get_bloginfo( 'name' );
	$sub      = roova_footer_text( 'footer_brand_tagline' );
	$blurb    = roova_footer_text( 'footer_tagline' );
	$socials  = roova_contact_socials();
	$contacts = roova_footer_contacts();
	$status   = roova_footer_text( 'footer_status' );
	$support  = roova_footer_text( 'footer_heading_support' );
	$legal    = roova_footer_legal_links();
	$columns  = array(
		'footer'   => roova_footer_text( 'footer_heading_1' ),
		'footer-2' => roova_footer_text( 'footer_heading_2' ),
		'footer-3' => roova_footer_text( 'footer_heading_3' ),
	);
	?>
	<footer class="roova-footer">
		<div class="roova-footer__wrap">
			<div class="roova-footer__grid">
				<div class="roova-footer__brand">
					<a class="roova-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<span class="roova-footer__tile"><img src="<?php echo esc_url( roova_footer_logo_url() ); ?>" alt="" width="38" height="38" decoding="async"></span>
						<span class="roova-footer__names">
							<span class="roova-footer__name"><?php echo esc_html( $brand ); ?></span>
							<?php if ( $sub ) : ?>
								<span class="roova-footer__sub"><?php echo esc_html( $sub ); ?></span>
							<?php endif; ?>
						</span>
					</a>

					<?php if ( $blurb ) : ?>
						<p class="roova-footer__blurb"><?php echo esc_html( $blurb ); ?></p>
					<?php endif; ?>

					<?php if ( $socials ) : ?>
						<div class="roova-footer__socials">
							<?php foreach ( $socials as $social ) : ?>
								<a class="roova-footer__social" href="<?php echo esc_url( $social['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $social['label'] ); ?>" title="<?php echo esc_attr( $social['label'] ); ?>">
									<?php echo roova_social_icon( $social['key'], 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<?php
				foreach ( $columns as $location => $heading ) :
					$fallback = has_nav_menu( $location ) ? array() : roova_footer_fallback_links( $location );
					if ( ! has_nav_menu( $location ) && ! $fallback ) {
						continue;
					}
					?>
					<nav class="roova-footer__col" aria-label="<?php echo esc_attr( $heading ? $heading : __( 'Footer', 'roova' ) ); ?>">
						<?php if ( $heading ) : ?>
							<span class="roova-footer__heading"><?php echo esc_html( $heading ); ?></span>
						<?php endif; ?>
						<?php
						if ( has_nav_menu( $location ) ) {
							wp_nav_menu(
								array(
									'theme_location' => $location,
									'container'      => false,
									'menu_class'     => 'roova-footer__links',
									'depth'          => 1,
									'fallback_cb'    => false,
								)
							);
						} else {
							echo '<ul class="roova-footer__links">';
							foreach ( $fallback as $link ) {
								printf( '<li><a href="%s">%s</a></li>', esc_url( $link['url'] ), esc_html( $link['label'] ) );
							}
							echo '</ul>';
						}
						?>
					</nav>
				<?php endforeach; ?>

				<?php if ( $contacts || $status ) : ?>
					<div class="roova-footer__support">
						<?php if ( $support ) : ?>
							<span class="roova-footer__heading"><?php echo esc_html( $support ); ?></span>
						<?php endif; ?>
						<?php foreach ( $contacts as $contact ) : ?>
							<a class="roova-footer__contact" href="<?php echo esc_url( $contact['href'] ); ?>"<?php echo $contact['external'] ? ' target="_blank" rel="noopener"' : ''; ?>>
								<?php roova_the_icon( $contact['icon'], 15 ); ?>
								<span><?php echo esc_html( $contact['label'] ); ?></span>
							</a>
						<?php endforeach; ?>
						<?php if ( $status ) : ?>
							<span class="roova-footer__status"><?php echo esc_html( $status ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( is_active_sidebar( 'roova-footer' ) ) : ?>
				<div class="roova-footer__widgets">
					<?php dynamic_sidebar( 'roova-footer' ); ?>
				</div>
			<?php endif; ?>

			<div class="roova-footer__bottom">
				<span class="roova-footer__copy">
					<?php
					$copyright = roova_footer_text( 'footer_copyright' );
					echo esc_html( '© ' . date_i18n( 'Y' ) . ' ' . ( $copyright ? $copyright : get_bloginfo( 'name' ) ) );
					?>
				</span>
				<?php if ( $legal ) : ?>
					<div class="roova-footer__legal">
						<?php foreach ( $legal as $link ) : ?>
							<a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</footer>
	<?php
}
