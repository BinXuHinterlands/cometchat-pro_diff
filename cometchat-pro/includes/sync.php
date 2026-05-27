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
        if (empty($username)) {
            $username = trim($user_info->first_name . ' ' . $user_info->last_name);
        }
        if (empty($username)) {
            $username = $user_info->user_login;
            if(strpos($username, '@') !== false){
	           $username = strstr($username, '@', true);
            }
        }
        $profile_type = 'livewire-member';
        if (function_exists('bp_get_member_type')) {
          $profile_type_bb = bp_get_member_type($id);
          if(!empty($profile_type_bb)){
             $profile_type = $profile_type_bb;
          }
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
                'role' => $profile_type,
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
  $createAuthToken = true;

  if (!empty($authToken)) {
    $result = callCometChatProAPI(
      'users/' . $id . '/auth_tokens/' . $authToken,
      [],
      'GET'
    );
    $result = json_decode(wp_remote_retrieve_body($result));
    if (!empty($result) && property_exists($result, 'data') && property_exists($result->data, 'authToken')) {
      $createAuthToken = false;
    }
  }
  
  if ($createAuthToken) {
    $result = callCometChatProAPI(
      'users/' . $id . '/auth_tokens/',
      [],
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
        if (empty($username)) {
            $username = trim($user_info->first_name . ' ' . $user_info->last_name);
        }
        if (empty($username)) {
            $username = $user_info->user_login;
            if(strpos($username, '@') !== false){
	           $username = strstr($username, '@', true);
            }
        }
        $profile_type = '';
        if (function_exists('bp_get_member_type')) {
          $profile_type = bp_get_member_type($id);
        }
        $pronouns = lw_get_pronouns_for_cometchat($id);
        $final_name = $username;
        if (!empty($pronouns) && strpos($final_name, '(') === false && strpos($final_name, '[') === false) {
          $final_name = $final_name . ' (' . $pronouns . ')';
        }
        $payload = [
          'name' => $final_name,
          'avatar' => $avatar,
        ];
        if (!empty($profile_type)) {
          $payload['role'] = $profile_type;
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
    $args = array(
        'method' => $method,
        'headers' => array(
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'appid' => $cometchat_pro_appid,
            'apiKey' => $cometchat_pro_apikey,
        ),
    );
    if ($method !== 'GET' && !empty($data)) {
        $args['body'] = json_encode($data);
    }
    return wp_remote_request($url, $args);

}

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

function lw_update_cometchat_user_metadata_by_user_id($user_id) {
    $result = callCometChatProAPI(
        'users/' . $user_id,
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
        $pronouns = function_exists('xprofile_get_field_data') ? xprofile_get_field_data('Pronouns', $user_id) : '';
        if (is_string($pronouns) && strlen(trim($pronouns)) > 0) {
            $cometchat_metadata->pronouns = trim($pronouns);
        } else {
            $cometchat_metadata->pronouns = null;
        }
    } else {
        $cometchat_metadata->pronouns = null;
    }

    callCometChatProAPI(
        'users/' . $user_id,
        [
            'metadata' => $cometchat_metadata,
        ],
        'PUT'
    );
}

function lw_update_cometchat_user_metadata($user_login, $user) {
    $user_id = $user->ID;
    lw_update_cometchat_user_metadata_by_user_id($user_id);
}

function lw_update_cometchat_user_metadata_profile_update($user_id) {
    lw_update_cometchat_user_metadata_by_user_id($user_id);
}

add_action('wp_login', 'lw_update_cometchat_user_metadata', 20, 2);
add_action('profile_update', 'lw_update_cometchat_user_metadata_profile_update', 20, 1);
