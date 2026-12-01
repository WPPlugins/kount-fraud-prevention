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
 * Delete Kount Logs
 *
 * This is used for deleting logs
 *
 * @since      1.0.0
 * @package    Kount
 * @subpackage Kount/KFPWOO_Delete_Kount_Logs
 * @author     Kount Inc. <developer@kount.com>
 *
 */

class KFPWOO_Delete_Kount_Logs {
    /**
     * Load
     * deleting older logs
     * @return void
     */
    public function kfpwoo_load_logs(){
        /**days for logs delete */
        $delete_days        =   KFPWOO_Merchant_Settings::$delete_logs_in;
        $days               =   "-".$delete_days." days";
        $till_date          =   gmdate('Y-m-d', strtotime($days));
        $kount_logs_dir     =   KFPWOO_Event_logging::kfpwoo_log_dir();
        if (!is_dir($kount_logs_dir)) {
            return;
        }
        foreach ((array) scandir($kount_logs_dir) as $filename) {
            $file_date = KFPWOO_Event_logging::kfpwoo_log_file_date($filename);
            if ($file_date !== '' && $till_date >= $file_date) {
                /**delete file */
                wp_delete_file($kount_logs_dir . '/' . $filename);
            }
        }

    }

}
//object of class
(new KFPWOO_Delete_Kount_Logs())->kfpwoo_load_logs();
