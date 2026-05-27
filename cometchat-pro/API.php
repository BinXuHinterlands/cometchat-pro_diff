<?php

function handle_message_delete_data( $data ) {
     //check cookies
        $logged_in_cookie = $_COOKIE[LOGGED_IN_COOKIE];
        $user_info = wp_parse_auth_cookie($logged_in_cookie);
        
        $username = $user_info["username"];
        $user = get_user_by('login', $username);
        if (!$user || !in_array('administrator', $user->roles)) {
            $response = new WP_REST_Response('Not Authorised', 401);
            return rest_ensure_response($response);
        }
    // You can access the submitted data from $data['data']

    // For example, assuming you're expecting 'name' and 'email' fields
    $message_id = $data['data']['message_id'];
    //check cookies
    $logged_in_cookie = $_COOKIE[LOGGED_IN_COOKIE];
    $user_info = wp_parse_auth_cookie($logged_in_cookie);
    
    $username = $user_info["username"];

    //check user role
     
    // call cometchat api
    $action = $message_id;
   
   
    $cometchat_pro_appid = get_option('cometchat_pro_appid');
    $cometchat_pro_apikey = get_option('cometchat_pro_apikey');
    $cometchat_pro_region = get_option('cometchat_pro_region');
    $cometchat_pro_version = get_option('cometchat_pro_version');

    $url = "https://".$cometchat_pro_appid.".api-". $cometchat_pro_region.".cometchat.io/v3/messages/".$action;

    $result = wp_remote_post( $url, array(
                'method'    => 'DELETE',
                'body'      => '{"permanent":false}',
                'headers'   => array(
                    'Content-Type'  =>  'application/json',
                    'Accept'  =>  'application/json',
                    'apiKey' => $cometchat_pro_apikey
                )
            )
        );

    if(is_wp_error( $result)){
      $response =array(
       'Error' => $result->get_error_message()
      );
    }else{
        // Return a response
        $code=wp_remote_retrieve_response_code($result);
        $body =wp_remote_retrieve_body($result);
        $body=json_decode($body,true);
        if($code!==200){
           $response = array(
            'status' => wp_remote_retrieve_response_code($result),
            'message' => $body["error"],
           );
        }
        if($code==200){
           $response = array(
            'status' => wp_remote_retrieve_response_code($result),
            'message' => $body["data"],
           );
        }
    }

    return rest_ensure_response( $response );
}

function register_message_delete_endpoint() {
    register_rest_route( 'cometchat', '/delete_message', array(
        'methods'  => 'POST',
        'callback' => 'handle_message_delete_data',
    ) );
}

add_action( 'rest_api_init', 'register_message_delete_endpoint' );

// edit message api
function handle_message_edit_data( $data ) {
     //check cookies
        $logged_in_cookie = $_COOKIE[LOGGED_IN_COOKIE];
        $user_info = wp_parse_auth_cookie($logged_in_cookie);
        
        $username = $user_info["username"];
        $user = get_user_by('login', $username);
        if (!$user || !in_array('administrator', $user->roles)) {
            $response = new WP_REST_Response('Not Authorised', 401);
            return rest_ensure_response($response);
        }
    // You can access the submitted data from $data['data']

    // For example, assuming you're expecting 'name' and 'email' fields
    $message_id = $data['data']['message_id'];
    //check cookies
    $logged_in_cookie = $_COOKIE[LOGGED_IN_COOKIE];
    $user_info = wp_parse_auth_cookie($logged_in_cookie);
    
    $username = $user_info["username"];

    //check user role
     
    // call cometchat api
    $action = $message_id;
   
   
    $cometchat_pro_appid = get_option('cometchat_pro_appid');
    $cometchat_pro_apikey = get_option('cometchat_pro_apikey');
    $cometchat_pro_region = get_option('cometchat_pro_region');
    $cometchat_pro_version = get_option('cometchat_pro_version');

    $url = "https://".$cometchat_pro_appid.".api-". $cometchat_pro_region.".cometchat.io/v3/messages/".$action;

    $result = wp_remote_post( $url, array(
                'method'    => 'PUT',
                'body'      => '{"tags":[
                                    "moderated"
                                ]}',
                'headers'   => array(
                    'Content-Type'  =>  'application/json',
                    'Accept'  =>  'application/json',
                    'apiKey' => $cometchat_pro_apikey
                )
            )
        );

    if(is_wp_error( $result)){
      $response =array(
       'Error' => $result->get_error_message()
      );
    }else{
        // Return a response
        $code=wp_remote_retrieve_response_code($result);
        $body =wp_remote_retrieve_body($result);
        $body=json_decode($body,true);
        if($code!==200){
           $response = array(
            'status' => wp_remote_retrieve_response_code($result),
            'message' => $body["error"],
           );
        }
        if($code==200){
           $response = array(
            'status' => wp_remote_retrieve_response_code($result),
            'message' => $body["data"],
           );
        }
    }

    return rest_ensure_response( $response );
}

function register_message_edit_endpoint() {
    register_rest_route( 'cometchat', '/edit_message', array(
        'methods'  => 'POST',
        'callback' => 'handle_message_edit_data',
    ) );
}

add_action( 'rest_api_init', 'register_message_edit_endpoint' );

// update group meta
// registre ajax
add_action('wp_ajax_lw_chat_update_group_meta', 'lw_chat_update_group_meta_callback');
add_action('wp_ajax_nopriv_lw_chat_update_group_meta', 'lw_chat_update_group_meta_callback');
// Ajax handler
function lw_chat_update_group_meta_callback() {
   
     header('Content-Type: application/json');
     $data = $_POST['data'];
     if ($data == null) {wp_send_json_error('Failed to get form data',400);}

     if (function_exists('wp_get_current_user')) {
        //check the current us is admin or not
        if(!current_user_can('administrator')){
            wp_send_json_success('Unauthorized', 401);
            wp_die();
        }
       
       //update group meta
        $action =  $data['group_id'];
        $cometchat_pro_appid = get_option('cometchat_pro_appid');
        $cometchat_pro_apikey = get_option('cometchat_pro_apikey');
        $cometchat_pro_region = get_option('cometchat_pro_region');
        $cometchat_pro_version = get_option('cometchat_pro_version');

        $url = "https://".$cometchat_pro_appid.".api-". $cometchat_pro_region.".cometchat.io/v3/groups/".$action;
        // $url ="https://2420365c5054bcab.api-us.cometchat.io/v3/groups/".$action;

        $result = wp_remote_post( $url, array(
                    'method'    => 'PUT',
                    'body'      => '{"metadata":{"timestamp":"'.$data['timestamp'].'"}}',
                    'headers'   => array(
                        'Content-Type'  =>  'application/json',
                        'Accept'  =>  'application/json',
                        'apiKey' => $cometchat_pro_apikey
                      
                    )
                )
            );
            //   error_log( print_r($result,true));
        //return results
        if(is_wp_error( $result)){
            $response =array(
            'Error' => $result->get_error_message()
            );
            }else{
                // Return a response
                $code=wp_remote_retrieve_response_code($result);
                $body =wp_remote_retrieve_body($result);
                $body=json_decode($body,true);
                if($code!==200){
                $response = array(
                    'status' => wp_remote_retrieve_response_code($result),
                    'message' => $body["error"],
                );
                }
                if($code==200){
                $response = array(
                    'status' => wp_remote_retrieve_response_code($result),
                    'message' => $body["data"],
                );
            }
             wp_send_json_success( $response, 200);

        }

        
     }
    wp_die();
}

