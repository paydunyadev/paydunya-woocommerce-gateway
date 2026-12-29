<?php
/*
Plugin Name: Passerelle de paiement PAYDUNYA pour WooCommerce
Plugin URI: https://paydunya.com/developers/wordpress
Description: PAYDUNYA est la plateforme qui facilite le paiement pour l'achat de biens et services via mobile money et cartes bancaires.
Version: 1.2.0
Author: PAYDUNYA
Author URI: https://paydunya.com
Requires at least: 5.8
Requires PHP: 7.4
WC requires at least: 5.0
Text Domain: paydunya
License: GPLv2 or later
*/

if (!defined('ABSPATH')) {
    exit;
}

define('PAYDUNYA_WC_VERSION', '1.2.0');
define('PAYDUNYA_WC_FILE', __FILE__);

add_action('plugins_loaded', 'paydunya_wc_init', 0);
function paydunya_wc_init()
{
    if (!class_exists('WC_Payment_Gateway')) {
        add_action('admin_notices', 'paydunya_wc_inactive_notice');
        return;
    }

    require_once plugin_dir_path(__FILE__) . 'WC_Paydunya.php';

    add_filter('woocommerce_payment_gateways', 'paydunya_wc_add_gateway');
}

function paydunya_wc_add_gateway($gateways)
{
    $gateways[] = 'WC_Paydunya';
    return $gateways;
}

function paydunya_wc_inactive_notice()
{
    if (!current_user_can('activate_plugins')) {
        return;
    }
    echo '<div class="notice notice-error"><p><strong>' . esc_html__('Erreur :', 'paydunya') . '</strong> '
        . esc_html__('WooCommerce doit être activé pour que le plugin "Passerelle de paiement PAYDUNYA pour WooCommerce" fonctionne.', 'paydunya')
        . '</p></div>';
}

add_action('admin_notices', 'paydunya_wc_currency_notice');
function paydunya_wc_currency_notice()
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->id !== 'woocommerce_page_wc-settings') {
        return;
    }
    if (!isset($_GET['section']) || sanitize_key(wp_unslash($_GET['section'])) !== 'paydunya') {
        return;
    }
    if (function_exists('get_woocommerce_currency') && in_array(get_woocommerce_currency(), array('XOF', 'FCFA'), true)) {
        return;
    }
    echo '<div class="notice notice-warning is-dismissible"><p>'
        . esc_html__('PAYDUNYA accepte uniquement le franc CFA : choisissez « Franc CFA de l\'Afrique de l\'Ouest (XOF) » comme devise de la boutique.', 'paydunya')
        . '</p></div>';
}

add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'paydunya_wc_action_links');
function paydunya_wc_action_links($links)
{
    $links[] = '<a href="' . esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=paydunya')) . '">' . esc_html__('Paramètres', 'paydunya') . '</a>';
    return $links;
}

add_action('before_woocommerce_init', 'paydunya_wc_declare_compatibility');
function paydunya_wc_declare_compatibility()
{
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
}

add_action('woocommerce_blocks_loaded', 'paydunya_wc_register_blocks');
function paydunya_wc_register_blocks()
{
    if (!class_exists('Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
        return;
    }

    require_once plugin_dir_path(__FILE__) . 'PaydunyaBlocks.php';

    add_action(
        'woocommerce_blocks_payment_method_type_registration',
        function ($payment_method_registry) {
            $payment_method_registry->register(new Paydunya_Blocks());
        }
    );
}
