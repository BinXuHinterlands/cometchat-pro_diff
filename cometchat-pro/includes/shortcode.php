<?php

// Return Shortcode for WordPress

function getCometChatProShortCode($cometchat_pro_atts)
{
    // Early return if user is not logged in
    if (!is_user_logged_in()) {
        return '<div id="cometchat">Please login to use this feature.</div>';
    }

    global $current_user;
    $uid = $current_user->ID;

    // Cache WordPress options to reduce database calls
    $app_id = get_option('cometchat_pro_appid');
    $app_region = get_option('cometchat_pro_region');
    
    // Validate required options
    if (empty($app_id) || empty($app_region)) {
        return '<div id="cometchat">CometChat configuration is incomplete.</div>';
    }

    addUserToCometChatPro($uid);
    $authToken = get_user_meta($uid, 'cometchat_pro_authtoken_' . $app_id, true);
    
    // Validate auth token
    if (empty($authToken)) {
        return '<div id="cometchat">Authentication failed. Please try again.</div>';
    }

    // Define default values and sanitize attributes
    $defaults = [
        // Widget specific values
        'widget-id' => '',
        'widget-version' => 'v2',
        'widget-height' => '',
        'widget-width' => '',
        'widget-docked' => 'false',
        'widget-docked-position' => '',
        'default-type' => 'user',
        'default-id' => '',
        // New attributes for CometChatApp i.e. Visual Builder
        'variant-id' => '',
        'width' => '400px',
        'height' => '800px',
        'docked' => 'false',
        'docked-alignment' => 'right',
        'chat-type' => 'user',
        'default-chat-id' => '',
        // Common values
        'default-username' => '',
        'rounded-corners' => 'false',
    ];

    $attributes = [];
    foreach ($defaults as $key => $default) {
        $attributes[$key] = isset($cometchat_pro_atts[$key]) ? 
            removeAllQuotes($cometchat_pro_atts[$key]) : $default;
    }

    // Handle default username to ID conversion
    if (!empty($attributes['default-username'])) {
        $default_user = get_user_by('login', $attributes['default-username']);
        if ($default_user) {
            $attributes['default-id'] = $default_user->ID;
            $attributes['default-chat-id'] = $default_user->ID;
        }
    }

    // Only proceed if widget version is v2 or v3 for CometChatWidget, or allow CometChatApp for other cases
    if (!empty($attributes['widget-id']) && !in_array($attributes['widget-version'], ['v2', 'v3'])) {
        return '<div id="cometchat">Unsupported widget version for CometChatWidget.</div>';
    }

    return generateWidgetHtml($app_id, $app_region, $authToken, $attributes);
}

/**
 * Generate the HTML for the CometChat widget
 */
function generateWidgetHtml($app_id, $app_region, $authToken, $attributes)
{
    $script_url = 'https://cdn.jsdelivr.net/npm/@cometchat/chat-embed@latest/dist/main.js';
    $app_object = 'CometChatApp';
    if (!empty($attributes['widget-id'])) {
        $script_url = $attributes['widget-version'] === 'v3' ? 
            'https://widget-js.cometchat.io/v3/cometchatwidget.js' : 
            'https://widget-js.cometchat.io/v2/cometchatwidget.js';
        $app_object = 'CometChatWidget';
    }

    wp_enqueue_script('cometchat', $script_url, [], null, false);

    // Escape all values for security
    $escaped_values = [
        // Required values
        'app_id' => esc_js($app_id),
        'app_region' => esc_js($app_region),
        'authToken' => esc_js($authToken),
        // Widget specific values
        'widget_id' => esc_js($attributes['widget-id']),
        'widget_height' => esc_js($attributes['widget-height']),
        'widget_width' => esc_js($attributes['widget-width']),
        'widget_docked' => esc_js($attributes['widget-docked']),
        'widget_docked_position' => esc_js($attributes['widget-docked-position']),
        'default_id' => esc_js($attributes['default-id']),
        'default_type' => esc_js($attributes['default-type']),
        // New attributes for CometChatApp i.e.  Visual Builder
        'app_object' => esc_js($app_object),
        'variant_id' => esc_js($attributes['variant-id']),
        'is_docked' => (esc_js($attributes['docked']) === 'true' || esc_js($attributes['docked']) === true) ? 'true' : 'false',
        'docked_alignment' => esc_js($attributes['docked-alignment']),
        'width' => esc_js($attributes['width']),
        'height' => esc_js($attributes['height']),
        'default_chat_id' => esc_js($attributes['default-chat-id']),
        'chat_type' => esc_js($attributes['chat-type']),
        // Common values
        'rounded_corners' => esc_js($attributes['rounded-corners']),
    ];

    // Using different templates based on the app object type
    if ($app_object === 'CometChatWidget') {
        // Launch options for CometChatWidget (legacy)
        $launch_options = [
            'widgetID' => $escaped_values['widget_id'],
            'target' => '#cometchat',
            'height' => $escaped_values['widget_height'],
            'width' => $escaped_values['widget_width'],
            'docked' => $escaped_values['widget_docked'],
            'alignment' => $escaped_values['widget_docked_position'],
            'roundedCorners' => $escaped_values['rounded_corners'],
            'defaultID' => $escaped_values['default_id'],
            'defaultType' => $escaped_values['default_type']
        ];
    } else {
        // Launch options for CometChatApp (new) i.e. Visual Builder
        $launch_options = [
            'targetElementID' => 'cometchat',
            'isDocked' => ($escaped_values['is_docked'] === 'true'),
            'width' => $escaped_values['width'],
            'height' => $escaped_values['height'],
            'dockedAlignment' => $escaped_values['docked_alignment'],
            'variantID' => $escaped_values['variant_id'],
            'chatType' => $escaped_values['chat_type'],
            'defaultChatID' => $escaped_values['default_chat_id']
        ];
    }

    // Format launch options with proper indentation using json_encode
    $launch_options_json = json_encode($launch_options, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    $formatted_launch_options = preg_replace('/^/m', '                ', $launch_options_json);

    // Get WordPress version and plugin data
    global $wp_version;
    $plugin_path = WP_PLUGIN_DIR . '/cometchat-pro/cometchat-pro.php';
    $plugin_data = get_plugin_data($plugin_path);
    $version = isset($plugin_data['Version']) ? $plugin_data['Version'] : '0.0.14';
    $plugin_version = $version; // Use shorter variable name for the long ternary

    // Common template for both object types
    $template = '
<div id="cometchat"></div>
<script>
    // Add version information using IIFE pattern and define read-only properties
    (function() {
        // Create namespace if it doesn\'t exist
        window.CometChatWP = window.CometChatWP || {};
        
        // Store version information
        var versions = {
            version: "{plugin_version}",
            wpVersion: "{wp_version}"
        };
        
        // Define properties with getters that warn only on set attempts
        Object.defineProperties(window.CometChatWP, {
            "version": {
                get: function() { return versions.version; },
                set: function(val) { 
                    console.warn("CometChatWP.versions is read-only");
                    return versions.version; 
                },
                enumerable: true
            },
            "wpVersion": {
                get: function() { return versions.wpVersion; },
                set: function(val) { 
                    console.warn("CometChatWP.wpVersion is read-only");
                    return versions.wpVersion; 
                },
                enumerable: true
            }
        });
    })();
    
    window.addEventListener("DOMContentLoaded", function() {
        {app_object}.init({
            "appID": "{app_id}",
            "appRegion": "{app_region}",
            "authKey": "dummy"
        }).then(function(response) {
            {app_object}.login({
                "authToken": "{authToken}"
            }).then(function(response) {
                {app_object}.launch({launch_options});
            }).catch(function(error) {
                console.error("User login failed:", error);
            });
        }).catch(function(error) {
            console.error("Initialization failed:", error);
        });
    });
</script>';

    return strtr(
        $template,
        [
            '{app_id}' => $escaped_values['app_id'],
            '{app_region}' => $escaped_values['app_region'],
            '{authToken}' => $escaped_values['authToken'],
            '{app_object}' => $escaped_values['app_object'],
            '{launch_options}' => $formatted_launch_options,
            '{plugin_version}' => esc_js($plugin_version),
            '{wp_version}' => esc_js($wp_version)
        ]
    );
}

/**
 * Sanitize attribute values by removing unwanted characters
 *
 * @param string $s The input string to sanitize.
 * 
 * @return string The sanitized string.
 */
function removeAllQuotes($s) 
{
    return preg_replace(
        "/[^a-zA-Z0-9\%\-]+/", 
        "", 
        html_entity_decode($s, ENT_QUOTES)
    );
}

add_shortcode('cometchat-pro', 'getCometChatProShortCode');
add_shortcode('cometchat', 'getCometChatProShortCode');
