<?php

// Start/Destroy CometChat session on login/logout

function registerCometChatProSession()
{
    if (!session_id()) {
        session_id();
        session_start();
    }
}

function destroyCometChatProSession()
{
    if (session_id()) {
        session_destroy();
    }
}

add_action('wp_login', 'registerCometChatProSession');
add_action('wp_logout', 'destroyCometChatProSession');


// Register the user on login/registration

function addUserToCometChatProPreCheck($login,$user) {
  $id = $user->ID;
  addUserToCometChatPro($user->ID);
}

function addUserToCometChatPro($id)
{

  $appid = get_option('cometchat_pro_appid');

  if (!array_key_exists('cometchat_pro_usercreated_'.$appid, get_user_meta($id))) {
    $user_info = get_userdata($id);

    $avatar = get_avatar_url($id);
    $avatar = !empty(getUserAvatarForCometChatPro($id)) ? getUserAvatarForCometChatPro($id) : $avatar;
    $avatar = validateAvatarURL($avatar);

    if (!empty($user_info) && property_exists($user_info, 'data')) {
        $username = '';
        // if (empty($username)) {
        //     $username = trim($user_info->first_name . ' ' . $user_info->last_name);
        // }
        if (empty($username)) {
            $username = $user_info->user_login;
            if(strpos($username, '@') !== false){
	           $username = strstr($username, '@', true);
            }
        }
         $profile_type = 'livewire-member';
         $profile_type_bb = bp_get_member_type($id);
         if(!empty($profile_type_bb)){
            $profile_type = $profile_type_bb;
         }
         $pronouns = lw_get_pronouns_for_cometchat($id);
          if (!empty($pronouns) && strpos($username, '(') === false && strpos($username, '[') === false) {
             $username = $username . ' (' . $pronouns . ')';
          }
          $result = callCometChatProAPI(
             'users',
             [
                 'uid' => $id,
                 'name' => $username,
                 'avatar' => $avatar,
                 "role"=>$profile_type ,
                 'withAuthToken'=>true,
             ]
         );
        $result = json_decode(wp_remote_retrieve_body($result));

        if (!empty($result)) {
            if (property_exists($result, 'data')) {
                add_user_meta($id, 'cometchat_pro_usercreated_'.$appid, true);
                $authToken = $result->data->authToken;
                update_user_meta( $id, 'cometchat_pro_authtoken_'.$appid, $authToken );
            } else {
              if (DEBUG_MODE == 1) debugLog("API call results incorrect: ".print_r($result,true));
            }
        } else {
          if (DEBUG_MODE == 1) debugLog("API call results empty: ".$id);
        }
    } else {
      if (DEBUG_MODE == 1) debugLog("User info missing: ".$id);
    }
  } else {
    if (DEBUG_MODE == 1) debugLog("User metadata key exists: ".$id);
  }

  $authToken = get_user_meta( $id, 'cometchat_pro_authtoken_'.$appid, true );

  if (empty($authToken)) {
    $result = callCometChatProAPI(
        'users/' . $id . '/auth_tokens',
        []
    );
    $result = json_decode(wp_remote_retrieve_body($result));

    $authToken = $result->data->authToken;
    update_user_meta( $id, 'cometchat_pro_authtoken_'.$appid, $authToken );

  }


}

add_action('wp_login', 'addUserToCometChatProPreCheck', 10, 2);
add_action('user_register', 'addUserToCometChatPro');

// Update the user when profile is updated

function updateUserInCometChatPro($id)
{
    addUserToCometChatPro($id); // Add user if they do not exist
    $user_info = get_userdata($id);
    $avatar = get_avatar_url($id);
    $avatar = !empty(getUserAvatarForCometChatPro($id)) ? getUserAvatarForCometChatPro($id) : $avatar;
    $avatar = validateAvatarURL($avatar);
    if (!empty($user_info)) {
        $username = '';
        // if (empty($username)) {
        //     $username = trim($user_info->first_name . ' ' . $user_info->last_name);
        // }
        if (empty($username)) {
            $username = $user_info->user_login;
            if(strpos($username, '@') !== false){
	           $username = strstr($username, '@', true);
            }
        }
        
        $profile_type = bp_get_member_type( $id);
        if(!empty($profile_type)){
            $payload = array(
                'name' => $username,
                'avatar' => $avatar,
                'role' => $profile_type
            );
        }
         if(empty($profile_type)){
            $payload = array(
                'name' => $username,
                'avatar' => $avatar
            );
        }
        
        $pronouns = lw_get_pronouns_for_cometchat($id);
        if (!empty($pronouns)) {
            $payload['name'] = (strpos($username, '(') === false && strpos($username, '[') === false)
                ? $username . ' (' . $pronouns . ')' 
                : $username;
        }
        
        $result = callCometChatProAPI(
            'users/' . $id,
             $payload,
            'PUT'
        );
        $result = json_decode(wp_remote_retrieve_body($result));
        
    }
}

add_action('profile_update', 'updateUserInCometChatPro');
add_action('xprofile_avatar_uploaded', 'updateUserInCometChatPro'); // BuddyBoss


// If Buddypress is active, manage friend relationships

function addFriendsInCometChatPro($args)
{
    global $wpdb;

    $result = $wpdb->get_results("SELECT * FROM wp_bp_friends WHERE id = " . $args);
    $record = $result[0];
    $initiator_user_id = $record->initiator_user_id;
    $friend_user_id = $record->friend_user_id;
    $is_confirmed = $record->is_confirmed;

    $result = callCometChatProAPI(
        'users/' . $initiator_user_id . '/friends',
        [
            'accepted' => [$friend_user_id]
        ]
    );
    $result = json_decode(wp_remote_retrieve_body($result));
}

function checkFriendsFromCometChatPro($args)
{
    global $wpdb;
    global $friendsForCometChatPro;

    $result = $wpdb->get_results("SELECT * FROM wp_bp_friends WHERE id = " . $args);
    $record = $result[0];
    $initiator_user_id = $record->initiator_user_id;
    $friend_user_id = $record->friend_user_id;

    $friendsForCometChatPro = [
        'uid' => $initiator_user_id,
        'fuid' => $friend_user_id
    ];
}

function removeFriendsFromCometChatPro($args)
{
    global $friendsForCometChatPro;

    $result = callCometChatProAPI('users/' . $friendsForCometChatPro['uid'] . '/friends', [
        'friends' => [$friendsForCometChatPro['fuid']]
    ], 'DELETE');
    $result = json_decode(wp_remote_retrieve_body($result));
}

function validateAvatarURL($url) {

    /**
     * if http|https is missing in the avatar url
     */
    if(parse_url($url, PHP_URL_SCHEME) == null) {
        $url = 'https:' . html_entity_decode($url);
    }

    return $url;
}

if (function_exists('bp_is_active')) {
    add_action('friends_friendship_accepted', 'addFriendsInCometChatPro');
    add_action('friends_before_friendship_delete', 'checkFriendsFromCometChatPro');
    add_action('friends_friendship_post_delete', 'removeFriendsFromCometChatPro');
}

// Get User Avatar from BuddyPress

function getUserAvatarForCometChatPro($id)
{
    $avatar = '';
    if (function_exists('bp_core_fetch_avatar')) {
        $avatar = bp_core_fetch_avatar(
            array(
                'item_id'     => $id,
                'type'         => 'thumb',
                'width'     => 32,
                'height'    => 32,
                'class'     => 'friend-avatar',
                'html'        => false
            )
        );
    }
    return $avatar;
}

// Call CometChat API

function callCometChatProAPI($action, $data, $method = 'POST') {
    $cometchat_pro_appid = get_option('cometchat_pro_appid');
    $cometchat_pro_apikey = get_option('cometchat_pro_apikey');
    $cometchat_pro_region = get_option('cometchat_pro_region');
    $cometchat_pro_version = get_option('cometchat_pro_version');

    if (empty($cometchat_pro_version)) {
      $cometchat_pro_version = "2";
    }

    $url = "https://api-".$cometchat_pro_region.".cometchat.io/v".$cometchat_pro_version.".0/".$action;

    if($method == "GET") {
        return $result = wp_remote_get($url, array(
                'method'    => $method,
                'headers'   => array(
                    'Content-Type'  =>  'application/json',
                    'Accept'  =>  'application/json',
                    'appid' => $cometchat_pro_appid,
                    'apiKey' => $cometchat_pro_apikey
                )
            )
        );
    }

    return $result = wp_remote_post($url, array(
                'method'    => $method,
                'body'      => json_encode($data),
                'headers'   => array(
                    'Content-Type'  =>  'application/json',
                    'Accept'  =>  'application/json',
                    'appid' => $cometchat_pro_appid,
                    'apiKey' => $cometchat_pro_apikey
                )
            )
        );

}

function deactive($user_id){
    $cometchat_pro_appid = get_option('cometchat_pro_appid');
    $cometchat_pro_apikey = get_option('cometchat_pro_apikey');
    $cometchat_pro_region = get_option('cometchat_pro_region');
    $cometchat_pro_version = get_option('cometchat_pro_version');

    $url ="https://".$cometchat_pro_appid.".api-us.cometchat.io/v3/users";
    $method="DELET"."E";
    $data=array(
        "uidsToDeactivate"=>[$user_id],
    );
    $data=(object)$data;
    return $result = wp_remote_post($url, array(
                'method'    => $method,
                'body'      => json_encode($data),
                'headers'   => array(
                    'Content-Type'  =>  'application/json',
                    'Accept'  =>  'application/json',
                    'apiKey' => $cometchat_pro_apikey
                )
            )
        );
}
//delete a user when user is deleted in WP

function cometchat_delete($user_id){
    $cometchat_pro_appid = get_option('cometchat_pro_appid');
    $cometchat_pro_apikey = get_option('cometchat_pro_apikey');
    $cometchat_pro_region = get_option('cometchat_pro_region');
    $cometchat_pro_version = get_option('cometchat_pro_version');

     $url ="https://".$cometchat_pro_appid.".api-us.cometchat.io/v3/users/$user_id";
     $method="DELET"."E";
     $data=array(
        "permanent"=>true,
     );
     $data=(object)$data;
     $result = wp_remote_post($url, array(
                'method'    => $method,
                'body'      => json_encode($data),
                'headers'   => array(
                    'Content-Type'  =>  'application/json',
                    'Accept'  =>  'application/json',
                    'apiKey' => $cometchat_pro_apikey
                )
            )
     );

    if (is_wp_error($response)) {
        error_log("CometChat API request failed: " . $response->get_error_message());
        file_put_contents( plugin_dir_path(__FILE__) . 'cometchat-log.txt', 'delete user faild'.$user_id, FILE_APPEND);
        return;
    }
    return;
}
add_action('delete_user', 'cometchat_delete', 10, 1);

// Helper: Get pronouns for CometChat (respect visibility: only Public and All Members)
function lw_get_pronouns_for_cometchat($user_id) {
    $pronouns = '';
    if (function_exists('xprofile_get_field_id_from_name')) {
        $field_id = xprofile_get_field_id_from_name('Pronouns');
        if ($field_id) {
            $visibility = xprofile_get_field_visibility_level($field_id, $user_id);
            if (in_array($visibility, array('public', 'loggedin'), true)) {
                $value = xprofile_get_field_data('Pronouns', $user_id);
                if (is_string($value)) {
                    $pronouns = trim($value);
                }
            }
        }
    }
    return $pronouns;
}

// Pronouns
function updateCometChatUserMetadata($user_login, $user) {
    $user_id = $user->ID;

    $result = callCometChatProAPI(
            'users/'.$user_id,
            [],
            'GET'
        );
    $result = json_decode(wp_remote_retrieve_body($result));

    $cometchat_metadata = new stdClass();
    
    if (isset($result->data->metadata) && is_object($result->data->metadata)) {
        $cometchat_metadata = $result->data->metadata;
    }

    $pronouns_field_id = function_exists('xprofile_get_field_id_from_name') ? xprofile_get_field_id_from_name('Pronouns') : 0;
    $visibility = $pronouns_field_id ? xprofile_get_field_visibility_level($pronouns_field_id, $user_id) : 'public';
    $allowed_visibilities = array('public', 'loggedin');

    if (in_array($visibility, $allowed_visibilities, true)) {
        $pronouns = xprofile_get_field_data('Pronouns', $user_id);
        if (is_string($pronouns) && strlen(trim($pronouns)) > 0) {
            $cometchat_metadata->pronouns = trim($pronouns);
        } else {
            $cometchat_metadata->pronouns = null;
        }
    } else {
        // When visibility is not Public or All Members (e.g., Only Me or Friends), clear pronouns in CometChat
        $cometchat_metadata -> pronouns = null;
    }

    $response = callCometChatProAPI(
        'users/' . $user_id,
        [
            'metadata' => $cometchat_metadata,
        ],
        'PUT'
    );
    $response = json_decode(wp_remote_retrieve_body($response));  

    // $user_meta = get_user_meta( $user_id );
    // $description = 'No Description';

    // if (isset($user_meta['description'])) {
    //     if (isset($user_meta['description'][0])) {
    //         $description = $user_meta['description'][0];
    //     }
    // }

    // if ( function_exists('bp_xprofile_get_groups') ) {
    //     $fileds = bp_xprofile_get_groups(array(
    //         'fetch_fields' => true,
    //         'fetch_field_data' => true,
    //         'user_id' => $user_id,
    //     ));
    // }


    error_log('CometChat API Raw Response Body Pronouns: ' 
    . print_r($cometchat_metadata, true)
    );
    error_log('CometChat API Response: ' 
    . print_r($response, true)
    );
}

add_action('wp_login', 'updateCometChatUserMetadata', 20, 2);
