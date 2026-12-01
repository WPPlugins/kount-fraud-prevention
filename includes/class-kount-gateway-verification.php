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
 * Gateway address / card verification results (AVS and CVV).
 *
 * WooCommerce has no canonical order meta for AVS/CVV, and no gateway we
 * support persists it. "Payment Plugins Braintree For WooCommerce" reads AVS
 * and CVV response codes live from the Braintree API when an admin opens the
 * transaction panel, and then discards them - nothing reaches postmeta. See
 * includes/api/class-wc-braintree-controller-order-actions.php in that plugin.
 *
 * This class closes that gap. It subscribes to the Braintree gateway's
 * `wc_braintree_save_order_meta` action (available since Braintree plugin
 * 3.2.11) and persists the verification codes on the order, then exposes
 * read helpers that normalise them into the single-character values Kount
 * accepts for AVST/CVVR.
 *
 * Everything here degrades to the Kount "unavailable" code ('X') when Braintree
 * is not installed, is an older release, or did not return a result. No
 * Braintree class, constant or function is referenced at load time, so the
 * plugin behaves identically on stores without Braintree.
 *
 * @since      1.0.0
 * @package    Kount
 * @subpackage Kount/KFPWOO_Gateway_Verification
 * @author     Kount Inc. <developer@kount.com>
 */
class KFPWOO_Gateway_Verification
{
    /**
     * Cached constants map so the hook callback does not rebuild it per order.
     *
     * @var array|null
     */
    private static $constants_text = null;

    /**
     * kfpwoo_constants
     * Lazily resolve the shared constants map.
     *
     * @return array
     */
    private static function kfpwoo_constants()
    {
        if (self::$constants_text === null) {
            $constants_obj = new KFPWOO_Constants_();
            self::$constants_text = $constants_obj->kfpwoo_constants_text();
        }
        return self::$constants_text;
    }

    /**
     * kfpwoo_capture_braintree_verification
     *
     * Hooked to `wc_braintree_save_order_meta`. Persists the AVS array and the
     * CVV response code from the Braintree transaction onto the order so that
     * the pre-auth MODE=U update and the post-auth assessment can read them
     * later in the request lifecycle (or on a subsequent request entirely).
     *
     * The AVS meta is stored in the shape Braintree exposes it, so integrators
     * reading `_wc_braintree_avs` directly get all three response codes rather
     * than our collapsed single character:
     *
     *     [
     *         'avsPostalCodeResponseCode'    => 'M',
     *         'avsStreetAddressResponseCode' => 'M',
     *         'avsErrorResponseCode'         => '',
     *     ]
     *
     * Note: the Braintree gateway only reaches this action when the sale
     * succeeded. A transaction rejected by the gateway for an AVS mismatch
     * (`gateway_rejected: avs`) throws before `save_order_meta()` runs, so no
     * verification meta is written for those orders and callers correctly fall
     * back to 'X'.
     *
     * @param  WC_Order $order       The order the transaction belongs to.
     * @param  object   $transaction The \Braintree\Transaction result object.
     * @return void
     */
    public static function kfpwoo_capture_braintree_verification($order, $transaction)
    {
        if (!is_a($order, 'WC_Order') || !is_object($transaction)) {
            return;
        }

        $constants_text = self::kfpwoo_constants();

        $avs = [
            $constants_text['BRAINTREE_AVS_POSTAL_CODE'] => self::kfpwoo_read_response_code($transaction, 'avsPostalCodeResponseCode'),
            $constants_text['BRAINTREE_AVS_STREET_ADDRESS'] => self::kfpwoo_read_response_code($transaction, 'avsStreetAddressResponseCode'),
            $constants_text['BRAINTREE_AVS_ERROR'] => self::kfpwoo_read_response_code($transaction, 'avsErrorResponseCode'),
        ];
        $cvv = self::kfpwoo_read_response_code($transaction, 'cvvResponseCode');

        $order->update_meta_data($constants_text['BRAINTREE_AVS_META_KEY'], $avs);
        $order->update_meta_data($constants_text['BRAINTREE_CVV_META_KEY'], $cvv);

        /*
         * The Braintree gateway calls $order->save() immediately after firing
         * this action, so we deliberately do not save here - doing so would
         * cost a redundant write on every checkout.
         */

        $event_logging = new KFPWOO_Event_logging();
        $current_session_id = isset($_COOKIE['KFPWOO_SESSION_ID']) ? sanitize_text_field(wp_unslash($_COOKIE['KFPWOO_SESSION_ID'])) : "";
        $event_logging->kfpwoo_info_logs(
            $constants_text['GATEWAY_VERIFICATION_LOGS'],
            $current_session_id,
            'captured braintree verification for order ' . strval($order->get_id()) . ': avs=' . wp_json_encode($avs) . ', cvv=' . $cvv
        );
    }

    /**
     * kfpwoo_get_avs_code
     *
     * Resolve the Kount AVST value for an order, i.e. the street address
     * verification result.
     *
     * Kount accepts only 'M', 'N' or 'X'. Braintree reports street address and
     * postal code independently and the orchestrator contract
     * (tpa-woo-commerce-orchestrator v2) now carries both separately, so this
     * returns the street result alone. The postal result is reported by
     * kfpwoo_get_avsz_code() and maps to AVSZ.
     *
     * Anything that is not a definite match or mismatch ('U' not verified,
     * 'I' not provided, 'S' unsupported, 'A' not applicable, absent meta)
     * yields 'X'.
     *
     * Override the result with the `kfpwoo_avs_code` filter to implement a
     * different policy or to add support for another gateway.
     *
     * @param  WC_Order|null $order
     * @return string One of 'M', 'N' or 'X'.
     */
    public static function kfpwoo_get_avs_code($order)
    {
        $constants_text = self::kfpwoo_constants();

        $avs_code = self::kfpwoo_get_avs_component(
            $order,
            $constants_text['BRAINTREE_AVS_STREET_ADDRESS']
        );

        /**
         * Filter the AVS street address code sent to Kount.
         *
         * @param string        $avs_code One of 'M', 'N' or 'X'.
         * @param WC_Order|null $order
         */
        return apply_filters('kfpwoo_avs_code', $avs_code, $order);
    }

    /**
     * kfpwoo_get_avsz_code
     *
     * Resolve the Kount AVSZ value for an order, i.e. the postal code
     * verification result.
     *
     * Braintree reports this independently of the street address result, and
     * Kount 360 models the two as separate fields (VerificationResponse
     * addressStatus and postalCodeStatus), so the two are reported separately
     * rather than being collapsed into a single signal.
     *
     * @param  WC_Order|null $order
     * @return string One of 'M', 'N' or 'X'.
     */
    public static function kfpwoo_get_avsz_code($order)
    {
        $constants_text = self::kfpwoo_constants();

        $avsz_code = self::kfpwoo_get_avs_component(
            $order,
            $constants_text['BRAINTREE_AVS_POSTAL_CODE']
        );

        /**
         * Filter the AVS postal code code sent to Kount.
         *
         * @param string        $avsz_code One of 'M', 'N' or 'X'.
         * @param WC_Order|null $order
         */
        return apply_filters('kfpwoo_avsz_code', $avsz_code, $order);
    }

    /**
     * kfpwoo_get_avs_component
     *
     * Read a single Braintree AVS response code out of the order meta and
     * reduce it to a value Kount accepts. Orders placed through another gateway,
     * or through a Braintree plugin older than 3.2.11, have no meta and yield
     * the 'X' default.
     *
     * @param  WC_Order|null $order
     * @param  string        $property One of the BRAINTREE_AVS_* meta keys.
     * @return string One of 'M', 'N' or 'X'.
     */
    private static function kfpwoo_get_avs_component($order, $property)
    {
        $avs = self::kfpwoo_get_braintree_avs_meta($order);

        return self::kfpwoo_normalise_response_code(
            isset($avs[$property]) ? $avs[$property] : ''
        );
    }

    /**
     * kfpwoo_get_cvv_code
     *
     * Resolve the Kount CVVR value for an order. Braintree's cvvResponseCode is
     * already a single character; only 'M' and 'N' are meaningful to Kount and
     * everything else degrades to 'X'.
     *
     * @param  WC_Order|null $order
     * @return string One of 'M', 'N' or 'X'.
     */
    public static function kfpwoo_get_cvv_code($order)
    {
        $constants_text = self::kfpwoo_constants();
        $cvv_code = $constants_text['VERIFICATION_UNAVAILABLE'];

        if (is_a($order, 'WC_Order')) {
            $cvv_code = self::kfpwoo_normalise_response_code(
                $order->get_meta($constants_text['BRAINTREE_CVV_META_KEY'], true)
            );
        }

        /**
         * Filter the CVV code sent to Kount.
         *
         * @param string        $cvv_code One of 'M', 'N' or 'X'.
         * @param WC_Order|null $order
         */
        return apply_filters('kfpwoo_cvv_code', $cvv_code, $order);
    }

    /**
     * kfpwoo_get_braintree_avs_meta
     *
     * Read `_wc_braintree_avs` defensively. The meta is absent on every order
     * placed through a non-Braintree gateway, and WooCommerce returns an empty
     * string rather than an array in that case.
     *
     * @param  WC_Order|null $order
     * @return array Empty when the order has no usable AVS meta.
     */
    private static function kfpwoo_get_braintree_avs_meta($order)
    {
        if (!is_a($order, 'WC_Order')) {
            return [];
        }

        $constants_text = self::kfpwoo_constants();
        $avs = $order->get_meta($constants_text['BRAINTREE_AVS_META_KEY'], true);

        return is_array($avs) ? $avs : [];
    }

    /**
     * kfpwoo_read_response_code
     *
     * Braintree's SDK exposes response codes as magic properties, so
     * property_exists() is unreliable and undefined ones emit notices. Read
     * through a guarded accessor instead.
     *
     * @param  object $transaction
     * @param  string $property
     * @return string
     */
    private static function kfpwoo_read_response_code($transaction, $property)
    {
        $value = isset($transaction->{$property}) ? $transaction->{$property} : '';

        return is_scalar($value) ? strval($value) : '';
    }

    /**
     * kfpwoo_normalise_response_code
     *
     * Reduce a raw gateway response code to a value Kount accepts.
     *
     * @param  mixed $code
     * @return string One of 'M', 'N' or 'X'.
     */
    private static function kfpwoo_normalise_response_code($code)
    {
        $constants_text = self::kfpwoo_constants();

        if (!is_scalar($code)) {
            return $constants_text['VERIFICATION_UNAVAILABLE'];
        }

        switch (strtoupper(trim(strval($code)))) {
            case $constants_text['VERIFICATION_MATCH']:
                return $constants_text['VERIFICATION_MATCH'];
            case $constants_text['VERIFICATION_NO_MATCH']:
                return $constants_text['VERIFICATION_NO_MATCH'];
            default:
                // 'U' not verified, 'I' not provided, 'S' unsupported,
                // 'A' not applicable, '' absent.
                return $constants_text['VERIFICATION_UNAVAILABLE'];
        }
    }
}
