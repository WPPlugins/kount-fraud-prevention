<?php
/**
 * Copyright (c) 2021 Kount, Inc.

 * This file is part of Kount Fraud Prevention.

 * Kount Fraud Prevention is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Kount Fraud Prevention is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Kount Fraud Prevention.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * The public-facing functionality of the plugin.
 *
 * @link       http://kount.com/woocommerce-extension
 * @since      1.0.0
 *
 * @package    Kount
 * @subpackage Kount/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    Kount
 * @subpackage Kount/public
 * @author     Kount Inc. <developer@kount.com>
 */
class KFPWOO_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	private $event_logging;

	private $response_meta_keys;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;
		$this->event_logging = new KFPWOO_Event_logging();
		$constants_obj = new KFPWOO_Constants_();
		$this->response_meta_keys = $constants_obj->kfpwoo_response_meta_keys();
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function kfpwoo_enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in KFPWOO_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The KFPWOO_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/kount-public.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function kfpwoo_enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in KFPWOO_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The KFPWOO_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_script(
			$this->plugin_name,
			plugin_dir_url(__FILE__) . 'js/kount-public.js',
			array('jquery'),
			$this->version,
			false
		);
	}

	/**
	 * Load Services as required
	 */
	private function kfpwoo_load($services){
		$classFileName = strtolower(str_replace('_','-', $services));
		require_once plugin_dir_path( dirname( __FILE__ ) ).'/services/' . $classFileName . '.php';
		return new $services();
	}

	/**
	 * kfpwoo_enqueue_ddc_lazy
	 * Enqueue the client-side DDC script on the front-end commerce pages where a
	 * shopper may begin or complete a purchase (product, shop/archive listings,
	 * cart, and checkout) - including via Express Payments (Apple Pay, Google Pay).
	 * The script injects the Kount collector directly into the DOM, so device data
	 * collection works without a server-side Set-Cookie header (preserving page
	 * cacheability) and without relying on WordPress's script-enqueue pipeline,
	 * which optimization/caching layers can strip from the checkout page.
	 * @return void
	 */
	public function kfpwoo_enqueue_ddc_lazy(){
		// function_exists('is_product') doubles as a guard that WooCommerce is loaded.
		if ( ! function_exists('is_product') ) {
			return;
		}
		$is_commerce_page = is_product()
			|| is_shop()
			|| is_product_category()
			|| is_product_tag()
			|| is_cart()
			|| is_checkout();
		if ( ! $is_commerce_page ) {
			return;
		}
		$config = new KFPWOO_Config_;
		$kount_config = $config->config_();

		wp_enqueue_script(
			'kount-ddc-lazy',
			plugin_dir_url(__FILE__) . 'js/kount-ddc-lazy.js',
			array(),
			$this->version,
			false
		);
		wp_localize_script('kount-ddc-lazy', 'kountDdcParams', array(
			'ddcUrl'     => $kount_config['DDC_URL'],
			'merchantId' => KFPWOO_Merchant_Settings::$merchant_id,
		));
	}


	/**
	 * kfpwoo_call_assessment_request_pre_auth
	 * It will call when user place order for pre auth
	 * @return void
	 */
	public function kfpwoo_call_assessment_request_pre_auth($order_id, $posted_data, $order ){
		$this->event_logging->kfpwoo_debug_logs("KOUNT-PUBLIC", "", "kfpwoo_call_assessment_request_pre_auth called for order ".$order->get_id());
		$pre_auth = $this->kfpwoo_load('KFPWOO_Pre_Auth');
		$pre_auth->kfpwoo_get_checkout_page_form_data($order_id);
	}

	/**
	 * kfpwoo_call_assessment_request_pre_auth_order_created
	 * It will call when user place order for pre auth
	 * @return void
	 */
	public function kfpwoo_call_assessment_request_pre_auth_order_created($order ){
		$this->event_logging->kfpwoo_debug_logs("KOUNT-PUBLIC", "", "kfpwoo_call_assessment_request_pre_auth_order_created called for order ".$order->get_id());
		$pre_auth = $this->kfpwoo_load('KFPWOO_Pre_Auth');
		$pre_auth->kfpwoo_get_checkout_page_form_data($order->get_id());
	}

	/**
	 * kfpwoo_call_assessment_request_pre_auth_order_processed_action
	 * It will call when user place order for pre auth
	 * @return void
	 */
	public function kfpwoo_call_assessment_request_pre_auth_order_processed_action($order ){
		$this->event_logging->kfpwoo_debug_logs("KOUNT-PUBLIC", "", "kfpwoo_call_assessment_request_pre_auth_order_processed_action called for order ".$order->get_id());
		$pre_auth = $this->kfpwoo_load('KFPWOO_Pre_Auth');
		$pre_auth->kfpwoo_get_checkout_page_form_data($order->get_id());
	}


	/**
	 * kfpwoo_process_payment_completed
	 * Calling the K360 assessment API in Mode U to update the transaction status from gateway
	 * @param  mixed $order_id
	 * @param  mixed $order
	 * @return void
	 */
	public function kfpwoo_process_payment_completed($order_id, $order){
		$this->event_logging->kfpwoo_debug_logs("KOUNT-PUBLIC", "", "kfpwoo_process_payment_completed called for order ".$order->get_id());
		$pre_auth = $this->kfpwoo_load('KFPWOO_Pre_Auth');
		$pre_auth->kfpwoo_call_mode_update($order_id, $order);
	}

	/**
	 * kfpwoo_order_status_changed
	 * Move order status to On Hold in Auto=R
	 * @param  mixed $order_id
	 * @param  mixed $status_from
	 * @param  mixed $status_new
	 * @return void
	 */
	public function kfpwoo_order_status_changed($order_id, $status_from, $status_new){
		$this->event_logging->kfpwoo_debug_logs("KOUNT-PUBLIC", "", "kfpwoo_order_status_changed from {$status_from} to {$status_new} called for order ".$order_id);
		$pre_auth = $this->kfpwoo_load('KFPWOO_Pre_Auth');
		$pre_auth->kfpwoo_hold_if_review($order_id, $status_from, $status_new);
	}

	/**
	 * kfpwoo_cancelled_order_message_pre_auth
	 * It will call if order has been cancelled for pre auth
	 * @param  mixed $text
	 * @param  mixed $order
	 * @return void
	 */
	public function kfpwoo_cancelled_order_message_pre_auth($text, $order){
		if ($order != null){
			$decision = $order->get_meta($this->response_meta_keys['KOUNT_RESPONSE'], true);
			if($decision === 'D'){
				$text = KFPWOO_Merchant_Settings::$order_cancellation_message;
				$text = str_replace("{{ORDER_NUM}}", $order->get_id(), $text);
			}
		}
		return $text;
	}

	/**
	 * kfpwoo_new_order_note_data
	 * If a decline exception message, don't add it to the order notes (it already is added elsewhere). Order status would be "cancelled" and
	 * the passed in note will have "Error during status transition" in it.
	 * @param  array $note_data
	 * @param  array $args
	 * @return $note_data or null
	 */
	function kfpwoo_new_order_note_data( $note_data, $args ) {
		$this->event_logging->kfpwoo_debug_logs("KOUNT-PUBLIC", "", "kfpwoo_new_order_note_data called. order: " . wp_json_encode( $args ) . " note_data: " . wp_json_encode( $note_data ));

		$order_id = $args["order_id"];
		$commentAuthor = $note_data["comment_author"];

		// Check if the request is from the block checkout and an exception was thrown.
		if (is_admin() || $args["is_customer_note"] || !$order_id || $commentAuthor != "WooCommerce") {
			return $note_data;
		}

		$order = wc_get_order( $order_id ); // Get the order object
		$status = $order->get_status();

		if ($status == "cancelled") {
			// This is in the note if the plugin threw an Exception to return the cancellation message
			$declineMessageToFilter = 'Error during status transition.';

			// Check if the note content contains the specific error message
			if (strpos( $note_data['comment_content'], $declineMessageToFilter ) !== false) {
				// Return a null so the note isn't saved
				return null;
			}
		}

		// Nope, not our note
		return $note_data;
	}

	/**
	 * kfpwoo_order_status_pending_to_cancelled
	 * Hook to be able to let the user know the order was cancelled if it was declined. Only do this for the
	 * block checkout (aka StoreAPI).
	 * @param  string $order_id
	 * @return void
     * @throws Exception
	 */
	public function kfpwoo_order_status_pending_to_cancelled($order_id){

		$order = wc_get_order( $order_id ); // Get the order object
		$status = $order->get_status();

		$this->event_logging->kfpwoo_debug_logs("KOUNT-PUBLIC", "", "kfpwoo_order_status_pending_to_cancelled called. order_id: $order_id, status: $status");

		if ($status == "cancelled") {
			// if using the block checkout, throw an exception with the cancellation message; otherwise let the short-code logic handle the flow.
			if (KFPWOO_Merchant_Settings::kfpwoo_is_store_api_request()) {
				// Note: Don't add a notice because that won't show up until the next screen; the block checkout stays on the checkout sreen.
				$text = KFPWOO_Merchant_Settings::$order_cancellation_message;

                // if the string interpolation target exists, put the order number into the cancellation string
                $text = str_replace("{{ORDER_NUM}}", $order_id, $text);

                // Returned to the block checkout as JSON by the Store API, not rendered as HTML here.
                throw new Exception($text ?: "Order $order_id has been cancelled"); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
		}
	}

	/**
	 * kfpwoo_device_data_collector_sdk
	 * While user login /customer checkout collect the device data information
	 * @return void
	 */
	public function kfpwoo_device_data_collector_sdk(){
		$ddc_service = $this->kfpwoo_load('KFPWOO_Device_Data_Collection');
		$ddc_service->kfpwoo_device_data_collector_sdk();
	}

	/**
	 * kfpwoo_call_assessment_request_post_auth
	 * It will call when payment success for post auth
	 * @return void
	 */
	public function kfpwoo_call_assessment_request_post_auth($order_id){
		$post_auth = $this->kfpwoo_load('KFPWOO_Post_Auth');
		$post_auth->kfpwoo_post_auth_payment_success($order_id);
	}

}