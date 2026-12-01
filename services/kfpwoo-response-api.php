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
 * KFPWOO_Response_API
 *
 * Kount assessment response API endpoints
 *
 * @since      1.0.0
 * @package    Kount
 * @subpackage Kount/KountResponseAPI
 * @author     Kount Inc. <developer@kount.com>
 *
 */

class KFPWOO_Response_API
{
    private static $event_logging,
    $constants_text,
    $order_status,
    $kount_auto_status,
    $kount_response_meta_keys,
    $order;

    /**
     * kfpwoo_build_update
     * Turn an orchestrator assessment response into the request array for kfpwoo_update_order().
     * Every response field is optional (the orchestrator omits empty fields).
     * @param  int|string $order_id
     * @param  string     $session_id fallback when the response has no SESS
     * @param  mixed      $response   decoded orchestrator response
     * @return array|null null when the response holds no assessment (no decision and no transaction ID)
     */
    public static function kfpwoo_build_update($order_id, $session_id, $response)
    {
        if (!is_object($response)) {
            return null;
        }
        $field = function ($name) use ($response) {
            return isset($response->$name) ? $response->$name : '';
        };
        if ($field('decision') === '' && $field('transactionID') === '') {
            return null;
        }
        return [
            'ORDR' => $order_id,
            'AUTO' => $field('decision'),
            'TRAN' => $field('transactionID'),
            'SESS' => $field('SESS') !== '' ? $field('SESS') : $session_id,
            'SCOR' => $field('SCOR'),
            'OMNISCORE' => $field('OMNISCORE'),
            'REASON_CODE' => $field('REASON_CODE'),
            'RULES_TRIGGERED' => $field('RULES_TRIGGERED'),
            'GEOX' => $field('GEOX'),
            'KAPT' => $field('KAPT'),
            'CARDS' => $field('CARDS'),
            'EMAILS' => $field('EMAILS'),
            'DEVICES' => $field('DEVICES'),
            'TRIGGERED_RULES' => $field('TRIGGERED_RULES'),
        ];
    }

    /**
     * kfpwoo_order_properties
     * orderProperties for the assessment: an allow-list of order meta, never all meta.
     * The list is empty by default (the payload has always sent an empty list), so no order data
     * is sent unless a site adds keys with the kfpwoo_order_property_keys filter.
     * The orchestrator contract is [{name: string, value: string}].
     * @param  WC_Order $order
     * @return array
     */
    public static function kfpwoo_order_properties($order)
    {
        $keys = apply_filters('kfpwoo_order_property_keys', array(), $order);
        $properties = [];
        if (!is_array($keys)) {
            return $properties;
        }
        foreach ($keys as $key) {
            if (!is_string($key) || $key === '' || !$order->meta_exists($key)) {
                continue;
            }
            $value = $order->get_meta($key, true);
            if (!is_scalar($value)) {
                $value = wp_json_encode($value);
            }
            $properties[] = (object) ['name' => $key, 'value' => strval($value)];
        }
        return $properties;
    }

    /**
     * kfpwoo_note_assessment_unavailable
     * Order note for an order Kount could not assess. The order is not held: the plugin
     * has always let orders continue when Kount is unreachable (fail-open).
     * @param  int|string $order_id
     * @return void
     */
    public static function kfpwoo_note_assessment_unavailable($order_id)
    {
        $order = wc_get_order($order_id);
        if ($order) {
            $order->add_order_note('[Kount] Kount could not assess this order, so it was allowed to continue without a Kount decision. The assessment is retried automatically when possible.');
        }
    }

    /**
     * update_order
     * This function is responsible for updating order and meta fields based on the Kount assessment response
     * @param  string[] $request
     * @return void
     */
    public static function kfpwoo_update_order($request)
    {
        $constants_obj = new KFPWOO_Constants_();
        self::$constants_text = $constants_obj->kfpwoo_constants_text();
        self::$order_status = $constants_obj->kfpwoo_order_status();
        self::$kount_auto_status = $constants_obj->kfpwoo_auto_status();
        self::$kount_response_meta_keys = $constants_obj->kfpwoo_response_meta_keys();
        self::$event_logging = new KFPWOO_Event_logging();

        $order_id = $request['ORDR']; //order id
        //check order_id availability
        if (!isset($order_id)) {
            self::$event_logging->kfpwoo_error_logs(self::$constants_text['RESPONSE_LOGS'], "", self::$constants_text['ORDER_NOT_FOUND']);
            return;
        }
        self::$order = wc_get_order($order_id);
        if (!self::$order) {
            self::$event_logging->kfpwoo_warning_logs(self::$constants_text['RESPONSE_LOGS'], "", "wc_get_order returned false for order_id " . $order_id);
            return;
        }
        if (self::$order->get_meta(self::$kount_response_meta_keys['KOUNT_TRANSACTION_ID'])) {
            $existing_transaction_id = self::$order->get_meta(self::$kount_response_meta_keys['KOUNT_TRANSACTION_ID']);
            self::$event_logging->kfpwoo_warning_logs(self::$constants_text['RESPONSE_LOGS'], "", "Kount transaction [" . $existing_transaction_id . "] already exists for order id: " . $order_id . ", so these results were discarded: " . json_encode($request));
            return;
        }

        //event logs
        self::$event_logging->kfpwoo_info_logs(self::$constants_text['RESPONSE_LOGS'], "", "kfpwoo_update_order " . self::$constants_text['RESPONSE_ORDER_ID'] . ": " . $order_id);

        //reason code
        $reason_code_message = $request['REASON_CODE'] != '' ? ' with Reason Code: ' . $request['REASON_CODE'] : '';
        /**order status update for post auth */
        $AUTO = $request['AUTO']; //auto field
        if (KFPWOO_Merchant_Settings::$payment_method == 'post') {
            if ($AUTO == self::$kount_auto_status['REVIEW'] && self::$order->has_status(array('pending', 'processing'))) {
                // if order status is pending or processing and kount auto status is Review then update order status to On-hold
                self::kfpwoo_update_order_status(self::$order_status['ON_HOLD'], self::kfpwoo_generate_order_note($request, $reason_code_message));
            } else if ($AUTO == self::$kount_auto_status['ESCALATE'] && self::$order->has_status(array('pending', 'processing'))) {
                // if order status is pending or processing and kount auto status is Escalate then update order status to On-hold
                self::kfpwoo_update_order_status(self::$order_status['ON_HOLD'], self::kfpwoo_generate_order_note($request, $reason_code_message));
            } else if ($AUTO == self::$kount_auto_status['DECLINE'] && self::$order->has_status(array('pending', 'processing', 'on-hold'))) {
                // if order status is pending or processing or on-hold and kount auto status is Decline then update order status to Cancelled
                self::kfpwoo_update_order_status(self::$order_status['CANCELLED'], self::kfpwoo_generate_order_note($request, $reason_code_message));
            } else if ($AUTO == self::$kount_auto_status['ALLOW'] && self::$order->has_status(array('processing'))) {
                // if order status is processing and kount auto status is Allow then update order status to Processing
                self::kfpwoo_update_order_status(self::$order_status['PROCESSING'], self::kfpwoo_generate_order_note($request, $reason_code_message));
            }
        }

        //update Kount meta field values
        self::kfpwoo_add_kount_details_for_order($request);
    }

    /**
     * kfpwoo_generate_order_note
     * This function is responsible for generation order notes based on kount auto status value
     * @param  mixed $request
     * @param  mixed $reason_code_message
     * @return string
     */
    public static function kfpwoo_generate_order_note($request, $reason_code_message)
    {
        /**create decision according to auto field value */
        switch ($request['AUTO']) {
            case "A":
                $decision = 'Approve';
                break;
            case "D":
                $decision = 'Decline';
                break;
            case "R":
                $decision = 'Review';
                break;
            case "E":
                $decision = 'Escalate';
                break;
        }
        //order notes
        $order_note = self::$constants_text['KOUNT'] . ' [' . gmdate('Y-m-d H:i:s') . ']: ' . self::$constants_text['ASSESSMENT_RESPONSE'] . $request['SCOR'] . self::$constants_text['RECOMMENDATION'] . " " . $decision . self::$constants_text['TRANSACTION_FOR'] . $request['TRAN'] . $reason_code_message;
        //order notes logs
        self::$event_logging->kfpwoo_debug_logs(self::$constants_text['RESPONSE_LOGS'], "", self::$constants_text['ORDER_NOTE_GENERATED'] . ":" . $order_note);
        //return order note
        return $order_note;
    }

    /**
     * kfpwoo_update_order_status
     * It will update order status and add order notes
     * @param  mixed $status
     * @param  mixed $order_note
     * @return void
     */
    public static function kfpwoo_update_order_status($status, $order_note)
    {
        //update order status
        self::$order->update_status($status, '[Kount]');
        //add order notes
        self::$order->add_order_note($order_note);
        //logs
        self::$event_logging->kfpwoo_info_logs(self::$constants_text['RESPONSE_LOGS'], "", self::$constants_text['KOUNT_ORDER_STATUS_UPDATE'] . " : " . $status);
        self::$event_logging->kfpwoo_debug_logs(self::$constants_text['RESPONSE_LOGS'], "", self::$constants_text['ORDER_NOTE_ADDED'] . " : " . $order_note);
    }

    /**
     * kfpwoo_add_kount_details_for_order
     * It will add K360 assessment meta details on the order.
     * @param  mixed $response
     * @return void
     */
    private static function kfpwoo_add_kount_details_for_order($data)
    {
        $order_metadata = [
            self::$kount_response_meta_keys['KOUNT_OMNISCORE'] => $data['SCOR'],
            self::$kount_response_meta_keys['KOUNT_RESPONSE'] => $data['AUTO'],
            self::$kount_response_meta_keys['KOUNT_TRANSACTION_ID'] => $data['TRAN'],
            self::$kount_response_meta_keys['KOUNT_KAPT'] => $data['KAPT'],
            self::$kount_response_meta_keys['KOUNT_CARDS'] => $data['CARDS'],
            self::$kount_response_meta_keys['KOUNT_EMAIL'] => $data['EMAILS'],
            self::$kount_response_meta_keys['KOUNT_DEVICES'] => $data['DEVICES'],
            self::$kount_response_meta_keys['KOUNT_SESSION_ID'] => !empty($data['SESS']) ? $data['SESS'] : self::$constants_text['NO_DEVICE_SESSION_ID'],
            self::$kount_response_meta_keys['KOUNT_TRIGGERED_RULES'] => $data['TRIGGERED_RULES']
        ];

        //updating meta details
        foreach ($order_metadata as $key => $value) {
            // Re-encode TRIGGERED_RULES with literal characters to avoid
            // unicode escapes (\u003e, \u003c) that break HPOS sync.
            if ($key === self::$kount_response_meta_keys['KOUNT_TRIGGERED_RULES'] && !empty($value)) {
                $decoded = is_string($value) ? json_decode($value, true) : $value;
                if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                    $value = wp_json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }
            self::$order->update_meta_data($key, $value);
        }
        self::$order->save();
        //logs
        self::$event_logging->kfpwoo_info_logs(self::$constants_text['RESPONSE_LOGS'], "", "kfpwoo_add_kount_details_for_order" . self::$constants_text['DETAILS_UPDATE'] . " : " . $data['ORDR'] . " : " . json_encode($order_metadata));
    }
}
