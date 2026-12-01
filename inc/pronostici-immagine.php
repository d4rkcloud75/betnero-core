<?php
/**
 * Immagine in evidenza automatica dei pronostici (0.9.46, solo staging).
 *
 * - Solo calcio: sfondo scelto in Operatori > Pronostici (opzione bnc_pr_sfondo) piu' gli
 *   stemmi delle due squadre da bnc_fd_crest(). Senza uno dei due non si crea niente.
 * - 1200x675: sfondo ritagliato a riempire, stemma di casa a sinistra e ospite a destra,
 *   alti il 45% dell'immagine, proporzioni e trasparenza dei PNG mantenute.
 * - JPEG qualita' 85 nella cartella uploads, registrato nella libreria media (titolo e testo
 *   alternativo "Pronostico Casa-Ospite") e messo come immagine in evidenza del pronostico.
 * - Nel post resta _bn_thumb_auto con l'ID dell'allegato e l'ID della partita: serve a sapere
 *   se l'immagine in evidenza e' la nostra, e a rifarla quando la partita cambia.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Percorso locale di un file dentro uploads dal suo URL. '' se non c'e'. */
function bnc_pronostici_local_file( $url ) {
	$url = (string) $url;
	if ( '' === $url ) {
		return '';
	}
	$up   = wp_upload_dir();
	$dir  = trailingslashit( $up['basedir'] );
	$base = trailingslashit( $up['baseurl'] );
	$file = '';
	if ( 0 === strpos( $url, $base ) ) {
		$file = $dir . ltrim( substr( $url, strlen( $base ) ), '/' );
	} elseif ( false !== strpos( $url, '/uploads/' ) ) {
		$file = $dir . ltrim( substr( $url, strpos( $url, '/uploads/' ) + 9 ), '/' );
	}
	return ( '' !== $file && file_exists( $file ) ) ? $file : '';
}

/** Immagine GD da un file (JPEG, PNG, GIF, WebP). null se non si puo' leggere. */
function bnc_pronostici_image( $file ) {
	$info = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $info || empty( $info[2] ) ) {
		return null;
	}
	switch ( (int) $info[2] ) {
		case IMAGETYPE_JPEG:
			return function_exists( 'imagecreatefromjpeg' ) ? imagecreatefromjpeg( $file ) : null;
		case IMAGETYPE_PNG:
			return function_exists( 'imagecreatefrompng' ) ? imagecreatefrompng( $file ) : null;
		case IMAGETYPE_GIF:
			return function_exists( 'imagecreatefromgif' ) ? imagecreatefromgif( $file ) : null;
		case IMAGETYPE_WEBP:
			return function_exists( 'imagecreatefromwebp' ) ? imagecreatefromwebp( $file ) : null;
	}
	return null;
}

/**
 * Perche' l'immagine automatica non si puo' fare: '' se si puo', altrimenti 'sport' (non e'
 * calcio), 'sfondo' (manca lo sfondo) o 'stemmi' (manca lo stemma di una squadra).
 *
 * @param array $ev Riga di bnc_odds_event().
 * @return string
 */
function bnc_pronostici_thumb_state( $ev ) {
	if ( ! is_array( $ev ) || empty( $ev['id'] ) ) {
		return 'sport';
	}
	$sport = strtolower( (string) ( isset( $ev['sport'] ) ? $ev['sport'] : '' ) );
	if ( '' !== $sport && 'football' !== $sport && 'soccer' !== $sport ) {
		return 'sport';
	}

	$sfondo = (int) get_option( 'bnc_pr_sfondo', 0 );
	if ( ! $sfondo || ! get_attached_file( $sfondo ) || ! file_exists( (string) get_attached_file( $sfondo ) ) ) {
		return 'sfondo';
	}

	foreach ( array( 'home', 'away' ) as $lato ) {
		$nome = isset( $ev[ $lato ] ) && function_exists( 'bnc_odds_team' ) ? bnc_odds_team( $ev[ $lato ] ) : ( isset( $ev[ $lato ] ) ? (string) $ev[ $lato ] : '' );
		$url  = ( '' !== $nome && function_exists( 'bnc_fd_crest' ) ) ? (string) bnc_fd_crest( $nome ) : '';
		if ( '' === bnc_pronostici_local_file( $url ) ) {
			return 'stemmi';
		}
	}
	return '';
}

/**
 * Crea l'immagine in evidenza del pronostico con lo sfondo scelto e gli stemmi.
 * Restituisce l'ID dell'allegato, 0 se non ha fatto niente (non calcio, manca sfondo o stemmi,
 * GD assente).
 *
 * @param int   $post_id Articolo del pronostico.
 * @param array $ev      Riga di bnc_odds_event().
 * @return int
 */
function bnc_pronostici_make_thumb( $post_id, $ev ) {
	$post_id = (int) $post_id;
	if ( ! $post_id || '' !== bnc_pronostici_thumb_state( $ev ) ) {
		return 0;
	}
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return 0; // GD non disponibile: si esce senza errori
	}

	$sfondo = (int) get_option( 'bnc_pr_sfondo', 0 );
	$bg     = (string) get_attached_file( $sfondo );
	$casa   = bnc_odds_team( $ev['home'] );
	$ospite = bnc_odds_team( $ev['away'] );
	$f_casa = bnc_pronostici_local_file( (string) bnc_fd_crest( $casa ) );
	$f_osp  = bnc_pronostici_local_file( (string) bnc_fd_crest( $ospite ) );
	if ( '' === $bg || '' === $f_casa || '' === $f_osp ) {
		return 0;
	}

	$w   = 1200;
	$h   = 675;
	$dst = imagecreatetruecolor( $w, $h );
	if ( ! $dst ) {
		return 0;
	}
	imagefilledrectangle( $dst, 0, 0, $w, $h, imagecolorallocate( $dst, 255, 255, 255 ) );

	// Sfondo: ritagliato a riempire (cover), centrato.
	$src = bnc_pronostici_image( $bg );
	if ( ! $src ) {
		imagedestroy( $dst );
		return 0;
	}
	$sw = imagesx( $src );
	$sh = imagesy( $src );
	if ( ! $sw || ! $sh ) {
		imagedestroy( $src );
		imagedestroy( $dst );
		return 0;
	}
	$scala = max( $w / $sw, $h / $sh );
	$cw    = min( $sw, (int) round( $w / $scala ) );
	$ch    = min( $sh, (int) round( $h / $scala ) );
	imagecopyresampled( $dst, $src, 0, 0, (int) floor( ( $sw - $cw ) / 2 ), (int) floor( ( $sh - $ch ) / 2 ), $w, $h, $cw, $ch );
	imagedestroy( $src );

	// Stemmi: alti circa il 45 per cento, uno a sinistra e uno a destra, centrati in verticale.
	$alto = (int) round( $h * 0.45 );
	$posti = array(
		array( 'file' => $f_casa, 'x' => $w * 0.25 ),
		array( 'file' => $f_osp, 'x' => $w * 0.75 ),
	);
	foreach ( $posti as $posto ) {
		$img = bnc_pronostici_image( $posto['file'] );
		if ( ! $img ) {
			continue;
		}
		$iw = imagesx( $img );
		$ih = imagesy( $img );
		if ( ! $iw || ! $ih ) {
			imagedestroy( $img );
			continue;
		}
		$th = $alto;
		$tw = (int) round( $iw * ( $alto / $ih ) );
		if ( $tw > $w * 0.4 ) { // stemmi larghi: si limita la larghezza, non l'altezza
			$tw = (int) round( $w * 0.4 );
			$th = (int) round( $ih * ( $tw / $iw ) );
		}
		imagecopyresampled( $dst, $img, (int) round( $posto['x'] - ( $tw / 2 ) ), (int) round( ( $h - $th ) / 2 ), 0, 0, $tw, $th, $iw, $ih );
		imagedestroy( $img );
	}

	// "VS" grande al centro, bianco con ombra scura, per leggersi su qualsiasi sfondo.
	$font = BETNERO_CORE_DIR . 'assets/fonts/vs-bold.ttf';
	if ( function_exists( 'imagettftext' ) && file_exists( $font ) ) {
		$size = (int) round( $h * 0.16 );
		$box  = imagettfbbox( $size, 0, $font, 'VS' );
		$x    = (int) round( ( $w - ( $box[2] - $box[0] ) ) / 2 - $box[0] );
		$y    = (int) round( ( $h - ( $box[1] - $box[7] ) ) / 2 - $box[7] );
		$ombra = imagecolorallocatealpha( $dst, 0, 0, 0, 60 );
		imagettftext( $dst, $size, 0, $x + 6, $y + 6, $ombra, $font, 'VS' );
		imagettftext( $dst, $size, 0, $x, $y, imagecolorallocate( $dst, 255, 255, 255 ), $font, 'VS' );
	}

	// JPEG qualita' 85 nella cartella uploads.
	$up = wp_upload_dir();
	if ( ! empty( $up['error'] ) || ! is_dir( $up['path'] ) ) {
		imagedestroy( $dst );
		return 0;
	}
	$nome = wp_unique_filename( $up['path'], 'pronostico-' . $post_id . '-' . (int) $ev['id'] . '.jpg' );
	$file = trailingslashit( $up['path'] ) . $nome;
	$ok   = imagejpeg( $dst, $file, 85 );
	imagedestroy( $dst );
	if ( ! $ok || ! file_exists( $file ) ) {
		return 0;
	}

	// Nella libreria media, con titolo e testo alternativo.
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$titolo = 'Pronostico ' . $casa . '-' . $ospite;
	$att    = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $titolo,
			'post_content'   => '',
			'post_excerpt'   => $titolo,
			'post_status'    => 'inherit',
			'guid'           => trailingslashit( $up['url'] ) . $nome,
		),
		$file,
		$post_id,
		true
	);
	if ( ! $att || is_wp_error( $att ) ) {
		wp_delete_file( $file );
		return 0;
	}
	$meta = wp_generate_attachment_metadata( $att, $file );
	if ( is_array( $meta ) ) {
		wp_update_attachment_metadata( $att, $meta );
	}
	update_post_meta( $att, '_wp_attachment_image_alt', $titolo );

	set_post_thumbnail( $post_id, $att );
	update_post_meta(
		$post_id,
		'_bn_thumb_auto',
		array(
			'id'     => (int) $att,
			'evento' => (int) $ev['id'],
		)
	);
	return (int) $att;
}

/**
 * Immagine in evidenza dopo il salvataggio di un pronostico.
 *
 * - Immagine scelta a mano nel modulo: vince sempre, non si genera niente.
 * - Automatica gia' buona (stessa partita, ancora in evidenza): non si rigenera.
 * - Partita cambiata: si rigenera e si cancella dalla libreria la vecchia automatica.
 * - Post senza immagine: si genera.
 *
 * @param int   $post_id Articolo del pronostico.
 * @param array $ev      Riga di bnc_odds_event().
 * @param int   $thumb   ID dell'immagine arrivata dal modulo (0 se nessuna).
 * @return string '' se a posto, altrimenti 'sfondo' o 'stemmi' (avviso giallo).
 */
function bnc_pronostici_thumb_after_save( $post_id, $ev, $thumb ) {
	$post_id = (int) $post_id;
	$thumb   = (int) $thumb;
	$auto    = get_post_meta( $post_id, '_bn_thumb_auto', true );
	$auto    = is_array( $auto ) ? $auto : array();
	$auto_id = isset( $auto['id'] ) ? (int) $auto['id'] : 0;
	$auto_ev = isset( $auto['evento'] ) ? (int) $auto['evento'] : 0;
	$ev_id    = is_array( $ev ) && isset( $ev['id'] ) ? (int) $ev['id'] : 0;
	$corrente = (int) get_post_thumbnail_id( $post_id );

	// 1. Scelta a mano: vince sempre.
	if ( $thumb && $thumb !== $auto_id && wp_attachment_is_image( $thumb ) ) {
		set_post_thumbnail( $post_id, $thumb );
		delete_post_meta( $post_id, '_bn_thumb_auto' );
		return '';
	}

	// 2. Immagine scelta a mano e tolta dal modulo ("Togli"): si toglie, come prima della 0.9.46.
	if ( ! $thumb && $corrente && $corrente !== $auto_id ) {
		delete_post_thumbnail( $post_id );
		$corrente = 0;
	}

	// 3. Automatica gia' in evidenza e stessa partita: niente da fare.
	// "Togli" sull'automatica (modulo con 0) = rifalla: serve dopo aver cambiato lo sfondo.
	if ( $auto_id && $auto_ev === $ev_id && $corrente === $auto_id && $thumb === $auto_id ) {
		return '';
	}

	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return ''; // GD non disponibile: niente immagine automatica e niente avviso (la scelta a mano sopra vale lo stesso)
	}

	// 4. Serve generarla. Se non si puo', si torna il motivo (avviso, salvataggio non bloccato).
	$stato = bnc_pronostici_thumb_state( $ev );
	if ( '' !== $stato ) {
		if ( 'sport' === $stato ) {
			return '';
		}
		return $stato;
	}

	// 5. Si rigenera. La vecchia automatica (partita diversa) esce dalla libreria.
	$id = bnc_pronostici_make_thumb( $post_id, $ev );
	if ( $id && $auto_id && $auto_id !== $id ) {
		wp_delete_attachment( $auto_id, true );
	}
	return '';
}
