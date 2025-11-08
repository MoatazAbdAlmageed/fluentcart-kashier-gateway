<?php

/**
 * Plugin Name:       Kashier Payment Gateway for FluentCart
 * Plugin URI:        https://nakedcatplugins.com/wordpress-plugins/kashier-for-fluentcart/
 * Description:       Secure FluentCart payments with the Kashier payment gateway, offering credit/debit card and local payment options.
 * Version:           0.1.0
 * Author:            Naked Cat Plugins
 * Author URI:        https://nakedcatplugins.com
 * Text Domain:       kashier-fluentcart
 * Requires at least: 6.7
 * Tested up to:      6.9
 * Requires PHP:      7.4
 * Requires Plugins:  fluent-cart
 * License:           GPLv3
 **
 * This file is the main entry point for the plugin, handling dependencies and loading the gateway logic.
 */

namespace NakedCatPlugins\KashierFluentCart;

// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

// Define the core constants for the plugin.
define('KASHIER_FLUENTCART_VERSION', '0.1.0');
define('KASHIER_FLUENTCART_FILE', __FILE__);
define('KASHIER_FLUENTCART_PATH', plugin_dir_path(KASHIER_FLUENTCART_FILE));
define('KASHIER_FLUENTCART_URL', plugin_dir_url(KASHIER_FLUENTCART_FILE));
// Define the minimum required FluentCart version.
define('KASHIER_FLUENTCART_REQ_CORE_VERSION', '1.2.5');

/**
 * Checks if FluentCart is active and handles admin notices if it's not.
 *
 * @return bool True if FluentCart is active and meets version requirement, false otherwise.
 */
function is_fluentcart_ready()
{
    if (defined('FLUENTCART_VERSION') && version_compare(FLUENTCART_VERSION, KASHIER_FLUENTCART_REQ_CORE_VERSION, '>=')) {
        return true;
    }

    // FluentCart is not active or does not meet the version requirement.
    add_action(
        'admin_notices',
        function () {
?>
<div class="notice notice-error">
    <p>
        <?php
                echo wp_kses_post(
                    sprintf(
                        /* translators: %s: Required FluentCart version */
                        esc_html__('Kashier Payment Gateway for FluentCart requires FluentCart version %s or higher to be installed and activated.', 'kashier-fluentcart'),
                        KASHIER_FLUENTCART_REQ_CORE_VERSION
                    )
                );
                ?>
    </p>
</div>
<?php
        }
    );

    return false;
}

/**
 * Loads all necessary files and initializes the gateway.
 */
function init_kashier_gateway()
{
    if (! is_fluentcart_ready()) {
        return;
    }

    // Core classes required for the gateway to function.
    $includes = array(
        'class-kashier-settings.php', // Placeholder
        'class-kashier-api.php',
        'class-kashier-webhook.php',
        'class-kashier-gateway.php', // The main gateway definition
    );

    foreach ($includes as $file) {
        require_once KASHIER_FLUENTCART_PATH . 'includes/' . $file;
    }

    // Register the gateway on the correct hook.
    add_action('fluentcart_init_payment_methods', function () {
        // GatewayManager is loaded by FluentCart, we need to access it via its full namespace
        $manager = new \FluentCart\App\Modules\PaymentMethods\Core\GatewayManager();
        $manager->register_payment_method(new Gateway_Kashier());
    });
}

/**
 * Main plugin setup function, checking dependencies before hooking into FluentCart.
 */
function setup_kashier_plugin()
{
    if (is_fluentcart_ready()) {
        // Load text domain for translations.
        load_plugin_textdomain('kashier-fluentcart', false, basename(KASHIER_FLUENTCART_PATH) . '/languages');

        // Initialize all components.
        init_kashier_gateway();
    }
}

// Hook the main setup function to the 'plugins_loaded' action.
add_action('plugins_loaded', __NAMESPACE__ . '\\setup_kashier_plugin');