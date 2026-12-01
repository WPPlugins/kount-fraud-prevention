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

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Event logging
 *
 * This class is responsible for event logging
 *
 * @since      1.0.0
 * @package    Kount
 * @subpackage Kount/KFPWOO_Event_logging
 * @author     Kount Inc. <developer@kount.com>
 *
 */

require plugin_dir_path( dirname( __FILE__ ) ) . '/vendor/autoload.php';
use Monolog\Handler\StreamHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;

class KFPWOO_Event_logging {

    /** Option holding the random part of the log file names. */
    const KFPWOO_LOG_TOKEN_OPTION = 'kfpwoo_log_file_token';

    /** Payload keys whose values are never written to the log. */
    const KFPWOO_REDACTED_KEYS = array(
        'k360ApiKey', 'emailAddress', 'firstName', 'lastName', 'userName', 'line1', 'line2',
        'postalCode', 'phoneNumber', 'browserIp', 'customerIp', 'token', 'bin', 'last4',
    );

    /** @var bool set once the log folder guard files have been checked in this request */
    private static $kfpwoo_dir_guarded = false;

    /**public variables */
    public $level, $logger, $upload_dir;

    /**
     * __construct
     * It will all automatically when the call load
     */
    public function __construct(){
        $this->level        =   KFPWOO_Merchant_Settings::$logs_level;
        $this->upload_dir   =   self::kfpwoo_log_dir();
     }

    /**
     * kfpwoo_log_dir
     * Folder that holds the Kount log files (shared with WooCommerce logs).
     * @return string
     */
    public static function kfpwoo_log_dir() {
        $uploads = wp_upload_dir();
        return $uploads['basedir'] . '/wc-logs';
    }

    /**
     * kfpwoo_log_token
     * Random part of the log file names, so the files cannot be fetched by guessing a URL
     * on servers that ignore .htaccess (nginx). Created on first use; existing log files
     * with the old guessable names are renamed at the same time.
     * @return string
     */
    public static function kfpwoo_log_token() {
        $token = get_option(self::KFPWOO_LOG_TOKEN_OPTION);
        if (is_string($token) && preg_match('/^[a-f0-9]{32}$/', $token)) {
            return $token;
        }
        $token = bin2hex(random_bytes(16));
        update_option(self::KFPWOO_LOG_TOKEN_OPTION, $token, false);
        self::kfpwoo_rename_legacy_logs($token);
        return $token;
    }

    /**
     * kfpwoo_rename_legacy_logs
     * Give log files written before KTPA-3366 (kount_logs-YYYY-MM-DD.log) the unguessable name.
     * @param  string $token
     * @return void
     */
    private static function kfpwoo_rename_legacy_logs($token) {
        $dir = self::kfpwoo_log_dir();
        if (!is_dir($dir)) {
            return;
        }
        foreach ((array) scandir($dir) as $file) {
            if (preg_match('/^kount_logs-(\d{4}-\d{2}-\d{2})\.log$/', (string) $file, $m)) {
                $target = $dir . '/kount_logs-' . $token . '-' . $m[1] . '.log';
                if (!file_exists($target)) {
                    // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
                    @rename($dir . '/' . $file, $target);
                }
            }
        }
    }

    /**
     * kfpwoo_log_file_date
     * Date (YYYY-MM-DD) of a Kount log file name, for both the current and the old naming.
     * @param  string $filename
     * @return string empty when the name is not a Kount log file
     */
    public static function kfpwoo_log_file_date($filename) {
        if (preg_match('/^kount_logs-(?:[a-f0-9]{32}-)?(\d{4}-\d{2}-\d{2})\.log$/', (string) $filename, $m)) {
            return $m[1];
        }
        return '';
    }

    /**
     * kfpwoo_redact
     * JSON for a log line with secrets and personal data replaced.
     * @param  mixed $data object or array (e.g. an assessment payload)
     * @return string
     */
    public static function kfpwoo_redact($data) {
        $array = json_decode(wp_json_encode($data), true);
        if (!is_array($array)) {
            return '';
        }
        return wp_json_encode(self::kfpwoo_redact_array($array));
    }

    private static function kfpwoo_redact_array(array $data) {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::kfpwoo_redact_array($value);
            } elseif (in_array($key, self::KFPWOO_REDACTED_KEYS, true) && $value !== '' && $value !== null) {
                $data[$key] = '[redacted]';
            }
        }
        return $data;
    }

     public function kfpwoo_get_log_filename() {
        return $this->upload_dir . '/kount_logs-' . self::kfpwoo_log_token();
     }

    /**
     * kfpwoo_guard_log_dir
     * Make sure the log folder blocks directory listing and (on Apache) direct access.
     * WooCommerce normally creates these files; they are only written when missing.
     * @return void
     */
    private function kfpwoo_guard_log_dir() {
        if (self::$kfpwoo_dir_guarded) {
            return;
        }
        self::$kfpwoo_dir_guarded = true;
        if (!wp_mkdir_p($this->upload_dir)) {
            return;
        }
        $guards = array('index.html' => '', '.htaccess' => 'deny from all');
        foreach ($guards as $name => $content) {
            if (!file_exists($this->upload_dir . '/' . $name)) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
                @file_put_contents($this->upload_dir . '/' . $name, $content);
            }
        }
    }

    /**
     * kfpwoo_write
     * @param  string $channel_name
     * @param  int    $level Monolog level
     * @param  string $session_ID
     * @param  string $msg
     * @return void
     */
    private function kfpwoo_write($channel_name, $level, $session_ID, $msg) {
        $this->kfpwoo_guard_log_dir();
        $this->logger = new Logger($channel_name);
        //Rotation logs
        $this->logger->pushHandler(new RotatingFileHandler($this->kfpwoo_get_log_filename() . '.log', $level));
        $this->logger->addRecord($level, ($session_ID != "" ? ('Session ID: '.$session_ID.', Message : '.$msg) : ('Message : '.$msg)));
    }

    /**
     * kfpwoo_debug_logs
     * It will logs all debug, error, info level logs
     * @param  mixed $channel_name
     * @param  mixed $session_ID
     * @param  mixed $msg
     * @return void
     */
    public function kfpwoo_debug_logs($channel_name, $session_ID, $msg) {
        if($this->level != "debug" ){
            return;
        }
        $this->kfpwoo_write($channel_name, Logger::DEBUG, $session_ID, $msg);
    }

   /**
    * kfpwoo_info_logs
    * It will logs all error and info level logs
    * @param  mixed $channel_name
    * @param  mixed $session_ID
    * @param  mixed $msg
    * @return void
    */
   public function kfpwoo_info_logs($channel_name, $session_ID, $msg){
        if($this->level != "info" && $this->level != "debug"){
            return;
        }
        $this->kfpwoo_write($channel_name, Logger::INFO, $session_ID, $msg);
   }

   /**
    * kfpwoo_error_logs
    * It will logs only error level logs
    * @param  mixed $channel_name
    * @param  mixed $session_ID
    * @param  mixed $msg
    * @return void
    */
   public function kfpwoo_error_logs($channel_name, $session_ID, $msg){
        if($this->level != "error" && $this->level != "debug" && $this->level != "info" ){
            return;
        }
        $this->kfpwoo_write($channel_name, Logger::ERROR, $session_ID, $msg);
   }

   /**
       * kfpwoo_warning_logs
       * It will logs only warning level logs
       * @param  mixed $channel_name
       * @param  mixed $session_ID
       * @param  mixed $msg
       * @return void
       */
   public function kfpwoo_warning_logs($channel_name, $session_ID, $msg){
       if($this->level != "info" && $this->level != "debug"){
            return;
       }
       $this->kfpwoo_write($channel_name, Logger::WARNING, $session_ID, $msg);
   }

}
