<?php

/**
* Plugin Name: CometChat (DO NOT UPGRADE!)
* Description: Voice, video & text chat for your WordPress site
* Version: 0.0.11
* Author: lw
* Author URI: 
*/

// Set this from '0' to '1' if the CometChat team asks you to
define('DEBUG_MODE','0');

// Do not edit below this line if you do not know what you are doing

include_once(ABSPATH.'wp-admin'.DIRECTORY_SEPARATOR.'includes'.DIRECTORY_SEPARATOR.'plugin.php');

include_once(plugin_dir_path( __FILE__ ).'includes/sync.php');
include_once(plugin_dir_path( __FILE__ ).'includes/shortcode.php');
include_once(plugin_dir_path( __FILE__ ).'includes/kernl-update-checker/kernl-update-checker.php');
include_once(plugin_dir_path( __FILE__ ).'includes/liveStreamShortcode.php');
include_once(plugin_dir_path( __FILE__ ).'includes/fullScreenVersionShortcode.php');
include_once(plugin_dir_path( __FILE__ ).'includes/csvDownloadShortcode.php');
include_once(plugin_dir_path( __FILE__ ).'API.php');
include_once(plugin_dir_path( __FILE__ ).'chat_csv.php');

// Active CometChat

function activeCometChatPro() {

}

register_activation_hook( __FILE__, 'activeCometChatPro');

// Uninstall CometChat

function uninstallCometchatPro() {
	delete_option('cometchat_pro_appid');
	delete_option('cometchat_pro_apikey');
	delete_option('cometchat_pro_authkey');
	delete_option('cometchat_pro_region');
  	delete_option('cometchat_pro_version');
  	delete_option('cometchat_pro_footer');
}

register_uninstall_hook( __FILE__, 'uninstallCometchatPro' );

// Add to WordPress Admin Settings Menu

function addCometChatProSettingsToMenu() {
	add_options_page( 'CometChat', 'CometChat', 'manage_options', 'cometchat-pro/includes/settings.php', '', null );
}

add_action('admin_menu', 'addCometChatProSettingsToMenu');

function addCometChatProSettingsToPlugins($links) {
  $settings_link = '<a href="options-general.php?page=cometchat-pro/includes/settings.php">Settings</a>';
  array_unshift($links, $settings_link);
  return $links;
}

add_filter("plugin_action_links_cometchat-pro/cometchat-pro.php", 'addCometChatProSettingsToPlugins' );

// Add Settings Update AJAX Action

function updateCometChatProSettings() {
	$_POST = stripslashes_deep( $_POST );
	$cometchat_pro_appid = !empty($_POST['cometchat_pro_appid']) ? $_POST['cometchat_pro_appid'] : '';
	$cometchat_pro_apikey = !empty($_POST['cometchat_pro_apikey']) ? $_POST['cometchat_pro_apikey'] : '';
	$cometchat_pro_region = !empty($_POST['cometchat_pro_region']) ? $_POST['cometchat_pro_region'] : '';
	$cometchat_pro_version = !empty($_POST['cometchat_pro_version']) ? $_POST['cometchat_pro_version'] : '';
	$cometchat_pro_footer = !empty($_POST['cometchat_pro_footer']) ? $_POST['cometchat_pro_footer'] : '';
  $chat_status = !empty($_POST['chat_status']) ? $_POST['chat_status'] : '0';

	update_option( 'cometchat_pro_appid' , $cometchat_pro_appid);
	update_option( 'cometchat_pro_apikey' , $cometchat_pro_apikey);
	update_option( 'cometchat_pro_region' , $cometchat_pro_region);
	update_option( 'cometchat_pro_version' , $cometchat_pro_version);
	update_option( 'cometchat_pro_footer' , $cometchat_pro_footer);
  update_option( 'chat_status' , $chat_status);

	addUserToCometChatPro(get_current_user_id());
	//remove chat permission when chat_status != 1
	if(empty($_POST['chat_status'])){
		$data =array ("featuresToRestrict"=>["createMessage"]);
		$result = callCometChatProAPI('roles/livewire-member/restrictedfeatures',$data);
		$result = callCometChatProAPI('roles/default/restrictedfeatures',$data);
		// error_log(wp_remote_retrieve_body($result));
	}
	//add chat permission when chat_status == 1
	if(!empty($_POST['chat_status'])){
		$data =array ("featuresToAllow"=>["createMessage"]);
		$result = callCometChatProAPI('roles/livewire-member/restrictedfeatures',$data,$method = 'DELETE');
			$result = callCometChatProAPI('roles/default/restrictedfeatures',$data,$method = 'DELETE');
		// error_log(wp_remote_retrieve_body($result));
	}
	
	header('Content-Type: application/json');
	echo json_encode(array('success' => 'CometChat Settings Updated Successfully'));
	wp_die();
}

add_action( 'wp_ajax_cometchat_pro_settings', 'updateCometChatProSettings' );

// Add plugin auto-update feature

// $KernlUpdater = Puc_v4_Factory::buildUpdateChecker(
//     'https://kernl.us/api/v1/updates/5ef230152980c745899ab634/',
//     __FILE__,
//     'cometchat-pro',
//     1
// );

// Add CometChat to Footer

function addCometChatProToFooter() {
	echo do_shortcode(get_option('cometchat_pro_footer'));
}

if (get_option('cometchat_pro_footer')) {
	add_action('wp_footer','addCometChatProToFooter');
}

// Debug Mode

// If you prefer to perform your own debugging, you can modify these credentials
define('PAPERTRAIL_HOSTNAME','logs6.papertrailapp.com');
define('PAPERTRAIL_PORT','42725');

function debugLog($message, $component = "", $program = "") {
  $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
  foreach(explode("\n", $message) as $line) {
    $syslog_message = "<22>" . date('M d H:i:s ') . $program . ' ' . $component . ': ' . $line;
    socket_sendto($sock, $syslog_message, strlen($syslog_message), 0, PAPERTRAIL_HOSTNAME, PAPERTRAIL_PORT);
  }
  socket_close($sock);
}
