<?php
/**
 * Katalog dan info rilis dari GitHub.
 */

defined( 'ABSPATH' ) || exit;

/** Alamat catalog.json (bisa diganti lewat filter atau konstanta di wp-config.php). */
function tph_catalog_url() {
	$url = defined( 'TPH_CATALOG_URL' ) ? TPH_CATALOG_URL : 'https://raw.githubusercontent.com/' . TPH_REPO . '/main/catalog.json';
	return apply_filters( 'tph_catalog_url', $url );
}

function tph_http_headers( $accept = 'application/vnd.github+json' ) {
	$h = array(
		'Accept'     => $accept,
		'User-Agent' => 'txdvil-plugin-hub/' . TPH_VER . '; ' . home_url(),
	);
	$token = trim( (string) get_site_option( 'tph_token', '' ) );
	if ( '' !== $token ) {
		$h['Authorization'] = 'Bearer ' . $token;
	}
	return $h;
}

/** Ubah isi JSON katalog jadi daftar entri yang valid. */
function tph_parse_catalog( $json ) {
	$j   = json_decode( (string) $json, true );
	$out = array();
	foreach ( (array) ( $j['plugins'] ?? array() ) as $p ) {
		$repo = trim( (string) ( $p['repo'] ?? '' ) );
		if ( ! preg_match( '#^[\w.-]+/[\w.-]+$#', $repo ) ) {
			continue;
		}
		$folder = sanitize_file_name( (string) ( $p['folder'] ?? basename( $repo ) ) );
		$file   = sanitize_file_name( (string) ( $p['file'] ?? $folder . '.php' ) );
		$out[ $repo ] = array(
			'repo'        => $repo,
			'folder'      => $folder,
			'file'        => $file,
			'name'        => (string) ( $p['name'] ?? $folder ),
			'group'       => (string) ( $p['group'] ?? 'Lainnya' ),
			'description' => (string) ( $p['description'] ?? '' ),
		);
	}
	return $out;
}

/**
 * Katalog plugin. Diambil dari GitHub (cache 12 jam), cadangan: catalog.json bawaan.
 * @return array repo => entri
 */
function tph_catalog( $force = false ) {
	$key = 'tph_catalog';
	if ( ! $force ) {
		$c = get_site_transient( $key );
		if ( is_array( $c ) && $c ) {
			return $c;
		}
	}
	$list = array();
	$res  = wp_remote_get( add_query_arg( 't', time(), tph_catalog_url() ), array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'txdvil-plugin-hub/' . TPH_VER ) ) );
	if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
		$list = tph_parse_catalog( wp_remote_retrieve_body( $res ) );
	}
	if ( $list ) {
		update_site_option( 'tph_catalog_source', 'github' );
		set_site_transient( $key, $list, 12 * HOUR_IN_SECONDS );
		return $list;
	}
	// Cadangan: file bawaan plugin. Dicoba lagi ke GitHub 30 menit kemudian.
	$local = file_exists( TPH_DIR . 'catalog.json' ) ? file_get_contents( TPH_DIR . 'catalog.json' ) : ''; // phpcs:ignore
	$list  = tph_parse_catalog( $local );
	update_site_option( 'tph_catalog_source', 'local' );
	set_site_transient( $key, $list, 30 * MINUTE_IN_SECONDS );
	return $list;
}

/**
 * Rilis terbaru sebuah repo, di-cache 6 jam.
 * @return array { version, package, url, notes, published } atau array( 'error' => '...' )
 */
function tph_release( $repo, $force = false ) {
	$key = 'tph_rel_' . md5( $repo );
	if ( ! $force ) {
		$c = get_site_transient( $key );
		if ( is_array( $c ) ) {
			return $c;
		}
	}
	$res = wp_remote_get(
		'https://api.github.com/repos/' . $repo . '/releases/latest',
		array( 'timeout' => 15, 'headers' => tph_http_headers() )
	);
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	if ( 200 !== $code ) {
		if ( is_wp_error( $res ) ) {
			$msg = $res->get_error_message();
		} elseif ( 404 === $code ) {
			$msg = 'Belum ada rilis (atau repo private/tidak ada).';
		} elseif ( 403 === $code || 429 === $code ) {
			$msg = 'Batas akses GitHub API tercapai. Coba lagi nanti atau isi token di Pengaturan.';
		} else {
			$msg = 'HTTP ' . $code;
		}
		$info = array( 'error' => $msg );
		set_site_transient( $key, $info, 30 * MINUTE_IN_SECONDS );
		return $info;
	}
	$j       = json_decode( wp_remote_retrieve_body( $res ), true );
	$package = '';
	foreach ( (array) ( $j['assets'] ?? array() ) as $a ) {
		if ( preg_match( '/\.zip$/i', (string) ( $a['name'] ?? '' ) ) ) {
			$package = (string) $a['browser_download_url'];
			break;
		}
	}
	$info = array(
		'version'   => ltrim( (string) ( $j['tag_name'] ?? '' ), 'vV' ),
		'package'   => $package ? $package : (string) ( $j['zipball_url'] ?? '' ),
		'url'       => (string) ( $j['html_url'] ?? 'https://github.com/' . $repo . '/releases' ),
		'notes'     => (string) ( $j['body'] ?? '' ),
		'published' => (string) ( $j['published_at'] ?? '' ),
	);
	if ( '' === $info['version'] || '' === $info['package'] ) {
		$info = array( 'error' => 'Rilis tidak berisi versi atau file zip.' );
	}
	set_site_transient( $key, $info, 6 * HOUR_IN_SECONDS );
	return $info;
}

/** Hapus semua cache katalog dan rilis. */
function tph_flush_cache() {
	delete_site_transient( 'tph_catalog' );
	foreach ( tph_catalog() as $repo => $p ) {
		delete_site_transient( 'tph_rel_' . md5( $repo ) );
	}
	delete_site_transient( 'tph_catalog' );
}
