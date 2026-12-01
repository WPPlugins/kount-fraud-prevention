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
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       http://kount.com/woocommerce-extension
 * @since      1.0.0
 *
 * @package    Kount
 * @subpackage Kount/admin/partials
 */

if (!defined('ABSPATH')) {
	exit;
}

class KFPWOO_Download_Log_File{

	public $upload_path;
	/**
	 * __construct
	 *
	 * @return void
	 */
	public function __construct(){
		$this->upload_path = KFPWOO_Event_logging::kfpwoo_log_dir();
	}

	/**
	 * kfpwoo_server_protocol
	 * returing server protocol
	 * @return string
	 */
	public function kfpwoo_server_protocol(){
		$protocol = is_ssl() ? "https://" : "http://";
		$host = isset($_SERVER['HTTP_HOST'])?sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])):'';
		$request_uri = isset($_SERVER['REQUEST_URI'])?sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])):'';
		return $protocol.$host.$request_uri;
	}

	/**
	 * kfpwoo_download_log
	 * creating zip and downloading file
	 * @param  mixed $download_file
	 * @return void
	 */
	public function kfpwoo_download_log($download_file){
		// Only Kount log files directly inside the logs folder may be downloaded.
		$download_file = basename($download_file);
		if (KFPWOO_Event_logging::kfpwoo_log_file_date($download_file) === '') {
			return;
		}
		//checking if folder exists or not
		if(is_dir($this->upload_path)){
			$filepath  =  $this->upload_path."/".$download_file;
			if(file_exists($filepath)) {
				header('Cache-Control: private, no-cache');
				header('Content-Description: File Transfer');
				header('Content-Disposition: attachment; filename="'.$download_file.'"');
				header("Content-Type: text/plain");
				header("Content-Transfer-Encoding: binary");
				header("Pragma: no-cache");
				header("Expires: 0");
				//clean headers
				ob_clean();
				flush();
				// Streamed with core PHP rather than WP_Filesystem, which would load the whole file into memory.
				readfile($filepath); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
				exit;
			}
		}
	}

	/**
	 * kfpwoo_sort_logs_list_array
	 * returing logs files creation dates array
	 * @return array
	 */
	public function kfpwoo_sort_logs_list_array(){
		// Kount log file names, newest first
		$files_arr	=	[];
		if(is_dir($this->upload_path)){
			foreach ((array) scandir($this->upload_path) as $filename) {
				if (KFPWOO_Event_logging::kfpwoo_log_file_date($filename) !== '') {
					$files_arr[] = $filename;
				}
			}
		}
		usort($files_arr, function ($a, $b) {
			return strcmp(KFPWOO_Event_logging::kfpwoo_log_file_date($b), KFPWOO_Event_logging::kfpwoo_log_file_date($a));
		});
		return $files_arr;
	}

	/**
	 * kfpwoo_logs_files_option_list
	 * creating option of log files
	 * @param  mixed $files_arr_new
	 * @return void
	 */
	public function kfpwoo_logs_files_option_list($files_arr_new){
		foreach($files_arr_new as $key => $filename){
			// The label shows the date only; the random part of the file name stays out of the page text.
			echo '<option value="'.esc_attr($filename).'" '.($key == 0?'selected':'').'>kount_logs-'.esc_html(KFPWOO_Event_logging::kfpwoo_log_file_date($filename)).'.log</option>';
		}
	}

	public function kfpwoo_section_data(){
		$section_array = array (
			array("Kount Settings","kount-settings",''),
		  	array("Event Logging","event_logging",''),
		  );
		  return $section_array;
	}
}

//object of class
$kfpwoo_download_obj = new KFPWOO_Download_Log_File();

// Download link on the settings page. Read-only for users who can open this page, so no nonce;
// the file name is restricted to Kount log files in kfpwoo_download_log().
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if(isset($_GET['download_file']))
{
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$kfpwoo_download_obj->kfpwoo_download_log(sanitize_file_name(wp_unslash($_GET['download_file'])));
}
//file dates array
$kfpwoo_files_arr = $kfpwoo_download_obj->kfpwoo_sort_logs_list_array();
//server protocol
$kfpwoo_protocol = $kfpwoo_download_obj->kfpwoo_server_protocol();

//section array
$kfpwoo_section_array = $kfpwoo_download_obj->kfpwoo_section_data();
?>

<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag set by options.php
if( isset($_GET['settings-updated']) ) {
	settings_errors();
} ?>


<!-- The Modal -->
<div id="kountModal" class="modal kount-admin-content">
	<!-- Modal content -->
	<div class="modal-content">
		<span class="close_kount_modal">&times;</span><!-- .close_kount_modal-->
	</div>
</div><!--Modal-->
<form method="post" action="options.php" class="kount-admin-content"><!--form start-->
	<div class="wrap"><!-- .wrap-->

	<div id="icon-options-general" class="icon32"></div><!-- #icon-options-general-->

	<div class="wrap">
		<div id="col-container">
			<div id="col-right">
				<div class="col-wrap">
					<div style="text-align: right;">
						<img src="<?php echo esc_url(plugins_url( '/assets/images/kount_logo.svg', dirname(__FILE__)));?>" />
					</div>
				</div>
			</div>
			<div id="col-left">
				<div class="col-wrap">
					<h1><?php esc_attr_e( 'Kount', 'kount-fraud-prevention' ); ?></h1>
					<div id="notice_block">
						<div id="setting-notice" class="notice notice-success is-dismissible">
							<p><strong><?php esc_attr_e('Settings saved.','kount-fraud-prevention') ?></strong></p>
							<button type="button" class="notice-dismiss">
								<span class="screen-reader-text">Dismiss this notice.</span>
							</button>
						</div>
					</div>
					<h2><?php esc_attr_e( 'A WooCommerce Extension', 'kount-fraud-prevention' ); ?></h2>
					<h1><?php esc_attr_e( 'Configuration Settings', 'kount-fraud-prevention' ); ?></h1>
				</div>
			</div>

		</div>
	</div>

	<div id="poststuff" ><!-- #poststuff start-->

		<div id="post-body" class="metabox-holder columns-2">

			<!-- main content -->
			<div id="post-body-content">

				<div class="meta-box-sortables ui-sortable">

					<div class="postbox">
					<!--Section-->
						<?php
							for ($kfpwoo_row = 0; $kfpwoo_row < count($kfpwoo_section_array); $kfpwoo_row++) {
									?>
									<div class="settings-section">
										<div class="left-col">
											<h2><?php echo esc_html( $kfpwoo_section_array[$kfpwoo_row][0] ); ?></h2>
										</div><!-- .left-col-->
										<div class="right-col" style="text-align: right;">
										&nbsp;
										</div><!-- .right-col-->
										<div class="content" align="right">
											<div class="inside-div"><?php
												settings_fields( 'kfpwoo_option_group' );
												do_settings_sections( $kfpwoo_section_array[$kfpwoo_row][1] );
											?>
											<?php
											if($kfpwoo_row == 0){
												?>
												<table class="form-table" role="presentation">
													<tbody>
														<tr>
															<th>&nbsp;</th>
															<td>
																<input type="button" name="regenerate_btn" id="regenerate_btn" class="button regenerate-button" value="Regenerate Consumer key & Secret key">
															</td>
														</tr>
													</tbody>
												</table>
											<?php
											}
											if($kfpwoo_row == 1){
												?>
												<table class="form-table" role="presentation">
													<tbody>
														<tr>
															<th scope="row"><?php esc_html_e( 'Download log file', 'kount-fraud-prevention' ); ?></th>
															<td>
																<select name="logs_files" id="logs_files" class="regular-text" style="width: 240px;">
																	<?php
																		$kfpwoo_download_obj->kfpwoo_logs_files_option_list($kfpwoo_files_arr);
																	?>
																</select>
																<input type="hidden" id="kount_page_url" value="<?php echo esc_url($kfpwoo_protocol); ?>" />
																<a name="download_btn" id="download_btn" class="button button-primary" href="#"><?php esc_html_e( 'Download file', 'kount-fraud-prevention' ); ?></a>
															</td>
														</tr>
													</tbody>
												</table>
												<?php
											}
											?>
											</div><!-- inside-div-->
									</div><!-- .collapsible-->
									<hr />
								</div><!-- .settings-section -->
								<?php
							}
						?>
						<div class="settings-section">
							<div class="submit-button" align="right" style="display:none;"><?php submit_button();?></div>
							<div class="submit-button" align="right">
								<p class="submit"><input type="button" name="submit_btn" id="submit_btn" class="button button-primary" value="Save Changes"></p>
							</div><!--Custom .submit-button -->
						</div> <!-- .settings-section -->
					</div>
					<!-- .postbox -->

				</div>
				<!-- .meta-box-sortables .ui-sortable -->

			</div>
			<!-- #postbox-container-1 .postbox-container -->

		</div>
		<!-- #post-body .metabox-holder .columns-2 -->

		<br class="clear">
	</div>
	<!-- #poststuff -->

</div> <!-- .wrap -->

</form><!--form end-->
