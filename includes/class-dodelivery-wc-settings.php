<?php
if (! defined('ABSPATH')) {
	exit;
}

if (class_exists('WC_Settings_Page', false)) :

	/**
	 * WC_Settings_DoDelivery.
	 */
	class WC_Settings_DoDelivery extends WC_Settings_Page
	{

		public function __construct()
		{
			$this->id    = 'dodelivery';
			$this->label = __('DoDelivery Settings', 'dodelivery-woocommerce');
			parent::__construct();
			add_action('woocommerce_admin_field_dodelivery_test_connection_btn', array($this, 'output_custom_fields'), 10, 1);
		}

		public function get_sections()
		{
			$sections = array(
				'' => __('API Setup', 'dodelivery-woocommerce'),
			);
			return apply_filters('woocommerce_get_sections_' . $this->id, $sections);
		}

		public function get_settings($current_section = '')
		{
			$settings = array();

			if ('' === $current_section) {
				$settings = apply_filters(
					'dodelivery_settings',
					array(
						array(
							'name' => __('API Configuration', 'dodelivery-woocommerce'),
							'type' => 'title',
							'desc' => __('Configure your DoDelivery API credentials here.', 'dodelivery-woocommerce'),
							'id'   => 'dodelivery_api_options',
						),
						array(
							'name'    => __('Base URL', 'dodelivery-woocommerce'),
							'type'    => 'text',
							'desc'    => __('e.g. https://uat.dodelivery.me/', 'dodelivery-woocommerce'),
							'id'      => 'dodelivery_base_url',
							'default' => 'https://uat.dodelivery.me/',
						),
						array(
							'name' => __('Username', 'dodelivery-woocommerce'),
							'type' => 'text',
							'id'   => 'dodelivery_username',
						),
						array(
							'name' => __('Password', 'dodelivery-woocommerce'),
							'type' => 'password',
							'id'   => 'dodelivery_password',
						),
						array(
							'name'    => __('Header Code', 'dodelivery-woocommerce'),
							'type'    => 'text',
							'desc'    => __('e.g. 01200e', 'dodelivery-woocommerce'),
							'id'      => 'dodelivery_code',
							'default' => '01200e',
						),
						array(
							'name' => __('Test Connection', 'dodelivery-woocommerce'),
							'type' => 'dodelivery_test_connection_btn',
							'id'   => 'dodelivery_test_connection_btn'
						),
						array(
							'type' => 'sectionend',
							'id'   => 'dodelivery_api_options',
						),
						array(
							'name' => __('Pickup Address', 'dodelivery-woocommerce'),
							'type' => 'title',
							'desc' => __('Store pickup address details sent to DoDelivery.', 'dodelivery-woocommerce'),
							'id'   => 'dodelivery_pickup_options',
						),
						array(
							'name' => __('Pickup Name', 'dodelivery-woocommerce'),
							'type' => 'text',
							'id'   => 'dodelivery_pickup_name',
						),
						array(
							'name' => __('Pickup Phone', 'dodelivery-woocommerce'),
							'type' => 'text',
							'id'   => 'dodelivery_pickup_phone',
						),
						array(
							'name' => __('Pickup Address', 'dodelivery-woocommerce'),
							'type' => 'textarea',
							'id'   => 'dodelivery_pickup_address',
						),
						array(
							'name' => __('Pickup Latitude', 'dodelivery-woocommerce'),
							'type' => 'text',
							'id'   => 'dodelivery_pickup_lat',
						),
						array(
							'name' => __('Pickup Longitude', 'dodelivery-woocommerce'),
							'type' => 'text',
							'id'   => 'dodelivery_pickup_lng',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'dodelivery_pickup_options',
						),
						array(
							'name' => __('Default Order Settings', 'dodelivery-woocommerce'),
							'type' => 'title',
							'id'   => 'dodelivery_order_options',
						),
						array(
							'name' => __('Default Vehicle Type', 'dodelivery-woocommerce'),
							'type' => 'select',
							'id'   => 'dodelivery_vehicle_type',
							'options' => array(
								'car'  => __('Car', 'dodelivery-woocommerce'),
								'bike' => __('Bike', 'dodelivery-woocommerce')
							),
							'default' => 'car',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'dodelivery_order_options',
						),
					)
				);
			}

			return apply_filters('woocommerce_get_settings_' . $this->id, $settings, $current_section);
		}

		/**
		 * Settings output
		 */
		public function output()
		{
			global $current_section;
			$settings = $this->get_settings($current_section);
			WC_Admin_Settings::output_fields($settings);
		}

		/**
		 * Output custom field type
		 */
		public function output_custom_fields($value)
		{
			if ('dodelivery_test_connection_btn' === $value['type']) {
?>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label><?php echo esc_html($value['name']); ?></label>
					</th>
					<td class="forminp">
						<input type="button" class="button button-secondary" id="dodelivery-test-btn"
							value="<?php esc_attr_e('Test Connection', 'dodelivery-woocommerce'); ?>" />
						<span id="dodelivery-test-result" style="margin-left: 10px; font-weight: bold;"></span>
						<script type="text/javascript">
							jQuery(document).ready(function($) {
								$('#dodelivery-test-btn').on('click', function(e) {
									e.preventDefault();
									var btn = $(this);
									var resultSpan = $('#dodelivery-test-result');

									var base_url = $('#dodelivery_base_url').val();
									var username = $('#dodelivery_username').val();
									var password = $('#dodelivery_password').val();
									var code = $('#dodelivery_code').val();

									btn.prop('disabled', true);
									resultSpan.text('Testing...').css('color', '#333');

									$.ajax({
										url: ajaxurl,
										type: 'POST',
										data: {
											action: 'dodelivery_test_connection',
											security: '<?php echo wp_create_nonce("dodelivery_test_connection"); ?>',
											base_url: base_url,
											username: username,
											password: password,
											code: code
										},
										success: function(response) {
											btn.prop('disabled', false);
											if (response.success) {
												resultSpan.text(response.data.message).css('color', 'green');
											} else {
												resultSpan.text('Error: ' + response.data.message).css('color',
													'red');
											}
										},
										error: function() {
											btn.prop('disabled', false);
											resultSpan.text('AJAX error occurred.').css('color', 'red');
										}
									});
								});
							});
						</script>
					</td>
				</tr>
<?php
			}
		}

		public function save()
		{
			global $current_section;
			$settings = $this->get_settings($current_section);
			WC_Admin_Settings::save_fields($settings);
		}
	}

endif;

return new WC_Settings_DoDelivery();
