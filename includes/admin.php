<?php
/**
 * Admin: Cykla&Vandra → Förstasida, en flik per aktivt WPML-språk.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		$hook = add_submenu_page( Cyklavandra_Meny::SLUG, 'Förstasida', 'Förstasida', 'manage_options', 'cvfs', 'cvfs_admin_page' );
		add_action( 'admin_print_scripts-' . $hook, 'cvfs_admin_assets' );
		add_action( 'admin_print_styles-' . $hook, 'cvfs_admin_assets' );
	}
);

// Kort på översiktssidan Cykla&Vandra.
add_filter(
	'cyklavandra_verktyg',
	function ( $verktyg ) {
		$verktyg[] = array(
			'titel'       => 'Förstasida',
			'beskrivning' => 'Förstasidan per språk: hero med AI-sök, rutor, utvalda resor, nyheter, blogginlägg och band.',
			'url'         => admin_url( 'admin.php?page=cvfs' ),
			'version'     => CVFS_VERSION,
			'ikon'        => CVFS_URL . 'assets/icon.svg',
		);
		return $verktyg;
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( CVFS_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cvfs' ) ) . '">Inställningar</a>' );
		return $links;
	}
);

function cvfs_admin_assets() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	wp_enqueue_media();
	wp_enqueue_style( 'cvfs-admin', CVFS_URL . 'assets/admin.css', array(), CVFS_VERSION );
	wp_enqueue_script( 'cvfs-admin', CVFS_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), CVFS_VERSION, true );
	wp_localize_script(
		'cvfs-admin',
		'cvfsAdmin',
		array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'cvfs_search' ),
			'trNonce' => wp_create_nonce( 'cvfs_translate' ),
		)
	);
}

/** Aktuell flik (språkkod). */
function cvfs_admin_lang() {
	$langs = cvfs_active_langs();
	$lang  = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return isset( $langs[ $lang ] ) ? $lang : (string) array_key_first( $langs );
}

/* -------------------------------------------------------------------------
 * Spara / återställ
 * ---------------------------------------------------------------------- */

add_action(
	'admin_post_cvfs_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Behörighet saknas.' );
		}
		check_admin_referer( 'cvfs_save' );
		$lang = isset( $_POST['lang'] ) ? sanitize_key( wp_unslash( $_POST['lang'] ) ) : '';
		if ( ! $lang || ! isset( cvfs_active_langs()[ $lang ] ) ) {
			wp_die( 'Okänt språk.' );
		}
		if ( isset( $_POST['cvfs_reset'] ) ) {
			cvfs_reset( $lang );
			$msg = 'reset';
		} else {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- tvättas fält för fält i cvfs_sanitize().
			cvfs_save( $lang, cvfs_sanitize( $_POST['cvfs'] ?? array(), $lang ) );
			$msg = 'saved';
		}
		do_action( 'cvfs_saved', $lang );
		if ( isset( $_POST['cvfs_then_translate'] ) && cvfs_is_master( $lang ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cvfs&view=oversatt' ) );
			exit;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=cvfs&lang=' . $lang . '&cvfs_msg=' . $msg ) );
		exit;
	}
);

/* -------------------------------------------------------------------------
 * Resväljarens sökning (AJAX)
 * ---------------------------------------------------------------------- */

add_action(
	'wp_ajax_cvfs_search_trips',
	function () {
		check_ajax_referer( 'cvfs_search', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$term = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : cvfs_default_lang();
		wp_send_json_success( cvfs_search_trips( $term, $lang, 30 ) );
	}
);

/* -------------------------------------------------------------------------
 * Fälthjälpare
 * ---------------------------------------------------------------------- */

function cvfs_f_text( $name, $value, $label, $args = array() ) {
	$wide = ! empty( $args['wide'] ) ? ' large-text' : ' regular-text';
	$type = $args['type'] ?? 'text';
	?>
	<tr<?php echo ! empty( $args['struct'] ) ? ' class="cvfs-struct"' : ''; ?>>
		<th scope="row"><label><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input type="<?php echo esc_attr( $type ); ?>" class="<?php echo esc_attr( trim( $wide ) ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"<?php echo isset( $args['placeholder'] ) ? ' placeholder="' . esc_attr( $args['placeholder'] ) . '"' : ''; ?> />
			<?php if ( ! empty( $args['desc'] ) ) : ?>
				<p class="description"><?php echo esc_html( $args['desc'] ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

function cvfs_f_check( $name, $value, $label, $desc = '', $struct = false ) {
	?>
	<tr<?php echo $struct ? ' class="cvfs-struct"' : ''; ?>>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td>
			<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( (int) $value, 1 ); ?> /> <?php echo esc_html( $desc ); ?></label>
		</td>
	</tr>
	<?php
}

/** Lista med bilder (mediaväljare, flera, sorterbar). $name slutar på []. */
function cvfs_f_images( $name, $urls, $label, $desc = '', $struct = false ) {
	?>
	<tr<?php echo $struct ? ' class="cvfs-struct"' : ''; ?>>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td>
			<ul class="cvfs-imgs" data-name="<?php echo esc_attr( $name ); ?>">
				<?php foreach ( (array) $urls as $url ) : ?>
					<li class="cvfs-img-item">
						<img src="<?php echo esc_url( $url ); ?>" alt="" />
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $url ); ?>" />
						<button type="button" class="button-link cvfs-remove" title="Ta bort">✕</button>
					</li>
				<?php endforeach; ?>
			</ul>
			<button type="button" class="button cvfs-pick-many">Lägg till bilder</button>
			<?php if ( $desc ) : ?>
				<p class="description"><?php echo esc_html( $desc ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/** Populära resor: urval (manuellt / från bokningar), nyckel och senaste listan. */
function cvfs_f_popular_auto( $s, $lang ) {
	$mode = $s['popular']['mode'] ?? 'manual';
	$data = cvfs_popular_data();
	$excl = array_map( 'intval', (array) ( $s['popular']['exclude'] ?? array() ) );
	?>
	<tr class="cvfs-struct">
		<th scope="row">Urval</th>
		<td>
			<label><input type="radio" name="cvfs[popular][mode]" value="manual" <?php checked( $mode, 'manual' ); ?> /> Manuellt: resorna i listan nedan</label><br />
			<label><input type="radio" name="cvfs[popular][mode]" value="bookings" <?php checked( $mode, 'bookings' ); ?> /> Automatiskt från bokningar: de mest bokade resorna på egen hand de senaste veckorna (uppdateras varje måndag)</label>
			<p>
				<label>Antal resor <input type="number" class="small-text" min="1" max="30" name="cvfs[popular][count]" value="<?php echo (int) ( $s['popular']['count'] ?? 10 ); ?>" /></label>
				<span class="description">Blir det färre fylls listan på med dina egna resor nedan.</span>
			</p>
			<?php if ( cvfs_is_master( $lang ) ) : ?>
				<details class="cvfs-popkey">
					<summary>Koppling till Bokningsregistret</summary>
					<p>Lägg nyckeln som skriptegenskapen <code>CVFS_POPULAR_KEY</code> i Bokningsregistrets Apps Script (Projektinställningar → Skriptegenskaper) och kör <code>installeraPopulara</code> en gång.</p>
					<p><code class="cvfs-key"><?php echo esc_html( cvfs_popular_key() ); ?></code></p>
					<p class="description">Adress: <code><?php echo esc_html( rest_url( 'cvfs/v1/populara' ) ); ?></code>. Skickas bara resornas adresser och antal bokningar – inga personuppgifter.</p>
				</details>
			<?php endif; ?>
			<?php if ( $data['items'] ) : ?>
				<p><strong>Senaste listan:</strong> <?php echo esc_html( wp_date( 'j F Y H:i', (int) $data['time'] ) ); ?>, bokningar de senaste <?php echo (int) $data['weeks']; ?> veckorna. Kryssa i "Visa aldrig" för resor som inte ska visas.</p>
				<table class="widefat striped cvfs-poplist">
					<thead><tr><th>#</th><th>Resa</th><th>Bokningar</th><th>Visa aldrig</th></tr></thead>
					<tbody>
					<?php
					foreach ( $data['items'] as $i => $it ) :
						$id    = (int) $it['page'];
						$p     = $id ? get_post( $id ) : null;
						$note  = ! $id ? 'sidan hittades inte' : ( ! $p || 'publish' !== $p->post_status ? 'ej publicerad' : ( ! cvfs_is_selfguided( $id ) ? 'inte självguidad – visas inte' : '' ) );
						$title = $p ? html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) : ( $it['name'] ? $it['name'] : $it['url'] );
						?>
						<tr>
							<td><?php echo (int) $i + 1; ?></td>
							<td>
								<a href="<?php echo esc_url( $it['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $title ); ?></a>
								<?php if ( $note ) : ?>
									<span class="cvfs-muted">(<?php echo esc_html( $note ); ?>)</span>
								<?php endif; ?>
							</td>
							<td><?php echo (int) $it['count']; ?> <span class="cvfs-muted">(<?php echo (int) $it['year']; ?> på ett år)</span></td>
							<td><?php if ( $id ) : ?><input type="checkbox" name="cvfs[popular][exclude][]" value="<?php echo (int) $id; ?>" <?php checked( in_array( $id, $excl, true ) ); ?> /><?php endif; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="description">Ingen lista från bokningarna har kommit än.</p>
			<?php endif; ?>
			<?php foreach ( $excl as $x ) : ?>
				<?php
				// Behåll "Visa aldrig" för resor som inte finns i den senaste listan.
				if ( in_array( $x, array_map( 'intval', wp_list_pluck( $data['items'], 'page' ) ), true ) ) {
					continue;
				}
				?>
				<input type="hidden" name="cvfs[popular][exclude][]" value="<?php echo (int) $x; ?>" />
			<?php endforeach; ?>
		</td>
	</tr>
	<?php
}

/** Rubrik + länktext + URL för en sektion. */
function cvfs_f_head( $key, $sec ) {
	cvfs_f_text( "cvfs[$key][title]", $sec['title'], 'Rubrik', array( 'wide' => true ) );
	cvfs_f_text( "cvfs[$key][link_text]", $sec['link_text'], 'Länktext' );
	cvfs_f_text(
		"cvfs[$key][url]",
		$sec['url'],
		'Länk (URL)',
		array(
			'wide'   => true,
			'struct' => true,
		)
	);
	if ( isset( $sec['auto_price'] ) ) {
		cvfs_f_check( "cvfs[$key][auto_price]", $sec['auto_price'], 'Pris från resesidan', 'Visa priset ur resesidans faktaruta när kortets prisfält är tomt', true );
	}
	if ( isset( $sec['scroll_desktop'] ) ) {
		?>
		<tr class="cvfs-struct">
			<th scope="row">Rad i sidled</th>
			<td>
				<label><input type="checkbox" name="cvfs[<?php echo esc_attr( $key ); ?>][scroll_desktop]" value="1" <?php checked( (int) $sec['scroll_desktop'], 1 ); ?> /> På dator (pilar ‹ ›)</label>
				&nbsp;&nbsp;
				<label><input type="checkbox" name="cvfs[<?php echo esc_attr( $key ); ?>][scroll_mobile]" value="1" <?php checked( (int) $sec['scroll_mobile'], 1 ); ?> /> På mobil (svep)</label>
				<p class="description">På: alla resor i en rad som går att scrolla åt höger, med ett "Se alla"-kort sist. Av: högst <?php echo in_array( $key, array( 'news', 'blog' ), true ) ? 'det antal som anges nedan' : '5'; ?> <?php echo 'blog' === $key ? 'inlägg' : 'resor'; ?> (rutnät på dator, lista på mobil).</p>
			</td>
		</tr>
		<?php
	}
}

/**
 * Början på en sektion. På andra språk än standardspråket: kryssrutan "Följ svenska".
 * Rader med klassen cvfs-struct (resor, bilder, länkar) döljs när sektionen följer.
 */
function cvfs_sec_open( $key, $title, $s, $lang, $desc = '' ) {
	$master  = cvfs_is_master( $lang );
	$follows = ! $master && ! empty( $s['follow'][ $key ] );
	$mname   = cvfs_active_langs()[ cvfs_default_lang() ] ?? 'standardspråket';
	?>
	<div class="cvfs-sec<?php echo $follows ? ' is-following' : ''; ?>" data-sec="<?php echo esc_attr( $key ); ?>">
		<h2><?php echo esc_html( $title ); ?></h2>
		<?php if ( $desc ) : ?>
			<p class="description"><?php echo esc_html( $desc ); ?></p>
		<?php endif; ?>
		<?php if ( ! $master ) : ?>
			<p class="cvfs-follow">
				<label><input type="checkbox" class="cvfs-follow-cb" name="cvfs[follow][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $follows ); ?> /> <strong>Följ <?php echo esc_html( mb_strtolower( $mname ) ); ?></strong> – resor, bilder och länkar</label>
				<span class="cvfs-follow-note">Hämtas från den <?php echo esc_html( mb_strtolower( $mname ) ); ?> fliken (länkar till sidor och kategorier i det här språket). Texterna här nedan är språkets egna.</span>
			</p>
		<?php endif; ?>
	<?php
}

function cvfs_sec_close() {
	echo '</div>';
}

/** En rad i resväljaren. $t = sparad rad, $info = sidans titel/bild/länk. */
function cvfs_trip_row( $base, $i, $t, $info ) {
	?>
	<li class="cvfs-trip" data-base="<?php echo esc_attr( $base ); ?>">
		<span class="cvfs-handle dashicons dashicons-menu" title="Dra för att sortera"></span>
		<span class="cvfs-thumb"><?php if ( $info['image'] ) : ?><img src="<?php echo esc_url( $info['image'] ); ?>" alt="" /><?php endif; ?></span>
		<div class="cvfs-trip-main">
			<div class="cvfs-trip-page">
				<input type="hidden" data-f="id" name="<?php echo esc_attr( $base . '[' . (int) $i . '][id]' ); ?>" value="<?php echo esc_attr( $t['id'] ); ?>" />
				<?php if ( $info['url'] ) : ?>
					<a href="<?php echo esc_url( $info['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $info['title'] ); ?></a>
				<?php else : ?>
					<em><?php echo esc_html( $info['title'] ); ?></em>
				<?php endif; ?>
				<span class="cvfs-trip-auto"><?php echo esc_html( $info['meta'] ); ?></span>
			</div>
			<div class="cvfs-trip-fields">
				<label>Kortrubrik <input type="text" data-f="title" name="<?php echo esc_attr( $base . '[' . (int) $i . '][title]' ); ?>" value="<?php echo esc_attr( $t['title'] ); ?>" placeholder="<?php echo esc_attr( $info['title'] ); ?>" /></label>
				<label>Metarad <input type="text" data-f="meta" name="<?php echo esc_attr( $base . '[' . (int) $i . '][meta]' ); ?>" value="<?php echo esc_attr( $t['meta'] ); ?>" placeholder="<?php echo esc_attr( $info['meta'] ); ?>" /></label>
				<label>Pris <input type="text" data-f="price" name="<?php echo esc_attr( $base . '[' . (int) $i . '][price]' ); ?>" class="cvfs-short" value="<?php echo esc_attr( $t['price'] ); ?>" placeholder="<?php echo esc_attr( '' !== ( $info['price'] ?? '' ) ? $info['price'] : 'Inget i faktarutan' ); ?>" /></label>
				<label>Egen bild <input type="text" data-f="image" name="<?php echo esc_attr( $base . '[' . (int) $i . '][image]' ); ?>" class="cvfs-img-url" value="<?php echo esc_attr( $t['image'] ); ?>" placeholder="Utvald bild" /></label>
				<button type="button" class="button cvfs-pick-one">Välj bild</button>
			</div>
		</div>
		<button type="button" class="button-link cvfs-remove" title="Ta bort">✕</button>
	</li>
	<?php
}

/** Sidinfo för admin (titel, länk, bild, automatisk metarad) i språket $lang. */
function cvfs_trip_info( $id, $lang, $labels ) {
	$tid     = cvfs_object_id( $id, $lang, true );
	$missing = ! cvfs_object_id( $id, $lang );
	$p       = $tid ? get_post( $tid ) : null;
	if ( ! $p ) {
		return array(
			'title' => 'Sidan ' . (int) $id . ' finns inte',
			'url'   => '',
			'image' => '',
			'meta'  => '',
		);
	}
	$title = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
	if ( 'publish' !== $p->post_status ) {
		$title .= ' (ej publicerad – visas inte)';
	} elseif ( $missing ) {
		$title .= ' (översättning saknas – visas inte)';
	}
	return array(
		'title' => $title,
		'url'   => get_permalink( $p ),
		'image' => cvfs_trip_image( $tid )[0],
		'meta'  => cvfs_auto_meta( $tid, $labels ),
		'price' => cvfs_trip_details( $tid )['price'],
	);
}

/** Resväljare för en sektion. */
function cvfs_f_trips( $key, $trips, $lang, $labels, $label = 'Resor' ) {
	$base = "cvfs[$key][trips]";
	?>
	<tr>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td>
			<div class="cvfs-trips" data-base="<?php echo esc_attr( $base ); ?>" data-lang="<?php echo esc_attr( $lang ); ?>">
				<ul class="cvfs-trip-list">
					<?php
					foreach ( array_values( $trips ) as $i => $t ) {
						cvfs_trip_row( $base, $i, $t, cvfs_trip_info( $t['id'], $lang, $labels ) );
					}
					?>
				</ul>
				<div class="cvfs-trip-add">
					<input type="search" class="regular-text cvfs-trip-search" placeholder="Sök resa att lägga till (guidad/självguidad) …" />
					<ul class="cvfs-trip-results"></ul>
				</div>
				<p class="description">Dra för att sortera. Tomma fält hämtas från resesidan (förslaget syns i grått): rubrik och bild från sidan, metaraden från taggarna (typ, nivå) och faktarutans "Längd", priset från faktarutans "Pris". Priset skrivs ut som "<?php echo esc_html( $labels['from'] ); ?> …".</p>
			</div>
		</td>
	</tr>
	<?php
}

/* -------------------------------------------------------------------------
 * Sidan
 * ---------------------------------------------------------------------- */

function cvfs_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_GET['view'] ) && 'oversatt' === $_GET['view'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		cvfs_translate_page();
		return;
	}
	$langs = cvfs_active_langs();
	$lang  = cvfs_admin_lang();
	$s     = cvfs_effective( $lang );
	if ( ! cvfs_is_master( $lang ) ) {
		// Resor som följer: standardspråkets urval och ordning, men bara språkets egna fält i formuläret
		// (så att svenska priser och bilder inte sparas som språkets egna).
		$own = cvfs_get( $lang );
		$mst = cvfs_get( cvfs_default_lang() );
		foreach ( array( 'guided', 'popular', 'news' ) as $sec ) {
			if ( ! empty( $s['follow'][ $sec ] ) ) {
				$s[ $sec ]['trips'] = cvfs_follow_trips( cvfs_master_trips( $sec, $mst ), $own[ $sec ]['trips'], false );
			}
		}
	}
	if ( 'events' === ( $s['guided']['mode'] ?? '' ) && ( cvfs_is_master( $lang ) || empty( $s['follow']['guided'] ) ) ) {
		// Automatiskt från kalendern: resorna med avgång i datumordning, med egna texter/priser;
		// sparade rader för andra resor ligger kvar sist (så att inget försvinner om du byter läge).
		$own_g  = cvfs_get( $lang )['guided']['trips'];
		$ev     = cvfs_follow_trips( cvfs_event_trip_rows(), $own_g, false );
		$ev_ids = wp_list_pluck( $ev, 'id' );
		foreach ( $own_g as $t ) {
			if ( ! in_array( (int) $t['id'], array_map( 'intval', $ev_ids ), true ) ) {
				$ev[] = $t;
			}
		}
		$s['guided']['trips'] = $ev;
	}
	$saved = get_option( CVFS_OPTION, array() );
	$msg   = isset( $_GET['cvfs_msg'] ) ? sanitize_key( wp_unslash( $_GET['cvfs_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$l     = $s['labels'];
	?>
	<div class="wrap cvfs-admin">
		<h1>Förstasida</h1>
		<p>Lägg shortcoden <code>[cv_forstasida]</code> på startsidan i varje språk (mall "100% Width"). Den visar inställningarna för sidans språk.</p>

		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p>Sparat. Töm sidcachen (WP Fastest Cache) om ändringen inte syns.</p></div>
		<?php elseif ( 'reset' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p>Fliken är återställd till standardvärdena.</p></div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper">
			<?php foreach ( $langs as $code => $name ) : ?>
				<a class="nav-tab <?php echo $code === $lang ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=cvfs&lang=' . $code ) ); ?>">
					<?php echo esc_html( $name ); ?>
					<?php if ( empty( $saved[ $code ] ) ) : ?><span class="cvfs-badge" title="Inte sparad – standardvärden visas">standard</span><?php endif; ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cvfs-form">
			<input type="hidden" name="action" value="cvfs_save" />
			<input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>" />
			<?php wp_nonce_field( 'cvfs_save' ); ?>

			<h2>Allmänt</h2>
			<table class="form-table" role="presentation">
				<?php $gm = cvfs_guided_mode( $s ); ?>
				<tr>
					<th scope="row">Guidade resor</th>
					<td>
						<label><input type="radio" name="cvfs[guided_mode]" value="full" <?php checked( $gm, 'full' ); ?> /> Fullt – rutan och sektionen "Aktuella guidade resor", som på svenska</label><br />
						<label><input type="radio" name="cvfs[guided_mode]" value="reference" <?php checked( $gm, 'reference' ); ?> /> Som referens – bara rutan, sist i raden, med svensk flagga och "<?php echo esc_html( $s['labels']['swedish'] ?? '' ); ?>"; länken går till översikten på språket (den svenska om sidan inte är översatt)</label><br />
						<label><input type="radio" name="cvfs[guided_mode]" value="hidden" <?php checked( $gm, 'hidden' ); ?> /> Dold – inget om guidade resor</label>
						<p class="description">Guidningen sker på svenska. Standard: fullt för svenska och norska, som referens för övriga språk. Etiketten ändras under "Ord i automatiska metarader".</p>
					</td>
				</tr>
			</table>

			<?php cvfs_sec_open( 'hero', '1. Hero', $s, $lang ); ?>
			<table class="form-table" role="presentation">
				<?php
				cvfs_f_text( 'cvfs[hero][title]', $s['hero']['title'], 'Rubrik', array( 'wide' => true ) );
				cvfs_f_text( 'cvfs[hero][lead]', $s['hero']['lead'], 'Underrubrik', array( 'wide' => true ) );
				?>
				<?php
				cvfs_f_images( 'cvfs[hero][images][]', $s['hero']['images'], 'Bakgrundsbilder (dator och surfplatta)', 'En av bilderna slumpas vid varje besök. Dra för att sortera. Välj gärna bilder med bara landskap eller med motivet vid sidan.', true );
				cvfs_f_images( 'cvfs[hero][images_mobile][]', $s['hero']['images_mobile'], 'Bakgrundsbilder (mobil)', 'Visas på skärmar upp till 700 px breda (mobiler). Här passar stående bilder. Tom lista = samma bilder som för dator.', true );
				?>
				<?php
				cvfs_f_text( 'cvfs[hero][placeholder]', $s['hero']['placeholder'], 'AI-sök: platshållare', array( 'wide' => true ) );
				cvfs_f_text( 'cvfs[hero][button]', $s['hero']['button'], 'AI-sök: knapptext', array( 'desc' => 'Exempelfrågorna ställs in i pluginen AI-sök. Lämnas platshållaren eller knapptexten tom (eller samma som på svenska) används AI-söks egen text på språket.' ) );
				$cvfs_sl = cvfs_slogan_builtin( $lang );
				cvfs_f_check( 'cvfs[slogan][show]', $s['slogan']['show'], 'Slogan under bilden', '' !== $cvfs_sl ? 'Visa raden som förklarar namnet Cykla & Vandra under bilden (syns även när kunden söker)' : 'Visa raden som förklarar namnet Cykla & Vandra under bilden – det finns ingen inbyggd text på det här språket, så raden visas bara om du skriver en egen text nedan' );
				cvfs_f_text(
					'cvfs[slogan][text]',
					$s['slogan']['text'],
					'Slogan: egen text',
					array(
						'wide'        => true,
						'placeholder' => '' !== $cvfs_sl ? $cvfs_sl : 'Ingen rad på det här språket',
						'desc'        => 'Tomt = den inbyggda texten (visas i rutan). "Cykla & Vandra" blir fetstil. Översätts aldrig automatiskt.',
					)
				);
				$cvfs_bb = cvfs_bubble_builtin( $lang );
				cvfs_f_check( 'cvfs[bubble][show]', $s['bubble']['show'], 'Namnbubbla vid logotypen', ( '' !== $cvfs_bb ? 'Visa en liten pratbubbla vid logotypen som förklarar namnet – på alla sidor på språket, en gång per besökare' : 'Visa en liten pratbubbla vid logotypen som förklarar namnet – det finns ingen inbyggd text på det här språket, så bubblan visas bara om du skriver en egen text nedan' ) . '. Inloggade ser den inte; testa med ?visa_namnbubbla=1 i adressen.' );
				cvfs_f_text(
					'cvfs[bubble][text]',
					$s['bubble']['text'],
					'Namnbubbla: egen text',
					array(
						'wide'        => true,
						'placeholder' => '' !== $cvfs_bb ? $cvfs_bb : 'Ingen bubbla på det här språket',
						'desc'        => 'Tomt = den inbyggda texten (visas i rutan). "Cykla & Vandra" blir fetstil. Översätts aldrig automatiskt.',
					)
				);
				?>
			</table>
			<?php cvfs_sec_close(); ?>

			<?php
			cvfs_sec_open( 'paths', '2. Tre rutor', $s, $lang );
			?>
			<table class="form-table" role="presentation">
				<tr class="cvfs-struct">
					<th scope="row">Rad i sidled</th>
					<td>
						<label><input type="checkbox" name="cvfs[paths_scroll][desktop]" value="1" <?php checked( (int) $s['paths_scroll']['desktop'], 1 ); ?> /> På dator</label>
						&nbsp;&nbsp;
						<label><input type="checkbox" name="cvfs[paths_scroll][mobile]" value="1" <?php checked( (int) $s['paths_scroll']['mobile'], 1 ); ?> /> På mobil (svep)</label>
						<p class="description">På: rutorna ligger i en rad som går att svepa/scrolla i sidled. Av: rutnät på dator och rutorna under varandra på mobil. På dator får alla tre rutor plats, så där märks raden bara på smala skärmar.</p>
					</td>
				</tr>
			</table>
			<?php
			$paths = array(
				'guided' => 'Guidade resor (visas bara när guidade resor är på)',
				'bike'   => 'Cykla på egen hand',
				'hike'   => 'Vandra på egen hand',
			);
			foreach ( $paths as $k => $name ) :
				$p = $s['paths'][ $k ];
				?>
				<h3><?php echo esc_html( $name ); ?></h3>
				<table class="form-table" role="presentation">
					<?php
					cvfs_f_text( "cvfs[paths][$k][title]", $p['title'], 'Rubrik' );
					cvfs_f_text( "cvfs[paths][$k][text]", $p['text'], 'Text', array( 'wide' => true ) );
					cvfs_f_text( "cvfs[paths][$k][link_text]", $p['link_text'], 'Länktext' );
					cvfs_f_text(
						"cvfs[paths][$k][url]",
						$p['url'],
						'Länk (URL)',
						array(
							'wide'   => true,
							'struct' => true,
						)
					);
					?>
				</table>
			<?php endforeach; ?>
			<?php cvfs_sec_close(); ?>

			<h2>3. Faktarad</h2>
			<p class="description">Fyra kolumner under rutorna. Döljs på mobil.</p>
			<table class="form-table" role="presentation">
				<?php foreach ( $s['facts'] as $i => $f ) : ?>
					<tr>
						<th scope="row">Kolumn <?php echo (int) $i + 1; ?></th>
						<td>
							<input type="text" class="regular-text" name="cvfs[facts][<?php echo (int) $i; ?>][title]" value="<?php echo esc_attr( $f['title'] ); ?>" placeholder="Rubrik" />
							<input type="text" class="regular-text" name="cvfs[facts][<?php echo (int) $i; ?>][sub]" value="<?php echo esc_attr( $f['sub'] ); ?>" placeholder="Underrad" />
						</td>
					</tr>
				<?php endforeach; ?>
			</table>

			<?php cvfs_sec_open( 'guided', '4. Aktuella guidade resor', $s, $lang, 'Visas bara när "Visa guidade resor" är på.' ); ?>
			<table class="form-table" role="presentation">
				<?php
				cvfs_f_head( 'guided', $s['guided'] );
				?>
				<tr class="cvfs-struct">
					<th scope="row">Urval</th>
					<td>
						<label><input type="radio" class="cvfs-guided-mode" name="cvfs[guided][mode]" value="events" <?php checked( $s['guided']['mode'], 'events' ); ?> /> Automatiskt: alla resor med kommande avgång i kalendern, sorterade efter nästa avresa</label><br />
						<label><input type="radio" class="cvfs-guided-mode" name="cvfs[guided][mode]" value="manual" <?php checked( $s['guided']['mode'], 'manual' ); ?> /> Manuellt: resorna i listan nedan</label>
						<p class="description">Automatiskt: avgångarna i The Events Calendar som länkar till en resesida (fältet "Webbplats"); avgångar utan resesida länkar till kalendern. Metaraden får "<?php echo esc_html( $l['next'] ?? '' ); ?> …" och priset tas från avgångens "Kostnad" om kortet saknar eget pris. I listan nedan kan du ge resorna egen kortrubrik, metarad, pris eller bild.</p>
					</td>
				</tr>
				<?php
				cvfs_f_trips( 'guided', $s['guided']['trips'], $lang, $l );
				?>
			</table>
			<?php cvfs_sec_close(); ?>

			<?php cvfs_sec_open( 'popular', '5. Populära resor på egen hand', $s, $lang ); ?>
			<table class="form-table" role="presentation">
				<?php
				cvfs_f_head( 'popular', $s['popular'] );
				cvfs_f_popular_auto( $s, $lang );
				cvfs_f_trips( 'popular', $s['popular']['trips'], $lang, $l, 'bookings' === ( $s['popular']['mode'] ?? '' ) ? 'Egna resor (fyller på, egna texter)' : 'Resor' );
				?>
			</table>
			<?php cvfs_sec_close(); ?>

			<?php cvfs_sec_open( 'news', '6. Nyheter', $s, $lang ); ?>
			<table class="form-table" role="presentation">
				<?php cvfs_f_head( 'news', $s['news'] ); ?>
				<tr class="cvfs-struct">
					<th scope="row">Urval</th>
					<td>
						<label><input type="radio" name="cvfs[news][mode]" value="auto" <?php checked( $s['news']['mode'], 'auto' ); ?> /> Automatiskt: sidor med taggen nedan och taggen självguidad, nyast först</label><br />
						<label><input type="radio" name="cvfs[news][mode]" value="random" <?php checked( $s['news']['mode'], 'random' ); ?> /> Automatiskt: sidor med taggen nedan och taggen självguidad, slumpmässig ordning</label><br />
						<label><input type="radio" name="cvfs[news][mode]" value="manual" <?php checked( $s['news']['mode'], 'manual' ); ?> /> Manuellt: resorna i listan nedan</label>
					</td>
				</tr>
				<?php
				?>
				<tr class="cvfs-struct">
					<th scope="row">Tagg (automatiskt)</th>
					<td>
						<label><input type="checkbox" name="cvfs[news][tag_auto]" value="1" <?php checked( (int) $s['news']['tag_auto'], 1 ); ?> /> Nästa säsong automatiskt – nu <strong><?php echo (int) cvfs_season_year(); ?></strong> (byts till nästa år den 1 september)</label><br />
						<input type="text" class="regular-text" name="cvfs[news][tag]" value="<?php echo esc_attr( $s['news']['tag'] ); ?>" placeholder="T.ex. 2027" />
						<p class="description">Fast tagg, används när rutan ovan inte är ikryssad. Skriv <code>{år}</code> i rubriken och etiketten (t.ex. "Nyheter för säsongen {år}", "Nyhet {år}"), så byts årtalet samtidigt.</p>
					</td>
				</tr>
				<?php
				cvfs_f_text(
					'cvfs[news][count]',
					$s['news']['count'],
					'Antal (utan rad i sidled)',
					array(
						'type'   => 'number',
						'struct' => true,
					)
				);
				cvfs_f_text( 'cvfs[news][label]', $s['news']['label'], 'Etikett i metaraden', array( 'desc' => 'Används när metaraden byggs automatiskt, t.ex. "Nyhet {år}" → "Cykling · Nyhet 2027".' ) );
				cvfs_f_trips( 'news', $s['news']['trips'], $lang, $l, 'Resor (manuellt)' );
				?>
			</table>
			<?php cvfs_sec_close(); ?>

			<?php cvfs_sec_open( 'map', '7. Karta', $s, $lang ); ?>
			<table class="form-table" role="presentation">
				<?php cvfs_f_check( 'cvfs[map][show]', $s['map']['show'], 'Karta', shortcode_exists( 'resekarta' ) ? 'Visa kartan över resorna ([resekarta]) mellan nyheterna och blogginläggen' : 'Visa kartan över resorna ([resekarta]) – kortkoden finns inte just nu, så inget visas', true ); ?>
			</table>
			<?php cvfs_sec_close(); ?>

			<?php cvfs_sec_open( 'blog', '8. Nyhetsbrev (blogginlägg)', $s, $lang ); ?>
			<table class="form-table" role="presentation">
				<?php
				cvfs_f_check( 'cvfs[blog][show]', $s['blog']['show'], 'Visa', 'Visa de senaste inläggen', true );
				cvfs_f_head( 'blog', $s['blog'] );
				cvfs_f_text( 'cvfs[blog][category]', $s['blog']['category'], 'Kategori (slug)', array( 'struct' => true ) );
				cvfs_f_text(
					'cvfs[blog][rail_count]',
					$s['blog']['rail_count'],
					'Antal inlägg i rad i sidled',
					array(
						'type'   => 'number',
						'struct' => true,
					)
				);
				cvfs_f_text(
					'cvfs[blog][count]',
					$s['blog']['count'],
					'Antal inlägg (utan rad i sidled)',
					array(
						'type'   => 'number',
						'struct' => true,
					)
				);
				cvfs_f_text(
					'cvfs[blog][words]',
					$s['blog']['words'],
					'Ord i utdraget',
					array(
						'type'   => 'number',
						'desc'   => 'Gäller inlägg utan eget utdrag. Ett eget utdrag visas alltid helt.',
						'struct' => true,
					)
				);
				cvfs_f_text( 'cvfs[blog][date_format]', $s['blog']['date_format'], 'Datumformat', array( 'desc' => 'PHP-format, t.ex. j F Y → 23 november 2026.' ) );
				?>
			</table>
			<?php cvfs_sec_close(); ?>

			<?php cvfs_sec_open( 'band', '9. Band "Följ oss"', $s, $lang ); ?>
			<table class="form-table" role="presentation">
				<?php
				cvfs_f_text( 'cvfs[band][title]', $s['band']['title'], 'Rubrik', array( 'wide' => true ) );
				cvfs_f_text( 'cvfs[band][text]', $s['band']['text'], 'Text', array( 'wide' => true ) );
				foreach ( $s['band']['buttons'] as $i => $b ) :
					?>
					<tr>
						<th scope="row">Knapp <?php echo (int) $i + 1; ?></th>
						<td>
							<input type="text" name="cvfs[band][buttons][<?php echo (int) $i; ?>][text]" value="<?php echo esc_attr( $b['text'] ); ?>" placeholder="Text" />
							<span class="cvfs-struct-inline">
								<input type="text" class="regular-text" name="cvfs[band][buttons][<?php echo (int) $i; ?>][url]" value="<?php echo esc_attr( $b['url'] ); ?>" placeholder="URL" />
								<label><input type="checkbox" name="cvfs[band][buttons][<?php echo (int) $i; ?>][new_tab]" value="1" <?php checked( (int) $b['new_tab'], 1 ); ?> /> Ny flik</label>
							</span>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php foreach ( $s['band']['images'] as $i => $im ) : ?>
					<tr>
						<th scope="row">Bild <?php echo (int) $i + 1; ?></th>
						<td class="cvfs-one">
							<span class="cvfs-thumb"><?php if ( $im['url'] ) : ?><img src="<?php echo esc_url( $im['url'] ); ?>" alt="" /><?php endif; ?></span>
							<span class="cvfs-struct-inline">
								<input type="text" class="regular-text cvfs-img-url" name="cvfs[band][images][<?php echo (int) $i; ?>][url]" value="<?php echo esc_attr( $im['url'] ); ?>" placeholder="Bild-URL" />
								<button type="button" class="button cvfs-pick-one">Välj bild</button>
							</span>
							<input type="text" name="cvfs[band][images][<?php echo (int) $i; ?>][alt]" value="<?php echo esc_attr( $im['alt'] ); ?>" placeholder="Alt-text" />
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php cvfs_sec_close(); ?>

			<h2>Ord i automatiska metarader</h2>
			<table class="form-table" role="presentation">
				<?php
				$names = array(
					'from'        => 'Före priset ("från")',
					'hike'        => 'Vandring',
					'bike'        => 'Cykling',
					'guided_hike' => 'Guidad vandring',
					'guided_bike' => 'Guidad cykling',
					'level'       => 'Nivå',
					'days'        => 'Dagar ("5 dagar")',
					'guided'      => 'Guidad resa (typ okänd)',
					'next'        => 'Nästa avresa',
					'swedish'     => 'Etikett "Guidning på svenska"',
				);
				foreach ( $names as $k => $name ) {
					cvfs_f_text( "cvfs[labels][$k]", $l[ $k ], $name );
				}
				?>
			</table>

			<p class="submit">
				<?php submit_button( 'Spara ' . $langs[ $lang ], 'primary', 'submit', false ); ?>
				<?php if ( cvfs_is_master( $lang ) && count( $langs ) > 1 ) : ?>
					<button type="submit" name="cvfs_then_translate" value="1" class="button button-primary cvfs-then-tr">Spara och översätt ändringarna till alla språk</button>
				<?php endif; ?>
				<button type="submit" name="cvfs_reset" value="1" class="button cvfs-reset">Återställ fliken till standardvärden</button>
			</p>
			<?php if ( cvfs_is_master( $lang ) && count( $langs ) > 1 ) : ?>
				<p class="description">"Spara och översätt" sparar svenskan och visar sedan förslag på översättningar av de texter som ändrats, för alla språk. Inget ändras på de andra språken förrän du sparar förslagen. Resor, bilder och länkar följer svenskan direkt på de språk där "Följ svenska" är ikryssat.</p>
			<?php endif; ?>
		</form>

	</div>
	<?php
}
