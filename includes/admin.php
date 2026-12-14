<?php
/**
 * Halaman Plugin > Plugin Hub.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_plugins_page( 'TXDVIL Plugin Hub', 'Plugin Hub', 'install_plugins', 'txdvil-plugin-hub', 'tph_render_page' );
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( TPH_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'plugins.php?page=txdvil-plugin-hub' ) ) . '">Buka Hub</a>' );
		return $links;
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'plugins_page_txdvil-plugin-hub' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'tph-admin', TPH_URL . 'assets/admin.css', array(), TPH_VER );
		wp_enqueue_script( 'tph-admin', TPH_URL . 'assets/admin.js', array(), TPH_VER, true );
		wp_localize_script(
			'tph-admin',
			'TPH',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'tph_run' ),
			)
		);
	}
);

function tph_state_label( $s ) {
	switch ( $s['state'] ) {
		case 'none':
			return '<span class="tph-badge tph-none">Belum terpasang</span>';
		case 'update':
			return '<span class="tph-badge tph-update">Ada update</span>';
		case 'ok':
			return $s['active'] ? '<span class="tph-badge tph-ok">Aktif</span>' : '<span class="tph-badge tph-off">Terpasang, nonaktif</span>';
		default:
			return '<span class="tph-badge tph-unknown">Tidak diketahui</span>';
	}
}

function tph_render_row( $p, $s, $msg = '' ) {
	$is_self = ( TPH_REPO === $p['repo'] );
	ob_start();
	?>
	<tr data-repo="<?php echo esc_attr( $p['repo'] ); ?>" data-state="<?php echo esc_attr( $s['state'] ); ?>" data-active="<?php echo $s['active'] ? '1' : '0'; ?>" data-group="<?php echo esc_attr( $p['group'] ); ?>">
		<th scope="row" class="check-column">
			<?php if ( ! $is_self ) : ?>
				<input type="checkbox" class="tph-pick" value="<?php echo esc_attr( $p['repo'] ); ?>">
			<?php endif; ?>
		</th>
		<td class="tph-name">
			<strong><?php echo esc_html( $p['name'] ); ?></strong>
			<span class="tph-group"><?php echo esc_html( $p['group'] ); ?></span>
			<p class="description"><?php echo esc_html( $p['description'] ); ?></p>
			<a href="https://github.com/<?php echo esc_attr( $p['repo'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $p['repo'] ); ?></a>
		</td>
		<td><?php echo $s['installed'] ? esc_html( $s['version'] ) : '&mdash;'; ?></td>
		<td>
			<?php if ( $s['latest'] ) : ?>
				<a href="<?php echo esc_url( $s['rel_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $s['latest'] ); ?></a>
			<?php else : ?>
				&mdash;
			<?php endif; ?>
		</td>
		<td>
			<?php echo tph_state_label( $s ); // phpcs:ignore ?>
			<?php if ( $s['error'] ) : ?>
				<p class="tph-err"><?php echo esc_html( $s['error'] ); ?></p>
			<?php endif; ?>
			<?php if ( $msg ) : ?>
				<p class="tph-msg"><?php echo esc_html( $msg ); ?></p>
			<?php endif; ?>
		</td>
		<td class="tph-actions">
			<?php if ( 'none' === $s['state'] ) : ?>
				<button type="button" class="button button-primary" data-op="install" data-activate="1">Pasang &amp; aktifkan</button>
				<button type="button" class="button" data-op="install" data-activate="0">Pasang saja</button>
			<?php elseif ( 'update' === $s['state'] ) : ?>
				<button type="button" class="button button-primary" data-op="update" data-activate="0">Perbarui ke <?php echo esc_html( $s['latest'] ); ?></button>
			<?php endif; ?>
			<?php if ( $s['installed'] && ! $s['active'] ) : ?>
				<button type="button" class="button" data-op="activate" data-activate="1">Aktifkan</button>
			<?php endif; ?>
			<button type="button" class="button-link tph-check" data-op="check" data-activate="0">Cek update</button>
		</td>
	</tr>
	<?php
	return ob_get_clean();
}

function tph_render_page() {
	if ( ! current_user_can( 'install_plugins' ) ) {
		wp_die( 'Tidak diizinkan.' );
	}
	$cat    = tph_catalog();
	$groups = array_unique( wp_list_pluck( $cat, 'group' ) );
	$source = get_site_option( 'tph_catalog_source', 'github' );
	$token  = (string) get_site_option( 'tph_token', '' );
	$notice = sanitize_key( $_GET['tph'] ?? '' ); // phpcs:ignore
	?>
	<div class="wrap tph-wrap">
		<h1 class="wp-heading-inline">TXDVIL Plugin Hub</h1>
		<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tph_refresh' ), 'tph_refresh' ) ); ?>">Cek update semua</a>
		<hr class="wp-header-end">

		<?php if ( 'refreshed' === $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p>Katalog dan versi terbaru sudah diambil ulang dari GitHub.</p></div>
		<?php elseif ( 'saved' === $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p>Pengaturan disimpan.</p></div>
		<?php endif; ?>
		<?php if ( 'local' === $source ) : ?>
			<div class="notice notice-warning"><p>Katalog tidak bisa diambil dari GitHub, jadi memakai daftar bawaan plugin. Plugin baru di katalog mungkin belum terlihat.</p></div>
		<?php endif; ?>

		<p>Centang plugin yang dibutuhkan website ini, lalu klik salah satu tombol di bawah. Plugin yang sudah terpasang akan ditimpa dengan versi rilis terbaru; pengaturannya tetap aman.</p>

		<div class="tph-toolbar">
			<label>Kelompok:
				<select id="tph-filter">
					<option value="">Semua</option>
					<?php foreach ( $groups as $g ) : ?>
						<option value="<?php echo esc_attr( $g ); ?>"><?php echo esc_html( $g ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="button" class="button button-primary" id="tph-bulk-install" data-activate="1">Pasang &amp; aktifkan yang dicentang</button>
			<button type="button" class="button" id="tph-bulk-install-only" data-activate="0">Pasang saja yang dicentang</button>
			<button type="button" class="button" id="tph-bulk-update">Perbarui semua yang ada update</button>
			<span id="tph-progress"></span>
		</div>

		<table class="wp-list-table widefat striped tph-table">
			<thead>
				<tr>
					<td class="manage-column check-column"><input type="checkbox" id="tph-all"></td>
					<th>Plugin</th>
					<th>Terpasang</th>
					<th>Terbaru</th>
					<th>Status</th>
					<th>Aksi</th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $cat as $p ) {
					echo tph_render_row( $p, tph_status( $p ) ); // phpcs:ignore
				}
				?>
			</tbody>
		</table>

		<details class="tph-settings">
			<summary>Pengaturan</summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tph_save' ); ?>
				<input type="hidden" name="action" value="tph_save">
				<p>
					<label for="tph_token"><strong>Token GitHub (opsional)</strong></label><br>
					<input type="password" id="tph_token" name="tph_token" class="regular-text" value="<?php echo $token ? '********' : ''; ?>" autocomplete="off">
				</p>
				<p class="description">Tanpa token, GitHub membatasi 60 permintaan per jam per IP server. Biasanya cukup. Isi token (fine-grained, akses baca publik saja) kalau muncul pesan batas akses. Kosongkan untuk menghapus.</p>
				<p class="description">Katalog: <code><?php echo esc_html( tph_catalog_url() ); ?></code></p>
				<?php submit_button( 'Simpan', 'secondary' ); ?>
			</form>
		</details>
	</div>
	<?php
}

add_action(
	'admin_post_tph_refresh',
	function () {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( 'Tidak diizinkan.' );
		}
		check_admin_referer( 'tph_refresh' );
		tph_flush_cache();
		tph_catalog( true );
		delete_site_transient( 'update_plugins' );
		wp_safe_redirect( admin_url( 'plugins.php?page=txdvil-plugin-hub&tph=refreshed' ) );
		exit;
	}
);

add_action(
	'admin_post_tph_save',
	function () {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( 'Tidak diizinkan.' );
		}
		check_admin_referer( 'tph_save' );
		$t = trim( sanitize_text_field( wp_unslash( $_POST['tph_token'] ?? '' ) ) );
		if ( '********' !== $t ) {
			update_site_option( 'tph_token', $t );
			tph_flush_cache();
		}
		wp_safe_redirect( admin_url( 'plugins.php?page=txdvil-plugin-hub&tph=saved' ) );
		exit;
	}
);

add_action(
	'wp_ajax_tph_run',
	function () {
		check_ajax_referer( 'tph_run', 'nonce' );
		if ( ! current_user_can( 'install_plugins' ) && ! current_user_can( 'update_plugins' ) ) {
			wp_send_json_error( array( 'message' => 'Tidak diizinkan.' ), 403 );
		}
		$repo     = sanitize_text_field( wp_unslash( $_POST['repo'] ?? '' ) );
		$op       = sanitize_key( $_POST['op'] ?? '' );
		$activate = ! empty( $_POST['activate'] ) && '0' !== $_POST['activate'];
		if ( ! in_array( $op, array( 'install', 'update', 'activate', 'check' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Aksi tidak dikenal.' ), 400 );
		}
		$cat = tph_catalog();
		if ( ! isset( $cat[ $repo ] ) ) {
			wp_send_json_error( array( 'message' => 'Plugin tidak ada di katalog.' ), 400 );
		}
		if ( 'check' === $op ) {
			// Ambil ulang rilis terbaru plugin ini saja dari GitHub.
			$s = tph_status( $cat[ $repo ], true );
			if ( $s['installed'] ) {
				delete_site_transient( 'update_plugins' ); // halaman Plugins ikut memeriksa ulang.
			}
			if ( $s['error'] ) {
				$msg = 'Gagal cek: ' . $s['error'];
			} elseif ( 'update' === $s['state'] ) {
				$msg = 'Versi ' . $s['latest'] . ' tersedia.';
			} elseif ( 'ok' === $s['state'] ) {
				$msg = 'Sudah versi terbaru.';
			} else {
				$msg = 'Versi terbaru di GitHub: ' . $s['latest'] . '.';
			}
			wp_send_json_success( array( 'row' => tph_render_row( $cat[ $repo ], $s, $msg ) ) );
		}
		@set_time_limit( 300 ); // phpcs:ignore
		$r = tph_run( $repo, $op, $activate );
		$s = tph_status( $cat[ $repo ] );
		if ( is_wp_error( $r ) ) {
			$msg = implode( ' ', (array) $r->get_error_messages() );
			wp_send_json_error( array( 'message' => $msg, 'row' => tph_render_row( $cat[ $repo ], $s, 'Gagal: ' . $msg ) ) );
		}
		$done = array( 'install' => 'Terpasang.', 'update' => 'Diperbarui.', 'activate' => 'Diaktifkan.' );
		wp_send_json_success( array( 'row' => tph_render_row( $cat[ $repo ], $s, $done[ $op ] ) ) );
	}
);
