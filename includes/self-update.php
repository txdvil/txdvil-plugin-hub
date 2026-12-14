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
