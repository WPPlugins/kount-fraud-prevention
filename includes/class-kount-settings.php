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
 * Load kount merchant settings
 *
 * @link       http://kount.com/woocommerce-extension
 * @since      1.0.0
 *
 * @package    Kount
 * @subpackage Kount/includes
 */

/**

 * @since      1.0.0
 * @package    Kount
 * @subpackage Kount/includes
 * @author     Kount Inc. <developer@kount.com>
 */
class KFPWOO_Merchant_Settings
{
    /**
     * Merchant Account Settings
     */
    // Kount provided K360 client ID
    public static $merchant_id;
    // When enabled we will send to sandbox environment
    public static $test_mode_enable = FALSE;

    /**
     * Payment Settings
     */
    public static $payment_method    = "pre";
    // URL configured in Agent Web Console for receiving Event Notification System messages
    public static $ens_url;

    // K360 API Key : created in the K360 Dashboard under Admin/Developer.
    public static $k360_api_key;

    /**
     * Order ID for the current created order
     */
    public static $order_id;

    /**
     * Internal Settings
     */
    public static $consumer_key;
    public static $consumer_secret;
    public static $store_uuid;
    public static $x_kount_hash;

    /**
     * Log Download Settings
     */
    public static $logs_level     = 'debug';
    public static $delete_logs_in = 30;

    /**
     * Customizable Cancelled Order Message Setting
     * This is displayed on the "thank you" page after Kount Declines an order in pre-authorization mode.
     */
    public static $order_cancellation_message;

    /**
     * Load settings
     *
     * Long Description.
     *
     * @since    1.0.0
     */
    public static function kfpwoo_load()
    {
        self::$consumer_key = 'ck_' . bin2hex(random_bytes(32));
        self::$consumer_secret = 'cs_' . bin2hex(random_bytes(32));
        self::$store_uuid = self::kfpwoo_store_uuid();

        self::kfpwoo_discard_unusable_settings();

        $options = get_option(KFPWOO_SETTINGS);
        self::$merchant_id = isset($options['kount_merchant_id']) ? $options['kount_merchant_id'] : '';
        self::$k360_api_key = isset($options['k360_api_key']) ? $options['k360_api_key'] : '';

        // Payment Actions
        self::$payment_method = isset($options['payment_method']) ? $options['payment_method'] : '';

        //Consumer key and secret key
        self::$consumer_key = isset($options['consumer_key']) ? $options['consumer_key'] : hash_hmac('sha256', self::$consumer_key, 'wc-api');
        self::$consumer_secret = isset($options['consumer_secret']) ? $options['consumer_secret'] : self::$consumer_secret;

        //Store UUID
        self::$store_uuid = isset($options['store_uuid']) ? $options['store_uuid'] : self::$store_uuid;

        //x kount hash
        self::$x_kount_hash = isset($options['x_kount_hash']) ? $options['x_kount_hash'] : '';

        //Logs level
        self::$logs_level = isset($options['logs_level']) ? $options['logs_level'] : self::$logs_level;
        self::$delete_logs_in = isset($options['delete_logs_in']) ? $options['delete_logs_in'] : self::$delete_logs_in;

        // Test Mode enable
        self::$test_mode_enable = (isset($options['test_mode_enable']) && $options['test_mode_enable'] == 1) ? TRUE : FALSE;

        //For ENS Readonly field
        self::$ens_url = (self::$test_mode_enable ? KFPWOO_SECONDARY_ENS_URL : KFPWOO_ENS_URL) . self::$store_uuid;

        //Customizable message
        self::$order_cancellation_message = isset($options['order_cancellation_message']) ? $options['order_cancellation_message'] : 'Order has been cancelled'; // plain string: settings load before init, too early to translate
    }

    /**
     * kfpwoo_discard_unusable_settings
     * Saved settings are only kept when they hold a Kount 360 API key. Any other
     * saved configuration (no key, or a value that cannot be a K360 API key, which
     * never contains whitespace) is deleted so the merchant starts from a clean
     * Kount 360 setup.
     * @return bool true when the saved settings were deleted
     */
    public static function kfpwoo_discard_unusable_settings()
    {
        $options = get_option(KFPWOO_SETTINGS);
        if ($options === false) {
            return false;
        }

        $key = (is_array($options) && isset($options['k360_api_key'])) ? trim((string) $options['k360_api_key']) : '';
        if ($key !== '' && !preg_match('/\s/', $key)) {
            return false;
        }

        return delete_option(KFPWOO_SETTINGS);
    }

    /**
     * kfpwoo_store_uuid
     * Generating store uuid using store url
     * @return string
     */
    public static function kfpwoo_store_uuid()
    {
        // Get the site url to use as the basis for a UUID.
        $Input = site_url();

        // Convert the url from UTF8 to UTF16 (little endian)
        $Input = iconv('UTF-8', 'UTF-16LE', $Input);

        // Encrypt it with the MD4 hash
        $MD4Hash = hash('md4', $Input);

        // Make it uppercase, not necessary, but it's common to do so with NTLM hashes
        $NTLMHash = strtoupper($MD4Hash);

        // Return the result
        return ($NTLMHash);
    }

    /**
     * kfpwoo_is_store_api_request
     * True when the current request is a WooCommerce Store API (block checkout) request.
     * WC()->is_store_api_request() only exists from WooCommerce 9.0; on older versions the
     * request path is checked the same way WooCommerce does it.
     * @return bool
     */
    public static function kfpwoo_is_store_api_request()
    {
        if (function_exists('WC') && method_exists(WC(), 'is_store_api_request')) {
            return WC()->is_store_api_request();
        }
        if (!empty($_SERVER['REQUEST_URI'])) {
            $path = wp_parse_url('/' . ltrim(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), '/'), PHP_URL_PATH);
            if (is_string($path) && false !== stripos(rawurldecode($path), '/' . trailingslashit(rest_get_url_prefix()) . 'wc/store/')) {
                return true;
            }
        }
        // Plain permalinks pass the route as a query parameter. Read-only check.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['rest_route']) && is_string($_GET['rest_route'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return 0 === strpos(ltrim(sanitize_text_field(wp_unslash($_GET['rest_route'])), '/'), 'wc/store/');
        }
        return false;
    }

    /**
     * kfpwoo_session_id
     * Creates unique kount session id for each transaction
     * @return string
     */
    public static function kfpwoo_session_id()
    {
        //permitted string
        $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ-_';
        $strength = 22;
        $input_length = strlen($permitted_chars);
        $random_string = '';
        for ($i = 0; $i < $strength; $i++) {
            $random_character = $permitted_chars[wp_rand(0, $input_length - 1)];
            $random_string .= $random_character;
        }

        return $random_string . time();
    }
}
