<?php

if (!defined('ABSPATH')) {
    exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Paydunya_Blocks extends AbstractPaymentMethodType
{
    /** Must match the gateway id: WooCommerce exposes the data as "paydunya_data". */
    protected $name = 'paydunya';

    /** @var WC_Paydunya|null */
    private $gateway;

    public function initialize()
    {
        $this->settings = get_option('woocommerce_paydunya_settings', array());
    }

    private function gateway()
    {
        if ($this->gateway === null) {
            $gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
            $this->gateway = isset($gateways['paydunya']) ? $gateways['paydunya'] : new WC_Paydunya();
        }

        return $this->gateway;
    }

    public function is_active()
    {
        return $this->gateway()->is_available();
    }

    public function get_payment_method_script_handles()
    {
        wp_register_script(
            'paydunya-blocks-integration',
            plugins_url('js/checkout.js', PAYDUNYA_WC_FILE),
            array('wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n'),
            PAYDUNYA_WC_VERSION,
            true
        );
        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('paydunya-blocks-integration', 'paydunya');
        }

        return array('paydunya-blocks-integration');
    }

    public function get_payment_method_data()
    {
        return array(
            'title' => $this->gateway()->get_title(),
            'description' => wp_strip_all_tags($this->gateway()->get_description()),
            'icon' => plugins_url('assets/images/Icone.svg', PAYDUNYA_WC_FILE),
            'supports' => array_values(array_filter($this->gateway()->supports, array($this->gateway(), 'supports'))),
        );
    }
}
