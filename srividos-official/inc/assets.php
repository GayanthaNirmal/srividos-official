<?php
/**
 * Stylesheet and script loading.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front end styles and scripts.
 *
 * @return void
 */
function sri_videos_enqueue_assets() {
	wp_enqueue_style(
		'sri-videos',
		sri_videos_asset_uri( 'assets/css/theme.css' ),
		array(),
		sri_videos_asset_version( 'assets/css/theme.css' )
	);

	wp_enqueue_script(
		'sri-videos',
		sri_videos_asset_uri( 'assets/js/app.js' ),
		array(),
		sri_videos_asset_version( 'assets/js/app.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_add_inline_script(
		'sri-videos',
		'window.sriVideos = ' . wp_json_encode( sri_videos_frontend_config() ) . ';',
		'before'
	);

	wp_enqueue_script(
		'sri-videos-checkout',
		sri_videos_asset_uri( 'assets/js/checkout.js' ),
		array( 'sri-videos' ),
		sri_videos_asset_version( 'assets/js/checkout.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sri_videos_enqueue_assets' );

/**
 * Apply the saved light/dark choice before the first paint.
 *
 * Runs at the very top of the head so the page never flashes the wrong theme.
 *
 * @return void
 */
function sri_videos_theme_head() {
	?>
	<script>
		try {
			var t = null;
			try { t = JSON.parse( localStorage.getItem( 'srividos:theme' ) ); } catch ( e ) {}
			if ( t !== 'dark' && t !== 'light' ) {
				t = matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light';
			}
			document.documentElement.setAttribute( 'data-theme', t );
		} catch ( e ) {}

		/* Tells the stylesheet the reveal-on-scroll script is here, so it may hide
		   the sections until they are scrolled to. Set before the first paint, and
		   only on the front end - the block editor loads the stylesheet but not the
		   script, and without this the sections would be invisible in there. */
		try {
			document.documentElement.className += ' sv-reveal';
		} catch ( e ) {}
	</script>
	<?php
}
add_action( 'wp_head', 'sri_videos_theme_head', 1 );

/**
 * Values the front end script needs.
 *
 * Printed before app.js so the script can read it synchronously. Nothing secret goes
 * in here - it is public page source.
 *
 * @return array
 */
function sri_videos_frontend_config() {
	$settings = sri_videos_settings();

	$counts     = wp_count_posts( SRI_VIDEOS_CPT );
	$video_count = $counts ? (int) $counts->publish : 0;

	$methods = array();

	foreach (
		array(
			'card'   => array( 'methods_card', __( 'Card payment', 'sri-videos' ), __( 'Visa, Mastercard or Amex', 'sri-videos' ) ),
			'ezcash' => array( 'methods_ezcash', __( 'eZ Cash / mCash', 'sri-videos' ), __( 'Pay from your mobile reload balance', 'sri-videos' ) ),
			'bank'   => array( 'methods_bank', __( 'Bank deposit', 'sri-videos' ), __( 'Deposit and upload the slip', 'sri-videos' ) ),
		) as $id => $method
	) {
		$methods[] = array(
			'id'    => $id,
			'title' => $method[1],
			'sub'   => $method[2],
			'off'   => empty( $settings[ $method[0] ] ),
		);
	}

	$saving = ( $settings['was_price'] > $settings['price'] )
		? sri_videos_price( $settings['was_price'] - $settings['price'] )
		: '';

	$config = array(
		'restUrl'    => esc_url_raw( rest_url( SRI_VIDEOS_REST_NS . '/' ) ),
		'nonce'      => wp_create_nonce( 'wp_rest' ),
		'homeUrl'    => esc_url_raw( home_url( '/' ) ),
		'isLoggedIn' => is_user_logged_in(),
		'hasAccess'  => sri_videos_has_access(),
		'protect'    => ! empty( $settings['protect_media'] ),
		'checkout'   => array(
			'priceLabel' => sri_videos_price( $settings['price'] ),
			'wasLabel'   => ( $settings['was_price'] > $settings['price'] ) ? sri_videos_price( $settings['was_price'] ) : '',
			'savingLabel'=> $saving,
			'videoCount' => $video_count,
			'methods'    => $methods,
			'i18n'       => array(
				'unlockAll'      => __( 'Unlock all videos', 'sri-videos' ),
				'oneForAll'      => __( 'One payment opens every video in every subject.', 'sri-videos' ),
				'allAccess'      => __( 'All Access', 'sri-videos' ),
				'videos'         => __( 'videos', 'sri-videos' ),
				'discount'       => __( 'New term discount', 'sri-videos' ),
				'totalAmount'    => __( 'Total amount', 'sri-videos' ),
				'confirmUnlock'  => __( 'Confirm & unlock', 'sri-videos' ),
				'confirmPayment' => __( 'Confirm payment', 'sri-videos' ),
				'paymentDetails' => __( 'Payment details', 'sri-videos' ),
				'cardNumber'     => __( 'Card number *', 'sri-videos' ),
				'cardName'       => __( 'Cardholder name *', 'sri-videos' ),
				'namePlaceholder'=> __( 'Name on the card', 'sri-videos' ),
				'expiry'         => __( 'Expiry *', 'sri-videos' ),
				'month'          => __( 'Month', 'sri-videos' ),
				'year'           => __( 'Year', 'sri-videos' ),
				'required'       => __( 'Required', 'sri-videos' ),
				'changeMethod'   => __( 'Change payment method', 'sri-videos' ),
				'cardNote'       => __( 'Use the card the institute gave you. Nothing is charged here.', 'sri-videos' ),
				'demoNote'       => __( 'No real payment is taken.', 'sri-videos' ),
				'chooseCard'     => __( 'Please choose card payment to continue.', 'sri-videos' ),
				'unavailable'    => __( 'temporarily not available. Please use card payment.', 'sri-videos' ),
				'unavailableTag' => __( 'Unavailable', 'sri-videos' ),
				'checkFields'    => __( 'Please check the highlighted fields.', 'sri-videos' ),
				'processing'     => __( 'Processing payment...', 'sri-videos' ),
				'tryAgain'       => __( 'Try again', 'sri-videos' ),
				'declinedTitle'  => __( 'Card declined - this card is invalid.', 'sri-videos' ),
				'declinedBody'   => __( 'The payment was not authorised. Check the card and try again.', 'sri-videos' ),
				'paymentFailed'  => __( 'Payment failed - card invalid', 'sri-videos' ),
				'unlockedTitle'  => __( 'All videos unlocked', 'sri-videos' ),
				'unlockedBody'   => __( 'Every video on the site is now open on your account.', 'sri-videos' ),
				'paid'           => __( 'paid', 'sri-videos' ),
				'ending'         => __( 'card ending', 'sri-videos' ),
				'startWatching'  => __( 'Start watching', 'sri-videos' ),
				'errNumber'      => __( 'Enter a card number', 'sri-videos' ),
				'errName'        => __( 'Enter the name on the card', 'sri-videos' ),
				'errCvc'         => __( '3 - 4 digits', 'sri-videos' ),
			),
		),
		'i18n'       => array(
			'searchPlaceholder' => __( 'Search a video, subject or teacher…', 'sri-videos' ),
			'noResults'         => __( 'No video matches that search.', 'sri-videos' ),
			'searchFailed'      => __( 'Search is unavailable right now.', 'sri-videos' ),
			'protected'         => __( 'Downloading class videos is not allowed', 'sri-videos' ),
			'previewLeft'       => __( 'Free preview - %s left', 'sri-videos' ),
			'saved'             => __( 'Saved to your list', 'sri-videos' ),
			'unsaved'           => __( 'Removed from your list', 'sri-videos' ),
			'themeDark'         => __( 'Switch to dark mode', 'sri-videos' ),
			'themeLight'        => __( 'Switch to light mode', 'sri-videos' ),
			'ageNoTitle'        => __( 'Sorry, you cannot enter', 'sri-videos' ),
			'ageNoBody'         => __( 'You must be at least 18 years of age, or the age of majority in the jurisdiction you are accessing this website from, to view this content. Please close this page.', 'sri-videos' ),
			'checkoutMissing'   => __( 'Checkout is not set up yet.', 'sri-videos' ),
			'reviewCheck'       => __( 'Please add your name and a few words.', 'sri-videos' ),
			'reviewSending'     => __( 'Sending…', 'sri-videos' ),
			'reviewFailed'      => __( 'Could not send that. Please try again.', 'sri-videos' ),
		),
	);

	/**
	 * Filter the configuration handed to the front end script.
	 *
	 * @param array $config Configuration array.
	 */
	return apply_filters( 'sri_videos_frontend_config', $config );
}

/**
 * Styles for the block editor screens themselves (sidebar panels and custom blocks).
 *
 * @return void
 */
function sri_videos_enqueue_editor_assets() {
	$editor_css = 'assets/css/editor.css';

	if ( file_exists( SRI_VIDEOS_DIR . '/' . $editor_css ) ) {
		wp_enqueue_style(
			'sri-videos-editor',
			sri_videos_asset_uri( $editor_css ),
			array(),
			sri_videos_asset_version( $editor_css )
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'sri_videos_enqueue_editor_assets' );

/**
 * Preload the two fonts that are visible in the first screenful.
 *
 * theme.json registers the faces; this only tells the browser to start fetching the
 * two that the hero and body copy use before the CSS has finished parsing.
 *
 * @return void
 */
function sri_videos_preload_fonts() {
	$fonts = array(
		'assets/fonts/neuemontreal-medium.otf' => 'font/otf',
		'assets/fonts/Inter-Variable.ttf'      => 'font/ttf',
	);

	foreach ( $fonts as $path => $type ) {
		printf(
			'<link rel="preload" href="%1$s" as="font" type="%2$s" crossorigin>' . "\n",
			esc_url( sri_videos_asset_uri( $path ) ),
			esc_attr( $type )
		);
	}
}
add_action( 'wp_head', 'sri_videos_preload_fonts', 1 );

/**
 * Scripts for the subject term screens.
 *
 * @return void
 */
function sri_videos_enqueue_admin_assets() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	/* Term screens: the classic media picker. */
	if ( $screen && SRI_VIDEOS_TAX === $screen->taxonomy ) {
		wp_enqueue_media();

		wp_enqueue_script(
			'sri-videos-term',
			sri_videos_asset_uri( 'assets/js/admin-term.js' ),
			array( 'jquery' ),
			sri_videos_asset_version( 'assets/js/admin-term.js' ),
			true
		);

		wp_localize_script(
			'sri-videos-term',
			'sriVideosTerm',
			array(
				'pickTitle'  => __( 'Choose a tile video', 'sri-videos' ),
				'pickButton' => __( 'Use this video', 'sri-videos' ),
				'choose'     => __( 'Choose video', 'sri-videos' ),
				'replace'    => __( 'Replace video', 'sri-videos' ),
			)
		);

		wp_enqueue_style(
			'sri-videos-editor',
			sri_videos_asset_uri( 'assets/css/editor.css' ),
			array(),
			sri_videos_asset_version( 'assets/css/editor.css' )
		);
	}

	/* The Videos list: the rank box in each row saves itself. */
	if ( $screen && 'edit' === $screen->base && SRI_VIDEOS_CPT === $screen->post_type ) {
		wp_enqueue_style(
			'sri-videos-editor',
			sri_videos_asset_uri( 'assets/css/editor.css' ),
			array(),
			sri_videos_asset_version( 'assets/css/editor.css' )
		);

		wp_enqueue_script(
			'sri-videos-rank',
			sri_videos_asset_uri( 'assets/js/admin-rank.js' ),
			array(),
			sri_videos_asset_version( 'assets/js/admin-rank.js' ),
			true
		);

		wp_add_inline_script(
			'sri-videos-rank',
			'window.sriVideosRank = ' . wp_json_encode(
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'sri_videos_rank' ),
					'saving'  => __( 'Saving…', 'sri-videos' ),
					'saved'   => __( 'Saved', 'sri-videos' ),
					'failed'  => __( 'Not saved', 'sri-videos' ),
				)
			) . ';',
			'before'
		);
	}
}
add_action( 'admin_enqueue_scripts', 'sri_videos_enqueue_admin_assets' );

/**
 * The block editor sidebar panels for videos.
 *
 * @return void
 */
function sri_videos_enqueue_block_editor_panels() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ! $screen || ! in_array( $screen->post_type, array( SRI_VIDEOS_CPT, SRI_VIDEOS_REVIEW_CPT, SRI_VIDEOS_MEMBER_CPT ), true ) ) {
		return;
	}

	wp_enqueue_script(
		'sri-videos-editor-panels',
		sri_videos_asset_uri( 'assets/js/editor.js' ),
		array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n', 'wp-block-editor', 'wp-editor' ),
		sri_videos_asset_version( 'assets/js/editor.js' ),
		true
	);

	wp_add_inline_script(
		'sri-videos-editor-panels',
		'window.sriVideosEditor = ' . wp_json_encode(
			array(
				'postType'   => SRI_VIDEOS_CPT,
				'reviewType' => SRI_VIDEOS_REVIEW_CPT,
				'memberType' => SRI_VIDEOS_MEMBER_CPT,
			)
		) . ';',
		'before'
	);

	wp_set_script_translations( 'sri-videos-editor-panels', 'sri-videos', SRI_VIDEOS_DIR . '/languages' );
}
add_action( 'enqueue_block_editor_assets', 'sri_videos_enqueue_block_editor_panels' );
