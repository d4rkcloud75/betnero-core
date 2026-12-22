<?php
/**
 * Operatori > Pronostici (0.9.41, solo staging): pubblicare un pronostico in una schermata.
 *
 * - Elenco: i pronostici, cioe' gli articoli con _bn_quote_evento, con partita, torneo,
 *   data e ora, stato, autore e i link "Vedi" e "Modifica".
 * - Nuovo/Modifica: partita (menu a tendina con ricerca, lo stesso del riquadro Quote),
 *   pronostico, testo, immagine in evidenza, "Salva bozza" e "Pubblica".
 * - Il pronostico resta un articolo normale di WordPress: compare nel blog, in
 *   "Ultimi pronostici" e nei feed. Titolo, slug, categoria "pronostici", collegamento
 *   alla partita e campi di Yoast si scrivono da soli.
 * - Un solo pronostico per partita: se la partita ha gia' un articolo collegato, si
 *   aggiorna quello. Testo vuoto: nessun articolo, e quello che c'era va in bozza (la
 *   partita torna alla pagina automatica).
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Menu ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=' . BNC_POST_TYPE,
		'Pronostici',
		'Pronostici',
		'edit_posts',
		'bnc-pronostici',
		'bnc_pronostici_page'
	);
}, 20 );

/** Indirizzo dell'elenco (o del modulo, se c'e' un articolo). */
function bnc_pronostici_url( $post_id = 0, $args = array() ) {
	$url = admin_url( 'edit.php?post_type=' . BNC_POST_TYPE . '&page=bnc-pronostici' );
	if ( $post_id ) {
		$args['bnc_post'] = (int) $post_id;
	}
	return $args ? add_query_arg( $args, $url ) : $url;
}

function bnc_pronostici_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$post_id = isset( $_GET['bnc_post'] ) ? absint( $_GET['bnc_post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$nuovo   = isset( $_GET['bnc_nuovo'] ); // phpcs:ignore WordPress.Security.NonceVerification

	if ( $post_id || $nuovo ) {
		bnc_pronostici_form( $post_id );
		return;
	}
	bnc_pronostici_list();
}

/* ---------- Messaggi ---------- */

function bnc_pronostici_notice() {
	$msg = isset( $_GET['bnc_msg'] ) ? sanitize_key( $_GET['bnc_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$map = array(
		'creato'       => array( 'success', 'Pronostico pubblicato: l\'indirizzo della partita mostra l\'articolo e il permalink dell\'articolo e\' quello della partita.' ),
		'aggiornato'   => array( 'success', 'Pronostico aggiornato.' ),
		'esistente'    => array( 'success', 'Questa partita aveva gia\' un pronostico: ho aggiornato quello, senza crearne un altro.' ),
		'bozza'        => array( 'success', 'Pronostico salvato come bozza. Lo pubblichi quando vuoi, anche da qui.' ),
		'programmato'  => array( 'success', 'Pronostico programmato: esce da solo nel giorno e all\'ora scelti. Fino ad allora la partita mostra la pagina automatica.' ),
		'orario'       => array( 'error', 'Non programmato: giorno e ora devono essere nel futuro e prima dell\'inizio della partita. Ho salvato il testo come bozza: correggi l\'orario e premi di nuovo Programma.' ),
		'online'       => array( 'error', 'Non salvato: questa partita ha gia\' un pronostico online, e programmarlo lo toglierebbe dal sito. Torna indietro con il browser per recuperare il testo, poi modifica quello online.' ),
		'svuotato'     => array( 'warning', 'Il testo e\' vuoto: l\'articolo e\' stato messo in bozza e la partita torna alla pagina automatica. Scrivendo di nuovo il testo puoi ripubblicarlo.' ),
		'vuoto'        => array( 'warning', 'Il testo e\' vuoto: nessun articolo creato, la partita resta la pagina automatica.' ),
		'errore'       => array( 'error', 'Non ho salvato: manca la partita o non e\' piu\' disponibile nella copia locale delle quote. Ricarica la pagina e scegli di nuovo la partita.' ),
		'permessi'     => array( 'error', 'Non hai i permessi per modificare questo pronostico.' ),
		'salvataggio'  => array( 'error', 'Errore nel salvataggio dell\'articolo. Riprova.' ),
		'sfondo'       => array( 'success', 'Sfondo delle immagini salvato.' ),
	);
	if ( '' !== $msg && isset( $map[ $msg ] ) ) {
		echo '<div class="notice notice-' . esc_attr( $map[ $msg ][0] ) . ' is-dismissible"><p>' . esc_html( $map[ $msg ][1] ) . '</p></div>';
	}

	// 0.9.46: avviso giallo dell'immagine automatica. Non blocca il salvataggio.
	$img = isset( $_GET['bnc_img'] ) ? sanitize_key( $_GET['bnc_img'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'sfondo' === $img ) {
		echo '<div class="notice notice-warning is-dismissible"><p>Immagine in evidenza non creata: manca lo sfondo delle immagini. Si sceglie in <strong>Sfondo immagine partite</strong>, sopra la lista dei pronostici.</p></div>';
	} elseif ( 'stemmi' === $img ) {
		echo '<div class="notice notice-warning is-dismissible"><p>Immagine in evidenza non creata: manca lo stemma di una delle due squadre (gli stemmi arrivano da Operatori &gt; Dati calcio). Il pronostico e\' stato salvato lo stesso.</p></div>';
	}
}

/* ---------- Testi automatici (0.9.46) ---------- */

/**
 * Title, meta description e frase chiave che scrive la Core, adattati allo sport: per gli
 * sport individuali (tennis, MMA, pugilato, freccette, snooker) si parla di match, non di
 * squadre o partita. Usata al salvataggio e per i segnaposto grigi del modulo.
 *
 * @param array  $vals  Valori di bnc_yoast_event_values().
 * @param string $sport Valore della colonna sport della partita.
 * @return array Le tre chiavi di Yoast con il testo automatico.
 */
function bnc_pronostici_seo_defaults( $vals, $sport = '' ) {
	// 0.9.53: una sola regola per tutte le partite (bnc_ev_seo), senza "pronostico": chi scrive puo' sovrascriverla.
	return bnc_ev_seo( is_array( $vals ) ? $vals : array() );
}

/* ---------- Sfondo delle immagini (0.9.46) ---------- */

add_action( 'admin_post_bnc_pronostici_sfondo', 'bnc_pronostici_sfondo_save' );

/** Salva l'ID dello sfondo delle immagini automatiche. Solo amministratori. */
function bnc_pronostici_sfondo_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Non hai i permessi per cambiare lo sfondo delle immagini.', 'Pronostici', array( 'response' => 403 ) );
	}
	if ( ! isset( $_POST['bnc_pr_sfondo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bnc_pr_sfondo_nonce'] ) ), 'bnc_pronostici_sfondo' ) ) {
		wp_die( 'Sessione scaduta: ricarica la pagina e riprova.', 'Pronostici', array( 'response' => 403 ) );
	}
	$id = isset( $_POST['bnc_pr_sfondo'] ) ? absint( $_POST['bnc_pr_sfondo'] ) : 0;
	if ( $id && wp_attachment_is_image( $id ) ) {
		update_option( 'bnc_pr_sfondo', $id, false );
	} else {
		delete_option( 'bnc_pr_sfondo' );
	}
	wp_safe_redirect( bnc_pronostici_url( 0, array( 'bnc_msg' => 'sfondo' ) ) );
	exit;
}

/** Riquadro "Sfondo immagine partite": scelta dalla libreria media, anteprima, rimuovi. */
function bnc_pronostici_sfondo_box() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$id = (int) get_option( 'bnc_pr_sfondo', 0 );
	wp_enqueue_media();

	echo '<div class="card" style="max-width:640px;padding:12px 16px;margin:16px 0">';
	echo '<h2 style="margin-top:0">Sfondo immagine partite</h2>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'bnc_pronostici_sfondo', 'bnc_pr_sfondo_nonce' );
	echo '<input type="hidden" name="action" value="bnc_pronostici_sfondo">';
	echo '<input type="hidden" id="bnc-pr-sfondo" name="bnc_pr_sfondo" value="' . (int) $id . '">';
	echo '<span id="bnc-pr-sfondo-anteprima">' . ( $id ? wp_get_attachment_image( $id, 'thumbnail', false, array( 'style' => 'max-width:120px;height:auto;vertical-align:middle' ) ) : '' ) . '</span> ';
	echo '<button type="button" class="button" id="bnc-pr-sfondo-scegli">Scegli immagine</button> ';
	echo '<button type="button" class="button" id="bnc-pr-sfondo-rimuovi">Rimuovi</button> ';
	echo '<button type="submit" class="button button-primary">Salva sfondo</button>';
	echo '<p class="description">Serve solo al calcio: la Core ci mette sopra gli stemmi delle due squadre e la usa come immagine in evidenza dei pronostici. Senza sfondo non crea niente e lascia l\'immagine scelta a mano.</p>';
	echo '</form></div>';
	?>
	<script>
	( function () {
		var inp = document.getElementById( 'bnc-pr-sfondo' );
		if ( ! inp ) { return; } // wp.media arriva nel footer: si usa solo al clic
		var prev = document.getElementById( 'bnc-pr-sfondo-anteprima' );
		var frame;
		document.getElementById( 'bnc-pr-sfondo-scegli' ).addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = wp.media( {
					title: 'Sfondo immagine partite',
					button: { text: 'Usa questa immagine' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					var u = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
					inp.value = a.id;
					prev.innerHTML = '<img src="' + u + '" style="max-width:120px;height:auto;vertical-align:middle" alt="">';
				} );
			}
			frame.open();
		} );
		document.getElementById( 'bnc-pr-sfondo-rimuovi' ).addEventListener( 'click', function ( e ) {
			e.preventDefault();
			inp.value = '';
			prev.innerHTML = '';
			if ( inp.form ) { inp.form.submit(); }
		} );
	} )();
	</script>
	<?php
}

/* ---------- Elenco ---------- */

function bnc_pronostici_list() {
	$posts = get_posts( array(
		'post_type'        => 'post',
		'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private' ),
		'numberposts'      => 200,
		'orderby'          => 'date',
		'order'            => 'DESC',
		'meta_key'         => '_bn_quote_evento', // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	$stati = array(
		'publish' => 'Pubblicato',
		'future'  => 'Programmato',
		'draft'   => 'Bozza',
		'pending' => 'In attesa',
		'private' => 'Privato',
	);

	echo '<div class="wrap"><h1 class="wp-heading-inline">Pronostici</h1>';
	echo ' <a class="page-title-action" href="' . esc_url( bnc_pronostici_url( 0, array( 'bnc_nuovo' => '1' ) ) ) . '">Nuovo pronostico</a>';
	echo '<p>Un pronostico e\' un articolo del blog collegato a una partita: titolo, slug, categoria e campi di Yoast si scrivono da soli. Un solo pronostico per partita.</p>';
	bnc_pronostici_notice();
	bnc_pronostici_sfondo_box();

	if ( ! $posts ) {
		echo '<p><strong>Nessun pronostico.</strong> Comincia con <a href="' . esc_url( bnc_pronostici_url( 0, array( 'bnc_nuovo' => '1' ) ) ) . '">Nuovo pronostico</a>.</p></div>';
		return;
	}

	echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th>Partita</th><th>Torneo</th><th>Data e ora</th><th>Stato</th><th>Autore</th><th>Azioni</th></tr></thead><tbody>';
	foreach ( $posts as $p ) {
		$ev_id = (int) get_post_meta( $p->ID, '_bn_quote_evento', true );
		$ev    = $ev_id ? bnc_odds_event( $ev_id ) : null;
		$match = $ev ? bnc_odds_team( $ev['home'] ) . ' - ' . bnc_odds_team( $ev['away'] ) : get_the_title( $p );
		$torneo = $ev ? bnc_odds_league_label( $ev['league_name'] ) : '<span style="color:#b32d2e">partita non piu\' disponibile</span>';
		$quando = $ev ? wp_date( 'd/m/Y H:i', strtotime( $ev['start'] . ' UTC' ) ) : '-';
		$stato  = isset( $stati[ $p->post_status ] ) ? $stati[ $p->post_status ] : $p->post_status;
		$stato .= 'future' === $p->post_status ? ': ' . get_the_date( 'd/m/Y H:i', $p ) : '';
		echo '<tr>';
		echo '<td><strong><a href="' . esc_url( bnc_pronostici_url( $p->ID ) ) . '">' . esc_html( $match ) . '</a></strong></td>';
		echo '<td>' . wp_kses_post( $torneo ) . '</td>';
		echo '<td>' . esc_html( $quando ) . '</td>';
		echo '<td>' . esc_html( $stato ) . '</td>';
		echo '<td>' . esc_html( get_the_author_meta( 'display_name', (int) $p->post_author ) ) . '</td>';
		echo '<td><a href="' . esc_url( get_permalink( $p ) ) . '">Vedi</a> &middot; <a href="' . esc_url( bnc_pronostici_url( $p->ID ) ) . '">Modifica</a></td>';
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}

/* ---------- Modulo Nuovo / Modifica ---------- */

function bnc_pronostici_form( $post_id ) {
	$post_id = (int) $post_id;
	$post    = $post_id ? get_post( $post_id ) : null;
	if ( $post_id ) {
		if ( ! $post || 'post' !== $post->post_type ) {
			echo '<div class="wrap"><h1>Pronostici</h1><p>Pronostico non trovato. <a href="' . esc_url( bnc_pronostici_url() ) . '">Torna all\'elenco</a>.</p></div>';
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			echo '<div class="wrap"><h1>Pronostici</h1><p>Non hai i permessi per modificare questo pronostico.</p></div>';
			return;
		}
	}

	$ev_id = $post ? (int) get_post_meta( $post_id, '_bn_quote_evento', true ) : ( isset( $_GET['bnc_evento'] ) ? absint( $_GET['bnc_evento'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$sel   = $post ? (string) get_post_meta( $post_id, '_bn_quote_scelta', true ) : '';
	$thumb = $post ? (int) get_post_thumbnail_id( $post_id ) : 0;
	$testo = $post ? $post->post_content : '';
	$ev    = $ev_id ? bnc_odds_event( $ev_id ) : null;

	wp_enqueue_media();

	echo '<div class="wrap"><h1>' . ( $post ? 'Modifica pronostico' : 'Nuovo pronostico' ) . '</h1>';
	bnc_pronostici_notice();
	if ( $ev && $post ) {
		echo '<p>' . esc_html( bnc_odds_team( $ev['home'] ) . ' - ' . bnc_odds_team( $ev['away'] ) . ' &middot; ' . bnc_odds_league_label( $ev['league_name'] ) . ' &middot; ' . wp_date( 'd/m/Y H:i', strtotime( $ev['start'] . ' UTC' ) ) ) . ' &middot; <a href="' . esc_url( get_permalink( $post ) ) . '">Vedi l\'articolo</a></p>';
	}

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'bnc_pronostici_save', 'bnc_pr_nonce' );
	echo '<input type="hidden" name="action" value="bnc_pronostici_save">';
	echo '<input type="hidden" name="bnc_pr_post" value="' . (int) $post_id . '">';
	echo '<table class="form-table" role="presentation"><tbody>';

	// Partita
	echo '<tr><th scope="row"><strong>Partita</strong></th><td>';
	echo bnc_prf_html( $ev_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- 0.9.212: filtri al posto del menu a tendina
	echo '<p class="description">Obbligatoria. Un solo pronostico per partita: se la partita ha gia\' un articolo collegato, salvando aggiorni quello.</p></td></tr>';

	// Pronostico
	echo '<tr><th scope="row"><label for="bnc-pr-scelta">Il nostro pronostico</label></th><td>';
	echo '<select id="bnc-pr-scelta" name="bnc_pr_scelta" style="min-width:280px"><option value="">Nessuno</option>';
	foreach ( bnc_odds_markets() as $mk => $m ) {
		echo '<optgroup label="' . esc_attr( $m['label'] ) . '">';
		foreach ( $m['out'] as $ok => $ol ) {
			$v = $mk . ':' . $ok;
			echo '<option value="' . esc_attr( $v ) . '"' . selected( $sel, $v, false ) . '>' . esc_html( $ol ) . '</option>';
		}
		echo '</optgroup>';
	}
	echo '</select><p class="description">Facoltativo: finisce nel riquadro "Il nostro pronostico" dell\'articolo e nella variabile Yoast <code>%%bn_pronostico%%</code>.</p></td></tr>';

	// 0.9.50: due blocchi. Introduzione sopra le quote, analisi dopo i quattro mercati principali.
	$intro = '';
	if ( false !== strpos( $testo, '<!--bn-intro-->' ) ) {
		list( $intro, $testo ) = array_map( 'trim', explode( '<!--bn-intro-->', $testo, 2 ) );
	}
	echo '<tr><th scope="row">Introduzione</th><td>';
	wp_editor( $intro, 'bnc-pr-intro', array(
		'textarea_name' => 'bnc_pr_intro',
		'textarea_rows' => 4,
		'media_buttons' => false,
		'quicktags'     => true,
		'tinymce'       => array( 'toolbar1' => 'bold,italic,link,unlink,undo,redo' ),
	) );
	echo '<p class="description">Un paio di righe: vanno in alto, prima delle quote.</p></td></tr>';

	// Testo
	echo '<tr><th scope="row">Analisi</th><td>';
	wp_editor( $testo, 'bnc-pr-testo', array(
		'textarea_name' => 'bnc_pr_testo',
		'textarea_rows' => 16,
		'media_buttons' => false,
		'quicktags'     => true,
		'tinymce'       => array( 'toolbar1' => 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo' ),
	) );
	echo '<p class="description">Va dopo i primi quattro mercati, prima delle statistiche della partita. Senza introduzione, il primo paragrafo va sopra le quote. Introduzione e analisi vuote: nessun articolo (la partita resta la pagina automatica), e l\'articolo che c\'era va in bozza.</p></td></tr>';

	// Immagine in evidenza
	echo '<tr><th scope="row">Immagine in evidenza</th><td>';
	echo '<input type="hidden" id="bnc-pr-thumb" name="bnc_pr_thumb" value="' . (int) $thumb . '">';
	echo '<span id="bnc-pr-thumb-anteprima">' . ( $thumb ? wp_get_attachment_image( $thumb, 'thumbnail', false, array( 'style' => 'max-width:120px;height:auto;vertical-align:middle' ) ) : '' ) . '</span> ';
	echo '<button type="button" class="button" id="bnc-pr-thumb-scegli">Scegli immagine</button> ';
	echo '<button type="button" class="button" id="bnc-pr-thumb-togli">Togli</button>';
	echo '<p class="description">Facoltativa. Calcio: se non scegli un\'immagine, la creo io con gli stemmi e lo sfondo scelto.</p></td></tr>';

	// 0.9.45: campi di Yoast visibili e modificabili. Vuoti o lasciati come li ha scritti la Core: automatici.
	// 0.9.46: i segnaposto grigi sono quelli che scriverebbe la Core per lo sport di questa partita.
	$ph_vals = $ev ? bnc_yoast_event_values( $ev, $sel ) : array(
		'bn_casa'   => 'Casa',
		'bn_ospite' => 'Ospite',
		'bn_torneo' => 'Torneo',
		'bn_data'   => '1 gennaio 2027',
	);
	$ph  = bnc_pronostici_seo_defaults( $ph_vals, $ev ? (string) $ev['sport'] : 'football' );
	$seo = array(
		'_yoast_wpseo_title'    => array( 'Title SEO', 'Automatico: ' . $ph['_yoast_wpseo_title'] ),
		'_yoast_wpseo_metadesc' => array( 'Meta description', 'Automatica: ' . $ph['_yoast_wpseo_metadesc'] ),
		'_yoast_wpseo_focuskw'  => array( 'Frase chiave', 'Automatica: ' . $ph['_yoast_wpseo_focuskw'] ),
	);
	echo '<tr><th scope="row">SEO (Yoast)</th><td>';
	foreach ( $seo as $key => $info ) {
		$val = $post ? (string) get_post_meta( $post->ID, $key, true ) : '';
		$id  = 'bnc-pr-seo' . $key;
		echo '<p><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $info[0] ) . '</strong></label><br>';
		if ( '_yoast_wpseo_metadesc' === $key ) {
			echo '<textarea id="' . esc_attr( $id ) . '" name="bnc_pr_seo[' . esc_attr( $key ) . ']" rows="3" class="large-text" placeholder="' . esc_attr( $info[1] ) . '">' . esc_textarea( $val ) . '</textarea>';
		} else {
			echo '<input type="text" id="' . esc_attr( $id ) . '" name="bnc_pr_seo[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '" class="large-text" placeholder="' . esc_attr( $info[1] ) . '">';
		}
		echo '</p>';
	}
	echo '<p class="description">Si compilano da soli con la partita. Puoi cambiarli: quello che scrivi tu resta, anche se poi cambi partita. Svuota un campo per tornare a quello automatico.</p></td></tr>';

	echo '</tbody></table>';

	$pubblicato = $post && 'publish' === $post->post_status;
	echo '<p class="submit">';
	echo '<button type="submit" name="bnc_pr_stato" value="draft" class="button">Salva bozza</button> ';
	echo '<button type="submit" name="bnc_pr_stato" value="publish" class="button button-primary">' . ( $pubblicato ? 'Aggiorna' : 'Pubblica ora' ) . '</button> ';
	if ( ! $pubblicato ) {
		$quando = $post && strtotime( $post->post_date_gmt . ' UTC' ) > time() ? get_the_date( 'Y-m-d\TH:i', $post ) : '';
		echo '<label for="bnc-pr-quando" style="margin-left:16px">oppure esce il</label> <input type="datetime-local" id="bnc-pr-quando" name="bnc_pr_quando" value="' . esc_attr( $quando ) . '"> ';
		echo '<button type="submit" name="bnc_pr_stato" value="future" class="button">Programma</button> ';
	}
	echo '<a class="button-link" href="' . esc_url( bnc_pronostici_url() ) . '" style="margin-left:12px">Annulla</a>';
	echo '</p></form></div>';

	bnc_prf_script();
	?>
	<script>
	( function () {
		var inp  = document.getElementById( 'bnc-pr-thumb' );
		var prev = document.getElementById( 'bnc-pr-thumb-anteprima' );
		var frame;
		document.getElementById( 'bnc-pr-thumb-scegli' ).addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = wp.media( {
					title: 'Immagine in evidenza',
					button: { text: 'Usa questa immagine' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					var u = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
					inp.value = a.id;
					prev.innerHTML = '<img src="' + u + '" style="max-width:120px;height:auto;vertical-align:middle" alt="">';
				} );
			}
			frame.open();
		} );
		document.getElementById( 'bnc-pr-thumb-togli' ).addEventListener( 'click', function ( e ) {
			e.preventDefault();
			inp.value = '';
			prev.innerHTML = '';
		} );
	} )();
	</script>
	<?php
}

/* ---------- Salvataggio ---------- */

add_action( 'admin_post_bnc_pronostici_save', 'bnc_pronostici_save' );

function bnc_pronostici_save() {
	if ( ! isset( $_POST['bnc_pr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bnc_pr_nonce'] ) ), 'bnc_pronostici_save' ) ) {
		wp_die( 'Sessione scaduta: ricarica la pagina e riprova.', 'Pronostici', array( 'response' => 403 ) );
	}
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( 'Non hai i permessi per pubblicare i pronostici.', 'Pronostici', array( 'response' => 403 ) );
	}

	$post_id = isset( $_POST['bnc_pr_post'] ) ? absint( $_POST['bnc_pr_post'] ) : 0;
	$ev_id   = isset( $_POST['bnc_pr_evento'] ) ? absint( $_POST['bnc_pr_evento'] ) : 0;
	$testo   = isset( $_POST['bnc_pr_testo'] ) ? wp_kses_post( wp_unslash( $_POST['bnc_pr_testo'] ) ) : '';
	$intro   = isset( $_POST['bnc_pr_intro'] ) ? trim( wp_kses_post( wp_unslash( $_POST['bnc_pr_intro'] ) ) ) : '';
	if ( '' !== trim( wp_strip_all_tags( $intro ) ) ) {
		$testo = $intro . "\n<!--bn-intro-->\n" . trim( $testo ); // segnaposto messo dopo kses: e' nostro
	}
	$thumb   = isset( $_POST['bnc_pr_thumb'] ) ? absint( $_POST['bnc_pr_thumb'] ) : 0;
	$stato   = isset( $_POST['bnc_pr_stato'] ) ? sanitize_key( wp_unslash( $_POST['bnc_pr_stato'] ) ) : '';
	$stato   = in_array( $stato, array( 'publish', 'future' ), true ) ? $stato : 'draft';
	$quando  = 'future' === $stato && isset( $_POST['bnc_pr_quando'] ) ? sanitize_text_field( wp_unslash( $_POST['bnc_pr_quando'] ) ) : '';
	$programma = 'future' === $stato;
	if ( 'draft' !== $stato && ! current_user_can( 'publish_posts' ) ) {
		$stato = 'pending'; // 0.9.42: chi non puo' pubblicare manda in revisione
	}

	$sel = '';
	if ( isset( $_POST['bnc_pr_scelta'] ) ) {
		$sel = sanitize_text_field( wp_unslash( $_POST['bnc_pr_scelta'] ) );
		if ( '' !== $sel ) {
			list( $mk, $out ) = array_pad( explode( ':', $sel, 2 ), 2, '' );
			$m                = bnc_odds_markets();
			if ( ! isset( $m[ $mk ]['out'][ $out ] ) ) {
				$sel = '';
			}
		}
	}

	// Un solo pronostico per partita: se la partita ha gia' un articolo, aggiorno quello.
	$esistente = 0;
	if ( ! $post_id && $ev_id ) {
		$post_id   = bnc_pronostici_post_for_event( $ev_id );
		$esistente = $post_id;
	}

	if ( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'post' !== $post->post_type ) {
			wp_safe_redirect( bnc_pronostici_url( 0, array( 'bnc_msg' => 'errore' ) ) );
			exit;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_safe_redirect( bnc_pronostici_url( $post_id, array( 'bnc_msg' => 'permessi' ) ) );
			exit;
		}
	}

	if ( $programma && $post_id && 'publish' === $post->post_status ) {
		wp_safe_redirect( bnc_pronostici_url( $post_id, array( 'bnc_msg' => 'online' ) ) );
		exit;
	}

	$back = $post_id ? array( 'bnc_post' => $post_id ) : array( 'bnc_nuovo' => '1' );

	// Testo vuoto: nessun articolo nuovo, e quello che c'era va in bozza.
	if ( '' === trim( wp_strip_all_tags( $testo ) ) ) {
		if ( $post_id ) {
			wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
			do_action( 'bnc_purge_page_cache' ); // 0.9.43: l'indirizzo della partita torna alla pagina automatica
			$back['bnc_msg'] = 'svuotato';
		} else {
			$back['bnc_msg'] = 'vuoto';
		}
		wp_safe_redirect( bnc_pronostici_url( 0, $back ) );
		exit;
	}

	$ev = $ev_id ? bnc_odds_event( $ev_id ) : null;
	if ( ! $ev ) {
		wp_safe_redirect( bnc_pronostici_url( 0, $back + array( 'bnc_msg' => 'errore' ) ) );
		exit;
	}

	// Giorno e ora di uscita. Orario sbagliato: il testo non si perde, resta in bozza.
	$data_uscita = $programma ? bnc_pronostici_orario( $quando, $ev['start'] ) : '';
	if ( $programma && '' === $data_uscita ) {
		$stato = 'draft';
	} elseif ( 'publish' === $stato && $post_id && strtotime( $post->post_date_gmt . ' UTC' ) > time() ) {
		$data_uscita = current_time( 'mysql' ); // era programmato: senza data nuova WordPress lo terrebbe in attesa
	}

	$vals   = bnc_yoast_event_values( $ev, $sel );
	$casa   = $vals['bn_casa'];
	$ospite = $vals['bn_ospite'];
	$titolo = bnc_pronostico_titolo( $casa, $ospite ); // 0.9.144: formula di Francesco
	$seo    = bnc_pronostici_seo_defaults( $vals, (string) $ev['sport'] ); // 0.9.46: testi adattati allo sport

	$data = array(
		'post_type'    => 'post',
		'post_title'   => $titolo,
		'post_content' => $testo,
		'post_excerpt' => bnc_pronostici_excerpt( $testo ),
		'post_status'  => $stato,
	);
	if ( '' !== $data_uscita ) {
		$data += array( 'post_date' => $data_uscita, 'post_date_gmt' => get_gmt_from_date( $data_uscita ), 'edit_date' => true );
	}
	if ( $post_id ) {
		$data['ID'] = $post_id;
		$id         = wp_update_post( $data, true );
	} else {
		$data['post_name']   = sanitize_title( 'Pronostico ' . $casa . '-' . $ospite . ' quote e analisi' ); // indirizzo come prima; i pronostici gia' pubblicati non lo cambiano
		$data['post_author'] = get_current_user_id();
		$id                  = wp_insert_post( $data, true );
	}
	if ( ! $id || is_wp_error( $id ) ) {
		wp_safe_redirect( bnc_pronostici_url( $post_id, array( 'bnc_msg' => 'salvataggio' ) ) );
		exit;
	}

	update_post_meta( $id, '_bn_quote_evento', (string) $ev_id );
	update_post_meta( $id, '_bn_ev_pagina', '1' ); // 0.9.53: questo pronostico prende l'indirizzo della partita
	$sel ? update_post_meta( $id, '_bn_quote_scelta', $sel ) : delete_post_meta( $id, '_bn_quote_scelta' );

	bnc_pronostici_category( $id );

	// 0.9.46: immagine in evidenza. Vince quella scelta a mano nel modulo; altrimenti, solo
	// calcio, la Core la crea con lo sfondo scelto e gli stemmi delle due squadre.
	$img_avviso = '';
	if ( function_exists( 'bnc_pronostici_thumb_after_save' ) ) {
		$img_avviso = (string) bnc_pronostici_thumb_after_save( $id, $ev, $thumb );
	} elseif ( $thumb && wp_attachment_is_image( $thumb ) ) {
		set_post_thumbnail( $id, $thumb );
	} elseif ( ! $thumb && get_post_thumbnail_id( $id ) ) {
		delete_post_thumbnail( $id );
	}

	// 0.9.45: campi SEO dal modulo. Uguali all'ultimo automatico (o vuoti) = automatici; diversi = scritti a mano.
	if ( isset( $_POST['bnc_pr_seo'] ) && is_array( $_POST['bnc_pr_seo'] ) ) {
		$auto_prev = get_post_meta( $id, '_bn_seo_auto', true );
		$auto_prev = is_array( $auto_prev ) ? $auto_prev : array();
		foreach ( array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw' ) as $key ) {
			if ( ! isset( $_POST['bnc_pr_seo'][ $key ] ) ) {
				continue;
			}
			$val = sanitize_text_field( wp_unslash( $_POST['bnc_pr_seo'][ $key ] ) );
			if ( '' === $val ) {
				delete_post_meta( $id, $key ); // torna automatico
			} elseif ( ! isset( $auto_prev[ $key ] ) || $val !== (string) $auto_prev[ $key ] ) {
				update_post_meta( $id, $key, $val ); // scritto a mano: bnc_pronostici_seo lo lascia stare
			}
		}
	}

	bnc_pronostici_seo( $id, $seo );

	// 0.9.43: la partita collegata puo' essere cambiata, e con lei l'indirizzo dell'articolo:
	// si svuota subito la cache delle pagine, altrimenti Velox serve per qualche minuto la copia vecchia.
	do_action( 'bnc_purge_page_cache' );

	$msg  = $esistente ? 'esistente' : ( $post_id ? 'aggiornato' : ( 'publish' === $stato ? 'creato' : 'bozza' ) );
	if ( $programma && '' === $data_uscita ) {
		$msg = 'orario';
	} elseif ( 'future' === $stato ) {
		$msg = 'programmato';
	}
	$args = array( 'bnc_msg' => $msg );
	if ( '' !== $img_avviso ) {
		$args['bnc_img'] = $img_avviso; // avviso giallo: manca lo sfondo o uno stemma
	}
	wp_safe_redirect( bnc_pronostici_url( $id, $args ) );
	exit;
}

/** Data di uscita (ora del sito) dal campo "2026-12-29T19:00"; vuota se non valida, passata o dopo l'inizio della partita (UTC). */
function bnc_pronostici_orario( $val, $inizio ) {
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $val, wp_timezone() );
	if ( ! $d || $d->format( 'Y-m-d\TH:i' ) !== $val || $d->getTimestamp() <= time() || $d->getTimestamp() >= strtotime( $inizio . ' UTC' ) ) {
		return '';
	}
	return $d->format( 'Y-m-d H:i:s' );
}

/* Pronostico programmato che esce: la partita passa dalla pagina automatica all'articolo, quindi via la cache. */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' === $new && 'future' === $old && bnc_ev_post_on_event( $post->ID ) ) {
		do_action( 'bnc_purge_page_cache' );
	}
}, 10, 3 );

/** Articolo collegato a una partita, in qualunque stato (cestino escluso). */
function bnc_pronostici_post_for_event( $ev_id ) {
	$ids = get_posts( array(
		'post_type'        => 'post',
		'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private' ),
		'numberposts'      => 1,
		'fields'           => 'ids',
		'meta_key'         => '_bn_quote_evento', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'       => (string) (int) $ev_id, // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	return $ids ? (int) $ids[0] : 0;
}

/** Primo paragrafo del testo, senza HTML, al massimo 300 caratteri. */
function bnc_pronostici_excerpt( $testo ) {
	$primo = $testo;
	if ( preg_match( '#<p[^>]*>(.*?)</p>#is', $testo, $m ) ) {
		$primo = $m[1];
	}
	$plain = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $primo ) ) );
	if ( function_exists( 'mb_substr' ) ) {
		return mb_strlen( $plain, 'UTF-8' ) > 300 ? mb_substr( $plain, 0, 300, 'UTF-8' ) : $plain;
	}
	return strlen( $plain ) > 300 ? substr( $plain, 0, 300 ) : $plain;
}

/** Categoria "pronostici" (per slug), creata solo se manca. Le altre categorie restano. */
function bnc_pronostici_category( $post_id ) {
	$term = get_term_by( 'slug', 'pronostici', 'category' );
	if ( ! $term ) {
		$ins = wp_insert_term( 'Pronostici', 'category', array( 'slug' => 'pronostici' ) );
		if ( is_wp_error( $ins ) ) {
			return;
		}
		$term = get_term( (int) $ins['term_id'], 'category' );
	}
	if ( $term && ! is_wp_error( $term ) ) {
		// 0.9.76: solo "Pronostici". Prima si aggiungeva alla categoria predefinita (Blog), e i widget mostravano "Blog".
		$keep = array_diff( wp_get_post_categories( $post_id ), array( (int) get_option( 'default_category' ), (int) $term->parent ) );
		wp_set_object_terms( $post_id, array_values( array_unique( array_merge( array( (int) $term->term_id ), array_map( 'intval', $keep ) ) ) ), 'category', false );
	}
}

/**
 * Campi di Yoast scritti sull'articolo. Se l'utente li ha modificati a mano (diversi da
 * quelli che avevamo scritto noi) non si sovrascrivono: in _bn_seo_auto resta traccia
 * dell'ultimo valore generato qui.
 */
function bnc_pronostici_seo( $post_id, $campi ) {
	$auto = get_post_meta( $post_id, '_bn_seo_auto', true );
	$auto = is_array( $auto ) ? $auto : array();
	$new  = array();
	foreach ( $campi as $key => $val ) {
		$val  = (string) $val;
		$cur  = (string) get_post_meta( $post_id, $key, true );
		$prev = isset( $auto[ $key ] ) ? (string) $auto[ $key ] : '';
		if ( '' === $cur || $cur === $prev ) {
			update_post_meta( $post_id, $key, $val );
			$new[ $key ] = $val;
		} elseif ( '' !== $prev ) {
			$new[ $key ] = $prev; // scritto a mano: lo lasciamo stare
		}
	}
	$new ? update_post_meta( $post_id, '_bn_seo_auto', $new ) : delete_post_meta( $post_id, '_bn_seo_auto' );
}

/* ---------- 0.9.58: un solo editor per i pronostici ---------- */

/** "Modifica articolo" (barra in alto, elenco Articoli) apre Operatori > Pronostici per i pronostici nati li'. */
add_filter( 'get_edit_post_link', function ( $link, $post_id ) {
	return ( function_exists( 'bnc_ev_post_on_event' ) && bnc_ev_post_on_event( $post_id ) ) ? bnc_pronostici_url( $post_id ) : $link;
}, 10, 2 );

/** Anche aprendo l'editor classico da un altro link si finisce li'. Per un intervento tecnico: &bnc_classico=1. */
add_action( 'load-post.php', function () {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $id || ! empty( $_GET['bnc_classico'] ) || ( isset( $_GET['action'] ) && 'edit' !== $_GET['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( function_exists( 'bnc_ev_post_on_event' ) && bnc_ev_post_on_event( $id ) ) {
		wp_safe_redirect( bnc_pronostici_url( $id ) );
		exit;
	}
} );

/** 0.9.59: sulla pagina automatica di una partita, "Modifica pagina" porterebbe alla pagina contenitore "Quote partita": diventa "Scrivi il pronostico", con la partita gia' scelta. */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! get_query_var( 'bn_partita' ) || ! function_exists( 'bnc_match_current' ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$ev = bnc_match_current();
	if ( ! $ev ) {
		return;
	}
	$bar->remove_node( 'edit' );
	$bar->add_node( array(
		'id'    => 'edit',
		'title' => 'Scrivi il pronostico',
		'href'  => bnc_pronostici_url( 0, array( 'bnc_nuovo' => '1', 'bnc_evento' => (int) $ev['id'] ) ),
	) );
}, 81 );

/** 0.9.144: titolo (H1) dei pronostici, formula di Francesco del 14/12. */
function bnc_pronostico_titolo( $casa, $ospite ) {
	return 'Quote e Bonus Scommesse ' . $casa . '-' . $ospite . ': Pronostico e Analisi';
}

// 0.9.144: una volta sola, i pronostici col titolo vecchio prendono il nuovo (l'indirizzo resta lo stesso).
add_action( 'init', function () {
	if ( get_option( 'bnc_pron_titoli_144' ) ) {
		return;
	}
	update_option( 'bnc_pron_titoli_144', 1, false );
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'post' AND post_title LIKE 'Pronostico %: quote e analisi'" ); // phpcs:ignore WordPress.DB
	foreach ( (array) $rows as $r ) {
		if ( preg_match( '/^Pronostico (.+)-(.+): quote e analisi$/u', $r->post_title, $m ) ) {
			wp_update_post( array( 'ID' => (int) $r->ID, 'post_title' => bnc_pronostico_titolo( $m[1], $m[2] ) ) );
		}
	}
} );

/** 0.9.145: titolo scritto a mano ("Quote e Bonus Scommesse – Pronostico Casa-Ospite | Torneo") nel formato nuovo, '' se non corrisponde. */
function bnc_pronostico_titolo_da_mano( $t ) {
	$t = html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' );
	if ( ! preg_match( '/^Quote e Bonus Scommesse\s*(?:–|—|-)\s*Pronostico\s+(.+?)(?:\s*\|.*|\s+(?:Champions League|Europa League|Conference League|Nations League|Serie A|Serie B|Coppa Italia))?\s*$/iu', $t, $m ) || false === strpos( $m[1], '-' ) ) {
		return '';
	}
	return 'Quote e Bonus Scommesse ' . trim( $m[1] ) . ': Pronostico e Analisi';
}

// 0.9.145: una volta sola, anche i pronostici scritti a mano prendono il titolo nuovo (Andrea). L'indirizzo resta lo stesso.
add_action( 'init', function () {
	if ( get_option( 'bnc_pron_titoli_145' ) ) {
		return;
	}
	update_option( 'bnc_pron_titoli_145', 1, false );
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'post' AND post_title LIKE 'Quote e Bonus Scommesse%Pronostico %'" ); // phpcs:ignore WordPress.DB
	foreach ( (array) $rows as $r ) {
		$nuovo = bnc_pronostico_titolo_da_mano( $r->post_title );
		if ( '' !== $nuovo && $nuovo !== $r->post_title ) {
			wp_update_post( array( 'ID' => (int) $r->ID, 'post_title' => $nuovo ) );
		}
	}
} );
