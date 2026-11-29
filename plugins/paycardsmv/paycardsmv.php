<?php
/*
  Plugin Name: visa/mc/ips payment woocommerce multicurrency GBP/EUR/USD/RUB
  Plugin URI:
  Description: APPEX / Universal API (payment/init, HMAC-SHA256).
  Version: 1.2.10
  Author: StB
  Author URI:
 */
if ( ! class_exists( 'WC_MYGATEWAY' ) ) {
	add_action( 'plugins_loaded', 'init_mygate' );

	/**
	 * Подключение класса с платёжной системой.
	 */
	function init_mygate() {
		class WC_MYGATEWAY extends WC_Payment_Gateway {
			public function __construct() {
				$this->id                 = 'mygate';
				$this->has_fields         = false;
				$this->method_title       = 'mygate';
				$this->method_description = 'APPEX Universal API';

				$this->init_form_fields();
				$this->init_settings();

				$this->title       = $this->get_option( 'title' );
				$this->description = $this->get_option( 'description' );

				add_action( 'woocommerce_api_' . $this->id . '_check', array( $this, 'check_order' ) );
				add_action( 'woocommerce_api_' . $this->id . '_pay', array( $this, 'paid_order' ) );
				add_action( 'woocommerce_api_' . $this->id . '_start', array( $this, 'start_payment' ) );
				add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
				add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			}

			public function admin_options() {
				?>
				<h3>mygate</h3>
				<p><?php echo esc_html__( 'Setting up payments', 'paycardsmv' ); ?></p>
				<p><?php echo esc_html__( 'Universal API: set payment URL to …/api/payment/init. Signatures use HMAC-SHA256. email and phone are taken from the WooCommerce order (required by the gateway).', 'paycardsmv' ); ?></p>
				<table class="form-table">
					<?php $this->generate_settings_html(); ?>
				</table>
				<p><?php echo esc_html__( 'URL of check payment page', 'paycardsmv' ); ?> (checkURL): <?php echo esc_html( home_url( '/wc-api/' . $this->id . '_check' ) ); ?></p>
				<p><?php echo esc_html__( 'URL of payment confirmation page', 'paycardsmv' ); ?> (payURL): <?php echo esc_html( home_url( '/wc-api/' . $this->id . '_pay' ) ); ?></p>
				<p><?php echo esc_html__( 'Please place 2 shortcodes on returning back page (backURL)', 'paycardsmv' ); ?><br/><b>mygate_return_success</b><br/><b>mygate_return_error</b></p>
				<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mygate-selftest' ) ); ?>">Тест checkURL / payURL и лог</a></p>
				<?php
			}

			public function init_form_fields() {
				$this->form_fields = array(
					'enabled'               => array(
						'title'   => __( 'On/Off', 'woocommerce' ),
						'type'    => 'checkbox',
						'label'   => __( 'On', 'woocommerce' ),
						'default' => 'yes',
					),
					'title'                 => array(
						'title'       => __( 'Name', 'woocommerce' ),
						'type'        => 'text',
						'description' => __( 'Payment method\'s name displayed on checkout pages', 'paycardsmv' ),
						'default'     => 'VISA/MC/IPS payment',
					),
					'mygate_paymenturl'     => array(
						'title'       => __( 'URL of card payment gateway', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'URL of (gateway)/api/payment/init for payment by card', 'paycardsmv' ),
					),
					'mygate_paymenturl_SBP' => array(
						'title'       => __( 'URL of SBP payment gateway', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'URL of (gateway)/api/payment/init for payment by SBP (optional; falls back to card URL)', 'paycardsmv' ),
					),
					'mygate_paycurrency'    => array(
						'title'       => __( 'Payment method by card', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => 'MBC',
					),
					'mygate_paycurrency_SBP' => array(
						'title'       => __( 'Payment method by SBP', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => 'EXT',
					),
					'mygate_account_KZT'    => array(
						'title'       => __( 'Account of store KZT', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => 'ACCKZT',
					),
					'mygate_account_EUR'    => array(
						'title'       => __( 'Account of store EUR', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => 'ACCEUR',
					),
					'mygate_account_USD'    => array(
						'title'       => __( 'Account of store USD', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => 'ACCUSD',
					),
					'mygate_account_RUB'    => array(
						'title'       => __( 'Account of store RUB', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => 'ACCRUB',
					),
					'mygate_account_SBP'    => array(
						'title'       => __( 'Account of store SBP', 'paycardsmv' ),
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => 'ACCSBP',
					),
					'mygate_secret_1_KZT'   => array(
						'title'       => 'secret_1_KZT',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_2_KZT'   => array(
						'title'       => 'secret_2_KZT',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_1_EUR'   => array(
						'title'       => 'secret_1_EUR',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_2_EUR'   => array(
						'title'       => 'secret_2_EUR',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_1_USD'   => array(
						'title'       => 'secret_1_USD',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_2_USD'   => array(
						'title'       => 'secret_2_USD',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_1_RUB'   => array(
						'title'       => 'secret_1_RUB',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_2_RUB'   => array(
						'title'       => 'secret_2_RUB',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_1_SBP'   => array(
						'title'       => 'secret_1_SBP',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_secret_2_SBP'   => array(
						'title'       => 'secret_2_SBP',
						'type'        => 'text',
						'description' => __( 'Is set by payment gateway', 'paycardsmv' ),
						'default'     => '',
					),
					'mygate_stock'          => array(
						'title'   => __( 'Update order state after payment', 'paycardsmv' ),
						'type'    => 'checkbox',
						'label'   => __( 'Items count in store and order state will be updated automatically', 'paycardsmv' ),
						'default' => 'yes',
					),
					'mygate_soft_check_confirm' => array(
						'title'       => __( 'Soft confirm for checkURL (temporary)', 'paycardsmv' ),
						'type'        => 'checkbox',
						'label'       => __( 'Return transID on checkURL even if signature validation fails (diagnostic mode)', 'paycardsmv' ),
						'default'     => 'yes',
						'description' => __( 'Use temporarily for error 130 troubleshooting, then disable.', 'paycardsmv' ),
					),
					'mygate_debug_screen'   => array(
						'title'   => __( 'Show diagnostics on screen', 'paycardsmv' ),
						'type'    => 'checkbox',
						'label'   => __( 'Show request details on the error page when payment/init fails', 'paycardsmv' ),
						'default' => 'yes',
					),
					'description'           => array(
						'title'       => __( 'Description', 'woocommerce' ),
						'type'        => 'textarea',
						'description' => __( 'Description of payment method displayed to customer', 'paycardsmv' ),
						'default'     => __( 'Payment by card or IPS', 'paycardsmv' ),
					),
				);
			}

			/**
			 * HMAC-SHA256 as in payment-form steamka.net:
			 * sign_str = params...:key1:key2
			 * signature = HMAC-SHA256(sign_str, key1.key2)
			 *
			 * @param string $base Payload ending with a trailing colon after the last business param.
			 */
			protected function make_signature( $base, $key1, $key2 ) {
				$key2  = htmlspecialchars_decode( (string) $key2 );
				$key1  = (string) $key1;
				$data  = $base . $key1 . ':' . $key2;
				return strtoupper( hash_hmac( 'sha256', $data, $key1 . $key2 ) );
			}

			/**
			 * Parse HTML error page from gateway (when JSON is not returned).
			 */
			protected function parse_gateway_html_error( $raw ) {
				$err_text = '';
				$error_code = '';
				if ( preg_match( '/id="errortext">([^<]*)</', $raw, $m ) ) {
					$err_text = trim( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) );
				}
				if ( preg_match( '/id="errorcode">([^<]*)</', $raw, $m ) ) {
					$error_code = trim( $m[1] );
				}
				if ( '' === $err_text && '' === $error_code ) {
					return '';
				}
				if ( $error_code !== '' ) {
					return trim( $error_code . ' ' . $err_text );
				}
				return $err_text;
			}

			/**
			 * Short fingerprint to correlate keys without logging secrets.
			 */
			protected function key_fingerprint( $key1, $key2 ) {
				return substr( hash( 'sha256', (string) $key1 . '|' . (string) $key2 ), 0, 12 );
			}

			protected function is_screen_debug_enabled() {
				return 'yes' === $this->get_option( 'mygate_debug_screen' );
			}

			protected function respond_plain( $text ) {
				@ini_set( 'display_errors', '0' );
				while ( ob_get_level() > 0 ) {
					ob_end_clean();
				}
				header( 'Content-Type: text/plain; charset=UTF-8' );
				echo (string) $text;
				exit;
			}

			protected function get_debug_log_path() {
				if ( function_exists( 'wp_upload_dir' ) ) {
					$upload_dir = wp_upload_dir();
					if ( ! empty( $upload_dir['basedir'] ) ) {
						return trailingslashit( $upload_dir['basedir'] ) . 'paycardsmv-debug.log';
					}
				}
				return trailingslashit( WP_CONTENT_DIR ) . 'paycardsmv-debug.log';
			}

			protected function write_debug_log( $tag, array $data ) {
				$path = $this->get_debug_log_path();
				$line = array(
					'time' => gmdate( 'c' ),
					'tag'  => $tag,
					'data' => $data,
				);
				@file_put_contents( $path, wp_json_encode( $line, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . PHP_EOL, FILE_APPEND );
			}

			/**
			 * Encode nested fields like steamka wa_reg_form_body (devicedata[…]).
			 */
			protected function build_form_body( array $fields ) {
				$flat = array();
				foreach ( $fields as $key => $value ) {
					if ( 'devicedata' === $key && is_array( $value ) ) {
						foreach ( $value as $sub_key => $sub_value ) {
							$sub_key = preg_replace( '/[^A-Za-z0-9]/', '', (string) $sub_key );
							if ( '' === $sub_key ) {
								continue;
							}
							$flat[ 'devicedata[' . $sub_key . ']' ] = (string) $sub_value;
						}
						continue;
					}
					$flat[ (string) $key ] = $value;
				}
				$pairs = array();
				foreach ( $flat as $key => $value ) {
					$encoded_key = str_replace( array( '%5B', '%5D' ), array( '[', ']' ), urlencode( $key ) );
					$pairs[]     = $encoded_key . '=' . urlencode( (string) $value );
				}
				return implode( '&', $pairs );
			}

			protected function get_secret_pair( $amountcurr, $currency = '' ) {
				$sbp_currency = $this->get_option( 'mygate_paycurrency_SBP' );
				if ( 'RUB' === $amountcurr && $currency && $currency === $sbp_currency ) {
					return array(
						$this->get_option( 'mygate_secret_1_SBP' ),
						$this->get_option( 'mygate_secret_2_SBP' ),
					);
				}
				return array(
					$this->get_option( 'mygate_secret_1_' . $amountcurr ),
					$this->get_option( 'mygate_secret_2_' . $amountcurr ),
				);
			}

			/**
			 * Gateway requires a real payer id: digits/letters only, max 255.
			 */
			protected function get_payer_user_id( $order ) {
				$customer_id = (int) $order->get_customer_id();
				if ( $customer_id > 0 ) {
					return (string) $customer_id;
				}
				return 'g' . $order->get_id();
			}

			/**
			 * Phone digits only (ECOM / SBP QR requirement).
			 */
			protected function get_order_phone( $order ) {
				$phone = $order->get_billing_phone();
				$phone = preg_replace( '/\D+/', '', (string) $phone );
				return $phone ? $phone : '';
			}

			protected function get_order_email( $order ) {
				$email = trim( (string) $order->get_billing_email() );
				return is_email( $email ) ? $email : '';
			}

			/**
			 * Build init signature base: amount:amountcurr:currency:number:description:trtype:account:[backURL:][cf1:cf2:cf3:]
			 */
			protected function build_init_signature_base( $amount, $amountcurr, $currency, $number, $description, $trtype, $account, $back_url = '', $cf1 = '', $cf2 = '', $cf3 = '' ) {
				$base = $amount . ':' . $amountcurr . ':' . $currency . ':' . $number . ':' . $description . ':' . $trtype . ':' . $account . ':';
				if ( '' !== (string) $back_url ) {
					$base .= $back_url . ':';
				}
				if ( '' !== (string) $cf1 || '' !== (string) $cf2 || '' !== (string) $cf3 ) {
					$base .= $cf1 . ':' . $cf2 . ':' . $cf3 . ':';
				}
				return $base;
			}

			/**
			 * Pay buttons → POST to our wc-api start (server-side payment/init).
			 */
			public function generate_form( $order_id ) {
				$order = wc_get_order( $order_id );
				if ( ! $order ) {
					return '<p class="error">' . esc_html__( 'Order not found', 'paycardsmv' ) . '</p>';
				}

				$trans_id = $order->get_meta( '_transID' );
				if ( $trans_id ) {
					return esc_html__( 'This order already registered for payment TRANSID=', 'paycardsmv' ) . esc_html( $trans_id );
				}

				$email = $this->get_order_email( $order );
				$phone = $this->get_order_phone( $order );
				if ( ! $email || ! $phone ) {
					return '<p class="woocommerce-error">' . esc_html__( 'Payment requires billing email and phone (gateway error 311). Please update your billing details and try again.', 'paycardsmv' ) . '</p>';
				}

				$start_url = home_url( '/wc-api/' . $this->id . '_start' );
				$order_key = $order->get_order_key();
				$amountcurr = $order->get_currency();

				$card_form = '<form name="payment_card" method="POST" action="' . esc_url( $start_url ) . '">' . "\n"
					. '<input type="hidden" name="order_id" value="' . esc_attr( $order_id ) . '" />' . "\n"
					. '<input type="hidden" name="key" value="' . esc_attr( $order_key ) . '" />' . "\n"
					. '<input type="hidden" name="pay_method" value="card" />' . "\n"
					. '<input type="submit" class="button alt pay-card" name="to_pay" value="' . esc_attr__( 'Pay by CARD', 'paycardsmv' ) . '" />' . "\n"
					. '</form>';

				$secondary = '';
				if ( 'RUB' === $amountcurr ) {
					$secondary = '<form name="payment_sbp" method="POST" action="' . esc_url( $start_url ) . '">' . "\n"
						. '<input type="hidden" name="order_id" value="' . esc_attr( $order_id ) . '" />' . "\n"
						. '<input type="hidden" name="key" value="' . esc_attr( $order_key ) . '" />' . "\n"
						. '<input type="hidden" name="pay_method" value="sbp" />' . "\n"
						. '<input type="submit" class="button alt pay-sbp" name="to_pay" value="' . esc_attr__( 'Pay by IPS', 'paycardsmv' ) . '" />' . "\n"
						. '</form>';
				}

				$cancel = '<a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . esc_html__( 'Don\'t pay & return to cart', 'paycardsmv' ) . '</a>' . "\n";
				$intro  = '<p>' . esc_html__( 'You placed an order. To make a payment, please press a button below', 'paycardsmv' ) . '</p>' . "\n";

				if ( $secondary ) {
					return $intro . '<div class="pay-row">' . $card_form . $secondary . $cancel . '</div>' . "\n";
				}
				return $intro . $card_form . $cancel;
			}

			/**
			 * Server-side payment/init → redirect to gateway redirect_url.
			 * Aligned with payment-form-all/steamka.net/regpayment.php
			 */
			public function start_payment() {
				$order_id   = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
				$order_key  = isset( $_POST['key'] ) ? wc_clean( wp_unslash( $_POST['key'] ) ) : '';
				$pay_method = isset( $_POST['pay_method'] ) ? sanitize_key( wp_unslash( $_POST['pay_method'] ) ) : 'card';

				$order = wc_get_order( $order_id );
				if ( ! $order || ! hash_equals( $order->get_order_key(), $order_key ) ) {
					wp_die( esc_html__( 'Invalid order', 'paycardsmv' ), 400 );
				}

				if ( $order->get_meta( '_transID' ) ) {
					wp_die( esc_html__( 'This order already registered for payment', 'paycardsmv' ), 400 );
				}

				$email = $this->get_order_email( $order );
				$phone = $this->get_order_phone( $order );
				if ( ! $email || ! $phone ) {
					wp_die( esc_html__( 'Billing email and phone are required for payment (error 311).', 'paycardsmv' ), 400 );
				}

				$amountcurr = $order->get_currency();
				$amount_fmt = number_format( (float) $order->get_total(), 2, '.', '' );
				$number     = (string) $order_id;
				$descr      = __( 'Payment for order # ', 'paycardsmv' ) . $order_id;
				$trtype     = '1';
				$user_id    = $this->get_payer_user_id( $order );

				if ( 'sbp' === $pay_method ) {
					$currency = $this->get_option( 'mygate_paycurrency_SBP' );
					$account  = $this->get_option( 'mygate_account_SBP' );
					$key1     = $this->get_option( 'mygate_secret_1_SBP' );
					$key2     = htmlspecialchars_decode( (string) $this->get_option( 'mygate_secret_2_SBP' ) );
					$init_url = $this->get_option( 'mygate_paymenturl_SBP' );
					if ( ! $init_url ) {
						$init_url = $this->get_option( 'mygate_paymenturl' );
					}
				} else {
					$currency = $this->get_option( 'mygate_paycurrency' );
					$account  = $this->get_option( 'mygate_account_' . $amountcurr );
					$key1     = $this->get_option( 'mygate_secret_1_' . $amountcurr );
					$key2     = htmlspecialchars_decode( (string) $this->get_option( 'mygate_secret_2_' . $amountcurr ) );
					$init_url = $this->get_option( 'mygate_paymenturl' );
				}

				$init_url = trim( (string) $init_url );

				if ( ! $init_url || ! $account || ! $key1 || ! $key2 ) {
					wp_die( esc_html__( 'Payment gateway is not configured', 'paycardsmv' ), 500 );
				}

				$ip_address       = $this->get_client_ip();
				$user_agent       = isset( $_SERVER['HTTP_USER_AGENT'] ) ? str_replace( array( "\r", "\n" ), '', substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 512 ) ) : '';
				$accept_language  = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? str_replace( array( "\r", "\n" ), '', substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ), 0, 255 ) ) : '';
				$browser_accept   = isset( $_SERVER['HTTP_ACCEPT'] ) ? str_replace( array( "\r", "\n" ), '', substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ), 0, 255 ) ) : 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
				if ( '' === $user_agent ) {
					$user_agent = 'Mozilla/5.0';
				}
				if ( '' === $accept_language ) {
					$accept_language = 'ru-RU,ru;q=0.9';
				}
				$browser_language = trim( strtok( $accept_language, ',;' ) );

				$devicedata = array(
					'browserAcceptHeader'      => $browser_accept,
					'browserIP'                => $ip_address,
					'browserJavaEnabled'       => 'false',
					'browserJavascriptEnabled' => 'true',
					'browserLanguage'          => $browser_language ? $browser_language : 'ru',
					'browserColorDepth'        => '24',
					'browserScreenHeight'      => '1080',
					'browserScreenWidth'       => '1920',
					'browserTZ'                => '-300',
					'browserTZName'            => 'Asia/Almaty',
					'browserUserAgent'         => $user_agent,
					'challengeWindowSize'      => '05',
					'challengeWindowWidth'     => '1920',
					'challengeWindowHeight'    => '1080',
				);

				// Some gateways validate description differently; try safe variants for code 112.
				$variants = array(
					array( 'signed' => urlencode( $descr ), 'body' => $descr, 'label' => 'signed=urlencode, body=plain' ),
					array( 'signed' => $descr, 'body' => $descr, 'label' => 'signed=plain, body=plain' ),
					array( 'signed' => urlencode( $descr ), 'body' => urlencode( $descr ), 'label' => 'signed=urlencode, body=urlencode' ),
				);

				$last_error_text = '';
				$last_error_code = '';
				$last_raw        = '';
				$last_http_code  = 0;

				$key_fp = $this->key_fingerprint( $key1, $key2 );
				error_log(
					'mygate init begin order=' . $number .
					' method=' . $pay_method .
					' init_url=' . $init_url .
					' amount=' . $amount_fmt .
					' amountcurr=' . $amountcurr .
					' currency=' . $currency .
					' account=' . $account .
					' key_fp=' . $key_fp
				);

				foreach ( $variants as $variant ) {
					$sig_base  = $amount_fmt . ':' . $amountcurr . ':' . $currency . ':' . $number . ':' . $variant['signed'] . ':' . $trtype . ':' . $account . ':';
					$signature = $this->make_signature( $sig_base, $key1, $key2 );

					$post = array(
						'amount'          => $amount_fmt,
						'amountcurr'      => (string) $amountcurr,
						'currency'        => (string) $currency,
						'number'          => $number,
						'description'     => $variant['body'],
						'trtype'          => $trtype,
						'account'         => (string) $account,
						'user_id'         => $user_id,
						'email'           => $email,
						'phone'           => $phone,
						'ip_address'      => $ip_address,
						'user_agent'      => $user_agent,
						'accept_language' => $accept_language,
						'devicedata'      => $devicedata,
						'signature'       => $signature,
					);

					$lang = get_option( 'WPLANG' );
					if ( ! ( 'ru' === $lang || 'ru_RU' === $lang ) ) {
						$post['lang'] = 'en';
					}

					$body     = $this->build_form_body( $post );
					error_log(
						'mygate init try order=' . $number .
						' variant=' . $variant['label'] .
						' sign_base=' . $sig_base .
						' signature=' . $signature
					);

					$response = wp_remote_post(
						$init_url,
						array(
							'timeout'     => 45,
							'redirection' => 0,
							'headers'     => array(
								'Content-Type'    => 'application/x-www-form-urlencoded',
								'Accept-Language' => $accept_language,
								'User-Agent'      => $user_agent,
							),
							'body'        => $body,
						)
					);

					if ( is_wp_error( $response ) ) {
						error_log( 'mygate payment/init transport error: ' . $response->get_error_message() );
						wp_die( esc_html__( 'Payment gateway connection error', 'paycardsmv' ), 502 );
					}

					$code = (int) wp_remote_retrieve_response_code( $response );
					$raw  = (string) wp_remote_retrieve_body( $response );
					$data = json_decode( $raw, true );
					error_log(
						'mygate init response order=' . $number .
						' variant=' . $variant['label'] .
						' http=' . $code .
						' raw=' . substr( $raw, 0, 2000 )
					);

					if ( ! is_array( $data ) ) {
						$html_err = $this->parse_gateway_html_error( $raw );
						error_log( 'mygate payment/init bad response HTTP ' . $code . ' variant=' . $variant['label'] . ' url=' . $init_url . ' body=' . substr( $raw, 0, 2000 ) );
						if ( $html_err ) {
							wp_die( esc_html( $html_err ), 400 );
						}
						$last_raw       = $raw;
						$last_http_code = $code;
						break;
					}

					$status = strtolower( trim( (string) ( $data['status'] ?? '' ) ) );
					if ( 'wait' === $status && ! empty( $data['redirect_url'] ) && preg_match( '#^https://#i', $data['redirect_url'] ) ) {
						if ( ! empty( $data['transID'] ) ) {
							$order->update_meta_data( '_transID', sanitize_text_field( $data['transID'] ) );
							$order->update_status( 'pending', __( 'Order directed to payment gateway', 'paycardsmv' ) );
							$order->save();
						}
						wp_redirect( esc_url_raw( $data['redirect_url'] ) );
						exit;
					}

					$errortext = isset( $data['errortext'] ) ? (string) $data['errortext'] : '';
					if ( $errortext && false !== strpos( $errortext, '%' ) ) {
						$decoded = urldecode( $errortext );
						if ( $decoded ) {
							$errortext = $decoded;
						}
					}
					$errorcode = isset( $data['errorcode'] ) ? (string) $data['errorcode'] : '';
					error_log( 'mygate payment/init error variant=' . $variant['label'] . ' response=' . $raw );

					$last_error_text = $errortext;
					$last_error_code = $errorcode;
					$last_raw        = $raw;
					$last_http_code  = $code;

					// Retry only on signature mismatch.
					if ( '112' === $errorcode ) {
						continue;
					}
					break;
				}

				if ( '' === $last_error_text && '' === $last_error_code && '' !== $last_raw ) {
					$message = esc_html__( 'Payment gateway returned an invalid response. Check that mygate URL is …/api/payment/init (HTTP ', 'paycardsmv' ) . $last_http_code . ').';
					if ( $this->is_screen_debug_enabled() ) {
						$message .= '<hr><pre style="white-space:pre-wrap;max-width:980px;">'
							. 'order=' . esc_html( $number ) . "\n"
							. 'init_url=' . esc_html( $init_url ) . "\n"
							. 'amount=' . esc_html( $amount_fmt ) . ' ' . esc_html( (string) $amountcurr ) . "\n"
							. 'currency=' . esc_html( (string) $currency ) . "\n"
							. 'account=' . esc_html( (string) $account ) . "\n"
							. 'key_fp=' . esc_html( $key_fp ) . "\n"
							. 'raw=' . esc_html( substr( (string) $last_raw, 0, 1200 ) )
							. '</pre>';
					}
					wp_die( $message, 502 );
				}

				if ( '' === $last_error_text ) {
					$last_error_text = __( 'Payment init failed', 'paycardsmv' );
				}
				$message = esc_html( trim( $last_error_code . ' ' . $last_error_text ) );
				if ( $this->is_screen_debug_enabled() ) {
					$message .= '<hr><pre style="white-space:pre-wrap;max-width:980px;">'
						. 'order=' . esc_html( $number ) . "\n"
						. 'init_url=' . esc_html( $init_url ) . "\n"
						. 'amount=' . esc_html( $amount_fmt ) . ' ' . esc_html( (string) $amountcurr ) . "\n"
						. 'currency=' . esc_html( (string) $currency ) . "\n"
						. 'account=' . esc_html( (string) $account ) . "\n"
						. 'key_fp=' . esc_html( $key_fp ) . "\n"
						. 'last_error_code=' . esc_html( (string) $last_error_code ) . "\n"
						. 'last_error_text=' . esc_html( (string) $last_error_text ) . "\n"
						. 'tip=Compare amountcurr/currency/account/keys with gateway test cabinet'
						. '</pre>';
				}
				wp_die( $message, 400 );
			}

			protected function get_client_ip() {
				foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ) as $key ) {
					if ( empty( $_SERVER[ $key ] ) ) {
						continue;
					}
					$ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
					if ( 'HTTP_X_FORWARDED_FOR' === $key ) {
						$parts = explode( ',', $ip );
						$ip    = trim( $parts[0] );
					}
					if ( $ip && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
						return $ip;
					}
				}
				return '127.0.0.1';
			}

			public function process_payment( $order_id ) {
				$order = wc_get_order( $order_id );
				$email = $this->get_order_email( $order );
				$phone = $this->get_order_phone( $order );
				if ( ! $email || ! $phone ) {
					wc_add_notice( __( 'Please enter billing email and phone — required for payment.', 'paycardsmv' ), 'error' );
					return array( 'result' => 'fail' );
				}

				return array(
					'result'   => 'success',
					'redirect' => $order->get_checkout_payment_url( true ),
				);
			}

			public function receipt_page( $order_id ) {
				$order = wc_get_order( $order_id );
				if ( ! $order ) {
					return;
				}
				echo '<ul>';
				foreach ( $order->get_items() as $item ) {
					echo '<li>' . esc_html( $item->get_name() ) . '</li>';
				}
				echo '</ul>';
				echo $this->generate_form( $order_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			/**
			 * payURL — payment result callback from processing.
			 */
			public function paid_order() {
				header( 'HTTP/1.1 200 OK' );
				$this->write_debug_log(
					'pay_enter',
					array(
						'request_uri' => isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '',
						'content_type' => isset( $_SERVER['CONTENT_TYPE'] ) ? (string) $_SERVER['CONTENT_TYPE'] : '',
						'remote_addr' => isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '',
						'post' => $_POST,
					)
				);

				// Gateway cabinets have had checkURL and payURL swapped; route by payload, not by endpoint.
				if ( isset( $_POST['opertype'] ) && ! isset( $_POST['payamount'] ) ) {
					$this->write_debug_log( 'pay_url_got_check_request', array( 'order' => isset( $_POST['number'] ) ? $_POST['number'] : '' ) );
					$this->check_order();
				}

				if ( ! ( isset( $_POST['number'] ) && isset( $_POST['transID'] ) && isset( $_POST['payamount'] ) ) ) {
					error_log( 'Unknown request for pay: ' . print_r( $_POST, true ) );
					$this->write_debug_log( 'pay_unknown', array( 'post' => $_POST ) );
					$this->respond_plain( 'Unknown request for pay' );
				}

				$amount        = isset( $_POST['amount'] ) ? wp_unslash( $_POST['amount'] ) : '';
				$amountcurr    = isset( $_POST['amountcurr'] ) ? wp_unslash( $_POST['amountcurr'] ) : '';
				$currency      = isset( $_POST['currency'] ) ? wp_unslash( $_POST['currency'] ) : '';
				$number        = isset( $_POST['number'] ) ? wp_unslash( $_POST['number'] ) : '';
				$description   = isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '';
				$trtype        = isset( $_POST['trtype'] ) ? wp_unslash( $_POST['trtype'] ) : '';
				$payamount     = isset( $_POST['payamount'] ) ? wp_unslash( $_POST['payamount'] ) : '';
				$percentplus   = isset( $_POST['percentplus'] ) ? wp_unslash( $_POST['percentplus'] ) : '';
				$percentminus  = isset( $_POST['percentminus'] ) ? wp_unslash( $_POST['percentminus'] ) : '';
				$account       = isset( $_POST['account'] ) ? wp_unslash( $_POST['account'] ) : '';
				$back_url      = isset( $_POST['backURL'] ) ? wp_unslash( $_POST['backURL'] ) : '';
				$cf1           = isset( $_POST['cf1'] ) ? wp_unslash( $_POST['cf1'] ) : '';
				$cf2           = isset( $_POST['cf2'] ) ? wp_unslash( $_POST['cf2'] ) : '';
				$cf3           = isset( $_POST['cf3'] ) ? wp_unslash( $_POST['cf3'] ) : '';
				$trans_id      = isset( $_POST['transID'] ) ? wp_unslash( $_POST['transID'] ) : '';
				$datetime      = isset( $_POST['datetime'] ) ? wp_unslash( $_POST['datetime'] ) : '';
				$signature     = isset( $_POST['signature'] ) ? wp_unslash( $_POST['signature'] ) : '';

				list( $key1, $key2 ) = $this->get_secret_pair( $amountcurr, $currency );

				$base = $amount . ':' . $amountcurr . ':' . $currency . ':' . $number . ':'
					. $description . ':' . $trtype . ':' . $payamount . ':' . $percentplus . ':'
					. $percentminus . ':' . $account . ':';
				if ( '' !== (string) $back_url ) {
					$base .= $back_url . ':';
				}
				if ( '' !== (string) $cf1 || '' !== (string) $cf2 || '' !== (string) $cf3 ) {
					$base .= $cf1 . ':' . $cf2 . ':' . $cf3 . ':';
				}
				$base .= $trans_id . ':' . $datetime . ':';

				$expected = $this->make_signature( $base, $key1, $key2 );
				if ( $this->is_selftest_request() ) {
					header( 'X-Mygate-Signature: ' . ( hash_equals( $expected, strtoupper( (string) $signature ) ) ? 'ok' : 'fail' ) );
				}
				$this->write_debug_log(
					'pay_signature',
					array(
						'order' => $number,
						'base' => $base,
						'expected' => $expected,
						'given' => strtoupper( (string) $signature ),
					)
				);
				if ( ! hash_equals( $expected, strtoupper( (string) $signature ) ) ) {
					error_log( "Error in signature =\n$base\n$signature\n" . print_r( $_POST, true ) );
					$this->write_debug_log( 'pay_signature_error', array( 'order' => $number ) );
					$this->respond_plain( 'Signature error' );
				}

				$order = wc_get_order( $number );
				if ( ! $order ) {
					$this->write_debug_log( 'pay_order_missing', array( 'order' => $number ) );
					$this->respond_plain( 'Error. Order number=' . $number . ' not found' );
				}

				if ( $this->is_selftest_request() ) {
					$this->write_debug_log( 'pay_selftest_ok', array( 'order' => $number, 'transID' => $trans_id ) );
					$this->respond_plain( 'OK' );
				}

				$prev_trans_id = $order->get_meta( '_transID' );
				if ( (string) $trans_id !== (string) $prev_trans_id ) {
					error_log( 'Error in transID. Previously set transID=' . $prev_trans_id . ' got ' . $trans_id );
					$this->write_debug_log( 'pay_transid_mismatch', array( 'order' => $number, 'saved' => $prev_trans_id, 'given' => $trans_id ) );
					$this->respond_plain( 'Error. Previously set transID=' . $prev_trans_id . ' got ' . $trans_id );
				}

				$order->update_meta_data( 'Paid_amount', $payamount );
				$order->update_status( 'completed', __( 'Order completed', 'woocommerce' ) );
				if ( 'yes' === $this->get_option( 'mygate_stock' ) ) {
					$order->payment_complete();
					wc_reduce_stock_levels( $number );
				}
				$order->save();
				error_log( 'Order number=' . $number . ' OK. Paid ' . $payamount );
				$this->write_debug_log( 'pay_ok', array( 'order' => $number, 'response' => 'OK', 'response_length' => 2 ) );
				$this->respond_plain( 'OK' );
			}

			/**
			 * checkURL — confirm operation before showing payment form.
			 */
			public function check_order() {
				header( 'HTTP/1.1 200 OK' );
				$this->write_debug_log(
					'check_enter',
					array(
						'request_uri' => isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '',
						'content_type' => isset( $_SERVER['CONTENT_TYPE'] ) ? (string) $_SERVER['CONTENT_TYPE'] : '',
						'remote_addr' => isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '',
						'post' => $_POST,
					)
				);

				if ( ! isset( $_POST['opertype'] ) && isset( $_POST['payamount'] ) ) {
					$this->write_debug_log( 'check_url_got_pay_request', array( 'order' => isset( $_POST['number'] ) ? $_POST['number'] : '' ) );
					$this->paid_order();
				}

				if ( ! (
					isset( $_POST['number'] ) &&
					isset( $_POST['transID'] ) &&
					isset( $_POST['datetime'] ) &&
					isset( $_POST['opertype'] )
				) ) {
					$this->write_debug_log( 'check_unknown', array( 'post' => $_POST ) );
					$this->respond_plain( 'Unknown request for check' );
				}

				if ( 'pay' !== $_POST['opertype'] ) {
					$this->write_debug_log( 'check_wrong_opertype', array( 'opertype' => $_POST['opertype'] ) );
					$this->respond_plain( 'Unknown request for check' );
				}

				$amount      = isset( $_POST['amount'] ) ? wp_unslash( $_POST['amount'] ) : '';
				$amountcurr  = isset( $_POST['amountcurr'] ) ? wp_unslash( $_POST['amountcurr'] ) : '';
				$currency    = isset( $_POST['currency'] ) ? wp_unslash( $_POST['currency'] ) : '';
				$number      = isset( $_POST['number'] ) ? wp_unslash( $_POST['number'] ) : '';
				$description = isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '';
				$trtype      = isset( $_POST['trtype'] ) ? wp_unslash( $_POST['trtype'] ) : '';
				$account     = isset( $_POST['account'] ) ? wp_unslash( $_POST['account'] ) : '';
				$trans_id    = isset( $_POST['transID'] ) ? wp_unslash( $_POST['transID'] ) : '';
				$datetime    = isset( $_POST['datetime'] ) ? wp_unslash( $_POST['datetime'] ) : '';
				$back_url    = isset( $_POST['backURL'] ) ? wp_unslash( $_POST['backURL'] ) : '';
				$cf1         = isset( $_POST['cf1'] ) ? wp_unslash( $_POST['cf1'] ) : '';
				$cf2         = isset( $_POST['cf2'] ) ? wp_unslash( $_POST['cf2'] ) : '';
				$cf3         = isset( $_POST['cf3'] ) ? wp_unslash( $_POST['cf3'] ) : '';
				$signature   = isset( $_POST['signature'] ) ? wp_unslash( $_POST['signature'] ) : '';

				list( $key1, $key2 ) = $this->get_secret_pair( $amountcurr, $currency );

				$base = 'pay:' . $amount . ':' . $amountcurr . ':' . $currency . ':' . $number . ':' . $description . ':' . $trtype . ':' . $account . ':';
				if ( '' !== (string) $cf1 || '' !== (string) $cf2 || '' !== (string) $cf3 ) {
					$base .= $cf1 . ':' . $cf2 . ':' . $cf3 . ':';
				}
				if ( '' !== (string) $back_url ) {
					$base .= $back_url . ':';
				}
				$base .= $trans_id . ':' . $datetime . ':';

				$expected = $this->make_signature( $base, $key1, $key2 );
				$signature_ok = hash_equals( $expected, strtoupper( (string) $signature ) );
				$this->write_debug_log(
					'check_signature',
					array(
						'order' => $number,
						'base' => $base,
						'expected' => $expected,
						'given' => strtoupper( (string) $signature ),
						'signature_ok' => $signature_ok,
						'soft_confirm' => $this->get_option( 'mygate_soft_check_confirm' ),
					)
				);
				$selftest = $this->is_selftest_request();
				if ( $selftest ) {
					header( 'X-Mygate-Signature: ' . ( $signature_ok ? 'ok' : 'fail' ) );
				}
				if ( ! $signature_ok ) {
					error_log( "Error in signature =\n$base\n$signature\n" . print_r( $_POST, true ) );
					if ( 'yes' !== $this->get_option( 'mygate_soft_check_confirm' ) ) {
						$this->write_debug_log( 'check_signature_error', array( 'order' => $number ) );
						$this->respond_plain( 'Signature error' );
					}
					error_log( 'mygate_soft_check_confirm enabled: returning transID despite signature mismatch for order=' . $number );
					$this->write_debug_log( 'check_signature_soft_confirm', array( 'order' => $number, 'transID' => $trans_id ) );
				}

				$order = wc_get_order( $number );
				if ( ! $order ) {
					error_log( 'Error. Order number=' . $number . ' not found' );
					$this->write_debug_log( 'check_order_missing', array( 'order' => $number ) );
					$this->respond_plain( 'Error. Order number=' . $number . ' not found' );
				}

				if ( $selftest ) {
					$this->write_debug_log( 'check_selftest_ok', array( 'order' => $number, 'transID' => $trans_id ) );
					$this->respond_plain( $trans_id );
				}

				$order->update_meta_data( '_transID', $trans_id );
				$order->update_meta_data( '_payment_date', $datetime );
				$order->update_status( 'pending', __( 'Order directed to payment gateway', 'paycardsmv' ) );
				$order->save();
				error_log( 'OK. Order number=' . $number . ' got ' . $trans_id );
				$this->write_debug_log(
					'check_ok',
					array(
						'order' => $number,
						'transID' => $trans_id,
						'response' => (string) $trans_id,
						'response_length' => strlen( (string) $trans_id ),
					)
				);
				$this->respond_plain( $trans_id );
			}

			protected function is_selftest_request() {
				if ( empty( $_SERVER['HTTP_X_MYGATE_SELFTEST'] ) ) {
					return false;
				}
				$token = sanitize_key( wp_unslash( $_SERVER['HTTP_X_MYGATE_SELFTEST'] ) );
				return '' !== $token && (bool) get_transient( 'mygate_selftest_' . $token );
			}

			protected function response_header( $response, $name ) {
				$value = wp_remote_retrieve_header( $response, $name );
				return is_array( $value ) ? implode( ', ', $value ) : (string) $value;
			}

			/**
			 * Sends the same signed request the gateway sends (section 3.2.1 / 3.4) to our own checkURL or payURL.
			 * Self-test requests carry a one-time token and never modify the order.
			 */
			public function run_selftest( $kind, $order_id ) {
				$order = wc_get_order( $order_id );
				if ( ! $order ) {
					return array( 'error' => 'Заказ #' . $order_id . ' не найден' );
				}

				$amountcurr          = (string) $order->get_currency();
				$currency            = (string) $this->get_option( 'mygate_paycurrency' );
				$account             = (string) $this->get_option( 'mygate_account_' . $amountcurr );
				list( $key1, $key2 ) = $this->get_secret_pair( $amountcurr, $currency );
				if ( ! $account || ! $key1 || ! $key2 ) {
					return array( 'error' => 'Для валюты ' . $amountcurr . ' не заполнены account / secret_1 / secret_2 в настройках' );
				}

				$amount      = number_format( (float) $order->get_total(), 2, '.', '' );
				$number      = (string) $order->get_id();
				$description = __( 'Payment for order # ', 'paycardsmv' ) . $number;
				$trtype      = '1';
				$trans_id    = 'TEST' . time();
				$datetime    = gmdate( 'Y-m-d H:i:s' );

				if ( 'pay' === $kind ) {
					$fields   = array(
						'amount'       => $amount,
						'amountcurr'   => $amountcurr,
						'currency'     => $currency,
						'number'       => $number,
						'description'  => $description,
						'trtype'       => $trtype,
						'payamount'    => $amount,
						'percentplus'  => '0',
						'percentminus' => '0',
						'account'      => $account,
						'transID'      => $trans_id,
						'datetime'     => $datetime,
					);
					$base     = $amount . ':' . $amountcurr . ':' . $currency . ':' . $number . ':' . $description . ':' . $trtype . ':'
						. $amount . ':0:0:' . $account . ':' . $trans_id . ':' . $datetime . ':';
					$expected = 'OK';
				} else {
					$kind     = 'check';
					$fields   = array(
						'opertype'    => 'pay',
						'amount'      => $amount,
						'amountcurr'  => $amountcurr,
						'currency'    => $currency,
						'number'      => $number,
						'description' => $description,
						'trtype'      => $trtype,
						'account'     => $account,
						'transID'     => $trans_id,
						'datetime'    => $datetime,
					);
					$base     = 'pay:' . $amount . ':' . $amountcurr . ':' . $currency . ':' . $number . ':' . $description . ':' . $trtype . ':'
						. $account . ':' . $trans_id . ':' . $datetime . ':';
					$expected = $trans_id;
				}
				$fields['signature'] = $this->make_signature( $base, $key1, $key2 );

				$token = strtolower( wp_generate_password( 24, false, false ) );
				set_transient( 'mygate_selftest_' . $token, 1, 5 * MINUTE_IN_SECONDS );

				$url      = home_url( '/wc-api/' . $this->id . '_' . $kind );
				$started  = microtime( true );
				$response = wp_remote_post(
					$url,
					array(
						'timeout'     => 30,
						'redirection' => 0,
						'headers'     => array( 'X-Mygate-Selftest' => $token ),
						'body'        => $fields,
					)
				);
				$elapsed  = (int) round( ( microtime( true ) - $started ) * 1000 );
				delete_transient( 'mygate_selftest_' . $token );

				$result = array(
					'kind'       => $kind,
					'url'        => $url,
					'fields'     => $fields,
					'base'       => $base . 'key_1:key_2',
					'expected'   => $expected,
					'elapsed_ms' => $elapsed,
				);
				if ( is_wp_error( $response ) ) {
					$result['error'] = 'Запрос не дошёл до сайта: ' . $response->get_error_message();
					return $result;
				}

				$body                       = (string) wp_remote_retrieve_body( $response );
				$result['http_code']        = (int) wp_remote_retrieve_response_code( $response );
				$result['location']         = $this->response_header( $response, 'location' );
				$result['content_type']     = $this->response_header( $response, 'content-type' );
				$result['signature_header'] = $this->response_header( $response, 'x-mygate-signature' );
				$result['body']             = $body;
				$result['body_length']      = strlen( $body );
				$result['body_hex']         = bin2hex( substr( $body, 0, 64 ) );
				$result['pass']             = 200 === $result['http_code'] && $body === $expected;
				return $result;
			}

			protected function describe_selftest( array $r ) {
				if ( ! empty( $r['error'] ) ) {
					return array( $r['error'] );
				}
				$problems = array();
				$code     = (int) $r['http_code'];
				if ( $code >= 300 && $code < 400 ) {
					$problems[] = 'Сайт ответил переадресацией (HTTP ' . $code . ') на ' . $r['location'] . '. Ответ должен быть сразу HTTP 200 с телом.';
				} elseif ( 200 !== $code ) {
					$problems[] = 'Сайт ответил HTTP ' . $code . ' вместо 200.';
				}
				if ( $r['body'] !== $r['expected'] ) {
					if ( trim( $r['body'], " \t\n\r\0\x0B\xEF\xBB\xBF" ) === $r['expected'] ) {
						$problems[] = 'Ответ правильный, но вокруг него лишние символы (пробел, перевод строки или BOM) — см. hex.';
					} elseif ( false !== strpos( $r['body'], '<' ) ) {
						$problems[] = 'В ответе HTML вместо «' . $r['expected'] . '».';
					} elseif ( '' === $r['body'] ) {
						$problems[] = 'Пустой ответ.';
					} else {
						$problems[] = 'Ответ «' . $r['body'] . '» вместо «' . $r['expected'] . '».';
					}
				}
				if ( 'fail' === $r['signature_header'] ) {
					$problems[] = 'Подпись не сошлась на стороне обработчика (ответ прошёл только из-за режима Soft confirm).';
				} elseif ( '' === $r['signature_header'] && 200 === $code ) {
					$problems[] = 'Обработчик не опознал тестовый запрос: возможно, на сайте старая версия плагина или запрос попал не в плагин.';
				}
				return $problems;
			}

			public function render_selftest_page() {
				if ( ! current_user_can( 'manage_woocommerce' ) ) {
					return;
				}
				$log_path = $this->get_debug_log_path();
				$result   = null;
				$order_id = 0;

				if ( isset( $_POST['mygate_selftest_action'] ) ) {
					check_admin_referer( 'mygate_selftest' );
					$action   = sanitize_key( wp_unslash( $_POST['mygate_selftest_action'] ) );
					$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
					if ( 'clear_log' === $action ) {
						@file_put_contents( $log_path, '' );
					} elseif ( in_array( $action, array( 'check', 'pay' ), true ) ) {
						$result = $this->run_selftest( $action, $order_id );
					}
				}
				if ( ! $order_id ) {
					$ids      = wc_get_orders(
						array(
							'limit'          => 1,
							'payment_method' => $this->id,
							'orderby'        => 'date',
							'order'          => 'DESC',
							'return'         => 'ids',
						)
					);
					$order_id = $ids ? (int) $ids[0] : 0;
				}

				$log_exists   = file_exists( $log_path );
				$log_writable = $log_exists ? is_writable( $log_path ) : is_writable( dirname( $log_path ) );
				$log_lines    = array();
				if ( $log_exists ) {
					$fh = @fopen( $log_path, 'rb' );
					if ( $fh ) {
						if ( filesize( $log_path ) > 65536 ) {
							fseek( $fh, -65536, SEEK_END );
						}
						$chunk = (string) stream_get_contents( $fh );
						fclose( $fh );
						$log_lines = array_slice( array_filter( explode( "\n", $chunk ) ), -30 );
					}
				}
				?>
				<div class="wrap">
					<h1>mygate: тест checkURL / payURL</h1>
					<p>Тест отправляет на <code>checkURL</code> или <code>payURL</code> такой же подписанный запрос, какой по протоколу (п. 3.2.1 и 3.4) шлёт шлюз, и показывает, что сайт ответил. Заказ при этом не меняется.</p>
					<p>checkURL: <code><?php echo esc_html( home_url( '/wc-api/' . $this->id . '_check' ) ); ?></code><br>payURL: <code><?php echo esc_html( home_url( '/wc-api/' . $this->id . '_pay' ) ); ?></code></p>
					<form method="post">
						<?php wp_nonce_field( 'mygate_selftest' ); ?>
						<p><label>Номер заказа: <input type="number" min="1" name="order_id" value="<?php echo esc_attr( $order_id ? $order_id : '' ); ?>"></label></p>
						<p>
							<button type="submit" name="mygate_selftest_action" value="check" class="button button-primary">Тест checkURL</button>
							<button type="submit" name="mygate_selftest_action" value="pay" class="button">Тест payURL</button>
							<button type="submit" name="mygate_selftest_action" value="clear_log" class="button">Очистить лог</button>
						</p>
					</form>

					<?php if ( is_array( $result ) ) : ?>
						<?php
						$problems = $this->describe_selftest( $result );
						$ok       = ! empty( $result['pass'] ) && ! $problems;
						?>
						<div class="notice <?php echo $ok ? 'notice-success' : 'notice-error'; ?>" style="padding:12px;">
							<p><strong><?php echo $ok ? 'Пройден: сайт ответил так, как требует протокол.' : 'Не пройден.'; ?></strong></p>
							<?php foreach ( $problems as $problem ) : ?>
								<p><?php echo esc_html( $problem ); ?></p>
							<?php endforeach; ?>
						</div>
						<?php if ( empty( $result['error'] ) || isset( $result['url'] ) ) : ?>
							<table class="widefat striped" style="max-width:1000px;">
								<tbody>
									<tr><th>Адрес</th><td><code><?php echo esc_html( $result['url'] ?? '' ); ?></code></td></tr>
									<tr><th>Отправлено</th><td><pre style="white-space:pre-wrap;margin:0;"><?php echo esc_html( print_r( $result['fields'] ?? array(), true ) ); ?></pre></td></tr>
									<tr><th>Строка подписи</th><td><code><?php echo esc_html( $result['base'] ?? '' ); ?></code></td></tr>
									<tr><th>Ожидаемый ответ</th><td><code><?php echo esc_html( $result['expected'] ?? '' ); ?></code></td></tr>
									<?php if ( isset( $result['http_code'] ) ) : ?>
										<tr><th>HTTP-код</th><td><?php echo esc_html( (string) $result['http_code'] ); ?></td></tr>
										<tr><th>Location</th><td><?php echo esc_html( $result['location'] ); ?></td></tr>
										<tr><th>Content-Type</th><td><?php echo esc_html( $result['content_type'] ); ?></td></tr>
										<tr><th>Подпись в обработчике</th><td><?php echo esc_html( $result['signature_header'] ? $result['signature_header'] : '—' ); ?></td></tr>
										<tr><th>Ответ (<?php echo esc_html( (string) $result['body_length'] ); ?> байт)</th><td><pre style="white-space:pre-wrap;margin:0;"><?php echo esc_html( substr( $result['body'], 0, 2000 ) ); ?></pre></td></tr>
										<tr><th>Ответ в hex (64 байта)</th><td><code><?php echo esc_html( $result['body_hex'] ); ?></code></td></tr>
									<?php endif; ?>
									<tr><th>Время</th><td><?php echo esc_html( (string) ( $result['elapsed_ms'] ?? '' ) ); ?> мс</td></tr>
								</tbody>
							</table>
						<?php endif; ?>
					<?php endif; ?>

					<h2>Лог paycardsmv-debug.log</h2>
					<p>Файл: <code><?php echo esc_html( $log_path ); ?></code><br>
						Существует: <?php echo $log_exists ? 'да' : 'нет'; ?>,
						запись возможна: <?php echo $log_writable ? 'да' : '<strong>нет</strong>'; ?></p>
					<p>Последние записи (новые внизу). Если после реальной оплаты здесь нет записи <code>check_enter</code>, значит шлюз не обращался к checkURL этого сайта.</p>
					<pre style="background:#fff;border:1px solid #ccd0d4;padding:10px;max-height:500px;overflow:auto;white-space:pre-wrap;"><?php echo $log_lines ? esc_html( implode( "\n", $log_lines ) ) : 'Записей нет.'; ?></pre>
				</div>
				<?php
			}

			public function get_pages( $title = false, $indent = true ) {
				$wp_pages  = get_pages( 'sort_column=menu_order' );
				$page_list = array();
				if ( $title ) {
					$page_list[] = $title;
				}
				foreach ( $wp_pages as $page ) {
					$prefix = '';
					if ( $indent ) {
						$has_parent = $page->post_parent;
						while ( $has_parent ) {
							$prefix    .= ' - ';
							$next_page  = get_page( $has_parent );
							$has_parent = $next_page->post_parent;
						}
					}
					$page_list[ $page->ID ] = $prefix . $page->post_title;
				}
				return $page_list;
			}
		}

		function add_my_gateway( $methods ) {
			$methods[] = 'WC_MYGATEWAY';
			return $methods;
		}
		add_filter( 'woocommerce_payment_gateways', 'add_my_gateway' );
	}
}

add_action( 'admin_menu', 'mygate_register_selftest_page' );

if ( ! function_exists( 'mygate_register_selftest_page' ) ) :
	function mygate_register_selftest_page() {
		add_submenu_page( 'woocommerce', 'mygate: тест', 'mygate: тест', 'manage_woocommerce', 'mygate-selftest', 'mygate_render_selftest_page' );
	}

	function mygate_render_selftest_page() {
		$gateways = function_exists( 'WC' ) ? WC()->payment_gateways()->payment_gateways() : array();
		if ( empty( $gateways['mygate'] ) ) {
			echo '<div class="wrap"><p>Платёжный шлюз mygate не загружен.</p></div>';
			return;
		}
		$gateways['mygate']->render_selftest_page();
	}
endif;

add_shortcode( 'mygate_return_success', 'mygate_success_payment' );
add_shortcode( 'mygate_return_error', 'mygate_error_payment' );

if ( ! function_exists( 'mygate_success_payment' ) ) :
	function mygate_success_payment( $atts ) {
		if ( isset( $_REQUEST['errorcode'] ) ) {
			$testerror = $_REQUEST['errorcode'];
		} else {
			$testerror = 0;
		}
		if ( isset( $_REQUEST['number'] ) && isset( $_REQUEST['transID'] ) ) {
			if ( ! $testerror ) {
				$trans_id = sanitize_text_field( wp_unslash( $_REQUEST['transID'] ) );
				$number   = absint( $_REQUEST['number'] );
				sleep( 5 );
				$order = wc_get_order( $number );
				if ( ! $order ) {
					return '<h3 class="error">' . esc_html__( 'Fatal error. ', 'paycardsmv' )
						. esc_html__( 'Order #', 'paycardsmv' ) . esc_html( $number )
						. esc_html__( ' does not exist in store', 'paycardsmv' ) . '</h3>' . "\n";
				}
				$prev_trans_id = $order->get_meta( '_transID' );
				if ( (string) $trans_id === (string) $prev_trans_id ) {
					if ( function_exists( 'WC' ) && WC()->cart ) {
						WC()->cart->empty_cart();
					}
					return esc_html__( 'Payment received, we have already started processing your order ', 'paycardsmv' );
				}
				if ( $trans_id ) {
					return '<h3 class="error">' . esc_html__( 'Fatal error. ', 'paycardsmv' )
						. esc_html__( 'Order #', 'paycardsmv' ) . esc_html( $number )
						. esc_html__( 'Order state is ', 'paycardsmv' ) . esc_html( $order->get_status() )
						. ' Saved transID=' . esc_html( $prev_trans_id ) . ' got ' . esc_html( $trans_id ) . '</h3>';
				}
				return esc_html__( 'Payment for order #', 'paycardsmv' ) . esc_html( $number ) . esc_html__( ' not received', 'paycardsmv' ) . ' (' . esc_html( $order->get_status() ) . ").<br>\n"
					. '<a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">'
					. esc_html__( 'Don\'t pay & return to cart', 'paycardsmv' ) . '</a>' . "\n";
			}
		}
		return '';
	}
endif;

if ( ! function_exists( 'mygate_error_payment' ) ) :
	function mygate_error_payment( $atts ) {
		if ( isset( $_REQUEST['number'] ) && isset( $_REQUEST['errorcode'] ) ) {
			$number = absint( $_REQUEST['number'] );
			$order  = wc_get_order( $number );
			if ( $order ) {
				$order_status = $order->get_status();
				if ( 'processing' !== $order_status && 'completed' !== $order_status ) {
					$errortext = isset( $_REQUEST['errortext'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['errortext'] ) ) : '';
					$order->update_status( 'cancelled', __( 'Payment gateway error: ', 'paycardsmv' ) . $errortext );
				}
			}
			if ( function_exists( 'WC' ) && WC()->cart ) {
				WC()->cart->empty_cart();
			}
			$errorcode = isset( $_REQUEST['errorcode'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['errorcode'] ) ) : '';
			$errortext = isset( $_REQUEST['errortext'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['errortext'] ) ) : '';
			return esc_html__( 'Payment gateway error: ', 'paycardsmv' ) . esc_html( $number )
				. "<br>\nCode: " . esc_html( $errorcode )
				. "<br>\nError: " . esc_html( $errortext );
		}
		if ( ! isset( $_REQUEST['number'] ) ) {
			return esc_html__( 'Unknown error. Payment gateway did not return order #', 'paycardsmv' );
		}
		return '';
	}
endif;
