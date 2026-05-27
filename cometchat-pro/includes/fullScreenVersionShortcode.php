<?php

// Return Shortcode for WordPress

function getCometChatFullScreen($cometchat_pro_atts){
    global $current_user;

    if (is_user_logged_in()&&get_option('chat_status')) {
        $uid = $current_user->ID;
    } else {
      return '<div id="cometchat">chat is either closed or you do not have access to this feature.</div>';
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

    $script_url = site_url().'/widget/cometchatwidget.js';
   
    wp_enqueue_script('cometchat_full_screen', $script_url, null, null, false);

    $html = <<<EOD
    <div id="cometchat_full_screen"></div>
    <script>   
    window.onload = (event) => {
       CometChatWidget.init({
          appID: "{$app_id}",
          appRegion: "{$app_region}",
          }).then(
          (response) => {
            console.log("Initialization completed successfully");
            //You can now call login function.
            CometChatWidget.login({
              authToken: "{$authToken}",
            }).then(
              (response) => {
                CometChatWidget.launch({
                  widgetID: "07c981b3-b87b-4d8f-9e2d-bcdb92c698cf",
                  target: "#cometchat_full_screen",
                  roundedCorners: "true",
                  height: "80vh",
                  width: "100%",
                  alignment: "{$widget_docked_position}",
                  roundedCorners: "{$rounded_corners}",
                  defaultID: "{$default_id}", //default UID (user) or GUID (group) to show,
                  defaultType: "{$default_type}", //user or group
                  isLiveStream: true
                })
              },
              (error) => {
                console.log("User login failed with error:", error);
                //Check the reason for error and take appropriate action.
              }
            );
          },
          (error) => {
            console.log("Initialization failed with error:", error);
            //Check the reason for error and take appropriate action.
          }
        );
    };
        </script>
   EOD;
return $html;

}

add_shortcode('full_screen_chat', 'getCometChatFullScreen');

