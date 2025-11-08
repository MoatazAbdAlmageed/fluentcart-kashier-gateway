<?php
/**
 * Kashier API Handler Class
 *
 * Handles HASH generation and building the Kashier payment redirect URL.
 */

namespace NakedCatPlugins\KashierFluentCart;

use FluentCart\App\Models\Order;
use FluentCart\App\Helpers\Helper;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Kashier_API
 */
class Kashier_API {

	/**
	 * Generates the SHA-256 HASH signature required by Kashier.
	 *
	 * @param string $merchant_id The Merchant ID.
	 * @param int    $order_id The FluentCart Order ID.
	 * @param float  $amount The total amount (formatted to 2 decimal places).
	 * @param string $currency The currency code (e.g., 'EGP', 'USD').
	 * @param string $secret_key The store secret key.
	 * @return string The generated HASH.
	 */
	public static function generate_hash( $merchant_id, $order_id, $amount, $currency, $secret_key ) {
		// NOTE: The sequence of fields for Kashier HASH calculation MUST be verified against
		// Kashier's official documentation. This is the common formula.
		$string_to_hash = $merchant_id . $order_id . $amount . $currency . $secret_key;
		return hash( 'sha256', $string_to_hash );
	}

	/**
	 * Prepares and returns the redirect URL to the Kashier payment page.
	 *
	 * @param Order $order The FluentCart Order object.
	 * @param array $config The gateway configuration.
	 * @return string The complete redirect URL.
	 */
	public static function get_redirect_url( $order, $config ) {
		$mode         = Helper::get_prop( $config, 'mode', 'sandbox' );
		$merchant_id  = Helper::get_prop( $config, 'merchant_id' );
		$store_secret = Helper::get_prop( $config, 'store_secret' );
		$total_amount = $order->get_total();
		$currency     = strtoupper( $order->get_currency() );
		$order_id     = $order->id;

		// Amount must be formatted correctly to 2 decimal places.
		$formatted_amount = number_format( $total_amount, 2, '.', '' );

		// Define the base URL for the Kashier redirect.
		$base_url = ( 'sandbox' === $mode )
			? 'https://sandbox.kashier.io/payment/checkout/'
			: 'https://kashier.io/payment/checkout/';

		// The Callback URL is where Kashier sends the user back after payment.
		// We use the FluentCart native callback URL for the 'kashier' gateway ID.
		$callback_url = \fluentcart_get_payment_callback_url( 'kashier' );

		// 1. Generate HASH
		$hash = self::generate_hash( $merchant_id, $order_id, $formatted_amount, $currency, $store_secret );

		// 2. Build the Request Parameters
		$params = array(
			'merchantId'          => $merchant_id,
			'merchantOrderId'     => $order_id,
			'currency'            => $currency,
			'amount'              => $formatted_amount,
			'hash'                => $hash,
			'display'             => 'page',
			'paymentMethods'      => 'card,cash', // Default: Card and Cash (Fawry/Masary/etc.)
			'txn_mode'            => 'pay',
			'merchantWebsiteUrl'  => site_url(),

			// Customer data.
			'customerName'        => $order->get_billing_full_name(),
			'customerEmail'       => $order->get_billing_email(),
			'customerMobile'      => $order->get_billing_phone(),

			// URLs.
			'successRedirect'     => $callback_url,
			'failRedirect'        => $callback_url,
			'webhookUrl'          => $callback_url,
		);

		// 3. Prepare Redirect URL
		return $base_url . '?' . http_build_query( $params );
	}
}