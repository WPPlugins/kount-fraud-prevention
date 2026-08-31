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
 * API Call
 *
 * This is used for calling api
 *
 * @since      1.0.0
 * @package    Kount
 * @subpackage Kount/KFPWOO_Call_API
 * @author     Kount Inc. <developer@kount.com>
 *
 */

class KFPWOO_Call_API
{

    /**public variables */
    public $event_logging, $constants_text;

    /**
     * __construct
     * It will all automatically when the call load
     * @return void
     */
    public function __construct()
    {
        //logs class object (responsible for logs)
        $this->event_logging = new KFPWOO_Event_logging();
        //constants class object (responsible for static text)
        $constants_obj = new KFPWOO_Constants_();
        $this->constants_text = $constants_obj->kfpwoo_constants_text();
    }
    /**
     * kfpwoo_call_api
     *
     * @param  mixed $request
     * @return mixed
     */
    public function kfpwoo_call_api($request)
    {

        $data = json_decode($request["payload"], true);
        // cartID is the DDC session id and is legitimately absent when no device
        // data could be collected
        $current_session_id = is_array($data) && isset($data['cartID']) ? $data['cartID'] : "";
        //check for empty request parameter
        if (!empty($request)) {
            if ($request["call_from"] && $request["call_from"] == "RIS") {
                //header for ris request call
                $request_headers = array(
                    $request["header"] => $request["api_key"], //Payment API key
                    'X-Kount-Hash' => KFPWOO_Merchant_Settings::$x_kount_hash,
                    'Content-Type' => 'application/json'
                );
            }
            $args = array(
                'body' => $request["payload"],
                'method' => $request["method"],
                'timeout' => '35',
                'redirection' => '35',
                'httpversion' => '1.0',
                'blocking' => true,
                'headers' => $request_headers,
                'cookies' => array(),
            );

            $logString = $this->constants_text['LOG_API_URL'] . " : " . $request["api_url"];
            $logString .= ", " . $this->constants_text['LOG_METHOD'] . " : " . $request["method"];
            $this->event_logging->kfpwoo_debug_logs($this->constants_text['API_LOGS'], $current_session_id, $logString);

            /** handling response */
            try {
                $response = wp_remote_request($request["api_url"], $args);
                if (is_wp_error($response)) {
                    $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, $this->constants_text['API_RESPONSE'] . $this->constants_text['UNKNOWN_ERROR_OCCURED'] . " : WP_Error" . $response->get_error_message());
                    return $this->kfpwoo_default_response($request["call_from"]);
                }

                $response_ = json_decode(wp_remote_retrieve_body($response));
                $response_body = wp_remote_retrieve_body($response);
                $httpcode = wp_remote_retrieve_response_code($response);
                switch ($httpcode) {
                    case 200:
                        $this->event_logging->kfpwoo_info_logs($this->constants_text['API_LOGS'], $current_session_id, "Httpcode :" . $httpcode);
                        $this->event_logging->kfpwoo_debug_logs($this->constants_text['API_LOGS'], $current_session_id, $this->constants_text['API_RESPONSE'] . " : " . $response_body . ", Httpcode :" . $httpcode);
                        return $response_;
                    case 409:
                        $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, "Request to " . $request["api_url"] . " failed");
                        $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, $this->constants_text['API_RESPONSE'] . " : " . $response_body . ", Httpcode :" . $httpcode);
                    case 400:
                    case 404:
                    case 500:
                        $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, $this->constants_text['API_RESPONSE'] . " : " . $response_body . ", Httpcode :" . $httpcode);
                    default:
                        $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, $this->constants_text['API_RESPONSE'] . $this->constants_text['UNKNOWN_ERROR_OCCURED'] . " : " . $response_body . ", Httpcode :" . $httpcode);
                }
                if ($httpcode==401) {
                    return $this->kfpwoo_default_response($request["call_from"]);
                }
                if ($httpcode!=200) {
                    $this->schedule_retry($request, $httpcode);
                }
                return $this->kfpwoo_default_response($request["call_from"]);
            } catch (Exception $e) {
                $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, "Request to " . $request["api_url"] . " failed");
                $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, $e->getMessage());
                $this->schedule_retry($request, 0);
                return $this->kfpwoo_default_response($request["call_from"]);
            }
        }
        /**If request parameter is missing */ else {
            $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, $this->constants_text['MISSING_REQUIRED_REQUEST_FILEDS']);
        }

    }

    /**
     * kfpwoo_default_response
     * This function is responsible for return default response if there is no response or any error retrieved from api
     * @param  mixed $call_from
     * @return string
     */
    public function kfpwoo_default_response($call_from)
    {
        //checking variable availability
        if ($call_from) {
            /**Default response for ris request */
            if ($call_from == "RIS") {
                $kfpwoo_default_response = (object) [
                    $this->constants_text['DECISION'] => $this->constants_text['DEFAULT_RIS_DECISION'],
                    $this->constants_text["TRANSACTION_ID"] => ""
                ];
            }
            /**response return */
            return wp_json_encode($kfpwoo_default_response);
        }
        return "";
    }

    public function kfpwoo_retry_api_call($order_number)
    {
        $request = $this->kfpwoo_get_request($order_number);
        $current_session_id = isset($_COOKIE['KFPWOO_SESSION_ID']) ? sanitize_text_field($_COOKIE['KFPWOO_SESSION_ID']) : "";
        if (empty($request)) {
            $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], $current_session_id, "No request found for order " . $order_number);
            return;
        }
        $r = json_decode($request, true);
        $request = json_encode($r);
        $r = (array) $r;
        $payload = isset($r['payload']) ? json_decode($r['payload'], true) : null;
        $session_id = is_array($payload) && isset($payload['cartID']) ? $payload['cartID'] : "";
        $response = $this->kfpwoo_call_api($r);
        if (!$response) {
            return;
        }
        $uo = [
                'ORDR' => $order_number,
                'SESS' => $session_id,
                'AUTO' => $response->decision,
                'TRAN' => $response->transactionID,
                'SCOR' => $response->SCOR,
                'OMNISCORE' => $response->OMNISCORE,
                'REASON_CODE' => $response->REASON_CODE,
                'RULES_TRIGGERED' => $response->RULES_TRIGGERED,
                'GEOX' => $response->GEOX,
                'KAPT' => $response->KAPT,
                'CARDS' => $response->CARDS,
                'EMAILS' => $response->EMAILS,
                'DEVICES' => $response->DEVICES,
                'TRIGGERED_RULES' => $response->TRIGGERED_RULES,
            ];
            KFPWOO_Response_API::kfpwoo_update_order($uo);
    }
    private function schedule_retry($request, $httpcode)
    {
        $data = json_decode($request["payload"], true);
        $order_number = isset($data['orderNumber']) ? $data['orderNumber'] : 0;
        $retry_count = isset($request['retry_count']) ? intval($request['retry_count']) : 0;
        $first_attempt_ts = isset($request['first_attempt_ts']) ? intval($request['first_attempt_ts']) : time();
        $firt_hour_retries = array(60, 120, 180, 300, 420, 600, 840, 1080);
        $retry_every_hour = array_fill(0, 72, 3200);
        $delay_schedules = array_merge($firt_hour_retries, $retry_every_hour);
        $delay_seconds = $delay_schedules[$retry_count];

        if ($retry_count >= count($delay_schedules)) {
            $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], "", "Last retry attempt failed for order " . $order_number . ". No more retries will be scheduled");
            $this->kfpwoo_delete_request($order_number);
            return;
        }

        if (!function_exists('as_schedule_single_action')) {
            $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], "", "Can't reschedule, as_schedule_single_action does not exist");
            return;
        }
        if ($httpcode == 200) {
            $this->kfpwoo_delete_request($order_number);
            return;
        }
        if ($order_number <= 0) {
            $this->event_logging->kfpwoo_error_logs($this->constants_text['API_LOGS'], '', 'Retry not scheduled: invalid order id');
            return;
        }

        $this->event_logging->kfpwoo_info_logs($this->constants_text['API_LOGS'], '', 'Rescheduling API call for order ' . $order_number . '. Retry count: ' . $retry_count);
        $request["retry_count"] = $retry_count + 1;
        $request["first_attempt_ts"] = $first_attempt_ts;
        $this->kfpwoo_save_request($request, $order_number);

        as_schedule_single_action(time() + $delay_seconds, 'kfpwoo_retry_api_call', array($order_number), 'kount_retry_order_' . $order_number);
    }

    private function kfpwoo_save_request(array $request, $order_id)
    {
        if (isset($request['payload'])) {
            $request['payload'] = json_decode($request['payload'], true);
        }
        $order = wc_get_order($order_id);
        if ($order) {
            $order->update_meta_data('_kfpwoo_retry_request', $request);
            $order->save();
        }
    }

    private function kfpwoo_get_request($order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return '';
        }
        $stored_request = $order->get_meta('_kfpwoo_retry_request', true);
        if (!$stored_request) {
            return '';
        }
        if (isset($stored_request['payload'])) {
            $stored_request['payload'] = json_encode($stored_request['payload']);
        }
        $res = json_encode($stored_request, JSON_UNESCAPED_SLASHES);
        return $res;
    }


    private function kfpwoo_delete_request($order_id)
    {
        $order = wc_get_order($order_id);
        if ($order) {
            $order->delete_meta_data('_kfpwoo_retry_request');
            $order->save();
        }
    }
}
