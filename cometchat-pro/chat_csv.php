<?php
function handle_csv_download( WP_REST_Request $request ) {
  // Set time limit to 1 minute (60 seconds)
    set_time_limit(60);

    // You can access the submitted data from $data['data']

    // For example, assuming you're expecting 'time_start' and 'time_end' fields
    $time_start = $param1_value = $request->get_param('time_start');
    $time_end = $param1_value = $request->get_param('time_end');
    //check cookies
    $logged_in_cookie = $_COOKIE[LOGGED_IN_COOKIE];
    $user_info = wp_parse_auth_cookie($logged_in_cookie);
    
    $username = $user_info["username"];
    $user = get_user_by('login', $username);
    if (!$user || !in_array('administrator', $user->roles)) {
        $response = new WP_REST_Response('Not Authorised', 401);
        return rest_ensure_response($response);
    }
    //check user role
     
    // call cometchat api

   $chat_history=get_messages($time_start,$time_end)['chat_history'];
    //////////////////////////////////////////////////////////////
       
      // Check if the conversion was successful
      if ( $chat_history === null) {
          die('Error decoding JSON');
      }
     $file_name = 'chat_history_'.time().'.csv';
     $file_path= wp_upload_dir()['basedir'].'/chat_csv/'.$file_name ;
     $csvFile = fopen($file_path, 'w');

     // Write UTF-8 BOM
     fwrite($csvFile, "\xEF\xBB\xBF");

    // Set headers for CSV download
    // header('Content-Type: text/csv; charset=utf-8');
    header("Content-type: application/octet-stream");
    header('Content-Disposition: attachment; filename=data.xlsx');
    // no caching header
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
  

    // Write headers to CSV
    //  $headers = ['Id','Chat','Author','Receiver','Date','Time'];
    //  fputcsv($csvFile, $headers);
    // Your data array
      $data = array(
          // array('Id','Chat','Author','Receiver','Date','Time'),
      );

    // Write selected data to CSV
     foreach ($chat_history as $row) {
      $content =$row['type']==='text'?$row['data']['text']:$row['data']['url'];
      //add [Deleted]
      if(isset($row['deletedBy'])&&$row['deletedBy']=='app_system'){$content = '[Deleted]'.$content;}
      $rowData =[
        $row['id'], 
        $content,
        $row['data']['entities']['sender']['entity']['name'],
        $row['data']['entities']['receiver']['entity']['name'],
        updatedate_date($row['sentAt']),
        updatedate_time($row['sentAt'])
      ];
      //add cometchat row to $data array
       $data[]=$rowData;
      }
      //sort data
      usort($data,'customSort');
      array_unshift($data,array('Id','Chat','Author','Receiver','Date','Time'));
      foreach ($data as $row) {
        fputcsv($csvFile, $row);
      }
      
      fclose($csvFile);
      $file_url =wp_upload_dir()['baseurl'].'/chat_csv/'.$file_name;
      // 删除转义字符
      $file_url = str_replace("\\", "",$file_url);

      // 确保 URL 的格式正确
      $file_url = rtrim($file_url, "/"); // 移除末尾可能存在的斜杠字符
      return rest_ensure_response( $file_url);
     
}

function register_csv_download_endpoint() {
    register_rest_route( 'cometchat', '/chat_history', array(
        'methods'  => 'GET',
        'callback' => 'handle_csv_download',
    ) );
}

add_action( 'rest_api_init', 'register_csv_download_endpoint' );

function updatedate_date($timestamp) {
  $sydney_timezone = new DateTimeZone('Australia/Sydney');
  $original_datetime = new DateTime('@' . $timestamp);
  $original_datetime->setTimezone($sydney_timezone); 
  $sydney_time = $original_datetime->format('d-m-Y');
  return  $sydney_time;   
} 

function updatedate_time($timestamp) {
  $sydney_timezone = new DateTimeZone('Australia/Sydney');
  $original_datetime = new DateTime('@' . $timestamp);
  $original_datetime->setTimezone($sydney_timezone); 
  $sydney_time = $original_datetime->format('H:i:s A');
  return  $sydney_time;   
} 

function get_messages($time_start,$time_end){
    $cometchat_pro_appid = get_option('cometchat_pro_appid');
    $cometchat_pro_apikey = get_option('cometchat_pro_apikey');
    $cometchat_pro_region = get_option('cometchat_pro_region');
    $cometchat_pro_version = get_option('cometchat_pro_version');

    $url = "https://".$cometchat_pro_appid.".api-". $cometchat_pro_region.".cometchat.io/v3/messages?myMentionsOnly=false&mentionsWithBlockedInfo=false&mentionswithTagInfo=false&hideDeleted=false&limit=1000&fromTimestamp=".$time_start."&toTimestamp=".$time_end;

    $result = wp_remote_post( $url, array(
                'method'    => 'GET',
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
      return $response;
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
            'chat_history' => $body["data"],
            'previous'=>isset($body["meta"]["previous"])?$body["meta"]["previous"]:false,
           ); 

        }
    }

    $more_messages = $response['previous'];
    $total_chat_history=$response['chat_history'];
    //if cometchat return data.length === 0, no chat messsage, but it still returns 'previous'
   
    if(count($total_chat_history)<1){
      $more_messages=false;
    }
  
   
    // pagination
    while (!empty($more_messages)) {
      $url = "https://".$cometchat_pro_appid.".api-". $cometchat_pro_region.".cometchat.io/v3/messages?myMentionsOnly=false&mentionsWithBlockedInfo=false&mentionswithTagInfo=false&hideDeleted=false&limit=1000&fromTimestamp=".$time_start."&toTimestamp=".$more_messages['sentAt'];

      $result = wp_remote_post( $url, array(
                  'method'    => 'GET',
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
        return $response;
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
              'chat_history' => $body["data"],
              'previous'=>isset($body["meta"]["previous"])?$body["meta"]["previous"]:false,
            );
          }
          $more_messages = $response['previous'];
          if(count($body["data"])<1){
            $more_messages=false;
          }
          $total_chat_history = array_merge($total_chat_history, $response['chat_history']);
          
      }
    }
    
     return array(
      'chat_history'=>$total_chat_history
     );
}

// sort call back
function customSort($a, $b) {
    if ($a[0] == $b[0]) {
        return 0;
    }
    return ($a[0] < $b[0]) ? -1 : 1;
}

//delete all chat files in upload folders
// 确保定时任务已注册
function lw_plugin_maybe_schedule_cron_job() {
    if ( ! wp_next_scheduled( 'lw_plugin_delete_chat_csv_cron_hook' ) ) {
        wp_schedule_event( time(), 'daily', 'lw_plugin_delete_chat_csv_cron_hook' );
    }
}
add_action( 'init', 'lw_plugin_maybe_schedule_cron_job' );

// 定时任务触发的功能
function lw_plugin_delete_chat_csv_files() {
    $upload_dir = wp_upload_dir(); // 获取上传目录信息
    $directory = trailingslashit( $upload_dir['basedir'] ) . '/chat_csv/'; // 确保路径格式正确

    // 检查目录是否存在
    if ( is_dir( $directory ) ) {
        // 获取目录下的所有文件
        $files = array_diff( scandir( $directory ), array( '.', '..' ) );

        // 删除每个文件
        foreach ( $files as $file ) {
            $file_path = $directory . $file;

            // 确保是文件然后删除
            if ( is_file( $file_path ) && is_writable( $file_path ) ) {
                unlink( $file_path );
            }
        }
    }
}

// 将删除函数挂载到定时任务钩子
add_action( 'lw_plugin_delete_chat_csv_cron_hook', 'lw_plugin_delete_chat_csv_files' );
