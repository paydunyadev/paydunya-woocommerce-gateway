<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * PAYDUNYA payment gateway for WooCommerce (checkout invoice API).
 *
 * Payment flow:
 *  1. process_payment() creates a checkout invoice and stores its token on the order.
 *  2. The customer pays on PAYDUNYA and comes back to the "return" endpoint
 *     (?wc-api=wc_paydunya_return&order_id=…&key=…&token=…).
 *  3. PAYDUNYA also sends an IPN to ?wc-api=WC_Paydunya.
 *
 * In both cases the order is only marked as paid after the invoice has been
 * confirmed server-side with the PAYDUNYA API and every check passed: same token
 * as the one created for this order, same order id, same amount, status completed.
 */
class WC_Paydunya extends WC_Payment_Gateway
{
    const API_LIVE = 'https://app.paydunya.com/api/v1/checkout-invoice/';
    const API_SANDBOX = 'https://app.paydunya.com/sandbox-api/v1/checkout-invoice/';
    const META_TOKEN = '_paydunya_invoice_token';
    const RETURN_API = 'wc_paydunya_return';
    const SUPPORTED_CURRENCIES = array('XOF', 'FCFA');

    protected $live_master_key;
    protected $live_private_key;
    protected $live_token;
    protected $test_private_key;
    protected $test_token;
    protected $sandbox;
    protected $sms;
    protected $sms_url;
    protected $sms_message;

    public function __construct()
    {
        $this->id = 'paydunya';
        $this->method_title = 'PAYDUNYA';
        $this->method_description = __('Paiements via Mobile Money et cartes bancaires avec PAYDUNYA.', 'paydunya');
        $this->icon = apply_filters('woocommerce_paydunya_icon', plugins_url('assets/images/logo.png', __FILE__));
        $this->has_fields = false;
        $this->supports = array('products');

        $this->init_form_fields();
        $this->init_settings();

        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->live_master_key = trim((string) $this->get_option('master_key'));
        $this->live_private_key = trim((string) $this->get_option('live_private_key'));
        $this->live_token = trim((string) $this->get_option('live_token'));
        $this->test_private_key = trim((string) $this->get_option('test_private_key'));
        $this->test_token = trim((string) $this->get_option('test_token'));
        $this->sandbox = $this->get_option('sandbox') === 'yes';
        $this->sms = $this->get_option('sms') === 'yes';
        $this->sms_url = trim((string) $this->get_option('sms_url'));
        $this->sms_message = (string) $this->get_option('sms_message');

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('woocommerce_api_' . strtolower(get_class($this)), array($this, 'callback_handler'));
        add_action('woocommerce_api_' . self::RETURN_API, array($this, 'return_handler'));
    }

    public function init_form_fields()
    {
        $this->form_fields = array(
            'enabled' => array(
                'title' => __('Activer/Désactiver', 'paydunya'),
                'type' => 'checkbox',
                'label' => __('Activer le module de paiement PAYDUNYA.', 'paydunya'),
                'default' => 'no',
            ),
            'title' => array(
                'title' => __('Titre:', 'paydunya'),
                'type' => 'text',
                'description' => __('Texte que verra le client lors du paiement de sa commande.', 'paydunya'),
                'default' => __('Paiement via Mobile Money ou Cartes Bancaires.', 'paydunya'),
            ),
            'description' => array(
                'title' => __('Description:', 'paydunya'),
                'type' => 'textarea',
                'description' => __('Description que verra le client lors du paiement de sa commande.', 'paydunya'),
                'default' => __('PAYDUNYA est la plateforme qui facilite le paiement pour l\'achat de biens et services via mobile money et cartes bancaires.', 'paydunya'),
            ),
            'master_key' => array(
                'title' => __('Clé Principale', 'paydunya'),
                'type' => 'password',
                'description' => __('Clé principale fournie par PAYDUNYA lors de la création de votre application.', 'paydunya'),
            ),
            'live_private_key' => array(
                'title' => __('Clé Privée de production', 'paydunya'),
                'type' => 'password',
                'description' => __('Clé Privée de production fournie par PAYDUNYA lors de la création de votre application.', 'paydunya'),
            ),
            'live_token' => array(
                'title' => __('Token de production', 'paydunya'),
                'type' => 'password',
                'description' => __('Token de production fourni par PAYDUNYA lors de la création de votre application.', 'paydunya'),
            ),
            'test_private_key' => array(
                'title' => __('Clé Privée de test', 'paydunya'),
                'type' => 'password',
                'description' => __('Clé Privée de test fournie par PAYDUNYA lors de la création de votre application.', 'paydunya'),
            ),
            'test_token' => array(
                'title' => __('Token de test', 'paydunya'),
                'type' => 'password',
                'description' => __('Token de test fourni par PAYDUNYA lors de la création de votre application.', 'paydunya'),
            ),
            'sandbox' => array(
                'title' => __('Activer le mode test', 'paydunya'),
                'type' => 'checkbox',
                'description' => __("Cocher cette case si vous êtes encore à l'étape des paiements tests.", 'paydunya'),
            ),
            'sms' => array(
                'title' => __('Notification SMS', 'paydunya'),
                'type' => 'checkbox',
                'default' => 'no',
                'description' => __("Activer l'envoi de notification par SMS en cas de succès de paiement sur PAYDUNYA.", 'paydunya'),
            ),
            'sms_url' => array(
                'title' => __("URL de votre API REST d'envoi de SMS", 'paydunya'),
                'type' => 'text',
                'description' => __('URL https. Utilisez {NUMBER} pour indiquer le numéro du client et {MESSAGE} pour le message.', 'paydunya'),
            ),
            'sms_message' => array(
                'title' => __('Contenu du SMS envoyé en cas de succès de paiement', 'paydunya'),
                'type' => 'textarea',
                'description' => __("Utilisez {ORDER-ID} pour indiquer l'identifiant de commande, {AMOUNT} pour le montant et {CUSTOMER} pour le nom du client.", 'paydunya'),
            ),
        );
    }

    public function admin_options()
    {
        echo '<h3>' . esc_html__('Passerelle de paiement PAYDUNYA', 'paydunya') . '</h3>';
        echo '<p>' . esc_html__('PAYDUNYA est la passerelle de paiement la plus populaire pour les achats en ligne au Sénégal.', 'paydunya') . '</p>';
        if ($this->live_master_key === '') {
            echo '<div class="notice notice-warning inline"><p>' . esc_html__('La clé principale est vide : les paiements et les notifications PAYDUNYA sont refusés tant qu\'elle n\'est pas renseignée.', 'paydunya') . '</p></div>';
        }
        echo '<table class="form-table">';
        $this->generate_settings_html();
        echo '</table>';
        wp_enqueue_script('paydunya_admin_option_js', plugin_dir_url(__FILE__) . 'assets/js/settings.js', array('jquery'), PAYDUNYA_WC_VERSION, true);
    }

    public function payment_fields()
    {
        if ($this->get_description()) {
            echo wpautop(wp_kses_post($this->get_description()));
        }
    }

    public function is_available()
    {
        if (!parent::is_available()) {
            return false;
        }

        return $this->has_credentials();
    }

    /* ------------------------------------------------------------------ */
    /* Payment creation                                                    */
    /* ------------------------------------------------------------------ */

    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            wc_add_notice(__('Commande introuvable.', 'paydunya'), 'error');
            return array('result' => 'failure');
        }

        if (!in_array($order->get_currency(), self::SUPPORTED_CURRENCIES, true)) {
            wc_add_notice(__('PAYDUNYA accepte uniquement le franc CFA (XOF).', 'paydunya'), 'error');
            return array('result' => 'failure');
        }

        if (!$this->has_credentials()) {
            wc_add_notice(__('Le paiement PAYDUNYA n\'est pas configuré. Contactez le marchand.', 'paydunya'), 'error');
            return array('result' => 'failure');
        }

        $response = $this->api_request('POST', 'create', $this->get_paydunya_args($order));

        if (!$response || !isset($response->response_code) || (string) $response->response_code !== '00'
            || empty($response->token) || empty($response->response_text)) {
            $text = ($response && isset($response->response_text)) ? (string) $response->response_text : __('Service indisponible', 'paydunya');
            $order->add_order_note(sprintf('PAYDUNYA : création de la facture refusée (%s).', sanitize_text_field($text)));
            wc_add_notice(sprintf(__('Le paiement PAYDUNYA n\'a pas pu être initié : %s', 'paydunya'), esc_html($text)), 'error');
            return array('result' => 'failure');
        }

        $token = (string) $response->token;
        $checkout_url = (string) $response->response_text;

        if (!self::is_valid_token($token) || !self::is_paydunya_url($checkout_url)) {
            $order->add_order_note('PAYDUNYA : réponse de création de facture inattendue.');
            wc_add_notice(__('Le paiement PAYDUNYA n\'a pas pu être initié.', 'paydunya'), 'error');
            return array('result' => 'failure');
        }

        $order->update_meta_data(self::META_TOKEN, $token);
        $order->add_order_note('PAYDUNYA Token: ' . $token);
        $order->save();

        return array(
            'result' => 'success',
            'redirect' => $checkout_url,
        );
    }

    protected function get_paydunya_args($order)
    {
        $items = array();
        foreach ($order->get_items() as $item) {
            $quantity = max(1, (int) $item->get_quantity());
            $items[] = array(
                'name' => wp_strip_all_tags($item->get_name()),
                'quantity' => $quantity,
                'unit_price' => (float) $item->get_total() / $quantity,
                'total_price' => (float) $item->get_total(),
                'description' => '',
            );
        }

        $return_url = add_query_arg(
            array(
                'wc-api' => self::RETURN_API,
                'order_id' => $order->get_id(),
                'key' => $order->get_order_key(),
            ),
            home_url('/')
        );

        $args = array(
            'invoice' => array(
                'items' => $items,
                'customer' => array(
                    'name' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
                    'email' => $order->get_billing_email(),
                    'phone' => $order->get_billing_phone(),
                ),
                'total_amount' => (float) $order->get_total(),
                'description' => sprintf('Paiement de %s FCFA pour article(s) achetés sur %s', $order->get_total(), wp_strip_all_tags(get_bloginfo('name'))),
            ),
            'store' => array(
                'name' => wp_strip_all_tags(get_bloginfo('name')),
                'website_url' => home_url('/'),
            ),
            'actions' => array(
                'cancel_url' => $order->get_cancel_order_url_raw(),
                'callback_url' => add_query_arg('wc-api', 'WC_Paydunya', home_url('/')),
                'return_url' => $return_url,
            ),
            'custom_data' => array(
                'order_id' => $order->get_id(),
            ),
        );

        $filtered = apply_filters('woocommerce_paydunya_args', $args, $order);

        // Filters may add data but never change the amount, the order or the callbacks.
        if (is_array($filtered)) {
            $filtered['invoice']['total_amount'] = $args['invoice']['total_amount'];
            $filtered['actions'] = $args['actions'];
            $filtered['custom_data']['order_id'] = $args['custom_data']['order_id'];
            $args = $filtered;
        }

        return $args;
    }

    /* ------------------------------------------------------------------ */
    /* Customer return + IPN                                               */
    /* ------------------------------------------------------------------ */

    /**
     * Customer comes back from PAYDUNYA: ?wc-api=wc_paydunya_return&order_id=…&key=…&token=…
     */
    public function return_handler()
    {
        $order_id = isset($_GET['order_id']) ? absint(wp_unslash($_GET['order_id'])) : 0;
        $key = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
        $token = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';

        $order = $order_id ? wc_get_order($order_id) : false;

        if (!$order || $key === '' || !hash_equals($order->get_order_key(), $key)) {
            wp_safe_redirect(wc_get_page_permalink('cart'));
            exit;
        }

        if ($token === '') {
            $token = (string) $order->get_meta(self::META_TOKEN);
        }

        $result = $this->confirm_and_update($order, $token, 'return');

        if ($result === 'paid' || !$order->needs_payment()) {
            WC()->cart && WC()->cart->empty_cart();
            wp_safe_redirect($this->get_return_url($order));
            exit;
        }

        if ($result === 'pending') {
            wc_add_notice(__('Votre paiement est en cours de traitement. Votre commande sera mise à jour dès sa confirmation.', 'paydunya'), 'notice');
            wp_safe_redirect($this->get_return_url($order));
            exit;
        }

        wc_add_notice(__('La transaction n\'a pas pu être complétée.', 'paydunya'), 'error');
        wp_safe_redirect($order->get_checkout_payment_url());
        exit;
    }

    /**
     * IPN sent by PAYDUNYA to ?wc-api=WC_Paydunya.
     * The payload is only used to find the order and the token: the payment
     * itself is always re-confirmed with the PAYDUNYA API.
     */
    public function callback_handler()
    {
        $data = isset($_POST['data']) && is_array($_POST['data']) ? wp_unslash($_POST['data']) : array();
        $hash = isset($data['hash']) ? (string) $data['hash'] : '';

        if ($this->live_master_key === '' || $hash === '' || !hash_equals(hash('sha512', $this->live_master_key), $hash)) {
            status_header(403);
            exit('Cette requête n\'a pas été émise par PayDunya');
        }

        $order_id = isset($data['custom_data']['order_id']) ? absint($data['custom_data']['order_id']) : 0;
        $token = isset($data['invoice']['token']) ? sanitize_text_field($data['invoice']['token']) : '';
        $order = $order_id ? wc_get_order($order_id) : false;

        if (!$order) {
            status_header(404);
            exit;
        }

        if ($token === '') {
            $token = (string) $order->get_meta(self::META_TOKEN);
        }

        $this->confirm_and_update($order, $token, 'ipn');

        status_header(200);
        exit;
    }

    /**
     * Confirms the invoice with the PAYDUNYA API and updates the order.
     *
     * @return string paid|pending|failed|invalid
     */
    protected function confirm_and_update($order, $token, $source)
    {
        if ($order->get_payment_method() !== $this->id || !self::is_valid_token($token)) {
            return 'invalid';
        }

        $expected_token = (string) $order->get_meta(self::META_TOKEN);
        if ($expected_token !== '' && !hash_equals($expected_token, $token)) {
            $order->add_order_note(sprintf('PAYDUNYA (%s) : token %s refusé, il ne correspond pas à la facture de cette commande.', $source, $token));
            return 'invalid';
        }

        if (!$order->needs_payment()) {
            return $order->is_paid() ? 'paid' : 'invalid';
        }

        $response = $this->api_request('GET', 'confirm/' . rawurlencode($token));

        if (!$response || !isset($response->response_code) || (string) $response->response_code !== '00') {
            return 'pending';
        }

        $status = isset($response->status) ? (string) $response->status : '';
        $invoice_order_id = isset($response->custom_data->order_id) ? absint($response->custom_data->order_id) : 0;
        $invoice_amount = isset($response->invoice->total_amount) ? (float) $response->invoice->total_amount : -1;

        if ($invoice_order_id !== $order->get_id()) {
            $order->add_order_note(sprintf('PAYDUNYA (%s) : la facture %s appartient à la commande #%d, paiement refusé.', $source, $token, $invoice_order_id));
            return 'invalid';
        }

        if ($status === 'completed') {
            if (abs($invoice_amount - (float) $order->get_total()) >= 1) {
                $order->update_status('on-hold', sprintf('PAYDUNYA (%s) : montant payé %s différent du total de la commande %s, vérification manuelle requise.', $source, $invoice_amount, $order->get_total()));
                return 'invalid';
            }

            if ($expected_token === '') {
                // Order created before 1.2.0: bind the token now so it cannot be reused elsewhere.
                $order->update_meta_data(self::META_TOKEN, $token);
            }

            $order->add_order_note(sprintf('Paiement PAYDUNYA effectué avec succès (%s). Token : %s', $source, $token));
            $order->payment_complete($token);
            $this->maybe_send_sms($order);

            return 'paid';
        }

        if (in_array($status, array('cancelled', 'failed'), true)) {
            $order->update_status('failed', sprintf('PAYDUNYA (%s) : transaction %s.', $source, $status));
            return 'failed';
        }

        return 'pending';
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                             */
    /* ------------------------------------------------------------------ */

    protected function api_request($method, $path, $body = null)
    {
        $base = $this->sandbox ? self::API_SANDBOX : self::API_LIVE;

        $args = array(
            'method' => $method,
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'PAYDUNYA-MASTER-KEY' => $this->live_master_key,
                'PAYDUNYA-PRIVATE-KEY' => $this->sandbox ? $this->test_private_key : $this->live_private_key,
                'PAYDUNYA-TOKEN' => $this->sandbox ? $this->test_token : $this->live_token,
            ),
        );

        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($base . $path, $args);

        if (is_wp_error($response)) {
            wc_get_logger()->error('PAYDUNYA API: ' . $response->get_error_message(), array('source' => 'paydunya'));
            return null;
        }

        $decoded = json_decode(wp_remote_retrieve_body($response));

        return is_object($decoded) ? $decoded : null;
    }

    protected function has_credentials()
    {
        if ($this->live_master_key === '') {
            return false;
        }

        return $this->sandbox
            ? ($this->test_private_key !== '' && $this->test_token !== '')
            : ($this->live_private_key !== '' && $this->live_token !== '');
    }

    protected function maybe_send_sms($order)
    {
        if (!$this->sms || $this->sms_url === '' || $this->sms_message === '') {
            return;
        }

        $phone = $order->get_billing_phone();
        if ($phone === '') {
            return;
        }

        $message = strtr($this->sms_message, array(
            '{ORDER-ID}' => $order->get_order_number(),
            '{AMOUNT}' => wp_strip_all_tags(wc_price($order->get_total(), array('currency' => $order->get_currency()))),
            '{CUSTOMER}' => trim($order->get_billing_last_name() . ' ' . $order->get_billing_first_name()),
        ));

        $url = strtr(html_entity_decode($this->sms_url), array(
            '{NUMBER}' => rawurlencode($phone),
            '{MESSAGE}' => rawurlencode($message),
        ));

        if (strpos($url, 'https://') !== 0) {
            wc_get_logger()->warning('PAYDUNYA SMS: URL must use https.', array('source' => 'paydunya'));
            return;
        }

        // wp_safe_remote_get refuses local / private network destinations.
        $response = wp_safe_remote_get($url, array('timeout' => 15));
        if (is_wp_error($response)) {
            wc_get_logger()->error('PAYDUNYA SMS: ' . $response->get_error_message(), array('source' => 'paydunya'));
        }
    }

    protected static function is_valid_token($token)
    {
        return is_string($token) && (bool) preg_match('/^[A-Za-z0-9_-]{1,100}$/', $token);
    }

    protected static function is_paydunya_url($url)
    {
        $host = wp_parse_url($url, PHP_URL_HOST);
        $scheme = wp_parse_url($url, PHP_URL_SCHEME);

        return $scheme === 'https' && is_string($host)
            && ($host === 'paydunya.com' || substr($host, -strlen('.paydunya.com')) === '.paydunya.com');
    }

    /* ------------------------------------------------------------------ */
    /* Currency                                                            */
    /* ------------------------------------------------------------------ */

    public static function add_paydunya_fcfa_currency($currencies)
    {
        $currencies['FCFA'] = __('BCEAO XOF', 'paydunya');
        return $currencies;
    }

    public static function add_paydunya_fcfa_currency_symbol($currency_symbols)
    {
        $currency_symbols['FCFA'] = 'FCFA';
        return $currency_symbols;
    }
}

add_filter('woocommerce_currencies', array('WC_Paydunya', 'add_paydunya_fcfa_currency'));
add_filter('woocommerce_currency_symbols', array('WC_Paydunya', 'add_paydunya_fcfa_currency_symbol'), 10, 1);
