<?php
if (! defined('ABSPATH')) {
    exit;
}

class DoDelivery_Order_Integration
{

    protected static $instance = null;

    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_action('add_meta_boxes', array($this, 'add_order_meta_box'));
        // Support for HPOS
        add_action('add_meta_boxes_woocommerce_page_wc-orders', array($this, 'add_order_meta_box'));

        add_action('wp_ajax_dodelivery_send_order', array($this, 'ajax_send_order'));

        add_action('woocommerce_admin_order_actions_end', array($this, 'add_order_list_action_button'));
        add_action('admin_footer', array($this, 'order_list_action_scripts'));
    }

    public function add_order_meta_box()
    {
        add_meta_box(
            'dodelivery-order-action',
            __('DoDelivery Action', 'dodelivery-woocommerce'),
            array($this, 'render_order_meta_box'),
            class_exists('\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController') && wc_get_container()->get(\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class)->custom_orders_table_usage_is_enabled() ? 'woocommerce_page_wc-orders' : 'shop_order',
            'side',
            'high'
        );
    }

    public function render_order_meta_box($post_or_order_object)
    {
        // HPOS passes WC_Order, traditional passes WP_Post
        $order = ($post_or_order_object instanceof WC_Order) ? $post_or_order_object : wc_get_order($post_or_order_object->ID);

        if (! $order) {
            return;
        }

        $order_id = $order->get_id();
        $status = $order->get_status();

        $dodelivery_order_id = $order->get_meta('_dodelivery_order_id');

        if ($dodelivery_order_id) {
            echo '<p><strong>' . esc_html__('DoDelivery Order ID:', 'dodelivery-woocommerce') . '</strong> ' . esc_html($dodelivery_order_id) . '</p>';
            echo '<p>' . esc_html__('Order already sent to DoDelivery.', 'dodelivery-woocommerce') . '</p>';
            return;
        }

        if (in_array($status, array('processing', 'completed'), true)) {
            $nonce = wp_create_nonce('dodelivery_send_order_' . $order_id);
?>
            <button type="button" class="button button-primary" id="dodelivery_send_btn"
                data-order-id="<?php echo esc_attr($order_id); ?>" data-nonce="<?php echo esc_attr($nonce); ?>">
                <?php esc_html_e('Send to DoDelivery', 'dodelivery-woocommerce'); ?>
            </button>
            <div id="dodelivery-send-response" style="margin-top: 10px;"></div>

            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    $('#dodelivery_send_btn').on('click', function(e) {
                        e.preventDefault();
                        var btn = $(this);
                        var responseDiv = $('#dodelivery-send-response');
                        var order_id = btn.data('order-id');
                        var nonce = btn.data('nonce');

                        btn.prop('disabled', true).text(
                            '<?php esc_js(esc_html__('Sending...', 'dodelivery-woocommerce')); ?>');
                        responseDiv.html('');

                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'dodelivery_send_order',
                                order_id: order_id,
                                security: nonce
                            },
                            success: function(response) {
                                if (response.success) {
                                    responseDiv.html('<span style="color: green;">' + response.data
                                        .message + '</span>');
                                    setTimeout(function() {
                                        location.reload();
                                    }, 1500);
                                } else {
                                    btn.prop('disabled', false).text(
                                        '<?php esc_js(esc_html__('Send to DoDelivery', 'dodelivery-woocommerce')); ?>'
                                    );
                                    responseDiv.html('<span style="color: red;">' + response.data.message +
                                        '</span>');
                                }
                            },
                            error: function() {
                                btn.prop('disabled', false).text(
                                    '<?php esc_js(esc_html__('Send to DoDelivery', 'dodelivery-woocommerce')); ?>'
                                );
                                responseDiv.html('<span style="color: red;">AJAX Error</span>');
                            }
                        });
                    });
                });
            </script>
<?php
        } else {
            echo '<p>' . esc_html__('Order must be Processing or Completed to send to DoDelivery.', 'dodelivery-woocommerce') . '</p>';
        }
    }

    public function ajax_send_order()
    {
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

        if (! $order_id) {
            wp_send_json_error(array('message' => 'Invalid Order ID'));
        }

        check_ajax_referer('dodelivery_send_order_' . $order_id, 'security');

        if (! current_user_can('edit_shop_orders')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }

        $order = wc_get_order($order_id);
        if (! $order) {
            wp_send_json_error(array('message' => 'Order not found'));
        }

        // Prepare data
        $payment_method = $order->get_payment_method();

        $customer_collection_type = 'cod';
        $customer_collection_amount = $is_cod ? $order->get_total() : 0;

        $drop_name = $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name();
        if (empty(trim($drop_name))) {
            $drop_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
        }

        $drop_address = array();
        if ($order->get_shipping_address_1()) $drop_address[] = $order->get_shipping_address_1();
        if ($order->get_shipping_address_2()) $drop_address[] = $order->get_shipping_address_2();
        if ($order->get_shipping_city()) $drop_address[] = $order->get_shipping_city();
        if ($order->get_shipping_state()) $drop_address[] = $order->get_shipping_state();
        if ($order->get_shipping_postcode()) $drop_address[] = $order->get_shipping_postcode();

        $drop_address_str = !empty($drop_address) ? implode(', ', $drop_address) : 'Address not provided';

        $order_data = array(
            'order_number'               => $order->get_order_number(),
            'customer_collection_amount' => $customer_collection_amount,
            'customer_collection_type'   => $customer_collection_type,
            'vehicle_type'               => get_option('dodelivery_vehicle_type', 'car'),
            'is_scheduled'               => 0,
            'avoid_highways'             => 0,
            'payment_option_id'          => 1,
            'transaction_id'             => '',
            'use_wallet'                 => 1,
            'location'                   => array(
                array(
                    'name'         => get_option('dodelivery_pickup_name', ''),
                    'phone_number' => get_option('dodelivery_pickup_phone', ''),
                    'task_type'    => 'pickup',
                    'latitude'     => get_option('dodelivery_pickup_lat', ''),
                    'longitude'    => get_option('dodelivery_pickup_lng', ''),
                    'address'      => get_option('dodelivery_pickup_address', '')
                ),
                array(
                    'name'         => trim($drop_name),
                    'phone_number' => $order->get_billing_phone(),
                    'task_type'    => 'drop',
                    'latitude'     => '',
                    'longitude'    => '',
                    'address'      => $drop_address_str
                )
            )
        );

        $response = DoDelivery_API::place_order($order_data);

        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            $order->add_order_note(sprintf(__('Failed to send to DoDelivery. Error: %s', 'dodelivery-woocommerce'), $error_message));
            wp_send_json_error(array('message' => $error_message));
        }

        // Response structure validation
        if (isset($response['data']['id']) || isset($response['data']['order_number'])) {
            $dodelivery_order_id = isset($response['data']['order_number']) ? $response['data']['order_number'] : $response['data']['id'];
            $order->update_meta_data('_dodelivery_order_id', $dodelivery_order_id);
            $order->add_order_note(sprintf(__('Order successfully sent to DoDelivery. DoDelivery Order ID: %s', 'dodelivery-woocommerce'), $dodelivery_order_id));
            $order->save();

            wp_send_json_success(array('message' => __('Order successfully sent to DoDelivery!', 'dodelivery-woocommerce')));
        }

        // Fallback for success without expected order id field
        $order->add_order_note(__('Order sent to DoDelivery, but response did not contain order_id.', 'dodelivery-woocommerce'));
        wp_send_json_success(array('message' => __('Order sent, but no order_id returned from API.', 'dodelivery-woocommerce')));
    }

    public function add_order_list_action_button($order)
    {
        if (!in_array($order->get_status(), ['processing', 'completed'], true)) {
            return;
        }

        if ($order->get_meta('_dodelivery_order_id')) {
            return;
        }

        $nonce = wp_create_nonce('dodelivery_send_order_' . $order->get_id());
        printf(
            '<a class="button wc-action-button dodelivery-send-btn tips" href="#" data-order-id="%d" data-nonce="%s" data-tip="%s" title="%s">%s</a>',
            esc_attr($order->get_id()),
            esc_attr($nonce),
            esc_attr__('Send to DoDelivery', 'dodelivery-woocommerce'),
            esc_attr__('Send to DoDelivery', 'dodelivery-woocommerce'),
            esc_html__('Send to DoDelivery', 'dodelivery-woocommerce')
        );
    }

    public function order_list_action_scripts()
    {
        $screen = get_current_screen();
        if (!$screen || !in_array($screen->id, ['edit-shop_order', 'woocommerce_page_wc-orders'], true)) {
            return;
        }
        ?>
        <style>
            .dodelivery-send-btn { background: #0073aa; color: #fff; }
            .dodelivery-send-btn:hover { background: #005177; color: #fff; }
            .dodelivery-send-btn.sending { opacity: .7; pointer-events: none; }
            .widefat .column-wc_actions a.dodelivery-send-btn.button::after{
                font-family: arial;
                font-weight: bold;
                content: "DO";
            }
        </style>
        <script type="text/javascript">
            jQuery(document).ready(function ($) {
                $(document).on('click', '.dodelivery-send-btn', function (e) {
                    e.preventDefault();
                    var btn = $(this);
                    if (btn.hasClass('sending')) return;

                    btn.addClass('sending').text('<?php echo esc_js(__('Sending...', 'dodelivery-woocommerce')); ?>');

                    $.post(ajaxurl, {
                        action: 'dodelivery_send_order',
                        order_id: btn.data('order-id'),
                        security: btn.data('nonce')
                    }, function (response) {
                        if (response.success) {
                            btn.css('background', '#46b450').text('<?php echo esc_js(__('Sent!', 'dodelivery-woocommerce')); ?>');
                            setTimeout(function () { location.reload(); }, 1500);
                        } else {
                            btn.removeClass('sending').text('<?php echo esc_js(__('Send to DoDelivery', 'dodelivery-woocommerce')); ?>');
                            alert(response.data.message || '<?php echo esc_js(__('An error occurred.', 'dodelivery-woocommerce')); ?>');
                        }
                    }).fail(function () {
                        btn.removeClass('sending').text('<?php echo esc_js(__('Send to DoDelivery', 'dodelivery-woocommerce')); ?>');
                        alert('<?php echo esc_js(__('AJAX error. Please try again.', 'dodelivery-woocommerce')); ?>');
                    });
                });
            });
        </script>
        <?php
    }
}
