<?php
/**
 * Plugin Name:       TXDVIL Plugin Hub
 * Plugin URI:        https://github.com/txdvil/txdvil-plugin-hub
 * Description:       Katalog plugin TXDVIL di GitHub. Pilih plugin yang mau dipasang atau diperbarui langsung dari GitHub Releases, tanpa upload zip.
 * Version:           1.0.0
 * Requires at least: 5.5
 * Requires PHP:      7.4
 * Author:            TXDVIL
 * License:           GPL-2.0-or-later
 * Text Domain:       txdvil-plugin-hub
 */

defined( 'ABSPATH' ) || exit;

define( 'TPH_VER', '1.0.0' );
define( 'TPH_FILE', __FILE__ );
define( 'TPH_DIR', plugin_dir_path( __FILE__ ) );
define( 'TPH_URL', plugin_dir_url( __FILE__ ) );
define( 'TPH_REPO', 'txdvil/txdvil-plugin-hub' );

require_once TPH_DIR . 'includes/github.php';
require_once TPH_DIR . 'includes/installer.php';
require_once TPH_DIR . 'includes/self-update.php';
require_once TPH_DIR . 'includes/admin.php';
