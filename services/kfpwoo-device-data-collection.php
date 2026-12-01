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
 * KFPWOO_Device_Data_Collection
 *
 * This is used to class to collect device data and sent to the Kount Server
 *
 * @since      1.0.0
 * @package    Kount
 * @subpackage Kount/DataCollector
 * @author     Kount Inc. <developer@kount.com>
 *
 */

class KFPWOO_Device_Data_Collection
{
    /**public variables */
    public $event_logging, $kount_config, $constants_text;

    /**
     * __construct
     * It will all automatically when the call load
     * @return void
     */
    public function __construct()
    {
        //configuration settings
        $config = new KFPWOO_Config_;
        $this->kount_config = $config->config_();
        //constants class object (responsible for static text)
        $costants_obj = new KFPWOO_Constants_();
        $this->constants_text = $costants_obj->kfpwoo_constants_text();
        //logs class object (responsible for logs)
        $this->event_logging = new KFPWOO_Event_logging;
    }

    /**
     * kfpwoo_device_data_collector_sdk
     * The Kount Device Data Collection SDK is hosted by Kount, and needs to be downloaded dynamically to be used on a web page.
     * This url can be used to download the SDK.
     * @return void
     */
    public function kfpwoo_device_data_collector_sdk()
    {
        if (!isset($_COOKIE['KFPWOO_SESSION_ID'])) {
            // a note on security and the usage of FALSE for httponly.   A customer once complained that the session cookie was not secured.
            //
            // Why httponly: false is safe (and why it was true)
            // Why it was true: Blanket security hygiene. The developer applied the rule "cookies should be httponly" to protect against XSS cookie theft. This is correct for authentication tokens and session credentials.
            //
            // Why false is safe here: KFPWOO_SESSION_ID is not a security credential. It's a random disposable correlation ID that links a device fingerprint to an order assessment. Consider:

            // Already exposed in HTML: The session ID is embedded in the DDC script URL rendered in the page source (<script src="...?s=SESSION_ID">). Any JS on the page can already read it from the DOM.
            // No privilege escalation: Knowing someone's session ID grants zero access to their account, cart, or payment data.
            // Single-use and ephemeral: It's a session cookie that gets explicitly deleted after order processing (line 353 of pre-auth).
            // Required by the fix: The client-side DDC on product pages must read/write this cookie to avoid generating duplicates when a user navigates between product and checkout pages.
            // The XSS threat model for this cookie: an attacker who can execute JS on your page could... learn a random 32-character string that tells Kount which device fingerprint belongs to which pending order. That's not exploitable.
            $s = KFPWOO_Merchant_Settings::kfpwoo_session_id();
            setcookie('KFPWOO_SESSION_ID', $s, 0, "/", (defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : ''), true, false);
            $_COOKIE['KFPWOO_SESSION_ID'] = $s;
        }

        $current_session_id = isset($_COOKIE['KFPWOO_SESSION_ID']) ? sanitize_text_field(wp_unslash($_COOKIE['KFPWOO_SESSION_ID'])) : "";
        //merchant id
        $merchant_id = KFPWOO_Merchant_Settings::$merchant_id;
        //ddc url
        $data_collector_url = $this->kount_config['DDC_URL'];

        //register and enqueue script
        if (!wp_script_is('kount-script', 'enqueued')) {
            // No version: the Kount SDK URL is versioned by Kount and must not get a ?ver= query string.
            wp_register_script('kount-script', $data_collector_url . '?m=' . $merchant_id . '&s=' . $current_session_id, array('jquery'), null, false); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
            wp_enqueue_script('kount-script');

            // Commented out because it is too verbose for regular use 2025/06/19
            // $this->event_logging->kfpwoo_debug_logs(
            //     "kfpwoo_device_data_collector_sdk",
            //     "",
            //     "!wp_script_is('kount-script', 'enqueued')"
            // );
        }

        $this->event_logging->kfpwoo_debug_logs($this->constants_text['DDC_LOGS'], $current_session_id, $this->constants_text['DEVICE_DATA_COLLECTOR'] . " url=" . $data_collector_url . '?m=' . $merchant_id . '&s=' . $current_session_id);
    }
}
