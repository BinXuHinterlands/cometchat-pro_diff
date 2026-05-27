<?php
function livestream_shortcode($atts) {
    
    //get cometchar metadata
    global $current_user;
    $vimeo_id = isset($_GET['vimeo_id']) ? sanitize_text_field($_GET['vimeo_id']) : 0;
    $chatroom_id = isset($_GET['chatroom_id']) ? sanitize_text_field($_GET['chatroom_id']) : '1';
    //524933864 supergroup
    if (is_user_logged_in()&&get_option('chat_status')) {
        $uid = $current_user->ID;
    } else {
      return '<div id="cometchat"></div>';
    }
    addUserToCometChatPro($uid);
    $authToken = get_user_meta( $uid, 'cometchat_pro_authtoken_'.get_option('cometchat_pro_appid'), true );

    $app_region = '';
    $app_id = '';

    $default_username = isset($cometchat_pro_atts['default-username']) ? removeAllQuotes($cometchat_pro_atts['default-username']) : '';
    $default_id = isset($cometchat_pro_atts['default-id']) ? removeAllQuotes($cometchat_pro_atts['default-id']) : '';
    $default_type = isset($cometchat_pro_atts['default-type']) ? removeAllQuotes($cometchat_pro_atts['default-type']) : '';
    $widget_id = isset($cometchat_pro_atts['widget-id']) ? removeAllQuotes($cometchat_pro_atts['widget-id']) : '';
    $widget_version = isset($cometchat_pro_atts['widget-version']) ? removeAllQuotes($cometchat_pro_atts['widget-version']) : '';

    $widget_height = isset($cometchat_pro_atts['widget-height']) ? removeAllQuotes($cometchat_pro_atts['widget-height']) : '';
    $widget_width = isset($cometchat_pro_atts['widget-width']) ? removeAllQuotes($cometchat_pro_atts['widget-width']) : '';

    $widget_docked = isset($cometchat_pro_atts['widget-docked']) ? removeAllQuotes($cometchat_pro_atts['widget-docked']) : '';
    $widget_docked_position = isset($cometchat_pro_atts['widget-docked-position']) ? removeAllQuotes($cometchat_pro_atts['widget-docked-position']) : '';

    $rounded_corners = isset($cometchat_pro_atts['rounded-corners']) ? removeAllQuotes($cometchat_pro_atts['rounded-corners']) : '';

    $app_region = get_option('cometchat_pro_region');
    $app_id = get_option('cometchat_pro_appid');

    if (!empty($default_username)) {
      $default_user = get_userdatabylogin($default_username);
      if($default_user){
           $default_id = $default_user->ID;
      }
    }

    if (empty($widget_version)) {
      $widget_version = 'v1';
    }

    if (empty($widget_docked)) {
      $widget_docked = 'false';
    }

    if (empty($rounded_corners)) {
      $rounded_corners = 'false';
    }
    //import live_widget for group chat only
      $script_url = 'http://sit/widget/cometchatwidget.js';
       wp_enqueue_script('cometchat_pro', $script_url, null, null, false);

    // 
    $livestream_url = "<div class='embed-container'><iframe id='lw_stream_iframe' src='https://player.vimeo.com/video/524933864' frameborder='0' webkitAllowFullScreen mozallowfullscreen allowFullScreen></iframe></div>";
    
     $livestream_url ="<div class='fluid-width-video-wrapper' style='padding-top: 50%;'><iframe id='lw_stream_iframe' src='https://player.vimeo.com/video/$vimeo_id' frameborder='0' webkitAllowFullScreen mozallowfullscreen allowFullScreen></iframe></div>";

return <<<EOD
       <div class="lw_widget_container"><div class="lw_stream_container"><div class='fluid-width-video-wrapper' style='padding-top: 50%;'><iframe id='lw_stream_iframe' src='https://player.vimeo.com/video/524933864' frameborder='0' webkitAllowFullScreen mozallowfullscreen allowFullScreen></iframe></div><div class="lw_cometchat_container"><div id='lw_stream_cometchat'></div></div></div></div>
       <script>
       window.liveChatroomId ="{$chatroom_id}";
window.addEventListener('DOMContentLoaded', (event) => {
    CometChatWidget.init({
        "appID": "{$app_id}",
        "appRegion": "{$app_region}",
    }).then(response => {
        console.log("Initialization completed successfully");
        //You can now call login function.
        CometChatWidget.login({
            "authToken": "{$authToken}"
        }).then(response => {
            CometChatWidget.launch({
                "widgetID": "019886dc-0a20-400c-bf9b-f02c9a5325de",
                "target": "#lw_stream_cometchat",
                "roundedCorners": "true",
                "height":"100%",
                "width": "100%",
                'alignment': '{$widget_docked_position}',
                'roundedCorners': '{$rounded_corners}',
                "defaultID": '{$default_id}', //default UID (user) or GUID (group) to show,
                "defaultType": '{$default_type}' //user or group
            });
        }, error => {
            console.log("User login failed with error:", error);
            //Check the reason for error and take appropriate action.
        });
    }, error => {
        console.log("Initialization failed with error:", error);
        //Check the reason for error and take appropriate action.
    });
});
</script>
EOD;;
}
add_shortcode('livestream_shortcode', 'livestream_shortcode'); 

//load assets
function load_livestream_assets(){
  $js_version = strval( filemtime( plugin_dir_path(__FILE__) . '../assets/livestream/livestream.js' ) );  
  $style_version = strval(filemtime(plugin_dir_path(__FILE__) . '../assets/livestream/livestream.css'));
  $js_version_bin= strval( filemtime( plugin_dir_path(__FILE__) . '../assets/livestream/bin.js' ) ); 
  $style_version_bin = strval(filemtime(plugin_dir_path(__FILE__) . '../assets/livestream/livewire-bin.css'));
  
  wp_enqueue_script("livestream_shortcode_js", dirname(plugin_dir_url( __FILE__ )).'/assets/livestream/livestream.js', array('jquery'), $js_version, true);
  wp_enqueue_style('livestream_shortcode_styles', dirname(plugin_dir_url( __FILE__ )).'/assets/livestream/livestream.css',array(),$style_version);
  //bin css js
  // wp_enqueue_style('bin_styles', dirname(plugin_dir_url( __FILE__ )).'/assets/livestream/livewire-bin.css',array(),$style_version_bin);
  // wp_enqueue_script("bin_js", dirname(plugin_dir_url( __FILE__ )).'/assets/livestream/bin.js', array('jquery'), $style_version_bin, true);
}
add_action('wp_enqueue_scripts', 'load_livestream_assets');



?>