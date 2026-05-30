<?php
if (! defined('ABSPATH')) {
    exit;
}

class DoDelivery_API
{

    /**
     * Helper to get options
     */
    private static function get_option($key)
    {
        return get_option($key, '');
    }

    /**
     * Login and get Bearer Token
     * 
     * @param string|null $base_url
     * @param string|null $username
     * @param string|null $password
     * @param string|null $code
     */
    public static function login($base_url = null, $username = null, $password = null, $code = null)
    {
        $base_url = $base_url ?: self::get_option('dodelivery_base_url');
        $username = $username ?: self::get_option('dodelivery_username');
        $password = $password ?: self::get_option('dodelivery_password');
        $code = $code ?: self::get_option('dodelivery_code');

        if (empty($base_url) || empty($username) || empty($password) || empty($code)) {
            return new WP_Error('missing_credentials', 'API Credentials are missing.');
        }

        $url = rtrim($base_url, '/') . '/api/v2/btc/v1/auth/loginViaUsername';

        $body = array(
            'username'     => $username,
            'password'     => $password,
            'device_type'  => 'web',
            'device_token' => 'web',
            'fcm_token'    => ''
        );

        $response = wp_remote_post($url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'code'         => $code,
                'Accept'       => 'application/json',
            ),
            'body'    => wp_json_encode($body),
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $code_res = wp_remote_retrieve_response_code($response);
        $body_res = wp_remote_retrieve_body($response);
        $data = json_decode($body_res, true);

        if ($code_res >= 200 && $code_res < 300 && !empty($data['data']['auth_token'])) {
            // Save token
            update_option('dodelivery_bearer_token', $data['data']['auth_token']);
            return true;
        }

        // Return error message from body if possible
        $error_message = 'Failed to authenticate.';
        if (isset($data['message'])) {
            $error_message = $data['message'];
        } elseif (isset($data['error'])) {
            $error_message = is_array($data['error']) ? implode(', ', $data['error']) : $data['error'];
        }

        return new WP_Error('auth_failed', $error_message, $data);
    }

    /**
     * Helper to perform authenticated API calls
     */
    private static function make_authenticated_request($endpoint, $method = 'POST', $body = array())
    {
        $base_url = self::get_option('dodelivery_base_url');
        $code     = self::get_option('dodelivery_code');
        $token    = get_option('dodelivery_bearer_token');

        if (empty($token)) {
            // Try logging in
            $login_result = self::login();
            if (is_wp_error($login_result)) {
                return $login_result;
            }
            $token = get_option('dodelivery_bearer_token');
        }

        $url = rtrim($base_url, '/') . '/' . ltrim($endpoint, '/');

        $args = array(
            'method'  => $method,
            'headers' => array(
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
                'code'          => $code,
                'Authorization' => 'Bearer ' . $token,
            ),
            'timeout' => 20,
        );

        if (! empty($body)) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);

        // If unauthorized (token might be expired), we could try to re-auth once
        if ($response_code === 401) {
            delete_option('dodelivery_bearer_token');
            // Try logging in again
            $login_result = self::login();
            if (! is_wp_error($login_result)) {
                $args['headers']['Authorization'] = 'Bearer ' . get_option('dodelivery_bearer_token');
                $response = wp_remote_request($url, $args);
                $response_code = wp_remote_retrieve_response_code($response);
                $response_body = wp_remote_retrieve_body($response);
                $data = json_decode($response_body, true);
            }
        }

        if ($response_code >= 200 && $response_code < 300) {
            return $data; // Success response array
        }

        $error_message = 'API Request Failed.';
        if (isset($data['message'])) {
            $error_message = $data['message'];
        }

        return new WP_Error('api_error', $error_message, $data);
    }

    /**
     * Place order to vendor
     */
    public static function place_order($order_data)
    {
        return self::make_authenticated_request('api/v2/btc/v1/place/order-vendor', 'POST', $order_data);
    }

    /**
     * Register webhook
     */
    public static function register_webhook($webhook_url)
    {
        return self::make_authenticated_request('api/v2/btc/v1/register-webhook', 'POST', array(
            'url'   => $webhook_url,
            'event' => 'order_status'
        ));
    }
}
