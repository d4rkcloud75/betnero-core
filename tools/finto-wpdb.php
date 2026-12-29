<?php
// $wpdb di prova sopra un MySQL vero (BNC_DB = percorso del socket, database "t").
class Finto_Wpdb {
	public $prefix = 'wp_';
	public $db;
	function __construct() {
		$this->db = new mysqli( 'localhost', 'root', '', 't', 0, getenv( 'BNC_DB' ) );
	}
	function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
	function prepare( $s, ...$a ) {
		$i = 0;
		return preg_replace_callback( '/%[dsf]/', function ( $m ) use ( &$i, $a ) {
			$v = $a[ $i++ ];
			return '%d' === $m[0] ? (string) (int) $v : ( '%f' === $m[0] ? sprintf( '%F', $v ) : "'" . $this->db->real_escape_string( (string) $v ) . "'" );
		}, $s );
	}
	function query( $q ) { $this->db->query( $q ); return $this->db->affected_rows; }
	function get_results( $q ) { return $this->db->query( $q )->fetch_all( MYSQLI_ASSOC ); }
	function get_row( $q ) { return $this->db->query( $q )->fetch_assoc(); }
	function get_var( $q ) { $r = $this->db->query( $q )->fetch_row(); return $r ? $r[0] : null; }
	function dati( $d, $g ) {
		return implode( $g, array_map( function ( $k, $v ) { return $k . ' = ' . $this->prepare( '%s', $v ); }, array_keys( $d ), $d ) );
	}
	function insert( $t, $d ) { try { return $this->query( "INSERT INTO $t SET " . $this->dati( $d, ', ' ) ); } catch ( Exception $e ) { return false; } }
	function replace( $t, $d ) { return $this->query( "REPLACE INTO $t SET " . $this->dati( $d, ', ' ) ); }
	function update( $t, $d, $w ) { return $this->query( "UPDATE $t SET " . $this->dati( $d, ', ' ) . ' WHERE ' . $this->dati( $w, ' AND ' ) ); }
	function delete( $t, $w ) { return $this->query( "DELETE FROM $t WHERE " . $this->dati( $w, ' AND ' ) ); }
}
