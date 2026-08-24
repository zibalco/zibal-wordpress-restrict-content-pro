<?php
/*
Plugin Name: درگاه پرداخت زیبال برای Restrict Content Pro
Version: 2.0.3
Requires at least: 4.0
Requires PHP: 5.6
Description: درگاه پرداخت <a href="http://www.zibal.ir/" target="_blank"> زیبال </a> برای افزونه Restrict Content Pro
Plugin URI: https://docs.zibal.ir
Author: zibal
Author URI: http://zibal.ir
*/

if (!defined('ABSPATH')) {
    exit;
}

define('RCP_ZIBAL_PLUGIN_FILE', __FILE__);
define('RCP_ZIBAL_PLUGIN_DIR', dirname(__FILE__) . '/');

if (!defined('RCP_ZIBAL_OUTPUT_BUFFER_STARTED')) {
    define('RCP_ZIBAL_OUTPUT_BUFFER_STARTED', true);
    if (!headers_sent()) {
        ob_start();
    }
}

require_once RCP_ZIBAL_PLUGIN_DIR . 'includes/class-zibal-session.php';
require_once RCP_ZIBAL_PLUGIN_DIR . 'includes/class-rcp-zibal-gateway.php';
require_once RCP_ZIBAL_PLUGIN_DIR . 'includes/functions-rcp-zibal.php';

new RCP_Zibal();
