/**
 * T-1024 Parq Point: annuleringspakket meerekenen in de betaling.
 *
 * Tijdelijke fix via WPCode, totdat de patch in de plugin mrw-parkingpro zelf staat
 * (zie mrw-parkingpro-annuleringspakket.patch). Zet deze snippet uit zodra de patch
 * in de plugin is toegepast, anders wordt het pakket dubbel gerekend.
 *
 * 1. Server: telt de pakketprijs (uit PP_CancellationPolicy, nooit uit de browser)
 *    op bij het bedrag dat naar Mollie gaat, en zet in de ParkingPro-opmerking of het
 *    pakket online betaald is of nog bij aankomst betaald moet worden.
 * 2. Server: weigert een boeking met een onbekend pakket.
 * 3. Frontend: levert een gecorrigeerde versie van mrwpp.js die het pakket in het
 *    prijsoverzicht en totaal toont. Als het pluginbestand verandert en de correcties
 *    niet meer passen, valt hij vanzelf terug op het originele bestand.
 */

if ( ! function_exists( 'mrw_t1024_policy' ) ) {

	/** Gekozen pakket opzoeken op basis van de formulierwaarde ("Titel Prijsweergave"). */
	function mrw_t1024_policy( $value ) {
		if ( ! class_exists( 'PP_CancellationPolicy' ) ) {
			return null;
		}
		$value = trim( wp_unslash( (string) $value ) );
		if ( $value === '' ) {
			return null;
		}
		$terms = new PP_CancellationPolicy();
		foreach ( $terms->getPolicyOptions() as $option ) {
			if ( $value === trim( $option['title'] . ' ' . $option['priceDisplay'] ) || $value === $option['title'] ) {
				return array(
					'title' => $option['title'],
					'price' => max( 0, (float) $option['price'] ),
				);
			}
		}
		return null;
	}

	/** Prijzen per formulierwaarde, voor de weergave in de browser. */
	function mrw_t1024_price_map() {
		$map = array();
		if ( class_exists( 'PP_CancellationPolicy' ) ) {
			$terms = new PP_CancellationPolicy();
			foreach ( $terms->getPolicyOptions() as $option ) {
				$map[ trim( $option['title'] . ' ' . $option['priceDisplay'] ) ] = max( 0, (float) $option['price'] );
			}
		}
		return $map;
	}

	function mrw_t1024_is_booking_request() {
		return wp_doing_ajax() && isset( $_POST['action'] ) && $_POST['action'] === 'mrwpp_booking';
	}

	/* 2. Onbekend pakket: boeking weigeren voordat er iets bij ParkingPro of Mollie gebeurt. */
	function mrw_t1024_validate_booking() {
		if ( isset( $_POST['cancellation_policy'] ) && mrw_t1024_policy( $_POST['cancellation_policy'] ) === null ) {
			wp_send_json_error( array( 'response' => 'Kies een geldig annuleringspakket. Vernieuw de pagina en probeer het opnieuw.' ) );
		}
	}
	add_action( 'wp_ajax_mrwpp_booking', 'mrw_t1024_validate_booking', 1 );
	add_action( 'wp_ajax_nopriv_mrwpp_booking', 'mrw_t1024_validate_booking', 1 );

	/* 1. Uitgaande verzoeken naar Mollie en ParkingPro aanpassen tijdens een boeking. */
	add_filter( 'http_request_args', function ( $args, $url ) {
		if ( ! mrw_t1024_is_booking_request() || ! isset( $_POST['cancellation_policy'] ) ) {
			return $args;
		}
		$policy = mrw_t1024_policy( $_POST['cancellation_policy'] );
		if ( $policy === null ) {
			return $args;
		}
		$method = isset( $args['method'] ) ? strtoupper( $args['method'] ) : 'GET';
		$body   = ( isset( $args['body'] ) && is_string( $args['body'] ) ) ? json_decode( $args['body'], true ) : null;
		if ( $method !== 'POST' || ! is_array( $body ) ) {
			return $args;
		}

		// Mollie: betaallink aanmaken. Pakketprijs optellen bij het bedrag.
		if ( $url === 'https://api.mollie.com/v2/payments' && isset( $body['amount']['value'] ) ) {
			$base                    = (float) str_replace( ',', '', (string) $body['amount']['value'] );
			$body['amount']['value'] = number_format( $base + $policy['price'], 2, '.', '' );
			if ( $policy['price'] > 0 ) {
				$body['description'] = $body['description'] . ' | incl. annuleringspakket';
			}
			$args['body'] = wp_json_encode( $body );
			return $args;
		}

		// ParkingPro: nieuwe reservering. Duidelijke opmerking over het pakket.
		if ( $policy['price'] > 0 && defined( 'PP_API_BASE' ) && strpos( $url, PP_API_BASE . 'reservation?parkingId=' ) === 0 && isset( $body['customerRemarks'] ) ) {
			$onArrival = isset( $_POST['paymentMethod'] ) && $_POST['paymentMethod'] === 'payOnArrival';
			$old       = 'Annuleringsvoorwaarden ( ' . wp_unslash( $_POST['cancellation_policy'] ) . ' )';
			$new       = 'Annuleringspakket: ' . $policy['title'] . ' (€ ' . number_format( $policy['price'], 2, ',', '.' )
				. ( $onArrival ? ', NOG TE BETALEN bij aankomst)' : ', online betaald)' );
			$body['customerRemarks'] = str_replace( $old, $new, $body['customerRemarks'] );
			$args['body']            = wp_json_encode( $body );
		}
		return $args;
	}, 10, 2 );

	/* 3. Gecorrigeerde mrwpp.js opbouwen uit het originele pluginbestand. Null als het niet past. */
	function mrw_t1024_patched_js() {
		$file = WP_PLUGIN_DIR . '/mrw-parkingpro/public/js/mrwpp.js';
		$src  = is_readable( $file ) ? file_get_contents( $file ) : false;
		if ( ! $src ) {
			return null;
		}
		$edits = array(
			// Prijzen vanaf de server + hulpfunctie
			'jQuery(function($) {' =>
				'const MRW_T1024_PRICES = ' . wp_json_encode( mrw_t1024_price_map() ) . ";\n"
				. "jQuery(function($) {\n"
				. "    function getCancellationPackage() {\n"
				. "        const selected = $('input[name=\"cancellation_policy\"]:checked');\n"
				. "        const price = selected.length ? parseFloat(MRW_T1024_PRICES[selected.val()]) : 0;\n"
				. "        const title = selected.length ? $('label[for=\"' + selected.attr('id') + '\"] h3').clone().children().remove().end().text().trim() : '';\n"
				. "        return { title: title, price: Number.isFinite(price) && price > 0 ? price : 0 };\n"
				. '    }',
			// Pakketregel opnemen in de berekening
			'fees.total = fees.service + fees.xoption;// + fees.cancellation_fee;' =>
				"const mrwPackage = getCancellationPackage();\n"
				. "        if( mrwPackage.price > 0 ){\n"
				. "            fees.cancellation_fee = mrwPackage.price;\n"
				. "            feesHtml.cancellation.push({ label: `Annuleringspakket (\${mrwPackage.title})`, value: formatNumber( mrwPackage.price ) });\n"
				. "        }\n"
				. '        fees.total = fees.service + fees.xoption + fees.cancellation_fee;',
			// Opnieuw rekenen als er een ander pakket gekozen wordt
			'input[name*="extra-options"], input[name="cancellation_fee"]\', function(){' =>
				'input[name*="extra-options"], input[name="cancellation_policy"]\', function(){',
			// Actiecode: pakket meetellen i.p.v. oude vaste 6.95
			'? checkCouponCode.data.response.totalWithTax + 6.95' =>
				'? checkCouponCode.data.response.totalWithTax',
			'const totalWithDiscount = formatNumber( checkCouponCode.data.response.totalWithTax );' =>
				"calculateFees( false );\n"
				. "                checkCouponCode.data.response.totalWithTax += getCancellationPackage().price;\n"
				. '                const totalWithDiscount = formatNumber( checkCouponCode.data.response.totalWithTax );',
		);
		foreach ( $edits as $old => $new ) {
			if ( substr_count( $src, $old ) !== 1 ) {
				return null; // Pluginbestand is veranderd: niets aanpassen, origineel gebruiken.
			}
			$src = str_replace( $old, $new, $src );
		}
		// Relatieve imports werken niet vanaf een andere URL: absoluut maken.
		$jsBase = plugins_url( 'mrw-parkingpro/public/js/' );
		if ( substr_count( $src, 'from "./' ) !== 2 ) {
			return null;
		}
		$src = str_replace( 'from "./', 'from "' . $jsBase, $src );
		return "/* T-1024: aangepaste mrwpp.js via WPCode */\n" . $src;
	}

	function mrw_t1024_serve_js() {
		if ( ! isset( $_GET['mrw_t1024_js'] ) ) {
			return;
		}
		$js = mrw_t1024_patched_js();
		if ( $js === null ) {
			status_header( 404 );
			exit;
		}
		header( 'Content-Type: application/javascript; charset=UTF-8' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $js;
		exit;
	}
	// WPCode kan de snippet laden terwijl init al bezig is: dan direct uitvoeren.
	if ( did_action( 'init' ) ) {
		mrw_t1024_serve_js();
	} else {
		add_action( 'init', 'mrw_t1024_serve_js', 1 );
	}

	add_filter( 'script_loader_src', function ( $src, $handle ) {
		if ( $handle !== 'mrw-pp-script' || mrw_t1024_patched_js() === null ) {
			return $src;
		}
		$file = WP_PLUGIN_DIR . '/mrw-parkingpro/public/js/mrwpp.js';
		return add_query_arg( array( 'mrw_t1024_js' => '1', 'v' => filemtime( $file ) . '-2' ), home_url( '/' ) );
	}, 10, 2 );
}
