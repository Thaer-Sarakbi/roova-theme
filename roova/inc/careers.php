<?php
/**
 * The Join us (careers) page: open roles, and the applications sent for them.
 *
 * Two post types, both run from the dashboard's **Careers** menu:
 *
 * - `roova_job` — a role. Its title, a category (`roova_job_team`), one
 *   plain-text description, a location (a `pa_destination` term) and a shift
 *   (day, night or office hours). Every role is full-time: that is a fact of
 *   the page, not a field. Public, so each role has a URL of its own
 *   (/join-us/front-desk-executive/) that opens the careers page with its
 *   popup up, and that WhatsApp, Facebook and LinkedIn can preview.
 * - `roova_application` — what the popup's form sends. Not public, cannot be
 *   created by hand, and its CV lives outside the media library
 *   (roova_careers_cv_dir()), reachable only through an admin download.
 *
 * Unconditional, like the contact and about pages: nothing here needs
 * WooCommerce. The location picker reads the destination attribute when it
 * exists and otherwise offers nothing.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Pure helpers (tests/test-careers.php covers these)
 * ---------------------------------------------------------------------- */

/**
 * The shifts a role can be on, keyed by what is stored.
 *
 * @return array<string,string>
 */
function roova_careers_shifts() {
	return array(
		'day'    => __( 'Day shift', 'roova' ),
		'night'  => __( 'Night shift', 'roova' ),
		'office' => __( 'Office hours', 'roova' ),
	);
}

/**
 * A stored shift as words. An unknown or empty one gives '', so a role with
 * no shift prints no shift.
 *
 * @param string $key Stored value.
 * @return string
 */
function roova_careers_shift_label( $key ) {
	$shifts = roova_careers_shifts();
	return isset( $shifts[ $key ] ) ? $shifts[ $key ] : '';
}

/**
 * Every role is full-time (asked for directly), so this is a label, not a field.
 *
 * @return string
 */
function roova_careers_type_label() {
	return __( 'Full-time', 'roova' );
}

/**
 * The line a role's row shows under its title: the description's first
 * paragraph, cut at a word near `$max` characters.
 *
 * @param string $text The description.
 * @param int    $max  Characters.
 * @return string
 */
function roova_careers_summary( $text, $max = 180 ) {
	$paragraphs = roova_about_paragraphs( $text );
	if ( ! $paragraphs ) {
		return '';
	}

	$first = $paragraphs[0];
	if ( mb_strlen( $first ) <= $max ) {
		return $first;
	}

	$cut   = mb_substr( $first, 0, $max );
	$space = mb_strrpos( $cut, ' ' );
	if ( false !== $space && $space > $max / 2 ) {
		$cut = mb_substr( $cut, 0, $space );
	}

	return rtrim( $cut, " \t,;:-–—." ) . '…';
}

/**
 * The roles a filter leaves showing. Team and location combine: a role must
 * match both. `all` (or empty) matches anything.
 *
 * @param array[] $jobs Each with `team_slug` and `loc_slug`.
 * @param string  $team Team slug.
 * @param string  $loc  Location slug.
 * @return array[]
 */
function roova_careers_filter( $jobs, $team, $loc ) {
	$out = array();
	foreach ( $jobs as $job ) {
		if ( '' !== $loc && 'all' !== $loc && $job['loc_slug'] !== $loc ) {
			continue;
		}
		if ( '' !== $team && 'all' !== $team && $job['team_slug'] !== $team ) {
			continue;
		}
		$out[] = $job;
	}
	return $out;
}

/**
 * The team chips: "All teams" and every team with a role open anywhere, each
 * counting its roles **within the chosen location** — so the chip says what
 * pressing it would show.
 *
 * @param array[] $jobs Each with `team`, `team_slug`, `loc_slug`.
 * @param string  $loc  Location slug.
 * @return array[] Each: slug, label, count.
 */
function roova_careers_teams( $jobs, $loc ) {
	$in_loc = roova_careers_filter( $jobs, 'all', $loc );
	$teams  = array(
		'all' => array(
			'slug'  => 'all',
			'label' => __( 'All teams', 'roova' ),
			'count' => count( $in_loc ),
		),
	);

	foreach ( $jobs as $job ) {
		if ( '' === $job['team_slug'] || isset( $teams[ $job['team_slug'] ] ) ) {
			continue;
		}
		$teams[ $job['team_slug'] ] = array(
			'slug'  => $job['team_slug'],
			'label' => $job['team'],
			'count' => count( roova_careers_filter( $in_loc, $job['team_slug'], 'all' ) ),
		);
	}

	return array_values( $teams );
}

/**
 * The location select: every place that has a role, in the order they first
 * appear.
 *
 * @param array[] $jobs Each with `location` and `loc_slug`.
 * @return array<string,string> slug => name.
 */
function roova_careers_locations( $jobs ) {
	$out = array();
	foreach ( $jobs as $job ) {
		if ( '' !== $job['loc_slug'] && ! isset( $out[ $job['loc_slug'] ] ) ) {
			$out[ $job['loc_slug'] ] = $job['location'];
		}
	}
	return $out;
}

/**
 * The words a shared link carries.
 *
 * @param string $title    Role.
 * @param string $location Place, may be empty.
 * @param string $brand    Company name.
 * @return string
 */
function roova_careers_share_text( $title, $location, $brand ) {
	if ( '' !== $location ) {
		/* translators: 1: job title, 2: location, 3: company name */
		return sprintf( __( 'We\'re hiring: %1$s in %2$s at %3$s.', 'roova' ), $title, $location, $brand );
	}
	/* translators: 1: job title, 2: company name */
	return sprintf( __( 'We\'re hiring: %1$s at %2$s.', 'roova' ), $title, $brand );
}

/**
 * The share links for one role. Built on the server so every one is a real
 * link that works with the script blocked; only "Copy link" and "More
 * options" need the script, and they are drawn `hidden` until it runs.
 *
 * @param string $title    Role.
 * @param string $location Place, may be empty.
 * @param string $url      The role's own URL.
 * @param string $brand    Company name.
 * @return array[] Each: key, label, href.
 */
function roova_careers_share_links( $title, $location, $url, $brand ) {
	$text = roova_careers_share_text( $title, $location, $brand );
	$e    = 'rawurlencode';

	return array(
		array(
			'key'   => 'whatsapp',
			'label' => __( 'WhatsApp', 'roova' ),
			'href'  => 'https://wa.me/?text=' . $e( $text . ' ' . $url ),
		),
		array(
			'key'   => 'facebook',
			'label' => __( 'Facebook', 'roova' ),
			'href'  => 'https://www.facebook.com/sharer/sharer.php?u=' . $e( $url ),
		),
		array(
			'key'   => 'linkedin',
			'label' => __( 'LinkedIn', 'roova' ),
			'href'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $e( $url ),
		),
		array(
			'key'   => 'x',
			'label' => __( 'X', 'roova' ),
			'href'  => 'https://twitter.com/intent/tweet?text=' . $e( $text ) . '&url=' . $e( $url ),
		),
		array(
			'key'   => 'telegram',
			'label' => __( 'Telegram', 'roova' ),
			'href'  => 'https://t.me/share/url?url=' . $e( $url ) . '&text=' . $e( $text ),
		),
		array(
			'key'   => 'email',
			'label' => __( 'Email', 'roova' ),
			/* translators: 1: job title, 2: company name */
			'href'  => 'mailto:?subject=' . $e( sprintf( __( '%1$s at %2$s', 'roova' ), $title, $brand ) ) . '&body=' . $e( $text . "\n\n" . $url ),
		),
	);
}

/**
 * The largest CV accepted, in bytes.
 *
 * @return int
 */
function roova_careers_max_cv_bytes() {
	return (int) apply_filters( 'roova_careers_max_cv_bytes', 5 * 1024 * 1024 );
}

/**
 * The CV extensions accepted.
 *
 * @return string[]
 */
function roova_careers_cv_extensions() {
	return array( 'pdf', 'doc', 'docx' );
}

/**
 * Every message the form can show, keyed by field. The script is handed the
 * same list (roova_careers_script_data()), so a guest never reads one message
 * in the browser and another after the round trip — the auth pages' rule.
 *
 * @return array<string,string>
 */
function roova_careers_messages() {
	return array(
		'name'    => __( 'Please enter your name.', 'roova' ),
		'email'   => __( 'Please enter a valid email.', 'roova' ),
		'cv'      => __( 'Please attach your CV.', 'roova' ),
		'cv_type' => __( 'Please attach a PDF or Word file.', 'roova' ),
		'cv_size' => __( 'Your CV must be 5 MB or smaller.', 'roova' ),
		'agree'   => __( 'Please agree so we can consider your application.', 'roova' ),
		'job'     => __( 'This role is no longer open.', 'roova' ),
		'busy'    => __( 'We have had several applications from this connection. Please try again in an hour.', 'roova' ),
		'save'    => __( 'We could not save your application. Please try again.', 'roova' ),
	);
}

/**
 * Check what was posted. Pure: the CV is described, not opened — its content
 * is checked against its name separately, where WordPress can do it.
 *
 * @param array $fields name, email, agree.
 * @param array $file   name, size, error — the $_FILES entry, or empty.
 * @return array<string,string> field => message; empty when it all passes.
 */
function roova_careers_validate( $fields, $file ) {
	$messages = roova_careers_messages();
	$errors   = array();

	if ( '' === trim( (string) ( isset( $fields['name'] ) ? $fields['name'] : '' ) ) ) {
		$errors['name'] = $messages['name'];
	}

	$email = trim( (string) ( isset( $fields['email'] ) ? $fields['email'] : '' ) );
	if ( '' === $email || ! is_email( $email ) ) {
		$errors['email'] = $messages['email'];
	}

	$name  = isset( $file['name'] ) ? (string) $file['name'] : '';
	$error = isset( $file['error'] ) ? (int) $file['error'] : 4; // UPLOAD_ERR_NO_FILE.
	$size  = isset( $file['size'] ) ? (int) $file['size'] : 0;

	if ( 4 === $error || '' === $name ) {
		$errors['cv'] = $messages['cv'];
	} elseif ( 1 === $error || 2 === $error || $size > roova_careers_max_cv_bytes() ) {
		$errors['cv'] = $messages['cv_size'];
	} elseif ( 0 !== $error || $size <= 0 ) {
		$errors['cv'] = $messages['cv'];
	} elseif ( ! in_array( strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ), roova_careers_cv_extensions(), true ) ) {
		$errors['cv'] = $messages['cv_type'];
	}

	if ( empty( $fields['agree'] ) ) {
		$errors['agree'] = $messages['agree'];
	}

	return $errors;
}

/**
 * The first word of a name, for "Thanks, Aisyah".
 *
 * @param string $name Full name.
 * @return string
 */
function roova_careers_first_name( $name ) {
	$parts = preg_split( '/\s+/u', trim( (string) $name ) );
	return $parts ? (string) $parts[0] : '';
}

/**
 * "Front Desk Executive (Subang)" — how the success panel and the emails
 * name a role.
 *
 * @param string $title    Role.
 * @param string $location Place.
 * @return string
 */
function roova_careers_role_name( $title, $location ) {
	return '' !== $location ? sprintf( '%1$s (%2$s)', $title, $location ) : $title;
}

/* -------------------------------------------------------------------------
 * The copy
 * ---------------------------------------------------------------------- */

/**
 * The stock copy, keyed by setting name (without the `roova_` prefix). One
 * list for the Customizer and the page, the About page's rule.
 *
 * It is the handoff's copy, and the handoff says to confirm it with HR.
 *
 * @return array<string,string>
 */
function roova_careers_defaults() {
	return array(
		'careers_title'       => __( 'Build your career in hospitality with us', 'roova' ),
		'careers_intro'       => __( 'Roova Holidays runs hotels across Selangor, Kuala Lumpur and beyond. We are hiring friendly, reliable people to work at our hotels and in our office. Find a job that suits you and apply in a few minutes.', 'roova' ),
		'careers_perks_title' => __( 'What you get when you join', 'roova' ),
		'careers_perks'       => implode( "\n", array(
			__( 'bed-double | Staff stays | Special rates for you and your family at every Roova hotel, so you know what our guests experience.', 'roova' ),
			__( 'trending-up | Grow with the group | Move between hotels and teams across ARK DE GLORY Hotels Group as you build your career.', 'roova' ),
			__( 'graduation-cap | Training from day one | On-the-job training for every new joiner, plus courses in guest service, languages and leadership.', 'roova' ),
			__( 'utensils | Meals on shift | Staff meals during your shift at our hotels, and a team that eats together.', 'roova' ),
			__( 'award | Recognition | Guest compliments are shared and rewarded. Great service gets noticed here.', 'roova' ),
		) ),
		'careers_roles_title' => __( 'Find your place at Roova', 'roova' ),
		'careers_steps_title' => __( 'Four steps, no surprises', 'roova' ),
		'careers_steps'       => implode( "\n", array(
			__( 'Apply | Send your details and CV. It takes about five minutes.', 'roova' ),
			__( 'First chat | A short call with our people team to get to know you and answer your questions.', 'roova' ),
			__( 'Meet the team | Visit the hotel or HQ and meet the manager you\'d work with. For some roles, a short task.', 'roova' ),
			__( 'Offer | We aim to give you a decision within two weeks of your first chat.', 'roova' ),
		) ),
		'careers_reply_days'  => '5',
		'careers_consent'     => __( 'I agree that Roova Holidays may keep my details for 12 months to consider me for this and future roles.', 'roova' ),
		'careers_email'       => '',
	);
}

/**
 * One piece of the page's copy.
 *
 * @param string $key Setting name without the `roova_` prefix.
 * @return string
 */
function roova_careers_text( $key ) {
	$defaults = roova_careers_defaults();
	return trim( (string) roova_option( $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' ) );
}

/**
 * How many working days the page promises a reply within.
 *
 * @return int
 */
function roova_careers_reply_days() {
	$days = absint( roova_careers_text( 'careers_reply_days' ) );
	return $days ? $days : 5;
}

/**
 * The company name a share and an email use: the About page's brand name.
 *
 * @return string
 */
function roova_careers_brand() {
	$brand = function_exists( 'roova_about_text' ) ? roova_about_text( 'about_brand_name' ) : '';
	return '' !== $brand ? $brand : get_bloginfo( 'name' );
}

/**
 * Where applications are emailed: the Customizer's address, or the site's.
 *
 * @return string
 */
function roova_careers_email() {
	$email = sanitize_email( roova_careers_text( 'careers_email' ) );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}

/* -------------------------------------------------------------------------
 * The page itself
 * ---------------------------------------------------------------------- */

/**
 * Make sure there is a Join us page with this template on it — the About
 * page's check, at /join-us/.
 */
function roova_ensure_careers_page() {
	$page_id = (int) get_option( 'roova_careers_page_id' );

	if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
		if ( 'template-careers.php' !== get_page_template_slug( $page_id ) ) {
			update_post_meta( $page_id, '_wp_page_template', 'template-careers.php' );
		}
		return;
	}

	$existing = $page_id ? get_post( $page_id ) : null;
	if ( ! $existing ) {
		$existing = get_page_by_path( 'join-us' );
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
		update_post_meta( $existing->ID, '_wp_page_template', 'template-careers.php' );
		update_option( 'roova_careers_page_id', $existing->ID );
		return;
	}

	$new_id = wp_insert_post( array(
		'post_title'     => __( 'Join us', 'roova' ),
		'post_name'      => 'join-us',
		'post_status'    => 'publish',
		'post_type'      => 'page',
		'post_content'   => '',
		'comment_status' => 'closed',
	) );

	if ( $new_id && ! is_wp_error( $new_id ) ) {
		update_post_meta( $new_id, '_wp_page_template', 'template-careers.php' );
		update_option( 'roova_careers_page_id', $new_id );
	}
}

/**
 * Page, starter categories and fresh rewrite rules — on activation, and once
 * per release for a theme uploaded over a live site.
 */
function roova_careers_setup() {
	roova_ensure_careers_page();
	roova_careers_seed_teams();
	// The role URLs hang off the page's path; see roova_careers_register().
	delete_option( 'rewrite_rules' );
}
add_action( 'after_switch_theme', 'roova_careers_setup' );

/**
 * @see roova_careers_setup()
 */
function roova_maybe_careers_setup() {
	if ( ! current_user_can( 'manage_options' ) || get_option( 'roova_careers_version' ) === ROOVA_VERSION ) {
		return;
	}
	roova_careers_setup();
	update_option( 'roova_careers_version', ROOVA_VERSION );
}
add_action( 'admin_init', 'roova_maybe_careers_setup' );

/**
 * A renamed Join us page moves every role's URL with it, so the rules are
 * rebuilt when it is saved.
 *
 * @param int $post_id Page ID.
 */
function roova_careers_page_saved( $post_id ) {
	if ( (int) get_option( 'roova_careers_page_id' ) === (int) $post_id ) {
		delete_option( 'rewrite_rules' );
	}
}
add_action( 'save_post_page', 'roova_careers_page_saved' );

/**
 * The Join us page, when it is published.
 *
 * @return int
 */
function roova_careers_page_id() {
	$page_id = (int) get_option( 'roova_careers_page_id' );
	return ( $page_id && 'publish' === get_post_status( $page_id ) ) ? $page_id : 0;
}

/**
 * Link to the Join us page, or the home page when there isn't one.
 *
 * @return string
 */
function roova_careers_url() {
	$page_id = roova_careers_page_id();
	return $page_id ? get_permalink( $page_id ) : home_url( '/' );
}

/**
 * Is this the Join us page, or one role's own URL (which draws the same page
 * with that role's popup open)?
 *
 * @return bool
 */
function roova_is_careers_page() {
	return is_page_template( 'template-careers.php' ) || is_singular( 'roova_job' );
}

/**
 * A role's own URL draws the careers page.
 *
 * @param string $template Template file.
 * @return string
 */
function roova_careers_template( $template ) {
	if ( is_singular( 'roova_job' ) ) {
		$file = locate_template( 'template-careers.php' );
		if ( $file ) {
			return $file;
		}
	}
	return $template;
}
add_filter( 'template_include', 'roova_careers_template', 99 );

/* -------------------------------------------------------------------------
 * Post types
 * ---------------------------------------------------------------------- */

/**
 * The category taxonomy's name.
 *
 * @return string
 */
function roova_careers_team_taxonomy() {
	return 'roova_job_team';
}

/**
 * Register roles, their categories and applications.
 *
 * A role's URL is the Join us page's path plus its slug, so it reads as part
 * of that page. Rules are rebuilt by deleting them (roova_careers_setup()), the
 * destination page's way.
 */
function roova_careers_register() {
	$page_id = (int) get_option( 'roova_careers_page_id' );
	$base    = ( $page_id && get_post( $page_id ) ) ? get_page_uri( $page_id ) : '';
	if ( ! $base ) {
		$base = 'join-us';
	}

	register_post_type( 'roova_job', array(
		'labels'              => array(
			'name'               => __( 'Jobs', 'roova' ),
			'singular_name'      => __( 'Job', 'roova' ),
			'menu_name'          => __( 'Careers', 'roova' ),
			'all_items'          => __( 'Jobs', 'roova' ),
			'add_new'            => __( 'Add job', 'roova' ),
			'add_new_item'       => __( 'Add job', 'roova' ),
			'edit_item'          => __( 'Edit job', 'roova' ),
			'new_item'           => __( 'New job', 'roova' ),
			'view_item'          => __( 'View job', 'roova' ),
			'search_items'       => __( 'Search jobs', 'roova' ),
			'not_found'          => __( 'No jobs yet.', 'roova' ),
			'not_found_in_trash' => __( 'No jobs in the bin.', 'roova' ),
		),
		'public'              => true,
		'exclude_from_search' => true,
		'has_archive'         => false,
		'show_in_rest'        => false,
		'menu_icon'           => 'dashicons-id-alt',
		'menu_position'       => 58,
		'supports'            => array( 'title' ),
		'rewrite'             => array(
			'slug'       => $base,
			'with_front' => false,
			'feeds'      => false,
			'pages'      => false,
		),
	) );

	register_taxonomy( roova_careers_team_taxonomy(), 'roova_job', array(
		'labels'            => array(
			'name'          => __( 'Categories', 'roova' ),
			'singular_name' => __( 'Category', 'roova' ),
			'menu_name'     => __( 'Categories', 'roova' ),
			'add_new_item'  => __( 'Add category', 'roova' ),
			'edit_item'     => __( 'Edit category', 'roova' ),
			'search_items'  => __( 'Search categories', 'roova' ),
			'not_found'     => __( 'No categories yet.', 'roova' ),
		),
		'public'            => false,
		'show_ui'           => true,
		'show_in_menu'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => false,
		'hierarchical'      => true,
		'rewrite'           => false,
		// The job screen has its own single-choice picker.
		'meta_box_cb'       => false,
	) );

	register_post_type( 'roova_application', array(
		'labels'              => array(
			'name'          => __( 'Applications', 'roova' ),
			'singular_name' => __( 'Application', 'roova' ),
			'all_items'     => __( 'Applications', 'roova' ),
			'edit_item'     => __( 'Application', 'roova' ),
			'search_items'  => __( 'Search applications', 'roova' ),
			'not_found'     => __( 'No applications yet.', 'roova' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'edit.php?post_type=roova_job',
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'rewrite'             => false,
		'supports'            => false,
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
		// Only the form makes these.
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
	) );
}
add_action( 'init', 'roova_careers_register' );

/**
 * The four categories the handoff draws, created once on a site that has
 * none. Deleting one afterwards is the client's call and sticks.
 */
function roova_careers_seed_teams() {
	$taxonomy = roova_careers_team_taxonomy();
	if ( ! taxonomy_exists( $taxonomy ) || get_option( 'roova_careers_teams_seeded' ) ) {
		return;
	}

	$existing = get_terms( array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
		'fields'     => 'ids',
	) );

	if ( ! is_wp_error( $existing ) && ! $existing ) {
		foreach ( array( __( 'Front office', 'roova' ), __( 'Housekeeping', 'roova' ), __( 'Sales & marketing', 'roova' ), __( 'Technology', 'roova' ) ) as $name ) {
			wp_insert_term( $name, $taxonomy );
		}
	}

	update_option( 'roova_careers_teams_seeded', 1 );
}

/* -------------------------------------------------------------------------
 * Reading roles
 * ---------------------------------------------------------------------- */

/**
 * One role as the page reads it.
 *
 * @param WP_Post|int $post Job.
 * @return array|null
 */
function roova_careers_job( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'roova_job' !== $post->post_type ) {
		return null;
	}

	$team  = '';
	$tslug = '';
	$terms = get_the_terms( $post->ID, roova_careers_team_taxonomy() );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$team  = $terms[0]->name;
		$tslug = $terms[0]->slug;
	}

	$location = '';
	$lslug    = '';
	$loc_id   = absint( get_post_meta( $post->ID, '_roova_job_location', true ) );
	if ( $loc_id ) {
		$term = get_term( $loc_id );
		if ( $term && ! is_wp_error( $term ) ) {
			$location = $term->name;
			$lslug    = $term->slug;
		}
	}

	$description = (string) get_post_meta( $post->ID, '_roova_job_description', true );

	return array(
		'id'          => $post->ID,
		'slug'        => $post->post_name,
		'title'       => get_the_title( $post ),
		'team'        => $team,
		'team_slug'   => $tslug,
		'location'    => $location,
		'loc_slug'    => $lslug,
		'type'        => roova_careers_type_label(),
		'shift'       => roova_careers_shift_label( (string) get_post_meta( $post->ID, '_roova_job_shift', true ) ),
		'description' => $description,
		'summary'     => roova_careers_summary( $description ),
		'url'         => get_permalink( $post ),
	);
}

/**
 * Every published role, in the order the client sorted them, newest first
 * among equals.
 *
 * @return array[]
 */
function roova_careers_jobs() {
	static $jobs = null;
	if ( null !== $jobs ) {
		return $jobs;
	}

	$query = new WP_Query( array(
		'post_type'      => 'roova_job',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'date'       => 'DESC',
		),
		'no_found_rows'  => true,
	) );

	$jobs = array();
	foreach ( $query->posts as $post ) {
		$job = roova_careers_job( $post );
		if ( $job ) {
			$jobs[] = $job;
		}
	}

	return $jobs;
}

/**
 * The role this request opens the popup on: a role's own URL, or the role a
 * form was just posted for.
 *
 * @return int
 */
function roova_careers_current_job_id() {
	if ( is_singular( 'roova_job' ) ) {
		return (int) get_queried_object_id();
	}
	$state = roova_careers_state();
	return isset( $state['job_id'] ) ? (int) $state['job_id'] : 0;
}

/**
 * The filters in the URL — how the page works with the script blocked.
 *
 * @return array team, loc.
 */
function roova_careers_request_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only filter.
	$team = isset( $_GET['roova_team'] ) ? sanitize_title( wp_unslash( $_GET['roova_team'] ) ) : 'all';
	$loc  = isset( $_GET['roova_loc'] ) ? sanitize_title( wp_unslash( $_GET['roova_loc'] ) ) : 'all';
	// phpcs:enable
	return array(
		'team' => '' !== $team ? $team : 'all',
		'loc'  => '' !== $loc ? $loc : 'all',
	);
}

/* -------------------------------------------------------------------------
 * Applications
 * ---------------------------------------------------------------------- */

/**
 * Errors, typed values and the finished state for this request, the shape
 * roova_auth_state() keeps for the sign-in forms.
 *
 * @param array|null $set Replace the state.
 * @return array
 */
function roova_careers_state( $set = null ) {
	static $state = array();
	if ( null !== $set ) {
		$state = $set;
	}
	return $state;
}

/**
 * The private folder CVs are kept in, made on first use with a deny-all
 * .htaccess and an empty index. Filenames also carry a random prefix, so on a
 * server that ignores .htaccess a CV still cannot be guessed at.
 *
 * @return string Path with a trailing slash, or '' when it cannot be made.
 */
function roova_careers_cv_dir() {
	$uploads = wp_upload_dir( null, false );
	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}

	$dir = trailingslashit( $uploads['basedir'] ) . 'roova-applications/';
	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return '';
	}

	if ( ! file_exists( $dir . '.htaccess' ) ) {
		@file_put_contents( $dir . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore
	}
	if ( ! file_exists( $dir . 'index.php' ) ) {
		@file_put_contents( $dir . 'index.php', "<?php\n// Silence.\n" ); // phpcs:ignore
	}

	return $dir;
}

/**
 * The visitor's address, hashed — only ever used to count applications for
 * the rate limit, never stored with one.
 *
 * @return string
 */
function roova_careers_visitor_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'roova_apply_' . md5( $ip . wp_salt( 'nonce' ) );
}

/**
 * Take one application: check it, keep the CV, store it, email the team and
 * the applicant.
 *
 * There is no nonce, on purpose: the page is cached (LiteSpeed on the live
 * site) and a cached nonce expires, which would turn away real applicants
 * with "this form has expired". The form is anonymous, so a forged post can
 * do nothing a real one cannot; a honeypot field and a per-address limit
 * (roova_careers_rate_limit, 5 an hour) keep the bots out instead.
 *
 * @param array $post  Posted fields (unslashed).
 * @param array $file  The CV's $_FILES entry.
 * @return array ok, errors, values, job_id, first_name, role, email.
 */
function roova_careers_take_application( $post, $file ) {
	$job_id = isset( $post['job_id'] ) ? absint( $post['job_id'] ) : 0;
	$values = array(
		'name'  => sanitize_text_field( isset( $post['name'] ) ? $post['name'] : '' ),
		'email' => sanitize_email( isset( $post['email'] ) ? $post['email'] : '' ),
		'phone' => sanitize_text_field( isset( $post['phone'] ) ? $post['phone'] : '' ),
		'note'  => sanitize_textarea_field( isset( $post['note'] ) ? $post['note'] : '' ),
		'agree' => ! empty( $post['agree'] ),
	);
	$result = array(
		'ok'     => false,
		'errors' => array(),
		'values' => $values,
		'job_id' => $job_id,
	);

	$messages = roova_careers_messages();
	$job      = ( $job_id && 'publish' === get_post_status( $job_id ) ) ? roova_careers_job( $job_id ) : null;

	if ( ! $job ) {
		$result['errors']['form'] = $messages['job'];
		return $result;
	}

	// A bot fills every field it finds, including the one nobody can see.
	if ( ! empty( $post['website'] ) ) {
		$result['ok']         = true;
		$result['first_name'] = roova_careers_first_name( $values['name'] );
		$result['role']       = roova_careers_role_name( $job['title'], $job['location'] );
		$result['email']      = $values['email'];
		return $result;
	}

	$errors = roova_careers_validate( $values, is_array( $file ) ? $file : array() );

	// The extension was checked above; now that the content agrees with it.
	if ( ! isset( $errors['cv'] ) ) {
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], array(
			'pdf'  => 'application/pdf',
			'doc'  => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		) );
		if ( empty( $check['ext'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			$errors['cv'] = $messages['cv_type'];
		}
	}

	if ( $errors ) {
		$result['errors'] = $errors;
		return $result;
	}

	$key   = roova_careers_visitor_key();
	$count = (int) get_transient( $key );
	if ( $count >= (int) apply_filters( 'roova_careers_rate_limit', 5 ) ) {
		$result['errors']['form'] = $messages['busy'];
		return $result;
	}

	$dir = roova_careers_cv_dir();
	$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
	$cv  = wp_generate_password( 20, false ) . '-' . sanitize_file_name( pathinfo( $file['name'], PATHINFO_FILENAME ) ) . '.' . $ext;

	if ( ! $dir || ! @move_uploaded_file( $file['tmp_name'], $dir . $cv ) ) { // phpcs:ignore
		$result['errors']['form'] = $messages['save'];
		return $result;
	}

	$app_id = wp_insert_post( array(
		'post_type'   => 'roova_application',
		'post_status' => 'publish',
		/* translators: 1: applicant, 2: role */
		'post_title'  => sprintf( __( '%1$s — %2$s', 'roova' ), $values['name'], $job['title'] ),
	), true );

	if ( is_wp_error( $app_id ) || ! $app_id ) {
		@unlink( $dir . $cv ); // phpcs:ignore
		$result['errors']['form'] = $messages['save'];
		return $result;
	}

	$meta = array(
		'_roova_app_job'      => $job['id'],
		'_roova_app_role'     => roova_careers_role_name( $job['title'], $job['location'] ),
		'_roova_app_name'     => $values['name'],
		'_roova_app_email'    => $values['email'],
		'_roova_app_phone'    => $values['phone'],
		'_roova_app_note'     => $values['note'],
		'_roova_app_cv'       => $cv,
		'_roova_app_cv_name'  => sanitize_file_name( $file['name'] ),
		'_roova_app_consent'  => roova_careers_text( 'careers_consent' ),
	);
	foreach ( $meta as $meta_key => $value ) {
		update_post_meta( $app_id, $meta_key, $value );
	}

	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	roova_careers_send_emails( $app_id, $job, $values, $dir . $cv );

	/**
	 * An application has been stored.
	 *
	 * @param int   $app_id Application post ID.
	 * @param array $job    The role.
	 */
	do_action( 'roova_careers_application_received', $app_id, $job );

	$result['ok']         = true;
	$result['first_name'] = roova_careers_first_name( $values['name'] );
	$result['role']       = $meta['_roova_app_role'];
	$result['email']      = $values['email'];
	return $result;
}

/**
 * Tell the team, with the CV attached, and tell the applicant it arrived.
 *
 * @param int    $app_id Application.
 * @param array  $job    Role.
 * @param array  $values Applicant's fields.
 * @param string $cv     CV path.
 */
function roova_careers_send_emails( $app_id, $job, $values, $cv ) {
	$brand = roova_careers_brand();
	$role  = roova_careers_role_name( $job['title'], $job['location'] );

	$lines = array(
		/* translators: %s: role */
		sprintf( __( 'New application for %s.', 'roova' ), $role ),
		'',
		/* translators: %s: name */
		sprintf( __( 'Name: %s', 'roova' ), $values['name'] ),
		/* translators: %s: email */
		sprintf( __( 'Email: %s', 'roova' ), $values['email'] ),
		/* translators: %s: phone */
		sprintf( __( 'Phone: %s', 'roova' ), '' !== $values['phone'] ? $values['phone'] : '—' ),
	);
	if ( '' !== $values['note'] ) {
		$lines[] = '';
		$lines[] = __( 'Why Roova?', 'roova' );
		$lines[] = $values['note'];
	}
	$lines[] = '';
	$lines[] = __( 'The CV is attached. Every application is under Careers → Applications:', 'roova' );
	$lines[] = admin_url( 'post.php?post=' . $app_id . '&action=edit' );

	wp_mail(
		roova_careers_email(),
		/* translators: 1: role, 2: applicant */
		sprintf( __( 'Job application: %1$s — %2$s', 'roova' ), $role, $values['name'] ),
		implode( "\n", $lines ),
		array( 'Reply-To: ' . $values['name'] . ' <' . $values['email'] . '>' ),
		array( $cv )
	);

	$days = roova_careers_reply_days();
	$body = array(
		/* translators: %s: first name */
		sprintf( __( 'Hi %s,', 'roova' ), roova_careers_first_name( $values['name'] ) ),
		'',
		/* translators: 1: role, 2: company */
		sprintf( __( 'Thank you for applying for %1$s at %2$s. Your application is with our people team.', 'roova' ), $role, $brand ),
		/* translators: %d: working days */
		sprintf( _n( 'We reply to every application within %d working day.', 'We reply to every application within %d working days.', $days, 'roova' ), $days ),
		'',
		$brand,
	);

	wp_mail(
		$values['email'],
		/* translators: 1: role, 2: company */
		sprintf( __( 'We received your application: %1$s', 'roova' ), $role ),
		implode( "\n", $body )
	);
}

/**
 * The script's way in: multipart POST to admin-ajax, JSON back.
 */
function roova_careers_ajax_apply() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see roova_careers_take_application().
	$result = roova_careers_take_application( wp_unslash( $_POST ), isset( $_FILES['cv'] ) ? $_FILES['cv'] : array() ); // phpcs:ignore

	if ( $result['ok'] ) {
		wp_send_json_success( array(
			'first_name' => $result['first_name'],
			'role'       => $result['role'],
			'email'      => $result['email'],
		) );
	}

	wp_send_json_error( array( 'errors' => $result['errors'] ) );
}
add_action( 'wp_ajax_roova_job_apply', 'roova_careers_ajax_apply' );
add_action( 'wp_ajax_nopriv_roova_job_apply', 'roova_careers_ajax_apply' );

/**
 * The script-blocked way in: the form posts to the role's own URL. Success
 * redirects (a reload must not send it twice) to a one-off token that names
 * the result; errors and typed values stay in roova_careers_state() for the
 * page drawn in this same request.
 */
function roova_careers_handle_post() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- see roova_careers_take_application().
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['roova_apply'] ) ) { // phpcs:ignore
		return;
	}

	$result = roova_careers_take_application( wp_unslash( $_POST ), isset( $_FILES['cv'] ) ? $_FILES['cv'] : array() ); // phpcs:ignore
	// phpcs:enable

	roova_careers_no_cache();

	if ( $result['ok'] ) {
		$token = wp_generate_password( 16, false );
		set_transient( 'roova_applied_' . $token, array(
			'job_id'     => $result['job_id'],
			'first_name' => $result['first_name'],
			'role'       => $result['role'],
			'email'      => $result['email'],
		), 15 * MINUTE_IN_SECONDS );

		$url = $result['job_id'] ? get_permalink( $result['job_id'] ) : roova_careers_url();
		wp_safe_redirect( add_query_arg( 'roova_applied', $token, $url ) );
		exit;
	}

	roova_careers_state( $result );
}
add_action( 'template_redirect', 'roova_careers_handle_post', 5 );

/**
 * The finished state named by `?roova_applied=`, if it is still fresh.
 *
 * @return array|null job_id, first_name, role, email.
 */
function roova_careers_applied() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$token = isset( $_GET['roova_applied'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['roova_applied'] ) ) : '';
	if ( '' === $token ) {
		return null;
	}
	$data = get_transient( 'roova_applied_' . $token );
	return is_array( $data ) ? $data : null;
}

/**
 * Keep a page carrying someone's name and email out of every cache.
 */
function roova_careers_no_cache() {
	if ( ! headers_sent() ) {
		nocache_headers();
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	do_action( 'litespeed_control_set_nocache', 'roova application' );
}

/**
 * @see roova_careers_no_cache()
 */
function roova_careers_maybe_no_cache() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['roova_applied'] ) ) {
		roova_careers_no_cache();
	}
}
add_action( 'template_redirect', 'roova_careers_maybe_no_cache', 6 );

/**
 * Deleting an application deletes its CV.
 *
 * @param int $post_id Post.
 */
function roova_careers_delete_cv( $post_id ) {
	if ( 'roova_application' !== get_post_type( $post_id ) ) {
		return;
	}
	$cv  = basename( (string) get_post_meta( $post_id, '_roova_app_cv', true ) );
	$dir = roova_careers_cv_dir();
	if ( $cv && $dir && file_exists( $dir . $cv ) ) {
		@unlink( $dir . $cv ); // phpcs:ignore
	}
}
add_action( 'before_delete_post', 'roova_careers_delete_cv' );

/**
 * The consent line says details are kept for 12 months, so a daily job
 * deletes applications — and their CVs — once they are older than that.
 * `roova_careers_retention_months` changes the period; 0 keeps everything.
 */
function roova_careers_cleanup() {
	$months = (int) apply_filters( 'roova_careers_retention_months', 12 );
	if ( $months <= 0 ) {
		return;
	}

	$ids = get_posts( array(
		'post_type'      => 'roova_application',
		'post_status'    => 'any',
		'posts_per_page' => 100,
		'fields'         => 'ids',
		'date_query'     => array(
			array(
				'before' => gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) ),
				'column' => 'post_date_gmt',
			),
		),
	) );

	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
}
add_action( 'roova_careers_cleanup', 'roova_careers_cleanup' );

/**
 * Schedule the clean-up.
 */
function roova_careers_schedule() {
	if ( ! wp_next_scheduled( 'roova_careers_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'roova_careers_cleanup' );
	}
}
add_action( 'init', 'roova_careers_schedule' );

/**
 * Stop it with the theme.
 */
function roova_careers_unschedule() {
	wp_clear_scheduled_hook( 'roova_careers_cleanup' );
}
add_action( 'switch_theme', 'roova_careers_unschedule' );

/* -------------------------------------------------------------------------
 * Search engines and link previews
 * ---------------------------------------------------------------------- */

/**
 * The picture a shared role previews with: the hero photo.
 *
 * @return array id, url.
 */
function roova_careers_image() {
	$id = absint( roova_option( 'careers_image', 0 ) );
	if ( $id && wp_attachment_is_image( $id ) ) {
		$src = wp_get_attachment_image_url( $id, 'large' );
		return array(
			'id'  => $id,
			'url' => $src ? $src : '',
		);
	}
	return array(
		'id'  => 0,
		'url' => ROOVA_URI . 'assets/images/checkout.jpg',
	);
}

/**
 * The role on this request, for its meta tags.
 *
 * @return array|null
 */
function roova_careers_seo_job() {
	return is_singular( 'roova_job' ) ? roova_careers_job( get_queried_object_id() ) : null;
}

/**
 * Yoast: a role's description is its summary, unless the client wrote one.
 *
 * @param string $description Yoast's.
 * @return string
 */
function roova_careers_yoast_description( $description ) {
	if ( '' !== trim( (string) $description ) ) {
		return $description;
	}
	$job = roova_careers_seo_job();
	return ( $job && '' !== $job['summary'] ) ? $job['summary'] : $description;
}
add_filter( 'wpseo_metadesc', 'roova_careers_yoast_description', 20 );
add_filter( 'wpseo_opengraph_desc', 'roova_careers_yoast_description', 20 );
add_filter( 'wpseo_twitter_description', 'roova_careers_yoast_description', 20 );

/**
 * Yoast: the hero photo as a role's (and the page's) social card.
 *
 * @param object $container Yoast's images.
 */
function roova_careers_yoast_image( $container ) {
	if ( ! roova_is_careers_page() || ! is_object( $container ) ) {
		return;
	}
	$image = roova_careers_image();
	if ( $image['id'] && method_exists( $container, 'add_image_by_id' ) ) {
		$container->add_image_by_id( $image['id'] );
	} elseif ( $image['url'] && method_exists( $container, 'add_image_by_url' ) ) {
		$container->add_image_by_url( $image['url'] );
	}
}
add_action( 'wpseo_add_opengraph_images', 'roova_careers_yoast_image' );

/**
 * Without an SEO plugin: the description and Open Graph tags a role's link
 * previews with on WhatsApp, Facebook, LinkedIn and X.
 */
function roova_careers_meta_tags() {
	if ( ( function_exists( 'roova_seo_plugin_active' ) && roova_seo_plugin_active() ) ) {
		return;
	}
	$job = roova_careers_seo_job();
	if ( ! $job ) {
		return;
	}

	$image = roova_careers_image();
	$tags  = array(
		'og:type'        => 'website',
		'og:title'       => $job['title'],
		'og:description' => $job['summary'],
		'og:url'         => $job['url'],
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:image'       => $image['url'],
		'twitter:card'   => 'summary_large_image',
	);

	if ( '' !== $job['summary'] ) {
		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $job['summary'] ) );
	}
	foreach ( $tags as $property => $content ) {
		if ( '' === (string) $content ) {
			continue;
		}
		$attr = 0 === strpos( $property, 'twitter:' ) ? 'name' : 'property';
		printf( '<meta %1$s="%2$s" content="%3$s" />' . "\n", esc_attr( $attr ), esc_attr( $property ), esc_attr( $content ) );
	}
}
add_action( 'wp_head', 'roova_careers_meta_tags', 2 );

/* -------------------------------------------------------------------------
 * The page's markup
 * ---------------------------------------------------------------------- */

/**
 * A ruled eyebrow; `$dark` for the navy hero.
 *
 * @param string $label Text.
 * @param bool   $dark  On navy.
 */
function roova_careers_eyebrow( $label, $dark = false ) {
	printf(
		'<span class="roova-cr__eyebrow%1$s">%2$s</span>',
		$dark ? ' roova-cr__eyebrow--dark' : '',
		esc_html( $label )
	);
}

/**
 * The meta line under a role: location, type, shift.
 *
 * @param array $job Role.
 */
function roova_careers_meta( $job ) {
	?>
	<div class="roova-cr__meta">
		<?php if ( '' !== $job['location'] ) : ?>
			<span><?php roova_the_icon( 'pin', 14 ); ?><?php echo esc_html( $job['location'] ); ?></span>
		<?php endif; ?>
		<span><?php roova_the_icon( 'clock', 14 ); ?><?php echo esc_html( $job['type'] ); ?></span>
		<?php if ( '' !== $job['shift'] ) : ?>
			<span><?php roova_the_icon( 'sun-moon', 14 ); ?><?php echo esc_html( $job['shift'] ); ?></span>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * A share link's glyph.
 *
 * @param string $key  whatsapp, facebook, … or email.
 * @param int    $size Pixels.
 * @return string
 */
function roova_careers_share_icon( $key, $size ) {
	return 'email' === $key ? roova_icon( 'mail', $size ) : roova_social_icon( $key, $size );
}

/**
 * The hero.
 */
function roova_careers_hero() {
	$title  = roova_careers_text( 'careers_title' );
	$intro  = roova_careers_text( 'careers_intro' );
	$hotels = function_exists( 'roova_get_hotel_ids' ) && function_exists( 'roova_has_woocommerce' ) && roova_has_woocommerce() ? count( roova_get_hotel_ids() ) : 0;
	// Areas: destinations that have at least one hotel (21 on the live site).
	$areas  = function_exists( 'roova_get_destinations' ) ? count( roova_get_destinations() ) : 0;
	$open   = count( roova_careers_jobs() );
	$image  = roova_careers_image();
	?>
	<section class="roova-cr__hero">
		<div class="roova-cr__hero-copy">
			<?php roova_careers_eyebrow( __( 'Join us · Careers', 'roova' ), true ); ?>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $intro ) : ?>
				<p class="roova-cr__lede"><?php echo esc_html( $intro ); ?></p>
			<?php endif; ?>
			<div class="roova-cr__hero-actions">
				<a class="roova-cr__hero-btn" href="#roles"><?php esc_html_e( 'See open roles', 'roova' ); ?><?php roova_the_icon( 'arrow-down', 15 ); ?></a>
			</div>
			<dl class="roova-cr__stats">
				<?php if ( $hotels ) : ?>
					<div><dt><?php echo esc_html( number_format_i18n( $hotels ) ); ?></dt><dd><?php echo esc_html( _n( 'hotel', 'hotels', $hotels, 'roova' ) ); ?></dd></div>
				<?php endif; ?>
				<?php if ( $areas ) : ?>
					<div><dt><?php echo esc_html( number_format_i18n( $areas ) ); ?></dt><dd><?php echo esc_html( _n( 'area', 'areas', $areas, 'roova' ) ); ?></dd></div>
				<?php endif; ?>
				<div><dt><?php echo esc_html( number_format_i18n( $open ) ); ?></dt><dd><?php echo esc_html( _n( 'open role', 'open roles', $open, 'roova' ) ); ?></dd></div>
				<div><dt>24/7</dt><dd><?php esc_html_e( 'front desks to staff', 'roova' ); ?></dd></div>
			</dl>
		</div>
		<div class="roova-cr__hero-media">
			<?php
			if ( $image['id'] ) {
				echo wp_get_attachment_image( $image['id'], 'large', false, array(
					'class'   => 'roova-cr__hero-img',
					'alt'     => '',
					'loading' => 'eager',
				) );
			} else {
				printf( '<img class="roova-cr__hero-img" src="%s" alt="" loading="eager" decoding="async" />', esc_url( $image['url'] ) );
			}
			?>
		</div>
	</section>
	<?php
}

/**
 * "What you get when you join".
 */
function roova_careers_perks() {
	$items = roova_about_services( roova_careers_text( 'careers_perks' ) );
	if ( ! $items ) {
		return;
	}
	?>
	<section class="roova-cr__perks">
		<?php roova_careers_eyebrow( __( 'Why Roova', 'roova' ) ); ?>
		<h2 class="roova-cr__h2"><?php echo esc_html( roova_careers_text( 'careers_perks_title' ) ); ?></h2>
		<div class="roova-cr__perk-grid">
			<?php foreach ( $items as $item ) : ?>
				<div class="roova-cr__perk">
					<span class="roova-cr__perk-icon"><?php roova_the_icon( $item['icon'], 18 ); ?></span>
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
 * The share menu under a row's share button. `hidden` until the button,
 * which the script unhides, opens it.
 *
 * @param array  $job   Role.
 * @param string $brand Company.
 */
function roova_careers_share_menu( $job, $brand ) {
	$menu_id = 'roova-cr-share-' . $job['id'];
	/* translators: %s: job title */
	$label = sprintf( __( 'Share %s job', 'roova' ), $job['title'] );
	?>
	<button type="button" class="roova-cr__share-btn" data-roova-share-toggle aria-expanded="false" aria-controls="<?php echo esc_attr( $menu_id ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" title="<?php esc_attr_e( 'Share this job', 'roova' ); ?>" hidden>
		<?php roova_the_icon( 'share-2', 16 ); ?>
	</button>
	<div class="roova-cr__share-menu" id="<?php echo esc_attr( $menu_id ); ?>" role="group" aria-label="<?php echo esc_attr( $label ); ?>" data-roova-share-menu hidden>
		<div class="roova-cr__share-head"><?php esc_html_e( 'Share this job', 'roova' ); ?></div>
		<?php foreach ( roova_careers_share_links( $job['title'], $job['location'], $job['url'], $brand ) as $link ) : ?>
			<a href="<?php echo esc_url( $link['href'] ); ?>" target="_blank" rel="noopener noreferrer" data-roova-share-pick>
				<?php echo roova_careers_share_icon( $link['key'], 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<?php echo esc_html( $link['label'] ); ?>
			</a>
		<?php endforeach; ?>
		<button type="button" data-roova-copy="<?php echo esc_url( $job['url'] ); ?>">
			<span class="roova-cr__copy-idle"><?php roova_the_icon( 'link', 16 ); ?><?php esc_html_e( 'Copy link', 'roova' ); ?></span>
			<span class="roova-cr__copy-done" hidden><?php roova_the_icon( 'check', 16 ); ?><?php esc_html_e( 'Link copied', 'roova' ); ?></span>
		</button>
		<button type="button" data-roova-native-share data-title="<?php echo esc_attr( $job['title'] . ' · ' . $brand ); ?>" data-text="<?php echo esc_attr( roova_careers_share_text( $job['title'], $job['location'], $brand ) ); ?>" data-url="<?php echo esc_url( $job['url'] ); ?>" hidden>
			<?php roova_the_icon( 'share', 16 ); ?><?php esc_html_e( 'More options', 'roova' ); ?>
		</button>
	</div>
	<?php
}

/**
 * Open roles: the filters and the list.
 *
 * Both filters are links and a GET form, so the list filters with the script
 * blocked; the script does the same thing in place.
 */
function roova_careers_roles() {
	$jobs      = roova_careers_jobs();
	$filters   = roova_careers_request_filters();
	$locations = roova_careers_locations( $jobs );
	$teams     = roova_careers_teams( $jobs, $filters['loc'] );
	$shown     = roova_careers_filter( $jobs, $filters['team'], $filters['loc'] );
	$shown_ids = wp_list_pluck( $shown, 'id' );
	$brand     = roova_careers_brand();
	$base      = roova_careers_page_id() ? roova_careers_url() : get_permalink();
	?>
	<section class="roova-cr__roles" id="roles" data-roova-roles>
		<div class="roova-cr__roles-head">
			<div>
				<?php roova_careers_eyebrow( __( 'Open roles', 'roova' ) ); ?>
				<h2 class="roova-cr__h2"><?php echo esc_html( roova_careers_text( 'careers_roles_title' ) ); ?></h2>
			</div>
			<?php if ( count( $locations ) > 1 ) : ?>
				<form class="roova-cr__loc" method="get" action="<?php echo esc_url( $base ); ?>#roles" data-roova-loc-form>
					<label>
						<span><?php esc_html_e( 'Location', 'roova' ); ?></span>
						<select name="roova_loc" data-roova-loc>
							<option value="all"><?php esc_html_e( 'All locations', 'roova' ); ?></option>
							<?php foreach ( $locations as $slug => $name ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filters['loc'], $slug ); ?>><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<?php if ( 'all' !== $filters['team'] ) : ?>
						<input type="hidden" name="roova_team" value="<?php echo esc_attr( $filters['team'] ); ?>" />
					<?php endif; ?>
					<button type="submit" class="roova-cr__loc-go" data-roova-loc-go><?php esc_html_e( 'Show', 'roova' ); ?></button>
				</form>
			<?php endif; ?>
		</div>

		<?php if ( count( $teams ) > 2 ) : ?>
			<div class="roova-cr__chips" role="group" aria-label="<?php esc_attr_e( 'Filter by team', 'roova' ); ?>">
				<?php foreach ( $teams as $team ) : ?>
					<?php
					$args = array_filter( array(
						'roova_team' => 'all' !== $team['slug'] ? $team['slug'] : '',
						'roova_loc'  => 'all' !== $filters['loc'] ? $filters['loc'] : '',
					) );
					$on   = $filters['team'] === $team['slug'];
					?>
					<a class="roova-cr__chip" href="<?php echo esc_url( add_query_arg( $args, $base ) . '#roles' ); ?>" role="button" aria-pressed="<?php echo $on ? 'true' : 'false'; ?>" data-roova-team="<?php echo esc_attr( $team['slug'] ); ?>">
						<?php echo esc_html( $team['label'] ); ?>
						<span class="roova-cr__chip-count" data-roova-team-count><?php echo esc_html( number_format_i18n( $team['count'] ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="roova-cr__list">
			<?php foreach ( $jobs as $job ) : ?>
				<div class="roova-cr__role" data-roova-role="<?php echo esc_attr( $job['id'] ); ?>" data-team="<?php echo esc_attr( $job['team_slug'] ); ?>" data-loc="<?php echo esc_attr( $job['loc_slug'] ); ?>"<?php echo in_array( $job['id'], $shown_ids, true ) ? '' : ' hidden'; ?>>
					<div class="roova-cr__role-info">
						<div class="roova-cr__role-head">
							<h3><a href="<?php echo esc_url( $job['url'] ); ?>" data-roova-open="<?php echo esc_attr( $job['id'] ); ?>"><?php echo esc_html( $job['title'] ); ?></a></h3>
							<?php if ( '' !== $job['team'] ) : ?>
								<span class="roova-cr__team"><?php echo esc_html( $job['team'] ); ?></span>
							<?php endif; ?>
						</div>
						<?php if ( '' !== $job['summary'] ) : ?>
							<p class="roova-cr__summary"><?php echo esc_html( $job['summary'] ); ?></p>
						<?php endif; ?>
						<?php roova_careers_meta( $job ); ?>
					</div>
					<div class="roova-cr__role-actions" data-share>
						<?php roova_careers_share_menu( $job, $brand ); ?>
						<?php /* translators: 1: job title, 2: location */ ?>
						<a class="roova-cr__apply" href="<?php echo esc_url( $job['url'] ); ?>" data-roova-open="<?php echo esc_attr( $job['id'] ); ?>" aria-label="<?php echo esc_attr( '' !== $job['location'] ? sprintf( __( 'Apply for %1$s, %2$s', 'roova' ), $job['title'], $job['location'] ) : sprintf( __( 'Apply for %s', 'roova' ), $job['title'] ) ); ?>">
							<?php esc_html_e( 'Apply', 'roova' ); ?><?php roova_the_icon( 'arrow-right', 14 ); ?>
						</a>
					</div>
				</div>
			<?php endforeach; ?>

			<div class="roova-cr__empty" data-roova-empty<?php echo $shown ? ' hidden' : ''; ?>>
				<?php if ( $jobs ) : ?>
					<p class="roova-cr__empty-title"><?php esc_html_e( 'No open roles here right now', 'roova' ); ?></p>
					<p><?php esc_html_e( 'Try another team or location.', 'roova' ); ?></p>
					<a class="roova-cr__clear" href="<?php echo esc_url( $base ); ?>#roles" data-roova-clear><?php esc_html_e( 'Clear filters', 'roova' ); ?></a>
				<?php else : ?>
					<p class="roova-cr__empty-title"><?php esc_html_e( 'No open roles right now', 'roova' ); ?></p>
					<p><?php esc_html_e( 'Please check back soon.', 'roova' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
}

/**
 * "Four steps, no surprises".
 */
function roova_careers_steps() {
	$items = roova_about_why( roova_careers_text( 'careers_steps' ) );
	if ( ! $items ) {
		return;
	}
	?>
	<section class="roova-cr__steps">
		<?php roova_careers_eyebrow( __( 'How we hire', 'roova' ) ); ?>
		<h2 class="roova-cr__h2"><?php echo esc_html( roova_careers_text( 'careers_steps_title' ) ); ?></h2>
		<ol class="roova-cr__step-grid">
			<?php foreach ( $items as $item ) : ?>
				<li>
					<span class="roova-cr__step-num" aria-hidden="true"><?php echo esc_html( $item['num'] ); ?></span>
					<strong><?php echo esc_html( $item['title'] ); ?></strong>
					<?php if ( $item['text'] ) : ?>
						<p><?php echo esc_html( $item['text'] ); ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
	<?php
}

/**
 * One field's error line, drawn `hidden` unless the server found one.
 *
 * @param string $field  Key.
 * @param array  $errors Server errors.
 */
function roova_careers_error( $field, $errors ) {
	$has = isset( $errors[ $field ] );
	printf(
		'<span class="roova-cr__error" id="roova-cr-err-%1$s" data-roova-error="%1$s"%2$s>%3$s</span>',
		esc_attr( $field ),
		$has ? '' : ' hidden',
		esc_html( $has ? $errors[ $field ] : '' )
	);
}

/**
 * The apply popup: every role's details (one shown at a time), one form, and
 * the thank-you panel.
 *
 * Printed on every careers request. It opens straight away on a role's own
 * URL, after a script-blocked post, and after `?roova_applied=`; otherwise the
 * script opens it from a row.
 */
function roova_careers_popup() {
	$jobs = roova_careers_jobs();
	if ( ! $jobs ) {
		return;
	}

	$state   = roova_careers_state();
	$applied = roova_careers_applied();
	$current = $applied ? (int) $applied['job_id'] : roova_careers_current_job_id();
	$job     = null;
	foreach ( $jobs as $candidate ) {
		if ( $candidate['id'] === $current ) {
			$job = $candidate;
		}
	}
	$open   = (bool) $job;
	$job    = $job ? $job : $jobs[0];
	$errors = isset( $state['errors'] ) ? $state['errors'] : array();
	$values = wp_parse_args( isset( $state['values'] ) ? $state['values'] : array(), array(
		'name'  => '',
		'email' => '',
		'phone' => '',
		'note'  => '',
		'agree' => false,
	) );
	$brand  = roova_careers_brand();
	$days   = roova_careers_reply_days();
	$close  = roova_careers_page_id() ? roova_careers_url() . '#roles' : '#roles';
	/* translators: %d: working days */
	$reply  = sprintf( _n( 'We reply to every application within %d working day.', 'We reply to every application within %d working days.', $days, 'roova' ), $days );
	$err_attr = function ( $field ) use ( $errors ) {
		return isset( $errors[ $field ] ) ? ' aria-invalid="true" aria-describedby="roova-cr-err-' . esc_attr( $field ) . '"' : '';
	};
	?>
	<div class="roova-cr__overlay" data-roova-apply data-careers-url="<?php echo esc_url( roova_careers_url() ); ?>"<?php echo $open ? '' : ' hidden'; ?>>
		<div class="roova-cr__dialog" role="dialog" aria-modal="true" aria-labelledby="roova-cr-job-<?php echo esc_attr( $job['id'] ); ?>" data-roova-dialog>
			<a class="roova-cr__close" href="<?php echo esc_url( $close ); ?>" aria-label="<?php esc_attr_e( 'Close', 'roova' ); ?>" data-roova-close>
				<?php roova_the_icon( 'close', 17 ); ?>
			</a>
			<div class="roova-cr__modal">
				<div class="roova-cr__job-col">
					<?php foreach ( $jobs as $item ) : ?>
						<div class="roova-cr__job" data-roova-job="<?php echo esc_attr( $item['id'] ); ?>" data-url="<?php echo esc_url( $item['url'] ); ?>" data-role="<?php echo esc_attr( roova_careers_role_name( $item['title'], $item['location'] ) ); ?>"<?php echo $item['id'] === $job['id'] ? '' : ' hidden'; ?>>
							<?php if ( '' !== $item['team'] ) : ?>
								<span class="roova-cr__pill"><?php echo esc_html( $item['team'] ); ?></span>
							<?php endif; ?>
							<h2 id="roova-cr-job-<?php echo esc_attr( $item['id'] ); ?>"><?php echo esc_html( $item['title'] ); ?></h2>
							<?php roova_careers_meta( $item ); ?>
							<div class="roova-cr__share-row">
								<span><?php esc_html_e( 'Share', 'roova' ); ?></span>
								<?php foreach ( roova_careers_share_links( $item['title'], $item['location'], $item['url'], $brand ) as $link ) : ?>
									<?php /* translators: %s: network */ ?>
									<a href="<?php echo esc_url( $link['href'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( 'email' === $link['key'] ? __( 'Share by email', 'roova' ) : sprintf( __( 'Share on %s', 'roova' ), $link['label'] ) ); ?>" title="<?php echo esc_attr( $link['label'] ); ?>">
										<?php echo roova_careers_share_icon( $link['key'], 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
									</a>
								<?php endforeach; ?>
								<button type="button" data-roova-copy="<?php echo esc_url( $item['url'] ); ?>" aria-label="<?php esc_attr_e( 'Copy link to this job', 'roova' ); ?>" title="<?php esc_attr_e( 'Copy link', 'roova' ); ?>" hidden>
									<span class="roova-cr__copy-idle"><?php roova_the_icon( 'link', 15 ); ?></span>
									<span class="roova-cr__copy-done" hidden><?php roova_the_icon( 'check', 15 ); ?></span>
								</button>
								<span class="roova-cr__copied" role="status" data-roova-copied></span>
							</div>
							<div class="roova-cr__desc">
								<?php foreach ( roova_about_paragraphs( $item['description'] ) as $paragraph ) : ?>
									<p><?php echo esc_html( $paragraph ); ?></p>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="roova-cr__form-col">
					<div data-roova-form-wrap<?php echo $applied ? ' hidden' : ''; ?>>
						<h3 class="roova-cr__form-title"><?php esc_html_e( 'Apply for this role', 'roova' ); ?></h3>
						<p class="roova-cr__form-note"><?php echo esc_html( $reply ); ?></p>

						<form class="roova-cr__form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( $job['url'] ); ?>" novalidate data-roova-form<?php echo $errors ? ' data-tried' : ''; ?>>
							<input type="hidden" name="roova_apply" value="1" />
							<input type="hidden" name="job_id" value="<?php echo esc_attr( $job['id'] ); ?>" data-roova-job-id />

							<p class="roova-cr__form-error" role="alert" data-roova-error="form"<?php echo isset( $errors['form'] ) ? '' : ' hidden'; ?>><?php echo esc_html( isset( $errors['form'] ) ? $errors['form'] : '' ); ?></p>

							<div class="roova-cr__hp" aria-hidden="true">
								<label><?php esc_html_e( 'Website', 'roova' ); ?> <input type="text" name="website" tabindex="-1" autocomplete="off" /></label>
							</div>

							<label class="roova-cr__field">
								<span class="roova-cr__label"><?php esc_html_e( 'Full name', 'roova' ); ?></span>
								<input type="text" name="name" autocomplete="name" value="<?php echo esc_attr( $values['name'] ); ?>" data-roova-input="name"<?php echo $err_attr( 'name' ); // phpcs:ignore ?> />
								<?php roova_careers_error( 'name', $errors ); ?>
							</label>

							<div class="roova-cr__pair">
								<label class="roova-cr__field">
									<span class="roova-cr__label"><?php esc_html_e( 'Email', 'roova' ); ?></span>
									<input type="email" name="email" autocomplete="email" value="<?php echo esc_attr( $values['email'] ); ?>" data-roova-input="email"<?php echo $err_attr( 'email' ); // phpcs:ignore ?> />
									<?php roova_careers_error( 'email', $errors ); ?>
								</label>
								<label class="roova-cr__field">
									<span class="roova-cr__label"><?php esc_html_e( 'Phone', 'roova' ); ?></span>
									<input type="tel" name="phone" autocomplete="tel" placeholder="+60 12 345 6789" value="<?php echo esc_attr( $values['phone'] ); ?>" />
								</label>
							</div>

							<div class="roova-cr__field">
								<span class="roova-cr__label" id="roova-cr-cv-label"><?php esc_html_e( 'CV or résumé', 'roova' ); ?></span>
								<label class="roova-cr__drop<?php echo isset( $errors['cv'] ) ? ' is-invalid' : ''; ?>" data-roova-drop>
									<?php roova_the_icon( 'upload', 18 ); ?>
									<span class="roova-cr__drop-text">
										<span class="roova-cr__drop-name" data-roova-cv-name data-empty="<?php esc_attr_e( 'Choose a file', 'roova' ); ?>"><?php esc_html_e( 'Choose a file', 'roova' ); ?></span>
										<span class="roova-cr__drop-hint"><?php esc_html_e( 'PDF or Word, up to 5 MB', 'roova' ); ?></span>
									</span>
									<input type="file" name="cv" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" aria-labelledby="roova-cr-cv-label" data-roova-input="cv"<?php echo $err_attr( 'cv' ); // phpcs:ignore ?> />
								</label>
								<?php roova_careers_error( 'cv', $errors ); ?>
							</div>

							<label class="roova-cr__field">
								<span class="roova-cr__label"><?php esc_html_e( 'Why Roova?', 'roova' ); ?> <span class="roova-cr__optional"><?php esc_html_e( '(optional)', 'roova' ); ?></span></span>
								<textarea name="note" rows="3"><?php echo esc_textarea( $values['note'] ); ?></textarea>
							</label>

							<div class="roova-cr__field">
								<label class="roova-cr__consent">
									<input type="checkbox" name="agree" value="1" data-roova-input="agree"<?php checked( $values['agree'] ); ?><?php echo $err_attr( 'agree' ); // phpcs:ignore ?> />
									<span><?php echo esc_html( roova_careers_text( 'careers_consent' ) ); ?></span>
								</label>
								<?php roova_careers_error( 'agree', $errors ); ?>
							</div>

							<button type="submit" class="roova-cr__submit" data-roova-submit>
								<?php esc_html_e( 'Send application', 'roova' ); ?><?php roova_the_icon( 'send', 15 ); ?>
							</button>
						</form>
					</div>

					<div class="roova-cr__done" role="status" data-roova-done<?php echo $applied ? '' : ' hidden'; ?>>
						<span class="roova-cr__done-icon"><?php roova_the_icon( 'check', 22 ); ?></span>
						<h3>
							<?php
							/* translators: %s: first name */
							printf( esc_html__( 'Thanks, %s — we\'ve got it', 'roova' ), '<span data-roova-done-name>' . esc_html( $applied ? $applied['first_name'] : '' ) . '</span>' );
							?>
						</h3>
						<p>
							<?php
							printf(
								/* translators: 1: role, 2: email, 3: working days */
								esc_html( _n( 'Your application for %1$s is with our people team. We\'ll reply to %2$s within %3$d working day.', 'Your application for %1$s is with our people team. We\'ll reply to %2$s within %3$d working days.', $days, 'roova' ) ),
								'<strong data-roova-done-role>' . esc_html( $applied ? $applied['role'] : '' ) . '</strong>',
								'<span data-roova-done-email>' . esc_html( $applied ? $applied['email'] : '' ) . '</span>',
								(int) $days
							);
							?>
						</p>
						<a class="roova-cr__back" href="<?php echo esc_url( $close ); ?>" data-roova-close><?php esc_html_e( 'Back to open roles', 'roova' ); ?></a>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/**
 * What the script needs: the endpoint and the form's messages.
 *
 * @return array
 */
function roova_careers_script_data() {
	return array(
		'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
		'maxBytes' => roova_careers_max_cv_bytes(),
		'exts'     => roova_careers_cv_extensions(),
		'messages' => roova_careers_messages(),
		'copied'   => __( 'Link copied', 'roova' ),
		'sending'  => __( 'Sending…', 'roova' ),
	);
}

/**
 * The page's own stylesheet and script.
 */
function roova_enqueue_careers_assets() {
	if ( ! roova_is_careers_page() ) {
		return;
	}
	wp_enqueue_style( 'roova-careers', ROOVA_URI . 'assets/css/careers.css', array( 'roova-style' ), ROOVA_VERSION );
	wp_enqueue_script( 'roova-careers', ROOVA_URI . 'assets/js/careers.js', array(), ROOVA_VERSION, true );
	wp_localize_script( 'roova-careers', 'roovaCareers', roova_careers_script_data() );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_careers_assets', 20 );

/**
 * Lock the page behind the popup when it is drawn open.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function roova_careers_body_class( $classes ) {
	if ( roova_is_careers_page() ) {
		$classes[] = 'roova-page-white';
		$classes[] = 'roova-careers-page';
		if ( roova_careers_current_job_id() || roova_careers_applied() ) {
			$classes[] = 'roova-cr-locked';
		}
	}
	return $classes;
}
add_filter( 'body_class', 'roova_careers_body_class' );
