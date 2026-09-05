<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('RCP_Zibal')) {
    class RCP_Zibal
    {
        #webhooks
        public function process_webhooks()
        {}

        #script
        public function scripts()
        {}

        #fields
        public function fields()
        {}

        #validateFields
        public function validate_fields()
        {}

        #supports
        public function supports($item = '')
        {
            return 'one-time' === $item;
        }

        public function __construct()
        {
            add_action('init', array($this, 'Zibal_Verify'));
            add_action('rcp_payments_settings', array($this, 'Zibal_Setting'));
            add_action('rcp_gateway_Zibal', array($this, 'Zibal_Request'));
            add_filter('rcp_payment_gateways', array($this, 'Zibal_Register'));
            add_filter('rcp_currencies', array($this, 'RCP_IRAN_Currencies'));
            add_filter('rcp_irr_currency_filter_before', array($this, 'RCP_IRR_Before'), 10, 3);
            add_filter('rcp_irr_currency_filter_after', array($this, 'RCP_IRR_After'), 10, 3);
            add_filter('rcp_irt_currency_filter_before', array($this, 'RCP_IRT_Before'), 10, 3);
            add_filter('rcp_irt_currency_filter_after', array($this, 'RCP_IRT_After'), 10, 3);
            add_action('rcp_view_payment_details_after', array($this, 'Zibal_Payment_Details'), 10, 1);
            add_action('rcp_edit_payment_after', array($this, 'Zibal_Payment_Details'), 10, 1);
            add_action('admin_notices', array($this, 'Zibal_Admin_Payment_Notice'));
        }

        public function RCP_IRR_Before($formatted_price, $currency_code, $price)
        {
            return __('ریال', 'rcp_zibal') . ' ' . $price;
        }

        public function RCP_IRR_After($formatted_price, $currency_code, $price)
        {
            return $price . ' ' . __('ریال', 'rcp_zibal');
        }

        public function RCP_IRT_Before($formatted_price, $currency_code, $price)
        {
            return __('تومان', 'rcp_zibal') . ' ' . $price;
        }

        public function RCP_IRT_After($formatted_price, $currency_code, $price)
        {
            return $price . ' ' . __('تومان', 'rcp_zibal');
        }

        public function RCP_IRAN_Currencies($currencies)
        {
            unset($currencies['RIAL'], $currencies['IRR'], $currencies['IRT']);
            $iran_currencies = array(
                'IRT' => __('تومان ایران (تومان)', 'rcp_zibal'),
                'IRR' => __('ریال ایران (ریال)', 'rcp_zibal'),
            );

            return array_unique(array_merge($iran_currencies, $currencies));
        }

        public function Zibal_Register($gateways)
        {
            global $rcp_options;

            $label = isset($rcp_options['zibal_name']) ? $rcp_options['zibal_name'] : __('زیبال', 'rcp_zibal');

            if (defined('RCP_PLUGIN_VERSION') && version_compare(RCP_PLUGIN_VERSION, '2.1.0', '<')) {
                $gateways['Zibal'] = $label;
            } else {
                $gateways['Zibal'] = array(
                    'label'       => $label,
                    'admin_label' => $label,
                    'class'       => 'rcp_zibal',
                );
            }

            return $gateways;
        }

        public function Zibal_Setting($rcp_options)
        {
            ?>
            <hr/>
            <table class="form-table">
                <?php do_action('RCP_Zibal_before_settings', $rcp_options); ?>
                <tr valign="top">
                    <th colspan="2"><h3><?php _e('تنظیمات زیبال', 'rcp_zibal'); ?></h3></th>
                </tr>
                <tr valign="top">
                    <th>
                        <label for="rcp_settings[zibal_merchant]"><?php _e('مرچنت زیبال', 'rcp_zibal'); ?></label>
                    </th>
                    <td>
                        <input class="regular-text" id="rcp_settings[zibal_merchant]" style="width: 300px;"
                               name="rcp_settings[zibal_merchant]"
                               value="<?php echo isset($rcp_options['zibal_merchant']) ? esc_attr($rcp_options['zibal_merchant']) : ''; ?>"/>
                    </td>
                </tr>
                <tr valign="top">
                    <th>
                        <label for="rcp_settings[zibal_query_name]"><?php _e('نام لاتین درگاه', 'rcp_zibal'); ?></label>
                    </th>
                    <td>
                        <input class="regular-text" id="rcp_settings[zibal_query_name]" style="width: 300px;"
                               name="rcp_settings[zibal_query_name]"
                               value="<?php echo isset($rcp_options['zibal_query_name']) ? esc_attr($rcp_options['zibal_query_name']) : 'Zibal'; ?>"/>
                        <div class="description"><?php _e('این نام در هنگام بازگشت از بانک در آدرس بازگشت از بانک نمایان خواهد شد . از به کاربردن حروف زائد و فاصله جدا خودداری نمایید . این نام باید با نام سایر درگاه ها متفاوت باشد .', 'rcp_zibal'); ?></div>
                    </td>
                </tr>
                <tr valign="top">
                    <th>
                        <label for="rcp_settings[zibal_name]"><?php _e('نام نمایشی درگاه', 'rcp_zibal'); ?></label>
                    </th>
                    <td>
                        <input class="regular-text" id="rcp_settings[zibal_name]" style="width: 300px;"
                               name="rcp_settings[zibal_name]"
                               value="<?php echo isset($rcp_options['zibal_name']) ? esc_attr($rcp_options['zibal_name']) : esc_attr__('زیبال', 'rcp_zibal'); ?>"/>
                    </td>
                </tr>
                <tr valign="top">
                    <th>
                        <label><?php _e('تذکر ', 'rcp_zibal'); ?></label>
                    </th>
                    <td>
                        <div class="description"><?php _e('از سربرگ مربوط به ثبت نام در تنظیمات افزونه حتما یک برگه برای بازگشت از بانک انتخاب نمایید . ترجیحا نامک برگه را لاتین قرار دهید .<br/> نیازی به قرار دادن شورت کد خاصی در برگه نیست و میتواند برگه ی خالی باشد .', 'rcp_zibal'); ?></div>
                    </td>
                </tr>
                <?php do_action('RCP_Zibal_after_settings', $rcp_options); ?>
            </table>
            <?php
        }

        public function Zibal_Request($subscription_data)
        {
            if (!is_array($subscription_data) || empty($subscription_data['user_id'])) {
                wp_die(__('اطلاعات پرداخت نامعتبر است.', 'rcp_zibal'));
            }

            global $rcp_options;

            ob_start();

            $query             = isset($rcp_options['zibal_query_name']) ? sanitize_key($rcp_options['zibal_query_name']) : 'Zibal';
            $user_id           = !empty($subscription_data['user_id']) ? absint($subscription_data['user_id']) : 0;
            $subscription_id   = !empty($subscription_data['subscription_id']) ? absint($subscription_data['subscription_id']) : 0;
            $membership_id     = !empty($subscription_data['membership_id']) ? absint($subscription_data['membership_id']) : 0;
            $payment_id        = !empty($subscription_data['payment_id']) ? absint($subscription_data['payment_id']) : 0;
            $subscription_name = isset($subscription_data['subscription_name']) ? sanitize_text_field($subscription_data['subscription_name']) : '';
            $subscription_key  = isset($subscription_data['key']) ? sanitize_text_field($subscription_data['key']) : '';
            $user_name         = isset($subscription_data['user_name']) ? sanitize_text_field($subscription_data['user_name']) : '';
            $return_url        = !empty($subscription_data['return_url']) ? esc_url_raw($subscription_data['return_url']) : home_url('/');
            $amount            = isset($subscription_data['price']) ? str_replace(',', '', $subscription_data['price']) : 0;
            $amount            = absint($amount);

            if ($amount <= 0) {
                wp_die(__('مبلغ پرداخت نامعتبر است.', 'rcp_zibal'));
            }

            $zibal_payment_data = array(
                'user_id'           => $user_id,
                'subscription_id'   => $subscription_id,
                'membership_id'     => $membership_id,
                'payment_id'        => $payment_id,
                'subscription_name' => $subscription_name,
                'subscription_key'  => $subscription_key,
                'amount'            => $amount,
                'length'            => isset($subscription_data['length']) ? absint($subscription_data['length']) : 0,
                'length_unit'       => isset($subscription_data['length_unit']) ? sanitize_key($subscription_data['length_unit']) : '',
                'created_at'        => time(),
            );

            $this->persist_payment_data('', $zibal_payment_data);

            do_action('RCP_Before_Sending_to_Zibal', $subscription_data);

            if (!$this->is_irr_currency($rcp_options)) {
                $amount = $amount * 10;
            }

            $MerchantID  = isset($rcp_options['zibal_merchant']) ? sanitize_text_field($rcp_options['zibal_merchant']) : '';
            $Amount      = absint($amount);
            $CallbackURL = add_query_arg(array(
                'gateway'              => $query,
                'zibal_payment_id'     => $payment_id,
                'zibal_membership_id'  => $membership_id,
                'zibal_subscription_id'=> $subscription_id,
            ), $return_url);
            $Description = sprintf(__('خرید اشتراک %s برای کاربر %s', 'rcp_zibal'), $subscription_name, $user_name);
            $Mobile      = '-';

            $Description = apply_filters('RCP_Zibal_Description', $Description, $subscription_data);
            $Mobile      = apply_filters('RCP_Mobile', $Mobile, $subscription_data);

            $data = array(
                'merchant'    => $MerchantID,
                'amount'      => $Amount,
                'callbackUrl' => $CallbackURL,
                'description' => $Description,
            );

            $result = (array) $this->postToZibal('request', $data);

            if (!empty($result['result']) && intval($result['result']) === 100 && !empty($result['trackId'])) {
                $track_id = sanitize_text_field($result['trackId']);
                $zibal_payment_data['track_id'] = $track_id;
                $this->persist_payment_data($track_id, $zibal_payment_data);
                $this->add_payment_note(
                    $payment_id,
                    __('کاربر به درگاه پرداخت زیبال هدایت شد.', 'rcp_zibal'),
                    $track_id,
                    __('ارسال به درگاه', 'rcp_zibal')
                );

                $redirect_url = 'https://gateway.zibal.ir/start/' . rawurlencode($track_id);
                $this->redirect_to_gateway($redirect_url);
            }

            $error_note = $this->build_zibal_error_note($result);
            $this->add_payment_note($payment_id, $error_note, '', __('خطای ایجاد درخواست', 'rcp_zibal'));
            $this->insert_log(__('خطای زیبال', 'rcp_zibal'), $error_note, $subscription_name, $user_id);

            wp_die(esc_html($error_note));
        }

        public function Zibal_Verify()
        {
            if (empty($_GET['gateway'])) {
                return;
            }

            if (!class_exists('RCP_Payments')) {
                return;
            }

            global $rcp_options;

            $query = isset($rcp_options['zibal_query_name']) ? sanitize_key($rcp_options['zibal_query_name']) : 'Zibal';

            if (sanitize_key(wp_unslash($_GET['gateway'])) !== $query) {
                return;
            }

            $track_id = $this->get_callback_track_id();
            $zibal_payment_data = $this->get_payment_data_for_verify($track_id);

            if (!is_array($zibal_payment_data) || empty($zibal_payment_data)) {
                $zibal_payment_data = array();
            }

            $user_id           = !empty($zibal_payment_data['user_id']) ? absint($zibal_payment_data['user_id']) : 0;
            $subscription_id   = !empty($zibal_payment_data['subscription_id']) ? absint($zibal_payment_data['subscription_id']) : (!empty($_GET['zibal_subscription_id']) ? absint($_GET['zibal_subscription_id']) : 0);
            $membership_id     = !empty($zibal_payment_data['membership_id']) ? absint($zibal_payment_data['membership_id']) : (!empty($_GET['zibal_membership_id']) ? absint($_GET['zibal_membership_id']) : 0);
            $payment_id        = !empty($zibal_payment_data['payment_id']) ? absint($zibal_payment_data['payment_id']) : (!empty($_GET['zibal_payment_id']) ? absint($_GET['zibal_payment_id']) : 0);
            $subscription_name = isset($zibal_payment_data['subscription_name']) ? sanitize_text_field($zibal_payment_data['subscription_name']) : '';
            $subscription_key  = isset($zibal_payment_data['subscription_key']) ? sanitize_text_field($zibal_payment_data['subscription_key']) : '';
            $amount            = isset($zibal_payment_data['amount']) ? absint($zibal_payment_data['amount']) : 0;

            if (!$user_id && $membership_id && function_exists('rcp_get_membership')) {
                $membership = rcp_get_membership($membership_id);
                if (is_object($membership) && method_exists($membership, 'get_user_id')) {
                    $user_id = absint($membership->get_user_id());
                }
            }

            if (!$user_id || !$track_id || !$amount) {
                return;
            }

            $payment_method = isset($rcp_options['zibal_name']) ? sanitize_text_field($rcp_options['zibal_name']) : __('زیبال طلایی', 'rcp_zibal');

            RCP_check_verifications(__CLASS__, $track_id);

            $MerchantID = isset($rcp_options['zibal_merchant']) ? sanitize_text_field($rcp_options['zibal_merchant']) : '';
            $Amount     = absint($amount);

            if (!$this->is_irr_currency($rcp_options)) {
                $Amount = $Amount * 10;
            }

            $callback_success = $this->is_successful_callback();
            $zibal_success_details = array();

            if ($callback_success) {
                $data = array(
                    'merchant' => $MerchantID,
                    'trackId'  => $track_id,
                );

                $result = (array) $this->postToZibal('verify', $data);

                if (!empty($result['result']) && intval($result['result']) === 100 && isset($result['amount']) && absint($result['amount']) === $Amount) {
                    $payment_status = 'completed';
                    $fault          = 0;
                    $transaction_id = isset($result['refNumber']) ? sanitize_text_field($result['refNumber']) : $track_id;
                    $zibal_success_details = $this->extract_successful_payment_details($result, $amount, $transaction_id);
                } elseif (!empty($result['result']) && intval($result['result']) === 201) {
                    $payment_status = 'completed';
                    $fault          = $result['result'];
                    $transaction_id = isset($result['refNumber']) ? sanitize_text_field($result['refNumber']) : $track_id;
                    $zibal_success_details = $this->extract_successful_payment_details($result, $amount, $transaction_id);
                } else {
                    $payment_status = 'failed';
                    $fault          = isset($result['result']) ? $result['result'] : (isset($result['Status']) ? $result['Status'] : 0);
                    $transaction_id = 0;
                }
            } else {
                $payment_status = 'cancelled';
                $fault          = $this->get_cancelled_payment_reason();
                $transaction_id = 0;
            }

            $GLOBALS['zibal_new']              = 1;
            $GLOBALS['zibal_payment_status']   = $payment_status;
            $GLOBALS['zibal_transaction_id']   = $transaction_id;
            $GLOBALS['zibal_subscription_key'] = $subscription_key;
            $GLOBALS['zibal_fault']            = $fault;
            $GLOBALS['zibal_success_details']  = $zibal_success_details;

            global $new, $zibal_transaction;
            $new = 1;
            $zibal_transaction = array(
                'zibal_payment_status'   => $payment_status,
                'zibal_transaction_id'   => $transaction_id,
                'zibal_subscription_key' => $subscription_key,
                'zibal_fault'            => $fault,
                'zibal_success_details'  => $zibal_success_details,
            );

            if ($payment_status === 'completed') {
                $payment_data = array(
                    'date'             => date('Y-m-d g:i:s'),
                    'subscription'     => $subscription_name,
                    'payment_type'     => $payment_method,
                    'subscription_key' => $subscription_key,
                    'amount'           => $amount,
                    'user_id'          => $user_id,
                    'transaction_id'   => $transaction_id,
                    'status'           => 'complete',
                );

                if ($membership_id) {
                    $payment_data['membership_id'] = $membership_id;
                }

                do_action('RCP_Zibal_Insert_Payment', $payment_data, $user_id);

                $rcp_payments = new RCP_Payments();
                $stored_payment_id = $this->complete_rcp_payment($rcp_payments, $payment_id, $payment_data);
                if (!$stored_payment_id) {
                    $payment_status = 'failed';
                    $fault = __('پرداخت در زیبال تایید شد، اما ثبت پرداخت در Restrict Content Pro ناموفق بود. لطفاً با پشتیبانی تماس بگیرید.', 'rcp_zibal');
                    $GLOBALS['zibal_payment_status'] = $payment_status;
                    $GLOBALS['zibal_fault'] = $fault;
                    $zibal_transaction['zibal_payment_status'] = $payment_status;
                    $zibal_transaction['zibal_fault'] = $fault;
                    $this->add_payment_note($payment_id, $fault, $track_id, __('خطا در ثبت پرداخت', 'rcp_zibal'));
                    $this->insert_log(__('خطا در ثبت پرداخت', 'rcp_zibal'), $fault, $subscription_name, $user_id);
                    add_filter('the_content', array($this, 'Zibal_Content_After_Return'));
                    return;
                }

                RCP_set_verifications($stored_payment_id, __CLASS__, $track_id);
                $this->store_successful_payment_details($stored_payment_id, $zibal_success_details, $track_id);

                $this->complete_membership_safely($stored_payment_id, $membership_id, $user_id, $subscription_id, $zibal_payment_data);

                if (defined('RCP_PLUGIN_VERSION') && version_compare(RCP_PLUGIN_VERSION, '2.1.0', '<')) {
                    if (function_exists('rcp_email_subscription_status')) {
                        rcp_email_subscription_status($user_id, 'active');
                    }
                    if (empty($rcp_options['disable_new_user_notices'])) {
                        wp_new_user_notification($user_id);
                    }
                }

                $this->insert_log(
                    __('تایید پرداخت', 'rcp_zibal'),
                    __('پرداخت با موفقیت انجام شد . کد تراکنش : ', 'rcp_zibal') . $transaction_id . __(' .  روش پرداخت : ', 'rcp_zibal') . $payment_method,
                    $subscription_name,
                    $user_id
                );

                do_action('RCP_Zibal_Completed', $user_id);
            }

            if ($payment_status === 'cancelled') {
                $this->add_payment_note($payment_id, $fault, $track_id, __('لغو پرداخت', 'rcp_zibal'));
                $this->insert_log(
                    __('انصراف از پرداخت', 'rcp_zibal'),
                    $fault,
                    $subscription_name,
                    $user_id
                );

                do_action('RCP_Zibal_Cancelled', $user_id);
            }

            if ($payment_status === 'failed') {
                $error_note = $this->build_zibal_error_note($result);
                $this->add_payment_note($payment_id, $error_note, $track_id, __('خطای تایید پرداخت', 'rcp_zibal'));
                $this->insert_log(
                    __('خطا در پرداخت', 'rcp_zibal'),
                    $error_note,
                    $subscription_name,
                    $user_id
                );

                do_action('RCP_Zibal_Failed', $user_id);
            }

            $this->clear_payment_data($track_id);

            add_filter('the_content', array($this, 'Zibal_Content_After_Return'));
        }

        public function Zibal_Content_After_Return($content)
        {
            global $zibal_transaction, $new;

            $this->start_session_safely();
            $zibal_session = ZIBAL_Session::get_instance();

            $new_payment = isset($GLOBALS['zibal_new']) ? $GLOBALS['zibal_new'] : $new;

            $payment_status = isset($GLOBALS['zibal_payment_status']) ? $GLOBALS['zibal_payment_status'] : (isset($zibal_transaction['zibal_payment_status']) ? $zibal_transaction['zibal_payment_status'] : '');
            $transaction_id = isset($GLOBALS['zibal_transaction_id']) ? $GLOBALS['zibal_transaction_id'] : (isset($zibal_transaction['zibal_transaction_id']) ? $zibal_transaction['zibal_transaction_id'] : '');
            $fault          = isset($GLOBALS['zibal_fault']) ? $GLOBALS['zibal_fault'] : (isset($zibal_transaction['zibal_fault']) ? $zibal_transaction['zibal_fault'] : '');
            $success_details = isset($GLOBALS['zibal_success_details']) ? $GLOBALS['zibal_success_details'] : (isset($zibal_transaction['zibal_success_details']) ? $zibal_transaction['zibal_success_details'] : array());

            if ($new_payment == 1) {
                $zibal_data = array(
                    'payment_status' => $payment_status,
                    'transaction_id' => $transaction_id,
                    'fault'          => $fault,
                    'success_details'=> $success_details,
                );

                $zibal_session['zibal_data'] = $zibal_data;
                $_SESSION['zibal_data'] = $zibal_data;
            } else {
                if (isset($zibal_session['zibal_data'])) {
                    $zibal_payment_data = $zibal_session['zibal_data'];
                } else {
                    $zibal_payment_data = isset($_SESSION['zibal_data']) ? $_SESSION['zibal_data'] : array();
                }

                $payment_status = isset($zibal_payment_data['payment_status']) ? $zibal_payment_data['payment_status'] : '';
                $transaction_id = isset($zibal_payment_data['transaction_id']) ? $zibal_payment_data['transaction_id'] : '';
                $fault          = isset($zibal_payment_data['fault']) ? $zibal_payment_data['fault'] : '';
                $success_details = isset($zibal_payment_data['success_details']) ? $zibal_payment_data['success_details'] : array();
            }

            $message = '';

            if ($payment_status === 'completed') {
                $message = '<br/>' . __('پرداخت با موفقیت انجام شد . کد تراکنش : ', 'rcp_zibal') . esc_html($transaction_id) . '<br/>';
            }

            if ($payment_status === 'cancelled') {
                $message = '<br/>' . __('پرداخت انجام نشد.', 'rcp_zibal');
            }

            if ($payment_status === 'failed') {
                $message = '<br/>' . __('تراکنش به دلیل خطای زیر ناموفق باقی باند :', 'rcp_zibal') . '<br/>' . esc_html($this->Fault($fault)) . '<br/>';
            }

            return $content . $message;
        }

        public function Zibal_Payment_Details($payment = null)
        {
            $payment_id = $this->resolve_payment_id($payment);
            if (!$payment_id) {
                return;
            }

            $this->render_admin_payment_panel($payment_id);
        }

        public function Zibal_Admin_Payment_Notice()
        {
            if (function_exists('current_user_can') && !current_user_can('manage_options')) {
                return;
            }

            $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
            if (!$page || strpos($page, 'rcp') === false) {
                return;
            }

            $payment_id = $this->resolve_payment_id();
            if (!$payment_id) {
                return;
            }

            $this->render_admin_payment_panel($payment_id, true);
        }

        private function render_admin_payment_panel($payment_id, $notice = false)
        {
            static $rendered = array();

            $render_key = $payment_id . ':' . ($notice ? 'notice' : 'details');
            if (isset($rendered[$render_key])) {
                return;
            }

            $details = $this->get_admin_payment_details($payment_id);
            if (empty($details)) {
                return;
            }

            $rendered[$render_key] = true;

            if ($notice) {
                echo '<div class="notice notice-info">';
            }
            ?>
            <h3><?php esc_html_e('جزئیات پرداخت زیبال', 'rcp_zibal'); ?></h3>
            <table class="widefat striped">
                <tbody>
                <?php foreach ($details as $label => $value) : ?>
                    <?php if ($value !== '') : ?>
                        <tr>
                            <th><?php echo esc_html($label); ?></th>
                            <td><?php echo nl2br(esc_html($value)); ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            if ($notice) {
                echo '</div>';
            }
        }

        /**
         * Connects to Zibal REST API.
         *
         * @param string $path
         * @param array  $parameters
         * @return stdClass|array|null
         */
        private function postToZibal($path, $parameters)
        {
            $url = 'https://gateway.zibal.ir/v1/' . ltrim($path, '/');
            $user_agent = $this->get_user_agent();

            if (function_exists('wp_remote_post')) {
                $response = wp_remote_post($url, array(
                    'headers' => array(
                        'Content-Type' => 'application/json',
                        'User-Agent'   => $user_agent,
                    ),
                    'body'    => $this->json_encode_compat($parameters),
                    'timeout' => 30,
                    'user-agent' => $user_agent,
                ));

                if (is_wp_error($response)) {
                    return array('result' => 0, 'message' => $response->get_error_message());
                }

                $body = wp_remote_retrieve_body($response);
                $decoded = json_decode($body);
                if (is_object($decoded)) {
                    $decoded->__raw_response = $body;
                    return $decoded;
                }

                return array('result' => 0, '__raw_response' => $body);
            }

            if (!function_exists('curl_init')) {
                return array('result' => 0, 'message' => 'cURL is not available.');
            }

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
            curl_setopt($ch, CURLOPT_USERAGENT, $user_agent);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($parameters));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $response = curl_exec($ch);
            unset($ch);

            $decoded = json_decode($response);
            if (is_object($decoded)) {
                $decoded->__raw_response = $response;
                return $decoded;
            }

            return array('result' => 0, '__raw_response' => $response);
        }

        private function Fault($error)
        {
            $response = '';
            switch ((string) $error) {
                case '100':
                    $response = __('با موفقیت تایید شد.', 'rcp_zibal');
                    break;
                case '102':
                    $response = __('merchant یافت نشد.', 'rcp_zibal');
                    break;
                case '103':
                    $response = __('merchant غیرفعال', 'rcp_zibal');
                    break;
                case '104':
                    $response = __('merchant نامعتبر', 'rcp_zibal');
                    break;
                case '201':
                    $response = __('قبلا تایید شده.', 'rcp_zibal');
                    break;
                case '105':
                    $response = __('amount بایستی بزرگتر از 1,000 ریال باشد.', 'rcp_zibal');
                    break;
                case '106':
                    $response = __('callbackUrl نامعتبر می‌باشد. (شروع با http و یا https)', 'rcp_zibal');
                    break;
                case '113':
                    $response = __('amount مبلغ تراکنش از سقف میزان تراکنش بیشتر است.', 'rcp_zibal');
                    break;
                case '202':
                    $response = __('سفارش پرداخت نشده یا ناموفق بوده است.', 'rcp_zibal');
                    break;
                case '203':
                    $response = __('trackId نامعتبر می‌باشد.', 'rcp_zibal');
                    break;
                default:
                    $response = __('خطای نامشخص از سمت زیبال یا ارتباط با درگاه.', 'rcp_zibal');
                    break;
            }

            return $response;
        }

        private function is_irr_currency($rcp_options)
        {
            $currency = isset($rcp_options['currency']) ? $rcp_options['currency'] : '';

            return in_array($currency, array(
                'irr',
                'IRR',
                'ریال',
                __('ریال', 'rcp_zibal'),
                __('ریال', 'rcp_zibal'),
            ), true);
        }

        private function persist_payment_data($track_id, $payment_data)
        {
            $this->start_session_safely();

            if (class_exists('ZIBAL_Session')) {
                $zibal_session = ZIBAL_Session::get_instance();
                $zibal_session['zibal_payment_data'] = $payment_data;
                if (method_exists($zibal_session, 'write_data')) {
                    $zibal_session->write_data();
                }
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['zibal_payment_data'] = $payment_data;
            }

            if (!empty($track_id)) {
                $key = $this->get_track_storage_key($track_id);
                set_transient($key, $payment_data, DAY_IN_SECONDS);
                update_option($key, $payment_data, false);
            }
        }

        private function get_payment_data_for_verify($track_id)
        {
            $this->start_session_safely();

            if (!empty($track_id)) {
                $data = $this->get_track_payment_data($track_id);
                if (is_array($data) && !empty($data)) {
                    return $data;
                }
            }

            if (class_exists('ZIBAL_Session')) {
                $zibal_session = ZIBAL_Session::get_instance();
                if (isset($zibal_session['zibal_payment_data']) && is_array($zibal_session['zibal_payment_data'])) {
                    $data = $zibal_session['zibal_payment_data'];
                    if ($this->payment_data_matches_track($data, $track_id)) {
                        return $data;
                    }
                }
            }

            if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['zibal_payment_data']) && is_array($_SESSION['zibal_payment_data'])) {
                $data = $_SESSION['zibal_payment_data'];
                if ($this->payment_data_matches_track($data, $track_id)) {
                    return $data;
                }
            }

            return array();
        }

        private function get_track_payment_data($track_id)
        {
            $key = $this->get_track_storage_key($track_id);
            $data = get_transient($key);
            if (is_array($data) && !empty($data)) {
                return $data;
            }

            $data = get_option($key, array());
            if (is_array($data) && !empty($data)) {
                return $data;
            }

            return array();
        }

        private function payment_data_matches_track($payment_data, $track_id)
        {
            if (empty($track_id)) {
                return empty($payment_data['track_id']);
            }

            return !empty($payment_data['track_id']) && $this->hash_equals_compat((string) $payment_data['track_id'], (string) $track_id);
        }

        private function hash_equals_compat($known_string, $user_string)
        {
            if (function_exists('hash_equals')) {
                return hash_equals($known_string, $user_string);
            }

            if (strlen($known_string) !== strlen($user_string)) {
                return false;
            }

            $result = 0;
            $length = strlen($known_string);
            for ($index = 0; $index < $length; $index++) {
                $result |= ord($known_string[$index]) ^ ord($user_string[$index]);
            }

            return 0 === $result;
        }

        private function get_track_storage_key($track_id)
        {
            return 'rcp_zibal_payment_' . md5((string) $track_id);
        }

        private function clear_payment_data($track_id)
        {
            if (!empty($track_id)) {
                $key = $this->get_track_storage_key($track_id);
                if (function_exists('delete_transient')) {
                    delete_transient($key);
                }
                delete_option($key);
            }

            if (class_exists('ZIBAL_Session')) {
                $zibal_session = ZIBAL_Session::get_instance();
                if (isset($zibal_session['zibal_payment_data']) && $this->payment_data_matches_track($zibal_session['zibal_payment_data'], $track_id)) {
                    unset($zibal_session['zibal_payment_data']);
                    if (method_exists($zibal_session, 'write_data')) {
                        $zibal_session->write_data();
                    }
                }
            }

            if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['zibal_payment_data']) && $this->payment_data_matches_track($_SESSION['zibal_payment_data'], $track_id)) {
                unset($_SESSION['zibal_payment_data']);
            }
        }

        private function get_callback_track_id()
        {
            foreach (array('trackId', 'trackid', 'Authority', 'authority') as $key) {
                if (!empty($_GET[$key])) {
                    return sanitize_text_field(wp_unslash($_GET[$key]));
                }
            }

            return '';
        }

        private function is_successful_callback()
        {
            $success = isset($_GET['success']) ? sanitize_text_field(wp_unslash($_GET['success'])) : null;
            $status  = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : null;

            if ($success !== null) {
                return in_array(strtolower((string) $success), array('1', 'true', 'yes', 'ok'), true);
            }

            if ($status !== null) {
                return in_array(strtolower((string) $status), array('1', '2', 'true', 'yes', 'ok'), true);
            }

            // Some callbacks only include trackId. In that case verify with Zibal and let the verify API decide.
            return !empty($this->get_callback_track_id());
        }

        private function complete_rcp_payment($rcp_payments, $payment_id, $payment_data)
        {
            if ($payment_id && is_object($rcp_payments) && method_exists($rcp_payments, 'update')) {
                $updated = $rcp_payments->update($payment_id, $payment_data);
                if ($updated !== false) {
                    return $payment_id;
                }

                return 0;
            }

            if (is_object($rcp_payments) && method_exists($rcp_payments, 'insert')) {
                return $rcp_payments->insert($payment_data);
            }

            return 0;
        }

        private function redirect_to_gateway($redirect_url)
        {
            $redirect_url = esc_url_raw($redirect_url);
            $referrer_policy = 'origin';

            // Remove buffered notices/output before trying to send a Location header.
            // This prevents "headers already sent" when WP_DEBUG_DISPLAY prints notices.
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            if (!headers_sent()) {
                // Ask the browser to send only the site's origin as Referer to Zibal.
                header('Referrer-Policy: ' . $referrer_policy, true);
                header('Location: ' . $redirect_url, true, 302);
                exit;
            }

            // Last-resort fallback if another plugin/theme already sent output before this gateway ran.
            // Avoid wp_redirect() here because it triggers pluggable.php header warnings after output.
            $safe_url = esc_url($redirect_url);
            echo '<!doctype html><html><head><meta charset="utf-8">';
            echo '<meta name="referrer" content="' . esc_attr($referrer_policy) . '">';
            echo '<meta http-equiv="refresh" content="0;url=' . $safe_url . '">';
            echo '<script>window.location.replace(' . $this->json_encode_compat($redirect_url) . ');</script>';
            echo '</head><body>';
            echo '<p>در حال انتقال به درگاه پرداخت... <a referrerpolicy="origin" href="' . $safe_url . '">برای ادامه پرداخت کلیک کنید</a></p>';
            echo '</body></html>';
            exit;
        }

        private function start_session_safely()
        {
            if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                session_start();
            }
        }

        private function activate_membership_safely($membership_id, $user_id, $subscription_id, $zibal_payment_data)
        {
            $updated = false;

            if ($membership_id && function_exists('rcp_update_membership')) {
                $args = array('status' => 'active');

                $expiration = $this->calculate_expiration_date($subscription_id, $zibal_payment_data);
                if (!empty($expiration)) {
                    $args['expiration_date'] = $expiration;
                }

                rcp_update_membership($membership_id, $args);
                $updated = true;
            }

            if (!$updated && function_exists('rcp_set_status')) {
                rcp_set_status($user_id, 'active');
            }

            $expiration = $this->calculate_expiration_date($subscription_id, $zibal_payment_data);
            if (!empty($expiration) && function_exists('rcp_set_expiration_date')) {
                rcp_set_expiration_date($user_id, $expiration);
            }

            delete_user_meta($user_id, '_rcp_expired_email_sent');
        }

        private function complete_membership_safely($payment_id, $membership_id, $user_id, $subscription_id, $zibal_payment_data)
        {
            if ($payment_id && function_exists('rcp_complete_registration')) {
                rcp_complete_registration($payment_id);
                return;
            }

            $this->activate_membership_safely($membership_id, $user_id, $subscription_id, $zibal_payment_data);
        }

        private function calculate_expiration_date($subscription_id, $zibal_payment_data)
        {
            $duration      = 0;
            $duration_unit = '';

            if ($subscription_id && function_exists('rcp_get_subscription_details')) {
                $subscription = rcp_get_subscription_details($subscription_id);
                if (is_object($subscription)) {
                    $duration      = !empty($subscription->duration) ? absint($subscription->duration) : 0;
                    $duration_unit = !empty($subscription->duration_unit) ? sanitize_key($subscription->duration_unit) : '';
                }
            }

            if (!$duration && !empty($zibal_payment_data['length'])) {
                $duration = absint($zibal_payment_data['length']);
            }

            if (!$duration_unit && !empty($zibal_payment_data['length_unit'])) {
                $duration_unit = sanitize_key($zibal_payment_data['length_unit']);
            }

            if (!$duration || !$duration_unit) {
                return '';
            }

            return date('Y-m-d H:i:s', strtotime('+' . $duration . ' ' . $duration_unit . ' 23:59:59'));
        }

        private function insert_log($title, $content, $subscription_name, $user_id)
        {
            if (!class_exists('WP_Logging') || !method_exists('WP_Logging', 'insert_log')) {
                return;
            }

            $log_data = array(
                'post_title'   => $title,
                'post_content' => $content,
                'post_parent'  => 0,
                'log_type'     => 'gateway_error',
            );

            $log_meta = array(
                'user_subscription' => $subscription_name,
                'user_id'           => $user_id,
            );

            WP_Logging::insert_log($log_data, $log_meta);
        }

        private function build_zibal_error_note($result)
        {
            $response = $this->get_raw_zibal_response($result);
            if ($response === '') {
                $result_array = is_object($result) ? (array) $result : (array) $result;
                $response = $this->Fault(isset($result_array['result']) ? $result_array['result'] : '');
            }

            return __('با این خطا رو به رو شده: ', 'rcp_zibal') . $response;
        }

        private function get_raw_zibal_response($result)
        {
            if (is_object($result)) {
                $result = (array) $result;
            }

            if (!is_array($result)) {
                return $this->sanitize_textarea_compat((string) $result);
            }

            if (!empty($result['message'])) {
                return $this->sanitize_textarea_compat((string) $result['message']);
            }

            if (!empty($result['__raw_response'])) {
                return $this->sanitize_textarea_compat((string) $result['__raw_response']);
            }

            if (isset($result['result'])) {
                return sanitize_text_field((string) $result['result']);
            }

            return $this->sanitize_textarea_compat($this->json_encode_compat($result, JSON_UNESCAPED_UNICODE));
        }

        private function get_user_agent()
        {
            return 'RCP-Zibal-Plugin/2.0.3; Restrict-Content-Pro-Zibal-Gateway';
        }

        private function json_encode_compat($value, $options = 0)
        {
            if (function_exists('wp_json_encode')) {
                return wp_json_encode($value, $options);
            }

            return json_encode($value, $options);
        }

        private function sanitize_textarea_compat($value)
        {
            if (function_exists('sanitize_textarea_field')) {
                return sanitize_textarea_field($value);
            }

            $lines = preg_split('/\r\n|\r|\n/', (string) $value);
            $lines = array_map('sanitize_text_field', $lines);
            return trim(implode("\n", $lines));
        }

        private function get_cancelled_payment_reason()
        {
            $status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
            $success = isset($_GET['success']) ? sanitize_text_field(wp_unslash($_GET['success'])) : '';
            $provider_message = '';

            foreach (array('message', 'errorMessage', 'error_message') as $message_key) {
                if (isset($_GET[$message_key]) && $_GET[$message_key] !== '') {
                    $provider_message = $this->sanitize_textarea_compat(wp_unslash($_GET[$message_key]));
                    break;
                }
            }

            if ($provider_message !== '') {
                return sprintf(
                    __('%1$s (status=%2$s success=%3$s)', 'rcp_zibal'),
                    $provider_message,
                    $status !== '' ? $status : '-',
                    $success !== '' ? $success : '-'
                );
            }

            if ($status !== '' || $success !== '') {
                return sprintf(__('پرداخت توسط کاربر لغو شد. وضعیت برگشتی زیبال: status=%s success=%s', 'rcp_zibal'), $status !== '' ? $status : '-', $success !== '' ? $success : '-');
            }

            return __('پرداخت توسط کاربر لغو شد.', 'rcp_zibal');
        }

        private function store_successful_payment_details($payment_id, $details, $track_id = '')
        {
            if (!$payment_id || empty($details)) {
                return;
            }

            $details = array_merge(array(
                'transaction_id' => '-',
                'amount'         => '-',
                'card_number'    => '-',
                'paid_at'        => '-',
            ), $details);

            foreach ($details as $key => $value) {
                $this->update_payment_meta($payment_id, '_zibal_' . $key, $value);
            }

            $note = array();
            $note[] = __('شماره تراکنش: ', 'rcp_zibal') . $details['transaction_id'];
            $note[] = __('مبلغ: ', 'rcp_zibal') . $details['amount'];
            $note[] = __('شماره کارت: ', 'rcp_zibal') . $details['card_number'];
            $note[] = __('تاریخ پرداخت: ', 'rcp_zibal') . $details['paid_at'];
            $this->add_payment_note($payment_id, implode("\n", $note), $track_id, __('پرداخت موفق', 'rcp_zibal'));
        }

        private function extract_successful_payment_details($result, $amount, $transaction_id)
        {
            if (is_object($result)) {
                $result = (array) $result;
            }
            if (!is_array($result)) {
                $result = array();
            }

            return array(
                'transaction_id' => sanitize_text_field($this->first_response_value($result, array('refNumber', 'ref_number', 'referenceId', 'reference_id', 'transactionId', 'transaction_id'), $transaction_id)),
                'amount'         => sanitize_text_field($this->first_response_value($result, array('amount', 'paidAmount', 'paid_amount'), $amount)),
                'card_number'    => sanitize_text_field($this->first_response_value($result, array('cardNumber', 'card_number', 'maskedCardNumber', 'masked_card_number', 'pan'), '-')),
                'paid_at'        => sanitize_text_field($this->normalize_payment_date($this->first_response_value($result, array('paidAt', 'paid_at', 'paymentDate', 'payment_date', 'createdAt', 'created_at', 'date'), $this->current_datetime_mysql()))),
            );
        }

        private function first_response_value($result, $keys, $default = '')
        {
            foreach ($keys as $key) {
                if (isset($result[$key]) && $result[$key] !== '') {
                    return $result[$key];
                }
            }

            return $default;
        }

        private function normalize_payment_date($date)
        {
            if (is_numeric($date)) {
                $timestamp = strlen((string) $date) > 10 ? absint($date) / 1000 : absint($date);
                return function_exists('wp_date') ? wp_date('Y-m-d H:i:s', $timestamp) : date('Y-m-d H:i:s', $timestamp);
            }

            return (string) $date;
        }

        private function current_datetime_mysql()
        {
            if (function_exists('current_time')) {
                return current_time('mysql');
            }

            return date('Y-m-d H:i:s');
        }

        private function get_successful_payment_details($payment_id)
        {
            $details = array(
                __('شماره تراکنش', 'rcp_zibal') => $this->get_payment_meta($payment_id, '_zibal_transaction_id'),
                __('مبلغ', 'rcp_zibal')         => $this->get_payment_meta($payment_id, '_zibal_amount'),
                __('شماره کارت', 'rcp_zibal')   => $this->get_payment_meta($payment_id, '_zibal_card_number'),
                __('تاریخ پرداخت', 'rcp_zibal') => $this->get_payment_meta($payment_id, '_zibal_paid_at'),
            );

            return array_filter($details, function ($value) {
                return $value !== '' && $value !== null;
            });
        }

        private function get_admin_payment_details($payment_id)
        {
            $details = array();
            $note = $this->get_payment_notes($payment_id);
            if ($note !== '' && $note !== null) {
                $details[__('یادداشت زیبال', 'rcp_zibal')] = $note;
            }

            return array_merge($details, $this->get_successful_payment_details($payment_id));
        }

        private function add_payment_note($payment_id, $note, $track_id = '', $event = '')
        {
            $note = $this->sanitize_textarea_compat($note);
            if (!$payment_id || $note === '') {
                return;
            }

            $event = sanitize_text_field($event);
            $track_id = sanitize_text_field($track_id);
            $history_entry = array();
            $history_entry[] = '[' . $this->current_datetime_mysql() . '] ' . ($event !== '' ? $event : __('رویداد زیبال', 'rcp_zibal'));
            if ($track_id !== '') {
                $history_entry[] = 'trackId: ' . $track_id;
            }
            $history_entry[] = $note;

            $this->insert_payment_meta($payment_id, '_zibal_order_note', implode("\n", $history_entry));
        }

        private function get_payment_notes($payment_id)
        {
            if (!$payment_id || !function_exists('rcp_get_payment_meta_db_name')) {
                return '';
            }

            global $wpdb;
            $table = rcp_get_payment_meta_db_name();
            $rows = $wpdb->get_results($wpdb->prepare("SELECT meta_value FROM {$table} WHERE rcp_payment_id=%d AND meta_key=%s", $payment_id, '_zibal_order_note'));
            $notes = array();

            foreach ((array) $rows as $row) {
                $value = is_object($row) && isset($row->meta_value) ? $row->meta_value : (is_array($row) && isset($row['meta_value']) ? $row['meta_value'] : '');
                $value = $this->sanitize_textarea_compat($value);
                if ($value !== '') {
                    $notes[] = $value;
                }
            }

            return implode("\n\n", $notes);
        }

        private function resolve_payment_id($payment = null)
        {
            if (is_numeric($payment)) {
                return absint($payment);
            }

            if (is_object($payment)) {
                if (method_exists($payment, 'get_id')) {
                    return absint($payment->get_id());
                }
                if (!empty($payment->id)) {
                    return absint($payment->id);
                }
            }

            if (!empty($_GET['payment_id'])) {
                return absint($_GET['payment_id']);
            }
            if (!empty($_GET['id'])) {
                return absint($_GET['id']);
            }

            return 0;
        }

        private function get_payment_meta($payment_id, $meta_key)
        {
            if (!function_exists('rcp_get_payment_meta_db_name')) {
                return '';
            }

            global $wpdb;
            $table = rcp_get_payment_meta_db_name();
            return $wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$table} WHERE rcp_payment_id=%d AND meta_key=%s LIMIT 1", $payment_id, $meta_key));
        }

        private function update_payment_meta($payment_id, $meta_key, $meta_value)
        {
            $meta_value = sanitize_text_field($meta_value);
            if (!$payment_id || $meta_value === '') {
                return;
            }

            $existing = $this->get_payment_meta($payment_id, $meta_key);
            if ($existing !== '' && $existing !== null && function_exists('rcp_get_payment_meta_db_name')) {
                global $wpdb;
                $table = rcp_get_payment_meta_db_name();
                $wpdb->update(
                    $table,
                    array('meta_value' => $meta_value),
                    array('rcp_payment_id' => absint($payment_id), 'meta_key' => $meta_key),
                    array('%s'),
                    array('%d', '%s')
                );
                return;
            }

            $this->insert_payment_meta($payment_id, $meta_key, $meta_value);
        }

        private function insert_payment_meta($payment_id, $meta_key, $meta_value)
        {
            if (!$payment_id || !function_exists('rcp_get_payment_meta_db_name')) {
                return;
            }

            global $wpdb;
            $table = rcp_get_payment_meta_db_name();
            $wpdb->insert($table, array(
                'rcp_payment_id' => absint($payment_id),
                'meta_key'       => sanitize_key($meta_key),
                'meta_value'     => $this->sanitize_textarea_compat($meta_value),
            ), array('%d', '%s', '%s'));
        }
    }
}
