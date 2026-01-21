<?php
/**
 * Plugin Name: QNB 3D Host Gateway for WooCommerce
 * Description: Adds QNB 3D Host payment gateway integration for WooCommerce.
 * Version: 1.0.0
 * Author: Cursor Cloud Agent
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('plugins_loaded', 'qnb_3dhost_init_gateway', 11);

function qnb_3dhost_init_gateway() {
    if (!class_exists('WC_Payment_Gateway')) {
        return;
    }

    class WC_Gateway_QNB_3DHost extends WC_Payment_Gateway {
        protected $merchant_id;
        protected $mbr_id;
        protected $merchant_pass;
        protected $user_code;
        protected $user_pass;
        protected $txn_type;
        protected $installment_count;
        protected $currency_code;
        protected $lang;
        protected $test_mode;
        protected $test_url;
        protected $prod_url;
        protected $debug;

        public function __construct() {
            $this->id = 'qnb_3dhost';
            $this->method_title = 'QNB 3D Host';
            $this->method_description = 'QNB 3D Host redirect payment gateway.';
            $this->has_fields = false;
            $this->supports = array('products');

            $this->init_form_fields();
            $this->init_settings();

            $this->title = $this->get_option('title');
            $this->description = $this->get_option('description');
            $this->merchant_id = $this->get_option('merchant_id');
            $this->mbr_id = $this->get_option('mbr_id');
            $this->merchant_pass = $this->get_option('merchant_pass');
            $this->user_code = $this->get_option('user_code');
            $this->user_pass = $this->get_option('user_pass');
            $this->txn_type = $this->get_option('txn_type');
            $this->installment_count = $this->get_option('installment_count');
            $this->currency_code = $this->get_option('currency_code');
            $this->lang = $this->get_option('lang');
            $this->test_mode = $this->get_option('test_mode') === 'yes';
            $this->test_url = $this->get_option('test_url');
            $this->prod_url = $this->get_option('prod_url');
            $this->debug = $this->get_option('debug') === 'yes';

            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            add_action('woocommerce_receipt_' . $this->id, array($this, 'receipt_page'));
            add_action('woocommerce_api_wc_gateway_qnb_3dhost', array($this, 'handle_callback'));
        }

        public function init_form_fields() {
            $this->form_fields = array(
                'enabled' => array(
                    'title' => 'Enable/Disable',
                    'type' => 'checkbox',
                    'label' => 'Enable QNB 3D Host',
                    'default' => 'no',
                ),
                'title' => array(
                    'title' => 'Title',
                    'type' => 'text',
                    'description' => 'Payment method title shown at checkout.',
                    'default' => 'Credit Card (QNB 3D Secure)',
                    'desc_tip' => true,
                ),
                'description' => array(
                    'title' => 'Description',
                    'type' => 'textarea',
                    'description' => 'Description shown at checkout.',
                    'default' => 'Pay securely using 3D Secure.',
                    'desc_tip' => true,
                ),
                'merchant_id' => array(
                    'title' => 'Merchant ID (MerchantID)',
                    'type' => 'text',
                    'description' => 'Provided by QNB.',
                    'default' => '',
                ),
                'mbr_id' => array(
                    'title' => 'Member ID (MbrId)',
                    'type' => 'text',
                    'description' => 'Usually 5 for QNB. Confirm with bank.',
                    'default' => '5',
                ),
                'merchant_pass' => array(
                    'title' => 'Merchant Pass (3D key)',
                    'type' => 'password',
                    'description' => '3D MerchantPass provided by QNB.',
                    'default' => '',
                ),
                'user_code' => array(
                    'title' => 'API User Code',
                    'type' => 'text',
                    'description' => 'API role user code.',
                    'default' => '',
                ),
                'user_pass' => array(
                    'title' => 'API User Password',
                    'type' => 'password',
                    'description' => 'API role user password.',
                    'default' => '',
                ),
                'txn_type' => array(
                    'title' => 'Transaction Type',
                    'type' => 'text',
                    'description' => 'Use Auth for standard payments.',
                    'default' => 'Auth',
                ),
                'installment_count' => array(
                    'title' => 'Installment Count',
                    'type' => 'text',
                    'description' => '0 for non-installment payments.',
                    'default' => '0',
                ),
                'currency_code' => array(
                    'title' => 'Currency Code',
                    'type' => 'text',
                    'description' => 'Numeric currency code (TRY = 949).',
                    'default' => '949',
                ),
                'lang' => array(
                    'title' => 'Language',
                    'type' => 'select',
                    'description' => 'Language code sent to gateway.',
                    'default' => 'TR',
                    'options' => array(
                        'TR' => 'TR',
                        'EN' => 'EN',
                    ),
                ),
                'test_mode' => array(
                    'title' => 'Test Mode',
                    'type' => 'checkbox',
                    'label' => 'Use test gateway URL',
                    'default' => 'yes',
                ),
                'test_url' => array(
                    'title' => 'Test Gateway URL',
                    'type' => 'text',
                    'description' => 'QNB test gateway URL.',
                    'default' => 'https://vpostest.qnb.com.tr/Gateway/3DHost.aspx',
                ),
                'prod_url' => array(
                    'title' => 'Production Gateway URL',
                    'type' => 'text',
                    'description' => 'QNB production gateway URL.',
                    'default' => 'https://vpos.qnb.com.tr/Gateway/3DHost.aspx',
                ),
                'debug' => array(
                    'title' => 'Debug Log',
                    'type' => 'checkbox',
                    'label' => 'Enable logging',
                    'default' => 'no',
                ),
            );
        }

        public function is_available() {
            if ($this->enabled !== 'yes') {
                return false;
            }

            $required = array(
                $this->merchant_id,
                $this->merchant_pass,
                $this->user_code,
                $this->user_pass,
                $this->mbr_id,
            );

            foreach ($required as $value) {
                if (empty($value)) {
                    return false;
                }
            }

            return parent::is_available();
        }

        public function process_payment($order_id) {
            $order = wc_get_order($order_id);
            if (!$order) {
                return array('result' => 'failure');
            }

            if (function_exists('WC')) {
                WC()->cart->empty_cart();
            }

            return array(
                'result' => 'success',
                'redirect' => $order->get_checkout_payment_url(true),
            );
        }

        public function receipt_page($order_id) {
            $order = wc_get_order($order_id);
            if (!$order) {
                echo esc_html__('Invalid order.', 'woocommerce');
                return;
            }

            echo $this->generate_payment_form($order); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }

        protected function generate_payment_form($order) {
            $request = $this->build_request_data($order);
            $gateway_url = $this->get_gateway_url();

            $fields = '';
            foreach ($request as $key => $value) {
                $fields .= sprintf(
                    '<input type="hidden" name="%s" value="%s" />',
                    esc_attr($key),
                    esc_attr($value)
                );
            }

            $form = '<form id="qnb-3dhost-payment-form" method="post" action="' . esc_url($gateway_url) . '">';
            $form .= $fields;
            $form .= '<button type="submit" class="button alt" id="submit_qnb_3dhost_form">Proceed to Payment</button>';
            $form .= '<a class="button cancel" href="' . esc_url($order->get_cancel_order_url()) . '">Cancel</a>';
            $form .= '</form>';
            $form .= '<script type="text/javascript">';
            $form .= 'document.getElementById("qnb-3dhost-payment-form").submit();';
            $form .= '</script>';

            return $form;
        }

        protected function build_request_data($order) {
            $order_id = (string) $order->get_id();
            $amount = number_format((float) $order->get_total(), 2, '.', '');
            $rnd = $this->generate_rnd();
            $ok_url = $this->get_callback_url('ok');
            $fail_url = $this->get_callback_url('fail');

            $hash = $this->generate_request_hash(array(
                'mbr_id' => (string) $this->mbr_id,
                'order_id' => $order_id,
                'amount' => $amount,
                'ok_url' => $ok_url,
                'fail_url' => $fail_url,
                'txn_type' => (string) $this->txn_type,
                'installment' => (string) $this->installment_count,
                'rnd' => $rnd,
                'merchant_pass' => (string) $this->merchant_pass,
            ));

            return array(
                'MbrId' => (string) $this->mbr_id,
                'MerchantID' => (string) $this->merchant_id,
                'MerchantPass' => (string) $this->merchant_pass,
                'UserCode' => (string) $this->user_code,
                'UserPass' => (string) $this->user_pass,
                'SecureType' => '3DHost',
                'TxnType' => (string) $this->txn_type,
                'InstallmentCount' => (string) $this->installment_count,
                'Currency' => (string) $this->currency_code,
                'OkUrl' => $ok_url,
                'FailUrl' => $fail_url,
                'OrderId' => $order_id,
                'PurchAmount' => $amount,
                'Lang' => (string) $this->lang,
                'rnd' => $rnd,
                'hash' => $hash,
            );
        }

        protected function generate_request_hash($data) {
            $hash_str = $data['mbr_id']
                . $data['order_id']
                . $data['amount']
                . $data['ok_url']
                . $data['fail_url']
                . $data['txn_type']
                . $data['installment']
                . $data['rnd']
                . $data['merchant_pass'];

            return base64_encode(sha1($hash_str, true));
        }

        protected function generate_response_hash($data) {
            $hash_str = $data['merchant_id']
                . $data['merchant_pass']
                . $data['order_id']
                . $data['auth_code']
                . $data['proc_return_code']
                . $data['three_d_status']
                . $data['response_rnd']
                . $data['user_code'];

            return base64_encode(sha1($hash_str, true));
        }

        public function handle_callback() {
            $order_id_raw = $this->get_request_param('OrderId');
            $order_id = absint($order_id_raw);
            $order = $order_id ? wc_get_order($order_id) : null;

            if (!$order) {
                $this->log('Callback received with invalid order id: ' . $order_id_raw);
                status_header(400);
                exit;
            }

            $response = $this->get_request_param('Response');
            $proc_return_code = $this->get_request_param('ProcReturnCode');
            $auth_code = $this->get_request_param('AuthCode');
            $three_d_status = $this->get_request_param('3DStatus');
            if (empty($three_d_status)) {
                $three_d_status = $this->get_request_param('mdStatus');
            }
            $response_rnd = $this->get_request_param('ResponseRnd');
            if (empty($response_rnd)) {
                $response_rnd = $this->get_request_param('rnd');
            }
            $hash = $this->get_request_param('hash');
            if (empty($hash)) {
                $hash = $this->get_request_param('HASH');
            }

            $expected_hash = $this->generate_response_hash(array(
                'merchant_id' => (string) $this->merchant_id,
                'merchant_pass' => (string) $this->merchant_pass,
                'order_id' => (string) $order_id_raw,
                'auth_code' => (string) $auth_code,
                'proc_return_code' => (string) $proc_return_code,
                'three_d_status' => (string) $three_d_status,
                'response_rnd' => (string) $response_rnd,
                'user_code' => (string) $this->user_code,
            ));

            if (empty($hash) || !hash_equals($expected_hash, $hash)) {
                $order->update_status('failed', 'QNB 3D Host response hash validation failed.');
                $this->log('Hash validation failed for order ' . $order_id);
                $this->redirect_to_return($order, false);
                exit;
            }

            $is_3d_ok = in_array((string) $three_d_status, array('1', '2', '3', '4'), true);
            $is_approved = strtoupper((string) $response) === 'APPROVED' || (string) $proc_return_code === '00';

            if ($is_3d_ok && $is_approved) {
                if (!$order->is_paid()) {
                    $order->payment_complete($this->get_request_param('TransId'));
                    $order->add_order_note('QNB 3D Host payment approved. AuthCode: ' . $auth_code . ' ProcReturnCode: ' . $proc_return_code);
                }
                $this->redirect_to_return($order, true);
                exit;
            }

            $error_message = $this->get_request_param('ErrMsg');
            if (empty($error_message)) {
                $error_message = 'QNB 3D Host payment failed.';
            }
            $order->update_status('failed', $error_message);
            $this->log('Payment failed for order ' . $order_id . '. Response: ' . $response . ' Code: ' . $proc_return_code);
            $this->redirect_to_return($order, false);
            exit;
        }

        protected function redirect_to_return($order, $success) {
            $redirect_url = $success ? $this->get_return_url($order) : wc_get_checkout_url();

            if (!headers_sent()) {
                wp_safe_redirect($redirect_url);
                exit;
            }

            echo '<html><head><meta http-equiv="refresh" content="0;url=' . esc_url($redirect_url) . '"/></head><body>';
            echo '<p>Redirecting...</p>';
            echo '</body></html>';
            exit;
        }

        protected function get_request_param($key) {
            $source = array($_POST, $_GET);
            foreach ($source as $bag) {
                if (isset($bag[$key])) {
                    return wc_clean(wp_unslash($bag[$key]));
                }
                foreach ($bag as $bag_key => $value) {
                    if (strcasecmp($bag_key, $key) === 0) {
                        return wc_clean(wp_unslash($value));
                    }
                }
            }
            return '';
        }

        protected function get_callback_url($status) {
            return add_query_arg(
                array(
                    'wc-api' => 'wc_gateway_qnb_3dhost',
                    'status' => $status,
                ),
                home_url('/')
            );
        }

        protected function get_gateway_url() {
            $url = $this->test_mode ? $this->test_url : $this->prod_url;
            return $url ? $url : $this->prod_url;
        }

        protected function generate_rnd() {
            return wp_generate_uuid4();
        }

        protected function log($message) {
            if (!$this->debug) {
                return;
            }
            $logger = wc_get_logger();
            $logger->info($message, array('source' => $this->id));
        }
    }

    function qnb_3dhost_add_gateway($methods) {
        $methods[] = 'WC_Gateway_QNB_3DHost';
        return $methods;
    }

    add_filter('woocommerce_payment_gateways', 'qnb_3dhost_add_gateway');
}
