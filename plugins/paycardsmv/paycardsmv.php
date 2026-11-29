<?php
/*
  Plugin Name: visa/mc/ips payment woocommerce multicurrency GBP/EUR/USD/RUB
  Plugin URI:
  Description: APPEX / Universal API (payment/init, HMAC-SHA256).
  Version: 1.2.0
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
					'description'           => array(
						'title'       => __( 'Description', 'woocommerce' ),
						'type'        => 'textarea',
						'description' => __( 'Description of payment method displayed to customer', 'paycardsmv' ),
						'default'     => __( 'Payment by card or IPS', 'paycardsmv' ),
					),
				);
			}

			/**
			 * HMAC-SHA256 signature (Universal API).
			 * Data string ends with key1:key2 (same order as legacy MD5).
			 * HMAC key is key1 concatenated with key2 (no separator).
			 *
			 * @param string $base Payload ending with a trailing colon after the last business param.
			 */
			protected function make_signature( $base, $key1, $key2 ) {
				$key2 = htmlspecialchars_decode( (string) $key2 );
				$key1 = (string) $key1;
				$data = $base . $key1 . ':' . $key2;
				return strtoupper( hash_hmac( 'sha256', $data, $key1 . $key2 ) );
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
				$amount     = $order->get_total();
				// Gateway examples use plain decimal strings.
				$amount = wc_format_decimal( $amount, wc_get_price_decimals() );

				$number      = (string) $order_id;
				$description = rawurlencode( __( 'Payment for order # ', 'paycardsmv' ) . $order_id );
				$trtype      = '1';
				$user_id     = $this->get_payer_user_id( $order );
				$back_url    = '';
				$cf1 = $cf2 = $cf3 = '';

				if ( 'sbp' === $pay_method ) {
					$currency = $this->get_option( 'mygate_paycurrency_SBP' );
					$account  = $this->get_option( 'mygate_account_SBP' );
					$key1     = $this->get_option( 'mygate_secret_1_SBP' );
					$key2     = $this->get_option( 'mygate_secret_2_SBP' );
					$init_url = $this->get_option( 'mygate_paymenturl_SBP' );
					if ( ! $init_url ) {
						$init_url = $this->get_option( 'mygate_paymenturl' );
					}
				} else {
					$currency = $this->get_option( 'mygate_paycurrency' );
					$account  = $this->get_option( 'mygate_account_' . $amountcurr );
					$key1     = $this->get_option( 'mygate_secret_1_' . $amountcurr );
					$key2     = $this->get_option( 'mygate_secret_2_' . $amountcurr );
					$init_url = $this->get_option( 'mygate_paymenturl' );
				}

				if ( ! $init_url || ! $account || ! $key1 || ! $key2 ) {
					wp_die( esc_html__( 'Payment gateway is not configured', 'paycardsmv' ), 500 );
				}

				$sig_base  = $this->build_init_signature_base( $amount, $amountcurr, $currency, $number, $description, $trtype, $account, $back_url, $cf1, $cf2, $cf3 );
				$signature = $this->make_signature( $sig_base, $key1, $key2 );

				$lang = get_option( 'WPLANG' );
				$body = array(
					'amount'          => $amount,
					'amountcurr'      => $amountcurr,
					'currency'        => $currency,
					'number'          => $number,
					'description'     => $description,
					'trtype'          => $trtype,
					'account'         => $account,
					'user_id'         => $user_id,
					'email'           => $email,
					'phone'           => $phone,
					'ip_address'      => $this->get_client_ip(),
					'user_agent'      => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 512 ) : 'WordPress',
					'accept_language' => isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ), 0, 255 ) : 'ru-RU,ru;q=0.9',
					'signature'       => $signature,
				);
				if ( ! ( 'ru' === $lang || 'ru_RU' === $lang ) ) {
					$body['lang'] = 'en';
				}

				$response = wp_remote_post(
					$init_url,
					array(
						'timeout' => 45,
						'headers' => array(
							'Content-Type' => 'application/x-www-form-urlencoded',
						),
						'body'    => $body,
					)
				);

				if ( is_wp_error( $response ) ) {
					error_log( 'mygate payment/init transport error: ' . $response->get_error_message() );
					wp_die( esc_html__( 'Payment gateway connection error', 'paycardsmv' ), 502 );
				}

				$code = wp_remote_retrieve_response_code( $response );
				$raw  = wp_remote_retrieve_body( $response );
				$data = json_decode( $raw, true );

				if ( ! is_array( $data ) ) {
					error_log( 'mygate payment/init bad response HTTP ' . $code . ': ' . $raw );
					wp_die( esc_html__( 'Payment gateway returned an invalid response', 'paycardsmv' ), 502 );
				}

				if ( isset( $data['status'] ) && 'wait' === $data['status'] && ! empty( $data['redirect_url'] ) ) {
					if ( ! empty( $data['transID'] ) ) {
						$order->update_meta_data( '_transID', sanitize_text_field( $data['transID'] ) );
						$order->update_status( 'pending', __( 'Order directed to payment gateway', 'paycardsmv' ) );
						$order->save();
					}
					wp_redirect( esc_url_raw( $data['redirect_url'] ) );
					exit;
				}

				$errortext = isset( $data['errortext'] ) ? $data['errortext'] : __( 'Payment init failed', 'paycardsmv' );
				$errorcode = isset( $data['errorcode'] ) ? $data['errorcode'] : '';
				error_log( 'mygate payment/init error: ' . $raw );
				wp_die( esc_html( trim( $errorcode . ' ' . $errortext ) ), 400 );
			}

			protected function get_client_ip() {
				$ip = '';
				if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
					$parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
					$ip    = trim( $parts[0] );
				} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
					$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
				}
				return $ip ? $ip : '127.0.0.1';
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

				if ( ! ( isset( $_POST['number'] ) && isset( $_POST['transID'] ) && isset( $_POST['payamount'] ) ) ) {
					error_log( 'Unknown request for pay: ' . print_r( $_POST, true ) );
					print "Unknown request for pay\n";
					die();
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
				if ( ! hash_equals( $expected, strtoupper( (string) $signature ) ) ) {
					error_log( "Error in signature =\n$base\n$signature\n" . print_r( $_POST, true ) );
					print 'Signature error';
					die();
				}

				$order = wc_get_order( $number );
				if ( ! $order ) {
					print 'Error. Order number=' . $number . ' not found';
					die();
				}

				$prev_trans_id = $order->get_meta( '_transID' );
				if ( (string) $trans_id !== (string) $prev_trans_id ) {
					error_log( 'Error in transID. Previously set transID=' . $prev_trans_id . ' got ' . $trans_id );
					print 'Error. Previously set transID=' . $prev_trans_id . ' got ' . $trans_id;
					die();
				}

				$order->update_meta_data( 'Paid_amount', $payamount );
				$order->update_status( 'completed', __( 'Order completed', 'woocommerce' ) );
				if ( 'yes' === $this->get_option( 'mygate_stock' ) ) {
					$order->payment_complete();
					wc_reduce_stock_levels( $number );
				}
				$order->save();
				error_log( 'Order number=' . $number . ' OK. Paid ' . $payamount );
				print 'OK';
				die();
			}

			/**
			 * checkURL — confirm operation before showing payment form.
			 */
			public function check_order() {
				header( 'HTTP/1.1 200 OK' );

				if ( ! (
					isset( $_POST['number'] ) &&
					isset( $_POST['transID'] ) &&
					isset( $_POST['datetime'] ) &&
					isset( $_POST['opertype'] )
				) ) {
					print "Unknown request for check\n";
					die();
				}

				if ( 'pay' !== $_POST['opertype'] ) {
					print "Unknown request for check\n";
					die();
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
				if ( ! hash_equals( $expected, strtoupper( (string) $signature ) ) ) {
					error_log( "Error in signature =\n$base\n$signature\n" . print_r( $_POST, true ) );
					print 'Signature error';
					die();
				}

				$order = wc_get_order( $number );
				if ( ! $order ) {
					print 'Error. Order number=' . $number . ' not found';
					error_log( 'Error. Order number=' . $number . ' not found' );
					die();
				}

				$order->update_meta_data( '_transID', $trans_id );
				$order->update_meta_data( '_payment_date', $datetime );
				$order->update_status( 'pending', __( 'Order directed to payment gateway', 'paycardsmv' ) );
				$order->save();
				error_log( 'OK. Order number=' . $number . ' got ' . $trans_id );
				print $trans_id;
				die();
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
