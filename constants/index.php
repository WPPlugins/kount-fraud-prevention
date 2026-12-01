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
 * Constants_
 *
 * It contains all text
 *
 * @since      1.0.0
 * @package    Kount
 * @subpackage Kount/Constants
 * @author     Kount Inc. <developer@kount.com>
 *
 */
class KFPWOO_Constants_
{

    /**
     * kfpwoo_constants_text
     * Content text of plugin
     * @return string[]
     */
    public function kfpwoo_constants_text()
    {
        $constants = [
            'PLUGIN_VERSION_VALUE' => '2.4.0',
            'NO_EMAIL_KOUNT' => 'noemail@kount.com',
            'PAYMENT_SUCCESS_STATUS' => 'success',
            'PAYMENT_FAILED_STATUS' => 'failed',
            'DEFAULT_PAYMENT_TYPE' => 'NONE',

            //K360 response display labels
            'KOUNT_K360_RESPONSE' => 'Response',
            'KOUNT_K360_RULES_TRIGGERED' => 'Rules Triggered',
            'KOUNT_K360_OMNISCORE' => 'Omniscore',
            'KOUNT_RESPONSE' => 'Kount Response',
            'KOUNT_TRANSACTION_ID' => 'Transaction ID (TRAN)',
            'KOUNT_TRANSACTION_ID_PUT' => 'kountTransactionID',
            'KOUNT_KAPT' => 'Data Collector Present (KAPT)',
            'KOUNT_CARDS' => 'Cards associated with Persona (CARDS)',
            'KOUNT_EMAIL' => 'Emails associated with Persona (EMAILS)',
            'KOUNT_DEVICES' => 'Device associated with Persona (DEVICES)',
            'KOUNT_SESSION_ID' => 'Session ID (SESS)',
            'KOUNT_TRIGGERED_RULES' => 'Triggered Rules',
            'KOUNT_PAYMENT_SITE_ID' => 'kountPaymentSiteID',
            'KOUNT_MERCHANT_ID' => 'kountMerchantID',
            'WOO_CONSUMER_KEY' => 'wooConsumerKey',
            'WOO_CONSUMER_SECRET' => 'wooConsumerSecret',
            'WOO_API_BASE_URL' => 'wooAPIBaseURL',
            'RESPONSE_STATUS' => 'success',
            'RESPONSE_MESSAGE' => 'message',
            'ORDER_ID_ERROR' => 'Order ID required.',
            'DATA_NOT_FOUND' => 'Data not found',
            'AUTHORIZATION_FAILED' => 'Authorization failed.',
            'ADMIN_CREATED' => 'adminCreated',
            'CUSTOMER_IP' => 'customerIp',
            'NEEDS_PROCESSING' => 'needsProcessing',
            'NO_DEVICE_SESSION_ID' => 'no device session id',

            /**post auth*/
            'WOO_SITE' => 'wooSite',
            'WOO_STORE_ID' => 'wooStoreID',
            'PLUGIN_VERSION' => 'pluginVersion',
            'WOO_AUTHENTICATION_TOKEN' => 'wooAuthenticationToken',
            'MODE' => 'mode',
            'WOO_PLATFORM_VERSION' => 'wooPlatformVersion',
            'SOURCE' => 'source',
            'CART_ID' => 'cartID',
            'BROWSER_IP' => 'browserIp',
            'ORDER_NUMBER' => 'orderNumber',
            'CUSTOMER_ID' => 'customerID',
            'USER_NAME' => 'userName',
            'EMAIL_ADDRESS' => 'emailAddress',
            'FIRST_NAME' => 'firstName',
            'LAST_NAME' => 'lastName',
            'ACCOUNT_CREATION_DATE' => 'accountCreationDate',
            'LINE1' => 'line1',
            'LINE2' => 'line2',
            'CITY' => 'city',
            'STATE' => 'state',
            'POSTAL_CODE' => 'postalCode',
            'COUNTRY_CODE' => 'countryCode',
            'PHONE_NUMBER' => 'phoneNumber',
            'SHIPPING_METHOD_ID' => 'shippingMethodID',
            'SHIPPING_METHOD' => 'shippingMethod',
            'TYPE' => 'type',
            'PAYMENT_TRANSACTION_ID' => 'id',
            'PAYMENT_METHOD' => 'paymentMethod',
            'PAYMENT_METHOD_TITLE' => 'paymentMethodTitle',
            'PAYMENT_TYPE' => 'paymentType',
            'PAYMENT_ENCRYPTION' => 'paymentEncryption',
            'TOKEN' => 'token',
            'BIN' => 'bin',
            'LAST4' => 'last4',
            'CURRENCY' => 'currency',
            'IS_TEST' => 'isTest',
            'TOTAL' => 'total',
            'DISCOUNT_TOTAL' => 'discountTotal',
            'COUPON_TOTAL' => 'couponTotal',
            'COUPON_CODES' => 'couponCodes',
            'NAME' => 'name',
            'AMOUNT' => 'amount',
            'STATUS' => 'status',
            'AVS_CODE' => 'avsCode',
            'AVSZ_CODE' => 'avszCode',
            'CVV_CODE' => 'cvvCode',

            /**
             * Address / card verification results.
             *
             * Kount accepts only 'M' (match), 'N' (no match) or 'X' (unavailable)
             * for AVST/AVSZ/CVVR. 'X' is the safe default whenever the gateway
             * did not supply a verification result.
             */
            'VERIFICATION_MATCH' => 'M',
            'VERIFICATION_NO_MATCH' => 'N',
            'VERIFICATION_UNAVAILABLE' => 'X',

            /** Order meta written by KFPWOO_Gateway_Verification for Braintree orders. */
            'BRAINTREE_AVS_META_KEY' => '_wc_braintree_avs',
            'BRAINTREE_CVV_META_KEY' => '_wc_braintree_cvv',
            'BRAINTREE_AVS_POSTAL_CODE' => 'avsPostalCodeResponseCode',
            'BRAINTREE_AVS_STREET_ADDRESS' => 'avsStreetAddressResponseCode',
            'BRAINTREE_AVS_ERROR' => 'avsErrorResponseCode',

            'ID' => 'id',
            'SKU' => 'sku',
            'PRODUCT_ID' => 'productID',
            'PRODUCT_TYPE' => 'productType',
            'DESCRIPTION' => 'description',
            'PRICE' => 'price',
            'QUANTITY' => 'quantity',
            'IS_DIGITAL' => 'isDigital',
            'IS_GIFT_CARD' => 'isGiftCard',
            'VALUE' => 'value',
            'AUTHORIZATION' => 'authorization',
            'CARD' => 'CARD',
            'MASK' => 'MASK',
            'KHASH' => 'KHASH',
            'MODE_NAME' => 'post',
            'CUSTOMER_DETAILS' => 'customer',
            'BILLING_DETAILS' => 'billing',
            'SHIPPING_DETAILS' => 'shipping',
            'TRANSACTION_DETAILS' => 'transaction',
            'SHOPPING_CART' => 'shoppingCart',
            'ORDER_PROPERTIES' => 'orderProperties',
            'K360_API_KEY' => 'k360ApiKey',

            //Request parameter
            'API_URL' => 'api_url',
            'PAYLOAD' => 'payload',
            'METHOD' => 'method',

            //messages
            'DEVICE_DATA_COLLECTOR' => 'Device data collector',
            'DDC_URL' => 'DDC URL',
            'MISSING_REQUIRED_REQUEST_FILEDS' => 'Missing required request fields.',
            'API_RESPONSE' => 'API response',
            'UNKNOWN_ERROR_OCCURED' => 'Unknown error occurred',
            'RESPONSE_ORDER_ID' => 'Response order id',
            'ORDER_NOT_FOUND' => 'Order not found.',
            'INVALID_ORDER_ID_ERROR' => 'Invalid order ID.',
            'KOUNT_ORDER_STATUS_UPDATE' => 'Order status updated',
            'ORDER_NOTE_ADDED' => 'Order note added',
            'ORDER_NOTE_GENERATED' => 'Generated order note',
            'TRANSACTION_ID_NOT_FOUND' => 'Kount transaction ID not found.',
            'INVALID_ENS_WORKFLOW_MODE' => 'Invalid ENS workflow mode.',
            'ENS_WORKFLOW_MODE_REQUIRED' => 'ENS workflow mode required.',
            'DETAILS_UPDATE' => 'Kount details updated on order',
            'INVALID_KOUNT_TRANSACTION_ID' => 'Invalid kount transaction ID.',
            'PAYMENT_STATUS' => 'Payment status',
            'POST_AUTH_SUCCESS' => 'Post auth call successfully',
            'PRE_AUTH_SUCCESS' => 'Pre auth call successfully',
            'POST_AUTH_FAILED' => 'Post auth call failed',
            'PRE_AUTH_FAILED' => 'Pre auth call failed',
            'KOUNT_AUTO_STATUS' => 'Kount auto status',
            'SETTINGS_SAVED_SUCCESSFULLY' => 'Admin setting saved successfully.',
            'SETTING_UPDATED_SUCCESSFULLY' => 'Admin setting updated successfully.',
            'LOG_API_URL' => 'API URL',
            'LOG_METHOD' => 'Method',
            'ENS_ORDER_RESPONSE' => 'Order response from ENS',
            'ENS_NOTES' => 'Notes update from ENS',

            //logs
            'DDC_LOGS' => 'DDC_LOGS',
            'API_LOGS' => 'API_LOGS',
            'POST_AUTH_LOGS' => 'POST_AUTH_LOGS',
            'PRE_AUTH_LOGS' => 'PRE_AUTH_LOGS',
            'RESPONSE_LOGS' => 'RESPONSE_LOGS',
            'INSTALL_LOGS' => 'INSTALL_LOGS',
            'UNINSTALL_LOGS' => 'UNINSTALL_LOGS',
            'ENS_LOGS' => 'ENS_LOGS',
            'GATEWAY_VERIFICATION_LOGS' => 'GATEWAY_VERIFICATION_LOGS',

            /** ENS Callback */
            'KFPWOO_SESSION_ID' => 'kountSessionID',
            'LINE_ITEM_PROPERTIES' => 'lineItemProperties',
            'PRE_AUTH_MODE' => 'pre',
            'EDIT_ENS_UPDATE' => 'WORKFLOW_STATUS_EDIT',
            'ADD_NOTES_ENS' => 'WORKFLOW_NOTES_ADD',
            'KOUNT' => '[Kount]',
            'AGENT' => 'Agent ',
            'APPROVED_TRANSACTION_ID' => ' has updated the order to Approve for Transaction ID: ',
            'DECLINE_TRANSACTION_ID' => ' has updated the order to Decline for Transaction ID: ',
            'ADDED_NOTE' => ' has added the following note',
            'WITH_REASON' => ' with reason code: ',
            'TO_TRANSACTION' => ' to Transaction ID:',
            'ASSESSMENT_RESPONSE' => 'The Kount Risk Assessment responded with an Omniscore of ',
            'RECOMMENDATION' => ' and a recommendation of',
            'TRANSACTION_FOR' => ' for transaction ID: ',

            //default response
            'DECISION' => 'decision',
            'DEFAULT_DECISION' => 'A',
            // wooSite is required (nonzero) by the orchestrator proto but ignored for K360
            // (only the legacy RIS marshaller read it); remove once the proto drops the field
            'DEFAULT_WOO_SITE' => 'DEFAULT',
            'TRANSACTION_ID' => 'transactionID',
        ];
        return $constants;
    }

    /**
     * kfpwoo_payment_type
     * Returning all payment type
     * @return array
     */
    public function kfpwoo_payment_type()
    {
        $payment_type = [
            'applepay' => 'APAY',
            'creditcard' => 'CARD',
            'check' => 'CHEK',
            'greendotmoneypack' => 'GDMP',
            'googlecheckout' => 'GOOG',
            'billmelater' => 'BLML',
            'giftcard' => 'GIFT',
            'bpay' => 'BPAY',
            'neteller' => 'NETELLER',
            'giropay' => 'GIROPAY',
            'elv' => 'ELV',
            'mercadepago' => 'MERCADE_PAGO',
            'singleeuropaymentsarea' => 'SEPA',
            'interac' => 'INTERAC',
            'cartebleue' => 'CARTE_BLEUE',
            'poli' => 'POLI',
            'skrill' => 'SKRILL',
            'moneybookers' => 'SKRILL',
            'sofort' => 'SOFORT'
        ];
        return $payment_type;
    }

    /**
     * kfpwoo_order_status
     * Returning all order status
     * @return array
     */
    public function kfpwoo_order_status()
    {
        $order_status = [
            'ON_HOLD' => 'on-hold',
            'CANCELLED' => 'cancelled',
            'PROCESSING' => 'processing'
        ];
        return $order_status;
    }

    /**
     * kfpwoo_auto_status
     * Returing kount status
     * @return array
     */
    public function kfpwoo_auto_status()
    {
        $kount_auto_status = [
            'REVIEW' => 'R',
            'ESCALATE' => 'E',
            'ALLOW' => 'A',
            'DECLINE' => 'D'
        ];
        return $kount_auto_status;
    }

    /**
     * kfpwoo_response_meta_keys
     * Order meta keys holding the Kount assessment results.
     * These are persisted meta key names; do not change them.
     *
     * @return array
     */
    public function kfpwoo_response_meta_keys()
    {
        $kount_response_details = [
            'KOUNT_ASSESSMENT_SENT' => 'kount_ris_is_assessment_sent',
            'KOUNT_SCORE' => 'kount_RIS_score',
            'KOUNT_OMNISCORE' => 'kount_RIS_omniscore',
            'KOUNT_RESPONSE' => 'kount_RIS_response',
            'KOUNT_RESPONSE_REASON' => 'kount_RIS_response_reason',
            'KOUNT_RULES_TRIGGERED' => 'kount_RIS_rules_triggered',
            'KOUNT_TRANSACTION_ID' => 'kount_transaction_id',
            'KOUNT_GEOX' => 'kount_GEOX',
            'KOUNT_KAPT' => 'kount_KAPT',
            'KOUNT_CARDS' => 'kount_CARDS',
            'KOUNT_EMAIL' => 'kount_EMAIL',
            'KOUNT_DEVICES' => 'kount_DEVICES',
            'KOUNT_SESSION_ID' => 'kount_SESSION_ID',
            'KOUNT_TRIGGERED_RULES' => 'kount_TRIGGERED_RULES'
        ];
        return $kount_response_details;
    }

    /**
     * kfpwoo_pre_auth_constants
     *
     * @return array
     */
    public function kfpwoo_pre_auth_constants()
    {
        $pre_auth_constants = [
            'MODE' => 'pre',
        ];
        return $pre_auth_constants;
    }
}
