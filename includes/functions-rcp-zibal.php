<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('change_cancelled_to_pending')) {
    add_action('rcp_set_status', 'change_cancelled_to_pending', 10, 2);
    function change_cancelled_to_pending($status, $user_id)
    {
        if ('cancelled' == $status && function_exists('rcp_set_status')) {
            rcp_set_status($user_id, 'expired');
        }

        return true;
    }
}

if (!function_exists('RCP_User_Registration_Data')) {
    add_filter('rcp_user_registration_data', 'RCP_User_Registration_Data');
    function RCP_User_Registration_Data($user)
    {
        // RCP 3.x+ no longer supports direct manipulation of rcp_subscription_level user meta.
        // Keep this filter for backward compatibility with sites that expect it, but do not touch deprecated RCP meta.
        if (!empty($user['id'])) {
            $user_info = get_userdata($user['id']);
            if ($user_info && !empty($user_info->roles)) {
                update_user_meta($user['id'], 'rcp_user_role_old', implode(', ', $user_info->roles));
            }
        }

        return $user;
    }
}

if (!function_exists('RCP_check_verifications')) {
    function RCP_check_verifications($gateway, $params)
    {
        if (!function_exists('rcp_get_payment_meta_db_name')) {
            return;
        }

        if (is_array($params) || is_object($params)) {
            $params = implode('_', (array) $params);
        }
        if (empty($params) || trim($params) == '') {
            return;
        }

        $gateway = str_ireplace(array('RCP_', 'bank'), array('', ''), $gateway);
        $params  = trim(strtolower($gateway) . '_' . $params);
        $table   = rcp_get_payment_meta_db_name();

        global $wpdb;
        $check = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE meta_key='_verification_params' AND meta_value=%s", $params));

        if (!empty($check)) {
            wp_die('وضعیت این تراکنش قبلا مشخص شده بود.');
        }
    }
}

if (!function_exists('RCP_set_verifications')) {
    function RCP_set_verifications($payment_id, $gateway, $params)
    {
        if (!function_exists('rcp_get_payment_meta_db_name')) {
            return;
        }

        if (is_array($params) || is_object($params)) {
            $params = implode('_', (array) $params);
        }
        if (empty($params) || trim($params) == '') {
            return;
        }

        $gateway = str_ireplace(array('RCP_', 'bank'), array('', ''), $gateway);
        $params  = trim(strtolower($gateway) . '_' . $params);
        $table   = rcp_get_payment_meta_db_name();

        global $wpdb;
        $wpdb->insert($table, array(
            'rcp_payment_id' => absint($payment_id),
            'meta_key'       => '_verification_params',
            'meta_value'     => $params,
        ), array('%d', '%s', '%s'));
    }
}
