<?php

// Return Shortcode for WordPress

function getCometChatProShortCode($cometchat_pro_atts)
{
   
    global $current_user;
     $isAdmin = '0';
    if(in_array('administrator', $current_user->roles) || in_array('editor', $current_user->roles)){
      $isAdmin='1';
    }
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

    if($widget_version == 'v2' || $widget_version == 'v3') {

      $script_url = site_url().'/widget/cometchatwidget.js';
      if($widget_version == 'v3') {
        $script_url = site_url().'/widget/cometchatwidget.js';
      }

    // if ($widget_version == 'v2' || $widget_version == 'v3') {

    //   if (isset($_COOKIE['dev_mode']) && $_COOKIE['dev_mode'] === '1') {
    //     $dev_script_path = ABSPATH . 'widget_dev/cometchatwidget.js';
    //     if (file_exists($dev_script_path)) {
    //       $script_url = site_url() . '/widget_dev/cometchatwidget.js';
    //     } else {
    //       $script_url = site_url() . '/widget/cometchatwidget.js';
    //     }
    //   } else {
    //     $script_url = site_url() . '/widget/cometchatwidget.js';
    //   }
    
    //   if ($widget_version == 'v3') {
    //     if (isset($_COOKIE['dev_mode']) && $_COOKIE['dev_mode'] === '1') {
    //       $dev_script_path = ABSPATH . 'widget_dev/cometchatwidget.js';
    //       if (file_exists($dev_script_path)) {
    //         $script_url = site_url() . '/widget_dev/cometchatwidget.js';
    //       } else {
    //         $script_url = site_url() . '/widget/cometchatwidget.js';
    //       }
    //     } else {
    //       $script_url = site_url() . '/widget/cometchatwidget.js';
    //     }
    //   }

  wp_enqueue_script('cometchat_pro', $script_url, '2.4.30', time(), false);

  $liveStream ="<div>helloworld</div>";
  $html = <<<EOD
<div class="chat_container">
  <div id="cometchat1" class="chat_item empty"></div>
  <div id="cometchat2" class="chat_item empty"></div>
  <div id="cometchat3" class="chat_item empty"></div>
  <div id="cometchat4" class="chat_item empty"></div>
  <div id="cometchat5" class="chat_item empty"></div>
</div>
<script>
  (function ($) {
   function livestreamInit(groupId){
    return CometChatWidget.init({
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
                widgetID: "{$widget_id}",
                target:"#lw_stream_cometchat",
                roundedCorners: "false",
                height:"100%",
                width: "100%",
                docked: false,
                alignment: "{$widget_docked_position}",
                roundedCorners: "false",
                defaultID: groupId, //default UID (user) or GUID (group) to show,
                defaultType: "group", //user or group,
                isLiveStream: true
              }).then(response=>{
             
              });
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
   } 
   window.livestreamInit = livestreamInit;

   function init(docker) {
      //get dom with empty class
      var cometchatDoms = $(".empty")
        .filter(function() {
        var computedStyle = window.getComputedStyle(this);
        return computedStyle.getPropertyValue('display') !== 'none';
      });
      //return if no dom found
      if(cometchatDoms.length<1){return};
      var firstDom = cometchatDoms.last();
      //remove empty class
      if(!docker){
        firstDom.removeClass("empty");
        firstDom.addClass("hasChat");
      }
      //start to render cometchat on this dom
      id = firstDom.attr("id");
      return CometChatWidget.init({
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
                widgetID: "{$widget_id}",
                target: docker?"":"#"+id,
                roundedCorners: "true",
                height: docker?"{$widget_height}":"600px",
                width: docker?"{$widget_width}":"100%",
                docked: docker,
                alignment: "{$widget_docked_position}",
                roundedCorners: "{$rounded_corners}",
                defaultID: "{$default_id}", //default UID (user) or GUID (group) to show,
                defaultType: "{$default_type}", //user or group
              }).then(response=>{
                //remove class name empty
                if(!docker){
                  var launcher = $(".app__launcher").first();
                  console.log(launcher);
                  launcher.addClass("item__hide");
                }
               
              });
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
    }

    //function,close window
    function destoryChat(id){
      
      var chatDom=$("#"+id);
      if(!chatDom){
        return
      };
     
      //detory the children nodes
      chatDom.empty();
      chatDom.removeClass('hasChat');
      chatDom.addClass("empty")
      
      //open chat bubble
      var chatDoms=$(".hasChat")
         .filter(function() {
          var computedStyle = window.getComputedStyle(this);
          return computedStyle.getPropertyValue('display') !== 'none';
          });;;
      if(chatDoms.length<1){
        var launcher=$(".app__launcher").first(); 
        launcher.removeClass("item__hide"); 
      }
    };
   
    //update context to window
    window.init = init;
    window.destoryChat=destoryChat;
 
    window.addEventListener("DOMContentLoaded", async (event) => {
      init(true);

    });
    
   
  })(jQuery);
</script>
EOD;

}

return $html;

}

function removeAllQuotes($s) {
    $result = preg_replace("/[^a-zA-Z0-9\%\-]+/", "", html_entity_decode($s, ENT_QUOTES));
    return $result;
}

add_shortcode('cometchat-pro', 'getCometChatProShortCode');

