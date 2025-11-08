<?php
/**
 * Kashier Webhook Handler Class
 *
 * Handles the IPN/Callback requests from Kashier, performing validation and order updates.
 */

namespace NakedCatPlugins\KashierFluentCart;

use FluentCart\App\Models\Order;
use FluentCart\App\Helpers\Helper;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Kashier_Webhook
 */
class Kashier_Webhook {

	/**
	 * Processes the callback request data to update the FluentCart order status.
	 *
	 * @param array $response_data The data received from Kashier (GET or POST).
	 * @param array $config The gateway configuration settings.
	 * @return void
	 */
	public static function handle_request( $response_data, $config ) {
		$order_id      = sanitize_text_field( Helper::get_prop( $response_data, 'merchantOrderId' ) );
		$status        = sanitize_text_field( Helper::get_prop( $response_data, 'paymentStatus' ) ); // E.g., 'SUCCESS', 'FAILED'.
		$response_hash = sanitize_text_field( Helper::get_prop( $response_data, 'hash' ) );
		$txn_id        = sanitize_text_field( Helper::get_prop( $response_data, 'kashier_txn_id' ) );

		if ( ! $order_id ) {
			// No order ID found, might be an invalid request.
			wp_send_json_error( array( 'message' => 'Invalid request: Missing merchantOrderId.' ), 400 );
			return;
		}

		$order = ( new Order() )->find( $order_id );

		if ( ! $order ) {
			// Order not found.
			wp_send_json_error( array( 'message' => 'Order not found.' ), 404 );
			return;
		}

		$store_secret = Helper::get_prop( $config, 'store_secret' );
		$merchant_id  = Helper::get_prop( $config, 'merchant_id' );
		$currency     = strtoupper( $order->get_currency() );
		$total_amount = $order->get_total();

		// Amount must be formatted correctly to 2 decimal places for HASH validation.
		$formatted_amount = number_format( $total_amount, 2, '.', '' );

		// --- 1. Recalculate HASH for Validation (Crucial Security Step) ---
		$calculated_hash = Kashier_API::generate_hash( $merchant_id, $order_id, $formatted_amount, $currency, $store_secret );

		if ( $calculated_hash !== $response_hash ) {
			// Hash validation failed, possible tampering. Log and return error.
			$order->add_log( 'Kashier Validation Failed', array(
				'message'         => 'Security HASH mismatch on callback.',
				'received_hash'   => $response_hash,
				'calculated_hash' => $calculated_hash,
			), 'error' );

			// Redirect user to failure page on hash mismatch.
			wp_safe_redirect( $order->get_status_url( 'payment_failed' ) );
			exit;
		}

		// --- 2. Handle Payment Status ---
		if ( 'SUCCESS' === strtoupper( $status ) ) {
			// Payment successful.
			$order->payment_completed( 'Kashier Payment Successful', $txn_id );

			// Redirect user to the success page.
			wp_safe_redirect( $order->get_status_url( 'payment_success' ) );
			exit;

		} elseif ( 'FAILED' === strtoupper( $status ) ) {
			// Payment failed.
			$order->payment_failed( 'Kashier Payment Failed', $response_data );

			// Redirect user to the failure page.
			wp_safe_redirect( $order->get_status_url( 'payment_failed' ) );
			exit;

		} else {
			// Handle other statuses (e.g., PENDING, EXPIRED) if needed.
			$order->add_log( 'Kashier Status Received', array( 'status' => $status, 'data' => $response_data ), 'warning' );

			// Redirect to the default status page.
			wp_safe_redirect( $order->get_status_url( $order->status ) );
			exit;
		}
	}
}