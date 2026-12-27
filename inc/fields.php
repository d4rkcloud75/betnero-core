<?php
/**
 * Campi degli operatori.
 *
 * Ogni campo e' salvato come meta del post "Operatore" con prefisso "_bn_".
 * Tipi: text, number, yesno, checks, html (editor piccolo), rich (editor
 * completo), image, gallery, url, bool, page, operator.
 *
 * "tipo" indica a quali operatori si applica: casino, scommesse o entrambi.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BNC_POST_TYPE = 'bn_operatore';

/**
 * Gruppi di campi (riquadri nella schermata di modifica).
 */
function bnc_field_groups() {
	return array(
		'tabella'    => 'Dati per tabelle e toplist',
		'multipla'   => 'Bonus multipla',
		'link'       => 'Link',
		'filtri'     => 'Filtri delle tabelle',
		'recensione' => 'Scheda recensione',
	);
}

/**
 * Definizione dei campi.
 *
 * @return array<string,array>
 */
function bnc_fields() {
	static $fields = null;
	if ( null !== $fields ) {
		return $fields;
	}
	$both   = array( 'casino', 'scommesse' );
	$casino = array( 'casino' );
	$sport  = array( 'scommesse' );

	$fields = array(
		/* Tabella */
		'logo'              => array( 'label' => 'Logo', 'type' => 'image', 'tipo' => $both, 'group' => 'tabella' ),
		'bonus'             => array( 'label' => 'Bonus in tabella', 'type' => 'html', 'tipo' => $both, 'group' => 'tabella', 'help' => 'Righe normali in piccolo, titoli (H3, H4...) in grande. Esempio: "Bonus fino a" + titolo "1000€".' ),
		'rating'            => array( 'label' => 'Valutazione (0-5)', 'type' => 'number', 'tipo' => $both, 'group' => 'tabella', 'step' => '0.1', 'min' => 0, 'max' => 5 ),
		'senza_deposito'    => array( 'label' => 'Bonus senza deposito', 'type' => 'yesno', 'tipo' => $casino, 'group' => 'tabella' ),
		'spid'              => array( 'label' => 'Registrazione SPID', 'type' => 'yesno', 'tipo' => $casino, 'group' => 'tabella' ),
		'multipla'          => array( 'label' => 'Bonus multipla', 'type' => 'yesno', 'tipo' => $sport, 'group' => 'tabella' ),
		'bet_builder'       => array( 'label' => 'Offre il Bet Builder', 'type' => 'yesno', 'tipo' => $sport, 'group' => 'tabella', 'help' => 'Con Sì le sue quote di calcio si possono mettere nel tab Bet Builder della schedina. Vuoto vale Sì solo per Eurobet, Betsson, Bgame, Marathonbet e Sisal.' ),
		'parere'            => array( 'label' => "Il parere dell'esperto", 'type' => 'html', 'tipo' => $both, 'group' => 'tabella', 'help' => 'Mostrato sotto la riga nella tabella completa.' ),
		'in_tabella'        => array( 'label' => 'Mostra in tabelle e toplist', 'type' => 'bool', 'tipo' => $both, 'group' => 'tabella', 'default' => '1' ),

		/* Bonus multipla: tabella comparativa a parte, solo per i bookmaker */
		'multipla_eventi'   => array( 'label' => 'Eventi minimi', 'type' => 'text', 'tipo' => $sport, 'group' => 'multipla', 'help' => 'Quanti eventi servono per il bonus. Esempi: "4 eventi", "3-5 eventi".' ),
		'multipla_quota'    => array( 'label' => 'Quota minima', 'type' => 'text', 'tipo' => $sport, 'group' => 'multipla', 'help' => 'La quota minima della giocata. Esempi: "1,20", "1,25 (1,20 fascia mattino)".' ),
		'multipla_iniziale' => array( 'label' => 'Bonus iniziale', 'type' => 'text', 'tipo' => $sport, 'group' => 'multipla', 'help' => 'La maggiorazione di partenza. Esempio: "+6% (4 ev.) / +11% (5 ev.)".' ),
		'multipla_massimo'  => array( 'label' => 'Bonus massimo', 'type' => 'text', 'tipo' => $sport, 'group' => 'multipla', 'help' => 'Esempio: "Fino a +500%". Compilato, il bookmaker entra nella tabella dei bonus multipla.' ),
		// 0.9.172: numeri per il calcolo del bonus nella schedina (file di Andrea dell'11/12)
		'multipla_qmin'     => array( 'label' => 'Quota minima per evento (calcolo)', 'type' => 'number', 'tipo' => $sport, 'group' => 'multipla', 'step' => '0.01', 'min' => 1, 'help' => 'Solo il numero, serve al calcolo nella schedina. Esempio: 1,25.' ),
		'multipla_scala'    => array( 'label' => 'Scala del bonus', 'type' => 'scala', 'tipo' => $sport, 'group' => 'multipla', 'help' => 'Una riga per numero di eventi: eventi = percentuale. Esempio: 5 = 4,5 (vuol dire +4,5% con 5 eventi). Vuota, il bookmaker non compare nel calcolo della schedina.' ),
		'multipla_live'     => array( 'label' => 'Valido anche live', 'type' => 'yesno', 'tipo' => $sport, 'group' => 'multipla' ),
		'multipla_live_nota' => array( 'label' => 'Nota sul live', 'type' => 'text', 'tipo' => $sport, 'group' => 'multipla', 'help' => 'Compare sotto il Sì/No. Esempio: "Pre-match".' ),
		'multipla_nota'     => array( 'label' => 'Caratteristica chiave', 'type' => 'text', 'tipo' => $sport, 'group' => 'multipla', 'help' => 'Una riga sola: è la colonna "Caratteristica" della tabella.' ),

		/* Link */
		'link'              => array( 'label' => 'Link "Vai al sito"', 'type' => 'url', 'tipo' => $both, 'group' => 'link', 'help' => 'Usa i link /visita/... (redirect), così gli adblock non li bloccano.' ),
		'link_blank'        => array( 'label' => 'Apri "Vai al sito" in una nuova scheda', 'type' => 'bool', 'tipo' => $both, 'group' => 'link' ),
		'review_page'       => array( 'label' => 'Pagina recensione', 'type' => 'page', 'tipo' => $both, 'group' => 'link' ),
		'review_url'        => array( 'label' => 'Link recensione (se non è una pagina del sito)', 'type' => 'url', 'tipo' => $both, 'group' => 'link' ),
		'collegato'         => array( 'label' => 'Operatore collegato (stesso marchio, altro tipo)', 'type' => 'operator', 'tipo' => $both, 'group' => 'link', 'help' => 'Serve alla barra in basso per mostrare sia "Bonus casino" sia "Bonus sport".' ),

		/* Filtri */
		'welcome'           => array( 'label' => 'Welcome bonus', 'type' => 'checks', 'tipo' => $casino, 'group' => 'filtri', 'options' => array( '0' => '0€', '100' => '100€', '200' => '200€' ) ),
		'tipologia'         => array( 'label' => 'Tipologia bonus', 'type' => 'checks', 'tipo' => $casino, 'group' => 'filtri', 'options' => array( 'deposito' => 'Bonus sul deposito', 'free_spin' => 'Free spin', 'cashback' => 'Cashback', 'fun_bonus' => 'Fun bonus', 'game_show' => 'Crazy Time / Aviator' ) ),
		'pagamenti'         => array( 'label' => 'Pagamenti', 'type' => 'checks', 'tipo' => $casino, 'group' => 'filtri', 'options' => array( 'paypal' => 'PayPal', 'carte' => 'Visa / Mastercard', 'postepay' => 'PostePay', 'skrill' => 'Skrill', 'neteller' => 'Neteller', 'paysafecard' => 'Paysafecard', 'apple_pay' => 'Apple Pay', 'google_pay' => 'Google Pay', 'bonifico' => 'Bonifico / Trustly', 'contanti' => 'Contanti in punto vendita' ) ),

		/* Scheda recensione */
		'titolo'            => array( 'label' => 'Titolo scheda', 'type' => 'text', 'tipo' => $both, 'group' => 'recensione', 'help' => 'Vuoto = "Recensione" + nome.' ),
		'riepilogo'         => array( 'label' => 'Riepilogo', 'type' => 'html', 'tipo' => $both, 'group' => 'recensione' ),
		'bonus_singolo'     => array( 'label' => 'Bonus (testo esteso)', 'type' => 'html', 'tipo' => $both, 'group' => 'recensione' ),
		'bonus_casino'      => array( 'label' => 'Bonus casino', 'type' => 'html', 'tipo' => $both, 'group' => 'recensione' ),
		'bonus_sport'       => array( 'label' => 'Bonus sport', 'type' => 'html', 'tipo' => $both, 'group' => 'recensione' ),
		'bonus_sport_2'     => array( 'label' => 'Bonus sport (seconda versione)', 'type' => 'html', 'tipo' => $both, 'group' => 'recensione' ),
		'rtp'               => array( 'label' => 'RTP', 'type' => 'text', 'tipo' => $both, 'group' => 'recensione' ),
		'valutazione_cifra' => array( 'label' => 'Valutazione in cifre', 'type' => 'number', 'tipo' => $both, 'group' => 'recensione', 'step' => '0.1' ),
		'gallery_sito'      => array( 'label' => 'Immagini del sito', 'type' => 'gallery', 'tipo' => $both, 'group' => 'recensione' ),
		'gallery_app'       => array( 'label' => "Immagini dell'app", 'type' => 'gallery', 'tipo' => $both, 'group' => 'recensione' ),
		'recensione'        => array( 'label' => 'La nostra recensione', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'pro'               => array( 'label' => 'Punti di forza', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'contro'            => array( 'label' => 'Difetti', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'panoramica'        => array( 'label' => 'Panoramica', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'i_bonus'           => array( 'label' => 'I bonus', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'palinsesto'        => array( 'label' => 'Palinsesto', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'metodi'            => array( 'label' => 'Metodi di deposito e pagamento', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'esperienza'        => array( 'label' => 'Esperienza clienti', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'faq'               => array( 'label' => 'FAQ', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
		'conclusione'       => array( 'label' => 'Conclusione', 'type' => 'rich', 'tipo' => $both, 'group' => 'recensione' ),
	);
	return $fields;
}

/**
 * Tipo dell'operatore: "casino" o "scommesse".
 */
function bnc_tipo( $post_id ) {
	$t = get_post_meta( $post_id, '_bn_tipo', true );
	return 'scommesse' === $t ? 'scommesse' : 'casino';
}

/**
 * Valore grezzo di un campo.
 */
function bnc_get( $post_id, $key ) {
	$f = bnc_fields();
	$v = get_post_meta( $post_id, '_bn_' . $key, true );
	if ( '' === $v && isset( $f[ $key ]['default'] ) && ! metadata_exists( 'post', $post_id, '_bn_' . $key ) ) {
		$v = $f[ $key ]['default'];
	}
	if ( isset( $f[ $key ] ) && in_array( $f[ $key ]['type'], array( 'checks', 'gallery' ), true ) ) {
		return is_array( $v ) ? array_values( array_filter( array_map( 'strval', $v ), 'strlen' ) ) : array();
	}
	return $v;
}

/**
 * Pulisce un valore in base al tipo di campo.
 */
function bnc_sanitize( $key, $value ) {
	$f = bnc_fields();
	if ( ! isset( $f[ $key ] ) ) {
		return '';
	}
	switch ( $f[ $key ]['type'] ) {
		case 'number':
			$value = str_replace( ',', '.', trim( (string) $value ) );
			return is_numeric( $value ) ? (string) ( 0 + $value ) : '';
		case 'yesno':
			return in_array( $value, array( 'Sì', 'No' ), true ) ? $value : '';
		case 'checks':
			$opts = array_keys( $f[ $key ]['options'] );
			return array_values( array_intersect( array_map( 'strval', (array) $value ), array_map( 'strval', $opts ) ) );
		case 'gallery':
			return array_values( array_filter( array_map( 'absint', is_array( $value ) ? $value : explode( ',', (string) $value ) ) ) );
		case 'image':
		case 'page':
		case 'operator':
			return (string) absint( $value );
		case 'bool':
			return $value ? '1' : '0';
		case 'url':
			$value = trim( (string) $value );
			return ( '' !== $value && '/' === $value[0] ) ? esc_url_raw( home_url( $value ) ) : esc_url_raw( $value );
		case 'html':
		case 'rich':
			return wp_kses_post( (string) $value );
		case 'scala':
			return implode( "\n", array_map( function ( $r ) {
				return $r[0] . ' = ' . $r[1];
			}, bnc_multipla_scala_parse( $value ) ) );
		default:
			return sanitize_text_field( (string) $value );
	}
}

/**
 * Salva un campo (valori vuoti: il meta viene rimosso, tranne i booleani).
 */
function bnc_set( $post_id, $key, $value ) {
	$value = bnc_sanitize( $key, $value );
	$f     = bnc_fields();
	if ( ( is_array( $value ) && empty( $value ) ) || ( '' === $value ) || ( '0' === $value && 'bool' !== $f[ $key ]['type'] ) ) {
		delete_post_meta( $post_id, '_bn_' . $key );
		return;
	}
	update_post_meta( $post_id, '_bn_' . $key, $value );
}

/**
 * 0.9.172: righe "eventi = percentuale" della scala del bonus multipla => [ [eventi, percentuale], ... ] in ordine.
 * Accetta anche "5: 4,5%" o "5 4.5".
 */
function bnc_multipla_scala_parse( $value ) {
	$out = array();
	preg_match_all( '/^\s*(\d{1,2})\s*[=:;\s]\s*(\d+(?:[.,]\d+)?)\s*%?\s*$/m', (string) $value, $m, PREG_SET_ORDER );
	foreach ( $m as $r ) {
		$n = (int) $r[1];
		if ( $n >= 2 && $n <= 40 ) {
			$out[ $n ] = array( $n, (string) ( 0 + str_replace( ',', '.', $r[2] ) ) );
		}
	}
	ksort( $out );
	return array_values( $out );
}
