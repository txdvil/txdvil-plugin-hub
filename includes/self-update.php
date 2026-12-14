<?php
/**
 * Hub memperbarui dirinya sendiri lewat halaman Plugin / Pembaruan WordPress.
 * Plugin lain di katalog sudah punya updater sendiri, jadi tidak disisipkan di sini.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'pre_set_site_transient_update_plugins',
	function ( $t ) {
		if ( ! is_object( $t ) ) {
			return $t;
		}
		$base = plugin_basename( TPH_FILE );
		$info = tph_release( TPH_REPO );
		$item = (object) array(
			'id'          => 'github.com/' . TPH_REPO,
			'slug'        => 'txdvil-plugin-hub',
			'plugin'      => $base,
			'new_version' => empty( $info['error'] ) ? $info['version'] : TPH_VER,
			'url'         => 'https://github.com/' . TPH_REPO,
			'package'     => empty( $info['error'] ) ? $info['package'] : '',
		);
		if ( empty( $info['error'] ) && version_compare( $info['version'], TPH_VER, '>' ) ) {
			$t->response[ $base ] = $item;
		} else {
			unset( $t->response[ $base ] );
			$t->no_update[ $base ] = $item;
		}
		return $t;
	}
);

add_filter(
	'plugins_api',
	function ( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || 'txdvil-plugin-hub' !== ( $args->slug ?? '' ) ) {
			return $res;
		}
		$info = tph_release( TPH_REPO );
		$ok   = empty( $info['error'] );
		return (object) array(
			'name'          => 'TXDVIL Plugin Hub',
			'slug'          => 'txdvil-plugin-hub',
			'version'       => $ok ? $info['version'] : TPH_VER,
			'author'        => 'TXDVIL',
			'homepage'      => 'https://github.com/' . TPH_REPO,
			'download_link' => $ok ? $info['package'] : '',
			'last_updated'  => $ok ? $info['published'] : '',
			'sections'      => array(
				'changelog' => $ok && $info['notes'] ? wpautop( esc_html( $info['notes'] ) ) : 'Lihat <a href="https://github.com/' . TPH_REPO . '/releases">GitHub Releases</a>.',
			),
		);
	},
	10,
	3
);

/* Update lewat halaman Plugin biasa: pastikan foldernya tetap "txdvil-plugin-hub". */
add_filter(
	'upgrader_source_selection',
	function ( $source, $remote_source, $upgrader, $extra = array() ) {
		global $wp_filesystem;
		if ( ( $extra['plugin'] ?? '' ) !== plugin_basename( TPH_FILE ) || is_wp_error( $source ) ) {
			return $source;
		}
		$want = trailingslashit( $remote_source ) . dirname( plugin_basename( TPH_FILE ) ) . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $want ) ) {
			return $source;
		}
		if ( $wp_filesystem && $wp_filesystem->move( $source, $want, true ) ) {
			return $want;
		}
		return $source;
	},
	10,
	4
);

/* Tautan "Cek update" di baris Hub pada halaman Plugins. */
add_filter(
	'plugin_action_links_' . plugin_basename( TPH_FILE ),
	function ( $links ) {
		if ( current_user_can( 'update_plugins' ) ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=tph_check_self' ), 'tph_check_self' );
			$links[] = '<a href="' . esc_url( $url ) . '">Cek update</a>';
		}
		return $links;
	},
	20
);

add_action(
	'admin_post_tph_check_self',
	function () {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( 'Tidak diizinkan.' );
		}
		check_admin_referer( 'tph_check_self' );
		$info = tph_release( TPH_REPO, true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		if ( ! empty( $info['error'] ) ) {
			$r = array( 'tph_self' => 'error' );
		} elseif ( version_compare( $info['version'], TPH_VER, '>' ) ) {
			$r = array( 'tph_self' => 'update', 'tph_ver' => rawurlencode( $info['version'] ) );
		} else {
			$r = array( 'tph_self' => 'ok' );
		}
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'plugins.php' );
		wp_safe_redirect( add_query_arg( $r, remove_query_arg( array( 'tph_self', 'tph_ver' ), $back ) ) );
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		if ( empty( $_GET['tph_self'] ) || ! current_user_can( 'update_plugins' ) ) { // phpcs:ignore
			return;
		}
		$s    = sanitize_key( $_GET['tph_self'] ); // phpcs:ignore
		$v    = sanitize_text_field( wp_unslash( $_GET['tph_ver'] ?? '' ) ); // phpcs:ignore
		$base = plugin_basename( TPH_FILE );
		if ( 'update' === $s ) {
			$url = wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $base ) ), 'upgrade-plugin_' . $base );
			echo '<div class="notice notice-warning"><p><strong>TXDVIL Plugin Hub ' . esc_html( $v ) . '</strong> tersedia (terpasang ' . esc_html( TPH_VER ) . '). <a class="button button-primary" href="' . esc_url( $url ) . '">Perbarui sekarang</a></p></div>';
		} elseif ( 'ok' === $s ) {
			echo '<div class="notice notice-success is-dismissible"><p>TXDVIL Plugin Hub sudah versi terbaru (' . esc_html( TPH_VER ) . ').</p></div>';
		} else {
			$info = tph_release( TPH_REPO );
			echo '<div class="notice notice-error"><p>Gagal cek update TXDVIL Plugin Hub: ' . esc_html( $info['error'] ?? 'tidak bisa menghubungi GitHub' ) . '</p></div>';
		}
	}
);
