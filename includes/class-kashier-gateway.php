<?php

/**
 * Kashier Gateway Class
 *
 * Defines the Kashier Payment Gateway for FluentCart, extending BasePaymentMethod.
 */

namespace NakedCatPlugins\KashierFluentCart;

use FluentCart\App\Modules\PaymentMethods\Core\BasePaymentMethod;
use FluentCart\App\Models\Order;
use FluentCart\App\Helpers\Helper;

// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

/**
 * Class Gateway_Kashier
 */
class Gateway_Kashier extends BasePaymentMethod
{

    /**
     * Gateway ID.
     *
     * @var string
     */
    public $id = 'kashier';

    /**
     * Payment method title.
     *
     * @var string
     */
    public $title = 'Kashier';

    /**
     * Payment method description.
     *
     * @var string
     */
    public $description = 'Pay securely via Kashier using credit/debit cards or various local payment options.';

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();

        // Add hooks for processing payment and handling IPN/webhook callbacks.
        add_action('fluentcart_process_payment_' . $this->id, array($this, 'process_payment'), 10, 2);
        add_action('fluentcart_payment_callback_handler_' . $this->id, array($this, 'handle_ipn_request'));
    }

    /**
     * Defines the settings fields for the Kashier gateway.
     *
     * @return array
     */
    public function get_settings_fields()
    {
        return array(
            'enabled' => array(
                'type'    => 'switcher',
                'label'   => __('Enable Kashier Payment', 'kashier-fluentcart'),
                'help'    => __('Enable/Disable Kashier payment gateway.', 'kashier-fluentcart'),
            ),
            'title' => array(
                'type'    => 'text',
                'label'   => __('Title', 'kashier-fluentcart'),
                'help'    => __('This controls the title which the user sees during checkout.', 'kashier-fluentcart'),
                'default' => $this->title,
            ),
            'description' => array(
                'type'    => 'textarea',
                'label'   => __('Description', 'kashier-fluentcart'),
                'help'    => __('This controls the description which the user sees during checkout.', 'kashier-fluentcart'),
                'default' => $this->description,
            ),
            'merchant_id' => array(
                'type'    => 'text',
                'label'   => __('Merchant ID', 'kashier-fluentcart'),
                'help'    => __('Enter your Kashier Merchant ID (MID).', 'kashier-fluentcart'),
            ),
            'store_secret' => array(
                'type'    => 'password',
                'label'   => __('Store Secret', 'kashier-fluentcart'),
                'help'    => __('Enter your Kashier Store Secret Key.', 'kashier-fluentcart'),
            ),
            'mode' => array(
                'type'    => 'select',
                'label'   => __('Payment Mode', 'kashier-fluentcart'),
                'options' => array(
                    'sandbox' => __('Sandbox (Testing)', 'kashier-fluentcart'),
                    'live'    => __('Live (Production)', 'kashier-fluentcart'),
                ),
                'default' => 'sandbox',
                'help'    => __('Select the payment environment.', 'kashier-fluentcart'),
            ),
        );
    }

    /**
     * Gets the icon URL for the payment method.
     *
     * @return string
     */
    public function get_icon_url()
    {
        // Uses the defined plugin URL constant from kashier-fluentcart.php
        return KASHIER_FLUENTCART_URL . 'assets/images/kashier-logo.png';
    }

    /**
     * Process the payment by redirecting the user to the Kashier payment page.
     *
     * @param Order $order The FluentCart order object.
     * @param array $config The gateway configuration settings.
     * @return array
     */
    public function process_payment($order, $config)
    {
        $merchant_id  = Helper::get_prop($config, 'merchant_id');
        $store_secret = Helper::get_prop($config, 'store_secret');

        if (empty($merchant_id) || empty($store_secret)) {
            return array(
                'status'  => 'error',
                'message' => __('Kashier payment gateway is not configured properly. Please contact the site administrator.', 'kashier-fluentcart'),
            );
        }

        // Defer to the API class to build the redirect URL with the necessary HASH.
        $redirect_url = Kashier_API::get_redirect_url($order, $config);

        return array(
            'status'   => 'success',
            'redirect' => $redirect_url,
        );
    }

    /**
     * Handle the IPN (Instant Payment Notification) or callback request from Kashier.
     *
     * @return void
     */
    public function handle_ipn_request()
    {
        // Get the response data from the request (could be GET or POST depending on Kashier's setup).
        $response_data = array_merge($_GET, $_POST);
        $config = $this->get_settings();

        // Defer to the Webhook class to handle validation and order status update.
        Kashier_Webhook::handle_request($response_data, $config);
    }
}