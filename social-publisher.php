<?php
/**
 * Plugin Name: Social Publisher
 * Plugin URI: https://github.com/josecarlosnieto91/social-publisher
 * Description: Publica automáticamente entradas de WordPress en redes sociales. Extensible por canales.
 * Version: 1.1.0
 * Requires PHP: 8.0
 * Requires at least: 6.0
 * Author: José Carlos Nieto Ramos
 * Author URI: https://biodevas.org
 * License: GPL v2 or later
 * Text Domain: social-publisher
 *
 * @package SocialPublisher
 */

defined('ABSPATH') || exit;

define('SP_VERSION', '1.0.0');
define('SP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SP_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once SP_PLUGIN_DIR . 'includes/class-plugin.php';

function social_publisher(): SocialPublisher\Plugin {
    static $instance = null;
    if (null === $instance) {
        $instance = new SocialPublisher\Plugin();
    }
    return $instance;
}

social_publisher();
