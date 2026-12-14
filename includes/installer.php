<?php
/**
 * Pasang / perbarui / aktifkan plugin dari katalog.
 */

defined( 'ABSPATH' ) || exit;

function tph_load_admin_files() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
}

/**
 * Cari plugin katalog di antara plugin yang terpasang.
 * Cocok kalau "folder/file" sama, atau nama file utamanya sama (misal folder-nya beda).
 * @return string basename ("folder/file.php") atau ''.
 */
function tph_installed_basename( $p ) {
	tph_load_admin_files();
	$all  = get_plugins();
	$want = $p['folder'] . '/' . $p['file'];
	if ( isset( $all[ $want ] ) ) {
		return $want;
	}
	foreach ( $all as $base => $data ) {
		if ( false !== strpos( $base, '/' ) && basename( $base ) === $p['file'] ) {
			return $base;
		}
	}
	return '';
}

/** Status lengkap satu plugin katalog. */
function tph_status( $p, $force = false ) {
	tph_load_admin_files();
	$base = tph_installed_basename( $p );
	$all  = get_plugins();
	$rel  = tph_release( $p['repo'], $force );
	$s    = array(
		'basename'  => $base,
		'installed' => '' !== $base,
		'version'   => $base ? (string) ( $all[ $base ]['Version'] ?? '' ) : '',
		'active'    => $base ? is_plugin_active( $base ) : false,
		'latest'    => $rel['version'] ?? '',
		'rel_url'   => $rel['url'] ?? 'https://github.com/' . $p['repo'] . '/releases',
		'error'     => $rel['error'] ?? '',
	);
	if ( ! $s['installed'] ) {
		$s['state'] = $s['latest'] ? 'none' : 'unknown';
	} elseif ( ! $s['latest'] ) {
		$s['state'] = 'unknown';
	} elseif ( version_compare( $s['latest'], $s['version'], '>' ) ) {
		$s['state'] = 'update';
	} else {
		$s['state'] = 'ok';
	}
	return $s;
}

/* Saat Hub memasang plugin: pastikan nama folder hasil ekstrak sesuai tujuan. */
add_filter(
	'upgrader_source_selection',
	function ( $source, $remote_source ) {
		global $wp_filesystem;
		if ( empty( $GLOBALS['tph_target_folder'] ) || is_wp_error( $source ) ) {
			return $source;
		}
		$want = trailingslashit( $remote_source ) . $GLOBALS['tph_target_folder'] . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $want ) ) {
			return $source;
		}
		if ( untrailingslashit( $source ) === untrailingslashit( $remote_source ) ) {
			return new WP_Error( 'tph_layout', 'Isi zip tidak berada dalam satu folder plugin.' );
		}
		if ( $wp_filesystem && $wp_filesystem->move( $source, $want, true ) ) {
			return $want;
		}
		return new WP_Error( 'tph_rename', 'Gagal mengganti nama folder plugin menjadi ' . $GLOBALS['tph_target_folder'] . '.' );
	},
	9,
	2
);

/**
 * Jalankan aksi.
 * @param string $repo     Repo dari katalog.
 * @param string $op       install | update | activate
 * @param bool   $activate Aktifkan setelah dipasang.
 * @return true|WP_Error
 */
function tph_run( $repo, $op, $activate = false ) {
	$cat = tph_catalog();
	if ( ! isset( $cat[ $repo ] ) ) {
		return new WP_Error( 'tph_unknown', 'Plugin tidak ada di katalog.' );
	}
	$p = $cat[ $repo ];
	tph_load_admin_files();
	$base = tph_installed_basename( $p );

	if ( 'activate' === $op ) {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return new WP_Error( 'tph_cap', 'Anda tidak boleh mengaktifkan plugin.' );
		}
		if ( ! $base ) {
			return new WP_Error( 'tph_missing', 'Plugin belum terpasang.' );
		}
		$r = activate_plugin( $base );
		return is_wp_error( $r ) ? $r : true;
	}

	if ( 'install' === $op && $base ) {
		$op = 'update'; // sudah ada: timpa saja dengan versi terbaru.
	}
	if ( 'update' === $op && ! $base ) {
		$op = 'install';
	}
	$cap = 'install' === $op ? 'install_plugins' : 'update_plugins';
	if ( ! current_user_can( $cap ) ) {
		return new WP_Error( 'tph_cap', 'Anda tidak punya izin untuk aksi ini.' );
	}

	$rel = tph_release( $repo, true );
	if ( ! empty( $rel['error'] ) ) {
		return new WP_Error( 'tph_release', $rel['error'] );
	}
	if ( 'update' === $op && $base ) {
		$all = get_plugins();
		$cur = (string) ( $all[ $base ]['Version'] ?? '' );
		if ( $cur && version_compare( $rel['version'], $cur, '<=' ) ) {
			return true; // sudah terbaru.
		}
	}

	if ( ! WP_Filesystem() ) {
		return new WP_Error( 'tph_fs', 'WordPress tidak bisa menulis ke folder plugin secara langsung (butuh FTP). Atur FS_METHOD "direct" atau kredensial FTP di wp-config.php.' );
	}

	$was_active                    = $base ? is_plugin_active( $base ) : false;
	$GLOBALS['tph_target_folder']  = $base ? dirname( $base ) : $p['folder'];
	$skin                          = new WP_Ajax_Upgrader_Skin();
	$up                            = new Plugin_Upgrader( $skin );
	$result                        = $up->install( $rel['package'], array( 'overwrite_package' => (bool) $base ) );
	$GLOBALS['tph_target_folder']  = '';

	if ( is_wp_error( $result ) ) {
		return $result;
	}
	if ( $skin->get_errors()->has_errors() ) {
		return new WP_Error( 'tph_upgrader', $skin->get_error_messages() );
	}
	if ( ! $result ) {
		return new WP_Error( 'tph_failed', 'Pemasangan gagal (tanpa pesan dari WordPress).' );
	}

	wp_clean_plugins_cache( true );
	delete_site_transient( 'update_plugins' );
	$new_base = tph_installed_basename( $p );
	if ( ! $new_base ) {
		return new WP_Error( 'tph_missing', 'File ' . $p['file'] . ' tidak ditemukan setelah dipasang.' );
	}
	if ( ( $activate || $was_active ) && ! is_plugin_active( $new_base ) && current_user_can( 'activate_plugins' ) ) {
		$r = activate_plugin( $new_base );
		if ( is_wp_error( $r ) ) {
			return new WP_Error( 'tph_activate', 'Terpasang, tapi gagal diaktifkan: ' . $r->get_error_message() );
		}
	}
	return true;
}
