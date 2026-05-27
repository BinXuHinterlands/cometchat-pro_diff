<?php

function csv_download_shortcode(){
  //check if admin
    if(!current_user_can('administrator')){
      return '<p style="text-align:center;margin-top:10rem">Sorry you do not have access to this page</P>';
    }
    $current_timezone = date_default_timezone_get();
    $wp_timezone = wp_timezone_string();
    date_default_timezone_set($wp_timezone);
  
  //get today date

    $current_timestamp = current_time('timestamp');
    $today_date = date_i18n('Y-m-d', $current_timestamp, true, 'Australia/Sydney');
    $date_time_1 = new DateTime($today_date, new DateTimeZone('Australia/Sydney'));
    $time_start_1 = $date_time_1->setTime(0, 0, 0)->getTimestamp();
    $time_end_1 = $date_time_1->setTime(23, 59, 59)->getTimestamp();

    // //yesterday
    // $yesterday_timestamp = $current_timestamp - 24 * 60 * 60;
    // $yesterday_date = date_i18n('Y-m-d', $yesterday_timestamp, true, 'Australia/Sydney');
    // $date_time_2 = new DateTime( $yesterday_date, new DateTimeZone('Australia/Sydney'));
    // $time_start_2 = $date_time_2->setTime(0, 0, 0)->getTimestamp();
    // $time_end_2 = $date_time_2->setTime(23, 59, 59)->getTimestamp();

    // //last 7 days
    // $last7_timestamp = $current_timestamp - 7 * 24 * 60 * 60;
    // $last7_date = date_i18n('Y-m-d',  $last7_timestamp, true, 'Australia/Sydney');
    // $date_time_3 = new DateTime(  $last7_date, new DateTimeZone('Australia/Sydney'));
    // $time_start_3 = $date_time_3->setTime(0, 0, 0)->getTimestamp();
    // //this month
    // $first_month_0 = strtotime('first day of this month', $current_timestamp);
    // $last_month_0=strtotime('last day of this month', $current_timestamp);
    // $first_start_0 = strtotime('midnight',$first_month_0);
    // $last_end_0 = strtotime('tomorrow',$last_month_0);
    // $date_0 = date('m-Y', $first_start_0);
    // //last month
    // $first_day_last_month_timestamp = strtotime('first day of last month', $current_timestamp);
    // $last_start_1 = strtotime('midnight', $first_day_last_month_timestamp);
    // $last_day_last_month_timestamp = strtotime('last day of last month', $current_timestamp);
    // $last_end_1 =strtotime('tomorrow', $last_day_last_month_timestamp);
    // $date_1 = date('m-Y',$last_start_1);
    // //last last month
    // $first_month_2 =strtotime('first day of -2 months', $current_timestamp);
    // $first_start_2 = strtotime('midnight',$first_month_2);
    // $last_month_2=strtotime('last day of -2 months', $current_timestamp);
    // $last_end_2=strtotime('tomorrow',  $last_month_2);
    //   $date_2 = date('m-Y', $first_start_2);
    // //last last last month
    // $first_month_3 = strtotime('first day of -3 months', $current_timestamp);
    // $last_month_3=strtotime('last day of -3 months', $current_timestamp);
    // $first_start_3 = strtotime('midnight',$first_month_3);
    // $last_end_3 = strtotime('tomorrow',$last_month_3);
    //   $date_3 =date('m-Y', $first_start_3);
    // //returen deafult sever time zone
    date_default_timezone_set($current_timezone);
   
    $html = '<div class="lw_date_container">';
    $html .= '<div id="loader" style="display:none">Loading</div>';
    // $html .= '<button class="csv-download-button" data-timeEnd="'.$time_end_1.' " data-timeStart="' . esc_attr($time_start_1) . '">' .'today'. '</button>';
    // $html .= '<button class="csv-download-button" data-timeEnd="'.$time_end_2.' " data-timeStart="' . esc_attr($time_start_2) . '">' .'yesterday'. '</button>';
    // $html .= '<button class="csv-download-button" data-timeEnd="'.$time_end_1.' " data-timeStart="' . esc_attr($time_start_3) . '">' . 'last 7 days' . '</button>';
    // $html .= '<button class="csv-download-button" data-timeEnd="'.$last_end_0.' " data-timeStart="' . esc_attr($first_start_0) . '">' .  esc_attr($date_0). '</button>';
    // $html .= '<button class="csv-download-button" data-timeEnd="'.$last_end_1.' " data-timeStart="' . esc_attr($last_start_1) . '">' .  esc_attr($date_1). '</button>';
    // $html .= '<button class="csv-download-button" data-timeEnd="'.$last_end_2.' " data-timeStart="' . esc_attr($first_start_2) . '">' . esc_attr($date_2) . '</button>';
    // $html .= '<button class="csv-download-button" data-timeEnd="'.$last_end_3.' " data-timeStart="' . esc_attr($first_start_3) . '">' . esc_attr($date_3). '</button>';
    $html .='<label for="selectedDate">select a date to download transcript:</label>';
    $html .='<input type="date" id="selectedDate" name="trip-start" value="'.esc_attr($today_date).'"/>';
    $html .='<button class="csv-download-button">download</button>';
    $html .= '</div>';
    $html .= '</div>';
  return $html;
}
add_shortcode('csv_download', 'csv_download_shortcode');