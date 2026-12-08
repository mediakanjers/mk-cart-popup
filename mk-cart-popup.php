<?php
/**
 * Plugin Name:  MK Cart Popup & Checkout
 * Description:  Slide-in cart drawer, checkout builder, customer account mini-app (orders, wishlist, returns, notifications) and abandoned-cart recovery for WooCommerce — all in one plugin.
 * Version:      1.17.1
 * Author:       Mediakanjers
 * Author URI:   https://mediakanjers.nl
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain:  mk-cart-popup
 *
 * Configuration: WooCommerce → Cart Popup in wp-admin.
 * Advanced overrides: apply the 'mkcp_config' filter in your theme's functions.php.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'MKCP_PATH', plugin_dir_path( __FILE__ ) );
define( 'MKCP_URL',  plugin_dir_url( __FILE__ ) );
define( 'MKCP_VER',  '1.17.1' );

// Ondergrens (px) voor de drawer-breedte: gedeeld door de winkelier-instelling
// (admin/settings.php + de clamp in config.php), de sleepgreep-template
// (aria-valuemin) en de sleeplogica in cart-popup.js — die leest 'm uit het
// data-min-width-attribuut van de greep, zodat deze waarde op precies één
// plek staat i.p.v. op vier plekken los hardgecodeerd.
define( 'MKCP_RESIZE_MIN_WIDTH', 360 );

// URL to the update manifest on GitHub (raw main branch).
// Change this when you move the repo to a different organisation or name.
define( 'MKCP_UPDATER_URL', 'https://raw.githubusercontent.com/mediakanjers/mk-cart-popup/main/mk-cart-popup-update.json' );

// Zelfde, maar voor het pre-release-kanaal. Wordt alleen geraadpleegd voor
// sites waarvan de licentie 'prerelease' toegang heeft (zie license.php).
// Wijst bewust naar de aparte 'pre-release'-branch i.p.v. main: main is
// gereserveerd voor échte (stabiele) releases, bèta's gaan via pre-release.
define( 'MKCP_UPDATER_BETA_URL', 'https://raw.githubusercontent.com/mediakanjers/mk-cart-popup/pre-release/mk-cart-popup-update-beta.json' );


// ── Geen cache op eigen AJAX-endpoints ──────────────────────────────────────
//
// WooCommerce's eigen wc-ajax-endpoints sturen hun antwoord altijd met
// wc_nocache_headers() (class-wc-ajax.php); onze eigen admin-ajax.php-acties
// (mkcp_remove_item, mkcp_update_qty, mkcp_apply_coupon, alle account-acties,
// enz. — ~40 in totaal, verspreid over meerdere bestanden) deden dat nooit.
// WordPress' eigen admin-ajax.php stuurt daar zelf ook geen cache-headers bij,
// dus zonder dit kan een hosting-cache/CDN die (per ongeluk of expres) ook
// AJAX-verzoeken cachet, hetzelfde antwoord (bv. "product verwijderd") aan
// een andere bezoeker teruggeven. Eén centrale hook i.p.v. elke los
// geregistreerde actie apart aanpassen — dekt ook toekomstige mkcp_-acties
// automatisch mee.
add_action( 'init', function() {
    if ( ! wp_doing_ajax() ) return;
    $action = sanitize_key( wp_unslash( $_REQUEST['action'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( strpos( $action, 'mkcp_' ) === 0 && function_exists( 'wc_nocache_headers' ) ) {
        wc_nocache_headers();
    }
}, 1 );

// WP Rocket heeft, los van zijn normale paginacache, nóg een eigen, specifiek
// mechanisme: bij een LEGE winkelwagen bewaart het de respons van
// ?wc-ajax=get_refreshed_fragments zelf als transient in de database, en
// geeft die bij elk volgend verzoek terug — ongeacht wat er intussen met de
// instellingen is gebeurd, en ongeacht de nocache-headers hierboven (die
// alleen een reverse-proxy/CDN kunnen tegenhouden, niet WP Rocket's eigen
// interne database-opslag). Dit is precies de oorzaak van de lege/
// verouderde pop-up-tekst bij een lege winkelwagen: WP Rocket's eigen
// documentatie bevestigt dit gedrag en het officiële filter om het uit te
// schakelen (zie WP Rocket's eigen compatibiliteits-helper op GitHub:
// wp-media/wp-rocket-helpers → wp-rocket-compat-wc-cart-fragments).
add_filter( 'rocket_cache_wc_empty_cart', '__return_false' );

// ── HPOS-compatibiliteit declareren ─────────────────────────────────────────
//
// De plugin was al functioneel HPOS-correct (overal $order->update_meta_data()
// /save(), dubbele hooks voor classic én HPOS-orderlijsten) maar declareerde
// dat nergens, waardoor WooCommerce 'm onterecht als "niet getest" toonde.
// Moet op before_woocommerce_init draaien — ongeacht of WooCommerce op dít
// moment (bij het laden van deze plugin) al actief is, want dat is precies
// waar dit hook-moment voor bestaat.
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__ );
    }
} );

require_once MKCP_PATH . 'includes/rate-limit.php';
require_once MKCP_PATH . 'license.php';
require_once MKCP_PATH . 'config.php';
require_once MKCP_PATH . 'updater/updater.php';

require_once MKCP_PATH . 'admin/checkout-settings.php';

if ( is_admin() ) {
    require_once MKCP_PATH . 'admin/onboarding.php';
    require_once MKCP_PATH . 'admin/settings.php';
}

require_once MKCP_PATH . 'includes/checkout-frontend.php';
require_once MKCP_PATH . 'includes/account-db.php';
require_once MKCP_PATH . 'includes/account-frontend.php';
require_once MKCP_PATH . 'includes/account-profile.php';
require_once MKCP_PATH . 'includes/checkout-address-picker.php';
require_once MKCP_PATH . 'includes/account-orders.php';
require_once MKCP_PATH . 'includes/account-notifications.php';
require_once MKCP_PATH . 'includes/account-returns.php';
require_once MKCP_PATH . 'includes/account-reviews.php';
require_once MKCP_PATH . 'includes/account-gdpr.php';
require_once MKCP_PATH . 'includes/account-wishlist.php';
require_once MKCP_PATH . 'includes/account-admin.php';
require_once MKCP_PATH . 'includes/wishlist-icon.php';
require_once MKCP_PATH . 'includes/abandoned-cart.php';
require_once MKCP_PATH . 'includes/trust-badge-google.php';
require_once MKCP_PATH . 'includes/pdf-documents.php';
require_once MKCP_PATH . 'includes/delivery-date.php';
require_once MKCP_PATH . 'includes/pickup.php';
require_once MKCP_PATH . 'includes/pickup-ready.php';
require_once MKCP_PATH . 'includes/price-visibility.php';
require_once MKCP_PATH . 'includes/thankyou.php';
require_once MKCP_PATH . 'includes/shipping-choice.php';
require_once MKCP_PATH . 'includes/popup-setup.php';

register_deactivation_hook( __FILE__, function() {
    wp_clear_scheduled_hook( 'mkcp_ac_cron' );
    wp_clear_scheduled_hook( 'mkcp_account_wishlist_price_check' );
    wp_clear_scheduled_hook( 'mkcp_account_notifications_cleanup' );
} );

// Eenmalige vlag voor de onboarding-tour — admin/settings.php leest 'm bij de
// eerstvolgende load van de instellingenpagina en verwijdert 'm meteen weer
// (zie mkcp_show_onboarding daar), zodat de tour maar één keer automatisch
// start, direct na de allereerste activatie.
register_activation_hook( __FILE__, function() {
    update_option( 'mkcp_show_onboarding', 1 );
} );

// Auto-load child theme scaffold hooks if they exist.
add_action( 'plugins_loaded', function() {
    $dir = get_stylesheet_directory() . '/mk-cart-popup';
    foreach ( [ 'cart-hooks.php', 'checkout-hooks.php' ] as $file ) {
        $path = $dir . '/' . $file;
        if ( file_exists( $path ) ) {
            require_once $path;
        }
    }
}, 20 );


// ── Template resolver ─────────────────────────────────────────────────────────
//
// Themes can override the popup template by placing a file at:
//   child-theme/mk-cart-popup/cart-popup.php
//
// The plugin template is used as fallback when no theme override exists.

function mkcp_get_template_path() {
    $override = locate_template( 'mk-cart-popup/cart-popup.php' );
    return $override ?: MKCP_PATH . 'templates/cart-popup.php';
}


// ── WooCommerce guard ─────────────────────────────────────────────────────────

add_action( 'admin_notices', function() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        echo '<div class="notice notice-error"><p>'
            . '<strong>MK Cart Popup</strong> vereist WooCommerce. Activeer WooCommerce om de plugin te gebruiken.'
            . '</p></div>';
    }
} );

function mkcp_woocommerce_active() {
    return class_exists( 'WooCommerce' );
}


// ── Enqueue checkout CSS ───────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', function() {
    if ( ! mkcp_woocommerce_active() || ! is_checkout() ) return;
    if ( ! mkcp_is_enabled() ) return;
    if ( ! mkcp_license_has( 'premium' ) ) return;

    $cfg = mkcp_checkout_config();
    if ( empty( $cfg['checkout_enabled'] ) ) return;

    wp_enqueue_style(
        'mk-cart-popup-checkout',
        MKCP_URL . 'assets/checkout.css',
        [],
        MKCP_VER
    );

    // Eigen kleuren (Instellingen → Styling) — zelfde mechanisme als bij de
    // winkelwagen-popup hieronder. checkout.css leunt voor de meeste tekst-/
    // achtergrondkleuren op dezelfde --mkcp-*-variabelen als cart-popup.css;
    // zonder dit eigen blok kwam de override hier toevallig alleen binnen als
    // de popup-CSS's :root-override toevallig ná deze stylesheet in de <head>
    // terechtkwam — expliciet dus betrouwbaarder dan op die laadvolgorde leunen.
    if ( mkcp_license_has( 'premium' ) ) {
        $style_cfg = mkcp_config();
        wp_add_inline_style( 'mk-cart-popup-checkout', mkcp_style_inline_css( $style_cfg ) );
        if ( ! empty( $style_cfg['style_dark_mode_enabled'] ) ) {
            wp_add_inline_style( 'mk-cart-popup-checkout', mkcp_style_inline_css_dark( $style_cfg ) );
        }

        // Hover + zwevend-paneel-gedrag voor de staffelprijs-badge (zie
        // mkcp_build_price_adjustment_badge_html()) — puur progressive
        // enhancement, badge zelf werkt ook zonder dit script.
        if ( ! empty( $style_cfg['price_adjustment_indicator'] ) ) {
            wp_enqueue_script(
                'mk-cart-popup-price-adjustment',
                MKCP_URL . 'assets/price-adjustment.js',
                [],
                MKCP_VER,
                true
            );
        }
    }

    // Auto-enqueue child theme checkout CSS overrides.
    $override_file = get_stylesheet_directory() . '/mk-cart-popup/checkout.css';
    if ( file_exists( $override_file ) ) {
        wp_enqueue_style(
            'mk-cart-popup-checkout-theme',
            get_stylesheet_directory_uri() . '/mk-cart-popup/checkout.css',
            [ 'mk-cart-popup-checkout' ],
            (string) filemtime( $override_file )
        );
    }

    // Auto-enqueue child theme checkout JS overrides — deliberately exempted
    // from the "Theme JS uitschakelen" sweep (checkout-frontend.php) so this
    // is always a safe place for a developer to add checkout JS.
    $override_js = get_stylesheet_directory() . '/mk-cart-popup/checkout.js';
    if ( file_exists( $override_js ) ) {
        wp_enqueue_script(
            'mk-cart-popup-checkout-theme',
            get_stylesheet_directory_uri() . '/mk-cart-popup/checkout.js',
            [ 'jquery' ],
            (string) filemtime( $override_js ),
            true
        );
    }
} );


// ── Enqueue: gast-e-mailadres vastleggen voor verlaten-winkelwagen-mails ───────

add_action( 'wp_enqueue_scripts', function() {
    if ( ! mkcp_woocommerce_active() || ! is_checkout() || is_user_logged_in() ) return;
    if ( is_wc_endpoint_url( 'order-received' ) ) return;
    if ( ! mkcp_is_enabled() ) return;
    if ( ! mkcp_license_has( 'premium' ) ) return;

    $config = mkcp_config();
    if ( empty( $config['abandoned_cart_enabled'] ) ) return;

    wp_enqueue_script(
        'mk-cart-popup-abandoned-cart',
        MKCP_URL . 'assets/abandoned-cart.js',
        [ 'jquery' ],
        MKCP_VER,
        true
    );

    wp_localize_script( 'mk-cart-popup-abandoned-cart', 'mkcp_ac_params', [
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'mkcp_ac_guest_email' ),
    ] );
} );


// ── Enqueue styles + script ────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', function() {
    if ( ! mkcp_woocommerce_active() || ! mkcp_is_enabled() || is_cart() ) return;
    if ( ! mkcp_license_has( 'basic' ) ) return;

    wp_enqueue_style(
        'mk-cart-popup',
        MKCP_URL . 'assets/cart-popup.css',
        [],
        MKCP_VER
    );

    // Eigen kleuren/breedte (Instellingen → Styling) — premium. Ná de eigen
    // CSS geladen zodat het de :root-defaults daarin overschrijft; een
    // eventuele child-theme override (hieronder) laadt weer ná dit blok en
    // wint dus terecht van beide.
    if ( mkcp_license_has( 'premium' ) ) {
        $style_cfg = mkcp_config();
        wp_add_inline_style( 'mk-cart-popup', mkcp_style_inline_css( $style_cfg ) );
        if ( ! empty( $style_cfg['style_dark_mode_enabled'] ) ) {
            wp_add_inline_style( 'mk-cart-popup', mkcp_style_inline_css_dark( $style_cfg ) );
        }
    }

    // Auto-enqueue child theme CSS overrides — blijft altijd geladen, ook op
    // de login-pagina (zie hieronder): dat kan bv. ook merkkleuren buiten de
    // popup om overschrijven, en de bestandsgrootte is verwaarloosbaar.
    $override_file = get_stylesheet_directory() . '/mk-cart-popup/style.css';
    if ( file_exists( $override_file ) ) {
        wp_enqueue_style(
            'mk-cart-popup-theme',
            get_stylesheet_directory_uri() . '/mk-cart-popup/style.css',
            [ 'mk-cart-popup' ],
            (string) filemtime( $override_file ) // auto-bust cache on file save
        );
    }

    // Het distraction-free login-/registratie-/wachtwoord-vergeten-scherm
    // heeft helemaal geen add-to-cart-flow — alleen de CSS hierboven (de
    // gedeelde --mkcp-*-tokens waar account-login.scss op leunt, zie het
    // bestandskop daar) is nodig, niet de interactieve popup-drawer zelf.
    // Zelfde uitzonderingsgedachte als mkcp_is_distraction_free_checkout()
    // elders in dit bestand.
    if ( function_exists( 'mkcp_account_login_should_style' ) && mkcp_account_login_should_style() ) return;

    wp_enqueue_script(
        'mk-cart-popup',
        MKCP_URL . 'assets/cart-popup.js',
        [ 'jquery', 'wc-add-to-cart', 'wc-cart-fragments' ],
        MKCP_VER,
        true
    );

    $config = mkcp_config();

    // Hover + zwevend-paneel-gedrag voor de staffelprijs-badge (zie
    // mkcp_build_price_adjustment_badge_html()) — puur progressive
    // enhancement, badge zelf werkt ook zonder dit script. Zelfde bestand als
    // bij checkout (zie enqueue-blok hierboven), onafhankelijk geladen omdat
    // dit een los wp_enqueue_scripts-haakje is.
    if ( ! empty( $config['price_adjustment_indicator'] ) ) {
        wp_enqueue_script(
            'mk-cart-popup-price-adjustment',
            MKCP_URL . 'assets/price-adjustment.js',
            [],
            MKCP_VER,
            true
        );
    }

    // Mobiele app-ervaring (Instellingen → Styling, premium): bottom-sheet-drag,
    // swipe-to-remove en haptics. Alleen geladen als de toggle aanstaat.
    if ( mkcp_license_has( 'premium' ) && ! empty( $config['mobile_app_experience'] ) ) {
        wp_enqueue_script(
            'mk-cart-popup-mobile',
            MKCP_URL . 'assets/cart-popup-mobile.js',
            [ 'jquery', 'mk-cart-popup' ],
            MKCP_VER,
            true
        );
    }

    // Auto-enqueue child theme JS overrides.
    $override_js = get_stylesheet_directory() . '/mk-cart-popup/script.js';
    if ( file_exists( $override_js ) ) {
        wp_enqueue_script(
            'mk-cart-popup-theme',
            get_stylesheet_directory_uri() . '/mk-cart-popup/script.js',
            [ 'jquery', 'mk-cart-popup' ],
            (string) filemtime( $override_js ),
            true
        );
    }

    wp_localize_script( 'mk-cart-popup', 'mkcp_params', [
        'ajax_url'     => admin_url( 'admin-ajax.php' ),
        'nonce'        => wp_create_nonce( 'mkcp_nonce' ),
        'version'      => MKCP_VER,
        'license_tier' => mkcp_license_tier(),
        'btw_split'    => ! empty( $config['btw_split'] ) ? '1' : '0',
        'mobile_app'   => ( mkcp_license_has( 'premium' ) && ! empty( $config['mobile_app_experience'] ) ) ? '1' : '0',
        'analytics'           => ! empty( $config['analytics_enabled'] ) ? '1' : '0',
        'analytics_wc_stats'  => ! empty( $config['analytics_wc_stats'] ) ? '1' : '0',
        'analytics_debug'     => ( ! empty( $config['analytics_debug'] ) && current_user_can( 'manage_options' ) ) ? '1' : '0',
        'shipping_threshold'  => (string) mkcp_get_free_shipping_threshold(),
        'min_order'    => (string) ( (float) ( $config['min_order_amount'] ?? 0 ) ),
        'undo_timeout'    => 5000,
        'cart_url'        => wc_get_cart_url(),
        'save_for_later'       => ! empty( $config['save_for_later'] ) ? '1' : '0',
        // "Bewaar voor later" leeft in localStorage, dus een item dat werd
        // bewaard terwijl prijzen nog zichtbaar waren houdt anders zijn oude
        // prijs vast, ook nadat de winkelier prijzen is gaan verbergen — deze
        // vlag laat renderSavedItems() dat bedrag ook dán nog weglaten.
        'price_item_visible'   => ( function_exists( 'mkcp_price_flags_popup' ) ? mkcp_price_flags_popup()['item'] : true ) ? '1' : '0',
        'stock_indicator'      => ! empty( $config['stock_indicator'] ) ? '1' : '0',
        'cart_icon_selector'   => sanitize_text_field( $config['cart_icon_selector']  ?? '' ),
        'cart_badge_position'  => sanitize_text_field( $config['cart_badge_position'] ?? 'top-right' ),
        'cart_count_badge_enabled'  => ! empty( $config['cart_count_badge_enabled'] ) ? '1' : '0',
        'cart_count_badge_selector' => sanitize_text_field( $config['cart_count_badge_selector']  ?? '' ),
        'cart_count_badge_position' => sanitize_text_field( $config['cart_count_badge_position'] ?? 'top-right' ),
        'cart_count_badge_color'    => sanitize_hex_color( $config['cart_count_badge_color'] ?? '' ) ?: '',
        'save_cart_url'        => ! empty( $config['save_cart_url'] ) ? '1' : '0',
        'save_cart_email'      => ! empty( $config['save_cart_email'] ) ? '1' : '0',
    ] );
} );


// ── Render popup HTML in wp_footer ────────────────────────────────────────────

add_action( 'wp_footer', function() {
    if ( ! mkcp_woocommerce_active() || ! mkcp_is_enabled() || is_cart() || mkcp_is_distraction_free_checkout() ) return;
    // Distraction-free login-/registratie-/wachtwoord-vergeten-scherm heeft
    // zelf geen enkele add-to-cart-flow — de hele popup-drawer (en al zijn
    // JS/AJAX-gedrag) is daar dode gewicht. Zelfde uitzonderingspatroon als
    // mkcp_is_distraction_free_checkout() hierboven.
    if ( function_exists( 'mkcp_account_login_should_style' ) && mkcp_account_login_should_style() ) return;
    if ( ! mkcp_license_has( 'basic' ) ) return;
    include mkcp_get_template_path();
}, 5 );


// ── Render peek-tab in wp_footer (mobiele app-ervaring, premium) ───────────────
//
// Bewust GEEN onderdeel van templates/cart-popup.php: dat bestand is ook de
// waarde van de #mk-cart-popup-fragment (regel hieronder) — als de peek-tab
// daarin zou zitten, zou elke fragment-refresh (add/verwijder/aantal-
// wijziging) 'm dupliceren, want replaceWith() vervangt alleen de oude
// #mk-cart-popup-node, niet een losstaande sibling. In plaats daarvan wordt
// de teller na elke fragment-refresh puur via JS bijgewerkt (zelfde patroon
// als de bestaande thema-cart-icoon-badge, zie updateCartCountBadge() in
// cart-popup.js) — de knop zelf wordt dus maar één keer per paginalaad
// gerenderd.
add_action( 'wp_footer', function() {
    if ( ! mkcp_woocommerce_active() || ! mkcp_is_enabled() || is_cart() || mkcp_is_distraction_free_checkout() ) return;
    if ( ! mkcp_license_has( 'premium' ) ) return;
    // De Account-omgeving (/mijn-account/) heeft al haar eigen vaste bottom-
    // nav én een eigen winkelwagen-icoontje in de topbar — deze losse,
    // sitebrede peek-tab wist daar niets van (rendert altijd via wp_footer,
    // ongeacht pagina) en ging op een kort scherm precies over die bottom-
    // nav heen hangen. Op de Account-pagina is de peek-tab overbodig
    // (dubbelop met het topbar-icoontje) én de bron van het overlap-
    // probleem, dus hier bewust uitgezet.
    //
    // is_account_page() ALLEEN is niet genoeg (en mkcp_account_is_active()
    // ALLEEN ook niet) — de eerste is ook true voor de normale WooCommerce-
    // "Mijn account", de tweede zegt alleen iets over of de functie
    // aanstaat, niet of we op die pagina zitten. Zelfde gecombineerde check
    // als overal elders waar de Account-template wordt herkend (zie
    // includes/account-frontend.php).
    if ( function_exists( 'is_account_page' ) && is_account_page()
        && function_exists( 'mkcp_account_is_active' ) && mkcp_account_is_active() ) return;

    $config = mkcp_config();
    if ( empty( $config['mobile_app_experience'] ) ) return;

    $cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    ?>
    <button type="button" id="mkcp-peek" class="mkcp-peek mkcp-open" data-cart-count="<?php echo (int) $cart_count; ?>" <?php echo $cart_count > 0 ? '' : 'hidden'; ?>>
        <span class="mkcp-peek__handle" aria-hidden="true"></span>
        <span class="mkcp-peek__row">
            <span class="mkcp-peek__icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                <span class="mkcp-peek__count js-mkcp-peek-count"><?php echo (int) $cart_count; ?></span>
            </span>
            <span class="mkcp-peek__label">Bekijk winkelwagen</span>
        </span>
    </button>
    <?php
}, 6 );


// ── WooCommerce fragment: auto-refresh popup on every cart change ──────────────
//
// Bewust NIET onder de sleutel '#mk-cart-popup' (de echte, live drawer) —
// WooCommerce's eigen add-to-cart.js verwerkt élke fragment-sleutel blind
// (AddToCartHandler.prototype.updateFragments: block()/fadeTo(400ms)/
// replaceWith() voor ALLE keys, niet alleen de eigen mini-cart-widgets).
// Onze eigen wp_enqueue_script-dependency op 'wc-add-to-cart' zorgt dat dát
// script eerder bindt aan de 'added_to_cart'-event dan cart-popup.js, dus
// WooCommerce's eigen (a)synchrone block/replace-cyclus botst met onze
// eigen applyFragments() — met als gevolg dat #mk-cart-popup soms na een
// add-to-cart-vanaf-een-archiefpagina helemaal uit de DOM verdwijnt (en de
// scroll-lock die openPopup() erna nog wél zet, blijft dan voor altijd
// hangen). Een neutrale, nooit als los element bestaande sleutel voorkomt
// dat WooCommerce's eigen script de live drawer ooit aanraakt — alleen
// cart-popup.js zelf leest 'm uit (zie applyFragments() in cart-popup.js).
add_filter( 'woocommerce_add_to_cart_fragments', function( $fragments ) {
    if ( ! mkcp_woocommerce_active() || ! mkcp_is_enabled() || is_cart() || mkcp_is_distraction_free_checkout() ) return $fragments;
    if ( function_exists( 'mkcp_account_login_should_style' ) && mkcp_account_login_should_style() ) return $fragments;
    if ( ! mkcp_license_has( 'basic' ) ) return $fragments;
    // Dit filter draait ook tijdens WooCommerce's EIGEN, passieve
    // ?wc-ajax=get_refreshed_fragments-cyclus (cart-fragments.min.js, op elke
    // paginalaad, zonder dat er iets aan de winkelwagen wijzigt) — dat
    // verzoek bootstrapt WordPress zonder ooit de 'wp'-hook te vuren (zelfde
    // reden als bij de checkout-sweep elders in dit bestand), dus de 'wp'-
    // hook hieronder bij mkcp_force_recalc_for_price_adjustment_indicator()
    // mist 'm. Zonder deze extra aanroep hier overschreef die ververste
    // fragment de correct gerenderde pop-up (met staffelprijs) een fractie
    // van een seconde na de eerste, wél-correcte paginalaad weer met de
    // basisprijs — vandaar "laadt wel goed, maar verdwijnt meteen weer".
    mkcp_force_recalc_for_price_adjustment_indicator();
    ob_start();
    include mkcp_get_template_path();
    $fragments['#mkcp-popup-refresh'] = ob_get_clean();
    return $fragments;
} );


// ── AJAX: eigen instellingen-tekst altijd cache-proof verversen ────────────────
//
// De door de winkelier ingestelde tekst (titel, knoplabels, kop- en
// hulpteksten) kan op hostingomgevingen met moeilijk te doorgronden of
// verkeerd ingestelde caching (pagina-cache, CDN/edge-cache, reverse proxy —
// niet onder controle van deze plugin) soms een verouderde momentopname
// tonen: de klant ziet dan een oudere versie dan wat er daadwerkelijk is
// opgeslagen. In plaats van voor élke mogelijke hostingconfiguratie apart te
// moeten uitzoeken wát daar precies gebeurt, dwingt dit ene, generieke
// endpoint de boel altijd zelf recht — voor elk onderdeel van de plugin dat
// 'm gebruikt (zie mkcpApplyFreshText() in assets/cart-popup.js en
// includes/checkout-frontend.php): bij elke paginalaad met een cache-buster
// opgehaald, en de teruggekregen tekst overschrijft de DOM rechtstreeks,
// ongeacht of de omliggende HTML zelf vers was.
//
// Alleen tekstvelden die ALTIJD een waarde moeten hebben zitten in de
// $fields-lijst hieronder (nooit legitiem leeg) — velden die bewust leeg mogen
// zijn (bv. een optionele hulptekst, of "leeg = WooCommerce's eigen
// standaardtekst gebruiken") horen hier niet in: daar zou leeg juist de
// correcte, bewuste staat kunnen zijn, geen cache-mankement.
add_action( 'wp_ajax_mkcp_get_text_config',        'mkcp_ajax_get_text_config' );
add_action( 'wp_ajax_nopriv_mkcp_get_text_config', 'mkcp_ajax_get_text_config' );

function mkcp_ajax_get_text_config() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );
    nocache_headers();

    $context = sanitize_key( $_POST['context'] ?? 'popup' );

    switch ( $context ) {
        case 'checkout':
            $cfg    = function_exists( 'mkcp_checkout_config' ) ? mkcp_checkout_config() : [];
            $fields = [ 'ssl_badge_text', 'checkout_crosssell_title', 'delivery_date_label' ];
            break;

        case 'thankyou':
            // 'thankyou_heading_template' bewust NIET hier: die bevat een
            // {voornaam}-plaatshouder die alleen serverzijde (met de echte
            // klantnaam) ingevuld wordt — een blinde cliëntzijdige overschrijving
            // zou de gepersonaliseerde begroeting laten terugvallen naar de
            // letterlijke, niet-ingevulde sjabloontekst.
            $cfg    = function_exists( 'mkcp_checkout_config' ) ? mkcp_checkout_config() : [];
            $fields = [ 'thankyou_crosssell_title' ];
            break;

        case 'popup':
        default:
            $cfg    = mkcp_config();
            $fields = [ 'title', 'btn_checkout', 'col_product', 'col_total', 'empty_heading', 'empty_button' ];
            break;
    }

    // Enkele van de velden hierboven mogen in de database best leeg staan —
    // de bijbehorende template valt in dat geval zelf terug op een vaste
    // standaardtekst (?: in includes/checkout-frontend.php resp. includes/
    // thankyou.php). Dit endpoint moet daarom dezelfde, al VOLLEDIG
    // UITGEREKENDE weergavetekst teruggeven, nooit de ruwe, mogelijk lege
    // opgeslagen waarde — anders zou een cliëntzijdige toepassing een eerder
    // getoonde titel niet meer naar "leeg, dus terug naar standaardtekst"
    // kunnen corrigeren (de JS-kant behandelt elke teruggegeven waarde,
    // leeg of niet, inmiddels als de definitieve weergavetekst).
    $fallbacks = [
        'ssl_badge_text'           => __( 'SSL-versleuteling', 'mk-cart-popup' ),
        'delivery_date_label'      => __( 'Gewenste bezorgdatum', 'mk-cart-popup' ),
        'checkout_crosssell_title' => __( 'Misschien ook interessant?', 'mk-cart-popup' ),
        'thankyou_crosssell_title' => __( 'Misschien voor je volgende bestelling?', 'mk-cart-popup' ),
    ];

    $out = [];
    foreach ( $fields as $key ) {
        $value = (string) ( $cfg[ $key ] ?? '' );
        $out[ $key ] = ( '' === $value && isset( $fallbacks[ $key ] ) ) ? $fallbacks[ $key ] : $value;
    }

    wp_send_json_success( $out );
}


// ── Altijd WooCommerce's eigen cart/cart-item-data.php-sjabloon gebruiken ──────
//
// Dit kleine deelsjabloon (variatie-attributen zoals "Kleur: Rood" onder een
// winkelwagenregel) wordt door wc_get_formatted_cart_item_data() gebruikt in
// zowel de pop-up als het besteloverzicht op de checkout — allebei met eigen
// CSS Grid-opmaak (zie .mk-cart-popup__item-info .variation in cart-popup.
// scss) die ervan uitgaat dat elke <dt>/<dd>-paar een los grid-"rijtje" is.
// Sommige (child-)thema's hebben nog een eigen kopie van dit sjabloon van
// vóór WooCommerce 3.0 (vaak met een overbodige <br> ná elke <dd>, een relikwie
// van de oude, niet-grid winkelwagenpagina-opmaak) — zo'n extra element
// verstoort het grid en zet het label los van de waarde op een eigen regel.
// Omdat de plugin dit deelsjabloon toch altijd zelf stileert, is een
// thema-override hier nooit gewenst: altijd WooCommerce's eigen, schone
// standaardversie gebruiken, ongeacht licentie of andere instellingen.
add_filter( 'woocommerce_locate_template', function( $template, $template_name, $template_path, $default_path = '' ) {
    if ( 'cart/cart-item-data.php' !== $template_name ) return $template;

    $child_dir  = wp_normalize_path( get_stylesheet_directory() );
    $parent_dir = wp_normalize_path( get_template_directory() );
    $normalized = wp_normalize_path( (string) $template );

    if ( strpos( $normalized, $child_dir ) === false && strpos( $normalized, $parent_dir ) === false ) {
        return $template; // geen thema-override actief, niets te doen
    }

    if ( ! $default_path && function_exists( 'WC' ) ) {
        $default_path = WC()->plugin_path() . '/templates/';
    }
    return $default_path ? $default_path . $template_name : $template;
}, 10, 4 );


// ── Redirect /cart to configured URL ──────────────────────────────────────────

add_action( 'template_redirect', function() {
    if ( ! mkcp_woocommerce_active() || ! mkcp_is_enabled() ) return;
    $config = mkcp_config();
    if ( empty( $config['redirect_cart'] ) ) return;
    if ( is_cart() ) {
        $url = ! empty( $config['redirect_cart_url'] ) ? $config['redirect_cart_url'] : home_url( '/' );
        wp_safe_redirect( esc_url_raw( $url ) );
        exit;
    }
} );


// ── Beveiliging: rate limit op add-to-cart tegen flood-aanvallen ───────────────
//
// woocommerce_add_to_cart_validation vuurt bij ELKE manier waarop een product
// wordt toegevoegd (popup, productpagina, blocks/Store API, en ook de eigen
// mkcp_add_to_cart_validated()-helper hieronder die zelf weer wordt gebruikt
// door "opnieuw bestellen" en wishlist → winkelwagen) — dus één hook dekt
// alle kanalen tegelijk.
add_filter( 'woocommerce_add_to_cart_validation', function( $passed ) {
    if ( ! $passed ) return $passed; // al afgekeurd door een eerdere check
    if ( ! mkcp_rate_limit_guard( 'add_to_cart', 30, 60 ) ) {
        wc_add_notice( __( 'Je doet dit te snel achter elkaar. Probeer het over een minuutje opnieuw.', 'mk-cart-popup' ), 'error' );
        return false;
    }
    return $passed;
}, 20 );


// ── Fix: variabele producten met een "Elke"-attribuut via wc-ajax=add_to_cart ──
//
// Root cause (uitgezocht 2026-08-06, na een screenshot van "Gelegenheid,
// Ontvanger, Kleur en Stijl zijn vereiste velden" ondanks alle 6 dropdowns
// zichtbaar ingevuld): dit is GEEN vervolg van de eerdere .disabled-race-
// conditionfix (beta.26) — het is een losstaande, structurele beperking van
// WooCommerce's EIGEN wc-ajax=add_to_cart-endpoint (WC_AJAX::add_to_cart(),
// class-wc-ajax.php), die dit plugin via wcAjaxUrl gebruikt voor élke
// form.cart-submit, inclusief die van de single-productpagina zelf.
//
// Bij een variatie waar één of meer attributen op "Elke" staan (geen vaste
// waarde per variatie — hier bv. Gelegenheid/Ontvanger/Kleur/Stijl, want de
// 24 variaties verschillen alleen op prijsklasse+vaas) bouwt WC_AJAX::
// add_to_cart() de $variation-array UITSLUITEND uit $product->
// get_variation_attributes() — de eigen opgeslagen data van de variatie zelf
// (dus lege strings voor "Elke"-attributen). Het negeert daarbij volledig
// wat de klant in de attribute_pa_*-dropdowns heeft gekozen, óók al staat
// dat gewoon in de POST (form.serialize() stuurt dat wél mee). WC_Cart::
// add_to_cart() ziet vervolgens voor die "Elke"-attributen geen enkele
// waarde (niet in de variatie-data, niet in wat er "gepost" lijkt, want dat
// laatste komt voor dit endpoint dus nooit aan) en gooit daarom "X is een
// vereist veld" — exact de melding uit de screenshot.
//
// Ter vergelijking: WooCommerce's EIGEN klassieke (niet-AJAX) form-handler
// (WC_Form_Handler::add_to_cart_handler_variable(), class-wc-form-handler.
// php) doet dit wél goed — die bouwt de $variation-array rechtstreeks uit
// alle geposte attribute_*-velden. Onderstaande hook kopieert precies díe
// aanpak, maar dan voor het AJAX-endpoint, en grijpt vóór WooCommerce's
// eigen handler in (prioriteit 5 < WC's 10) — alléén voor variaties met
// minstens één "Elke"-attribuut; alle andere add-to-cart-aanvragen
// (eenvoudige producten, variaties zonder "Elke") lopen ongewijzigd via
// WooCommerce's eigen, correcte standaardpad.
add_action( 'wc_ajax_add_to_cart',               'mkcp_ajax_fix_any_attribute_variation', 5 );
add_action( 'wp_ajax_woocommerce_add_to_cart',        'mkcp_ajax_fix_any_attribute_variation', 5 );
add_action( 'wp_ajax_nopriv_woocommerce_add_to_cart', 'mkcp_ajax_fix_any_attribute_variation', 5 );

/**
 * Bouwt de complete attributen-array voor een variatie met "Elke"-attributen.
 *
 * Gedeelde kern van de fix hierboven: WC_Cart::add_to_cart() weigert een
 * variatie zodra een "Elke"-attribuut (leeg opgeslagen op de variatie zelf)
 * niet expliciet wordt meegegeven. Elke plek die rechtstreeks add_to_cart()
 * aanroept (het AJAX-endpoint hieronder, opnieuw bestellen, wishlist → cart)
 * moet die waarden dus zelf aanleveren.
 *
 * $known_attributes zijn de al bekende keuzes van de klant (geposte
 * attribute_*-velden, of de op de orderregel bewaarde variatie-meta), met of
 * zonder 'attribute_'-prefix. Wat daar niet in staat valt terug op het
 * standaardattribuut van het hoofdproduct.
 *
 * @return array Attributen (keys mét 'attribute_'-prefix, zoals WC_Cart
 *               verwacht), leeg als er niets te fixen valt (WooCommerce's
 *               eigen pad is dan al correct), of false als een "Elke"-
 *               attribuut niet te bepalen is — de klant moet dan zelf kiezen.
 */
function mkcp_resolve_any_attribute_variation( int $variation_id, array $known_attributes = [] ) {
    if ( ! $variation_id || ! function_exists( 'wc_get_product' ) ) return [];

    $variation = wc_get_product( $variation_id );
    if ( ! $variation || 'variation' !== $variation->get_type() ) return [];

    $stored = $variation->get_variation_attributes();
    if ( ! in_array( '', $stored, true ) ) return []; // geen "Elke"-attribuut: niets te doen

    // Beide schrijfwijzen accepteren: geposte formuliervelden hebben de
    // 'attribute_'-prefix, order-item-meta niet (WC_Order_Item_Product::
    // set_variation() strípt 'm bij het opslaan).
    $known = [];
    foreach ( $known_attributes as $key => $value ) {
        $key = sanitize_title( (string) $key );
        if ( 0 !== strpos( $key, 'attribute_' ) ) $key = 'attribute_' . $key;
        $known[ $key ] = $value;
    }

    $parent   = wc_get_product( $variation->get_parent_id() );
    $defaults = $parent ? $parent->get_default_attributes() : [];

    $resolved = [];
    foreach ( $stored as $key => $value ) {
        if ( '' !== $value ) {
            $resolved[ $key ] = $value;
            continue;
        }
        $taxonomy = substr( $key, 10 );
        $chosen   = $known[ $key ] ?? ( $defaults[ $taxonomy ] ?? '' );
        if ( '' === $chosen ) return false;
        $resolved[ $key ] = $chosen;
    }

    return $resolved;
}

function mkcp_ajax_fix_any_attribute_variation() {
    if ( ! mkcp_woocommerce_active() || ! WC()->cart ) return;
    if ( ! isset( $_POST['product_id'] ) ) return;

    $product_id = apply_filters( 'woocommerce_add_to_cart_product_id', absint( wp_unslash( $_POST['product_id'] ) ) );
    $product    = wc_get_product( $product_id );

    // Alleen relevant voor een daadwerkelijke variatie — simpele producten
    // en de parent-ID van een variabel product lopen gewoon door naar
    // WooCommerce's eigen handler (die roept dit filter niet nogmaals aan,
    // wij geven hier alleen niets terug/doen niets).
    if ( ! $product || 'variation' !== $product->get_type() ) return;

    $posted_attributes = [];
    foreach ( $_POST as $key => $value ) {
        if ( 'attribute_' === substr( $key, 0, 10 ) ) {
            $posted_attributes[ sanitize_title( wp_unslash( $key ) ) ] = wp_unslash( $value );
        }
    }

    // Leeg = geen "Elke"-attribuut, false = niet op te lossen: in beide
    // gevallen WooCommerce's eigen handler (prioriteit 10) zijn werk laten
    // doen, inclusief zijn eigen foutmelding.
    $variations = mkcp_resolve_any_attribute_variation( $product_id, $posted_attributes );
    if ( ! $variations ) return;

    $parent_id = $product->get_parent_id();
    $quantity  = empty( $_POST['quantity'] ) ? 1 : wc_stock_amount( wp_unslash( $_POST['quantity'] ) );

    $passed_validation = apply_filters( 'woocommerce_add_to_cart_validation', true, $parent_id, $quantity, $product_id, $variations );

    if ( $passed_validation && false !== WC()->cart->add_to_cart( $parent_id, $quantity, $product_id, $variations ) ) {
        do_action( 'woocommerce_ajax_added_to_cart', $parent_id );

        if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
            wc_add_to_cart_message( [ $parent_id => $quantity ], true );
        }

        // Publieke static method, exact dezelfde respons-vorm die WC_AJAX::
        // add_to_cart() ook stuurt ({fragments, cart_hash}) — stuurt zelf de
        // JSON-respons en stopt de request (wp_send_json -> wp_die()), dus
        // geen return meer nodig en WooCommerce's eigen handler op
        // prioriteit 10 wordt hierna niet meer bereikt.
        WC_AJAX::get_refreshed_fragments();
    }

    wp_send_json( [
        'error'       => true,
        'product_url' => apply_filters( 'woocommerce_cart_redirect_after_error', get_permalink( $parent_id ), $parent_id ),
    ] );
}


// ── AJAX: update quantity ──────────────────────────────────────────────────────

add_action( 'wp_ajax_mkcp_update_qty',        'mkcp_ajax_update_qty' );
add_action( 'wp_ajax_nopriv_mkcp_update_qty', 'mkcp_ajax_update_qty' );

function mkcp_ajax_update_qty() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    $key = sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ?? '' ) );
    $qty = max( 0, intval( $_POST['qty'] ?? 0 ) );

    if ( $key ) {
        if ( $qty === 0 ) {
            WC()->cart->remove_cart_item( $key );
        } else {
            WC()->cart->set_quantity( $key, $qty );
        }
    }

    wp_send_json_success( [ 'fragments' => mkcp_get_fragment() ] );
}


// ── AJAX: remove item ──────────────────────────────────────────────────────────

add_action( 'wp_ajax_mkcp_remove_item',        'mkcp_ajax_remove_item' );
add_action( 'wp_ajax_nopriv_mkcp_remove_item', 'mkcp_ajax_remove_item' );

function mkcp_ajax_remove_item() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    $key = sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ?? '' ) );

    if ( $key ) {
        WC()->cart->remove_cart_item( $key );
    }

    wp_send_json_success( [ 'fragments' => mkcp_get_fragment() ] );
}


// ── AJAX: apply coupon ─────────────────────────────────────────────────────────

add_action( 'wp_ajax_mkcp_apply_coupon',        'mkcp_ajax_apply_coupon' );
add_action( 'wp_ajax_nopriv_mkcp_apply_coupon', 'mkcp_ajax_apply_coupon' );

function mkcp_ajax_apply_coupon() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    // Tegen scripts die kortingscodes proberen te raden door snel veel
    // verschillende codes achter elkaar te posten.
    if ( ! mkcp_rate_limit_guard( 'coupon', 10, 60 ) ) {
        wp_send_json_error( [ 'message' => __( 'Te veel pogingen. Probeer het over een minuutje opnieuw.', 'mk-cart-popup' ) ] );
        return;
    }

    $code = sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) );

    if ( empty( $code ) ) {
        wp_send_json_error( [ 'message' => __( 'Voer een kortingscode in.', 'mk-cart-popup' ) ] );
        return;
    }

    wc_clear_notices();
    $result = WC()->cart->apply_coupon( $code );

    $notices = wc_get_notices();
    if ( ! empty( $notices['success'] ) ) {
        $message = wp_strip_all_tags( $notices['success'][0]['notice'] );
    } elseif ( ! empty( $notices['error'] ) ) {
        $message = wp_strip_all_tags( $notices['error'][0]['notice'] );
    } else {
        $message = $result
            ? __( 'Kortingscode toegepast!', 'mk-cart-popup' )
            : __( 'Ongeldige kortingscode.', 'mk-cart-popup' );
    }
    wc_clear_notices();

    if ( $result ) {
        wp_send_json_success( [ 'message' => $message, 'fragments' => mkcp_get_fragment() ] );
    } else {
        wp_send_json_error( [ 'message' => $message ] );
    }
}


// ── AJAX: remove coupon ────────────────────────────────────────────────────────

add_action( 'wp_ajax_mkcp_remove_coupon',        'mkcp_ajax_remove_coupon' );
add_action( 'wp_ajax_nopriv_mkcp_remove_coupon', 'mkcp_ajax_remove_coupon' );

function mkcp_ajax_remove_coupon() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    $code = sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) );
    if ( $code ) {
        WC()->cart->remove_coupon( $code );
    }

    wp_send_json_success( [ 'fragments' => mkcp_get_fragment() ] );
}


// ── AJAX: check stock for saved-for-later items ───────────────────────────────

add_action( 'wp_ajax_mkcp_check_stock',        'mkcp_ajax_check_stock' );
add_action( 'wp_ajax_nopriv_mkcp_check_stock', 'mkcp_ajax_check_stock' );

function mkcp_ajax_check_stock() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    $ids       = array_slice( array_map( 'absint', (array) ( $_POST['product_ids'] ?? [] ) ), 0, 50 );
    $config    = mkcp_config();
    $threshold = (int) ( $config['stock_threshold'] ?? 5 );
    $result    = [];

    foreach ( $ids as $id ) {
        if ( ! $id ) continue;
        $product = wc_get_product( $id );
        if ( ! $product ) continue;
        $stock_qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
        $result[ $id ] = [
            'low_stock'   => $stock_qty !== null && $stock_qty > 0 && $stock_qty <= $threshold,
            'out_of_stock'=> $stock_qty !== null && $stock_qty <= 0,
            'stock_qty'   => $stock_qty,
        ];
    }

    wp_send_json_success( $result );
}


/**
 * WC_Cart::add_to_cart() draait de filter woocommerce_add_to_cart_validation NIET
 * zelf -- die draait WooCommerce alleen in zijn formulier- en AJAX-handlers. Onze
 * eigen paden (opnieuw toevoegen na verwijderen, winkelwagen herstellen,
 * "Opnieuw bestellen", verlanglijst) riepen add_to_cart() rechtstreeks aan en
 * omzeilden daardoor elke regel die een site via die filter afdwingt (bv. "verse
 * bloemen niet combineren met andere producten"). Deze wrapper draait dezelfde
 * validatie eerst. Geeft hetzelfde terug als add_to_cart(): cart-item-key of false.
 */
function mkcp_add_to_cart_validated( $product_id, $quantity = 1, $variation_id = 0, $variation = [] ) {
    $passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation );
    if ( ! $passed ) return false;
    return WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation );
}

// ── Staffelprijs/prijsaanpassing-detectie (generiek, los van het mechanisme) ──

// WooCommerce berekent de winkelwagen-totalen NIET bij elke paginalaad opnieuw
// — zodra de sessie al een cart_totals-snapshot heeft, wordt die hergebruikt
// (zie WC_Cart_Session::get_cart_from_session()) en draait
// woocommerce_before_calculate_totals pas weer bij een echte wijziging
// (add/remove/qty/coupon). Een prijsaanpassing die dáárop leunt (zoals een
// staffelprijzen-mechanisme) kan daardoor bij een gewone paginalaad tijdelijk
// de basisprijs tonen i.p.v. de aangepaste prijs, tot de eerstvolgende
// cart-wijziging — en dus ook deze indicator ten onrechte verbergen. Alleen
// relevant (en dus alleen geactiveerd) als deze instelling aanstaat, om geen
// onnodige extra herberekening te forceren op sites die 'm niet gebruiken.
//
// Draait bewust op TWEE plekken: hier op 'wp' (de normale, eerste paginalaad)
// én hiernaast in de woocommerce_add_to_cart_fragments-filter. Reden: een
// paar seconden ná elke paginalaad haalt WooCommerce's eigen
// cart-fragments.min.js altijd zelf ?wc-ajax=get_refreshed_fragments op (ook
// zonder dat er iets aan de winkelwagen wijzigt) en overschrijft daarmee de
// pop-up-HTML opnieuw — dát verzoek bootstrapt WordPress zonder ooit de
// 'wp'-hook te vuren (zelfde reden als bij de checkout-sweep elders in dit
// bestand), dus zonder de tweede aanroep zou de net-correct getoonde
// staffelprijs een fractie van een seconde later alsnog overschreven worden
// door de nog niet herberekende, stale basisprijs: "laadt wel goed, maar
// verdwijnt meteen weer".
function mkcp_force_recalc_for_price_adjustment_indicator() {
    if ( is_admin() || wp_doing_cron() ) return;
    if ( empty( mkcp_config()['price_adjustment_indicator'] ) ) return;
    if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) return;
    WC()->cart->calculate_totals();
}
add_action( 'wp', 'mkcp_force_recalc_for_price_adjustment_indicator', 20 );

/**
 * Vergelijkt de live cart-item-prijs met een verse catalogusprijs. Werkt met elk
 * mechanisme dat de prijs van een cart item muteert (staffelprijzen-plugin,
 * thema-hook, etc.) — kijkt alleen naar het resultaat, niet naar de oorzaak.
 */
function mkcp_get_price_adjustment_info( $cart_item ) {
    if ( empty( $cart_item['data'] ) || ! is_a( $cart_item['data'], 'WC_Product' ) ) return false;

    $lookup_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];

    // Bewust de ruwe, ongefilterde '_price'-postmeta i.p.v.
    // wc_get_product( $lookup_id )->get_price(): sommige prijsmechanismes
    // (bv. een staffelprijzen-hook op woocommerce_product_get_price /
    // _variation_get_price) passen de korting buiten de productpagina toe op
    // ÉLKE opvraging van dat product, dus ook op onze "verse catalogusprijs"-
    // lookup — waardoor die net zo gekort zou zijn als de cart-item-prijs en
    // het verschil (en daarmee de badge) ten onrechte zou verdwijnen zodra er
    // niet op de productpagina zelf wordt gekeken. De '_price'-postmeta wordt
    // alleen bijgewerkt bij het opslaan van het product (ongeacht lopende
    // cart-hoeveelheid), en is daarmee de enige betrouwbare, mechanisme-
    // onafhankelijke basisprijs.
    $catalog_price = get_post_meta( $lookup_id, '_price', true );
    if ( $catalog_price === '' ) return false;
    $catalog_price = (float) $catalog_price;

    $adjusted_price = (float) $cart_item['data']->get_price();

    if ( abs( $catalog_price - $adjusted_price ) < 0.005 ) return false;

    return [
        'catalog_price'  => $catalog_price,
        'adjusted_price' => $adjusted_price,
        'discount_pct'   => $catalog_price > 0 ? (int) round( ( 1 - $adjusted_price / $catalog_price ) * 100 ) : 0,
    ];
}

/**
 * Ingebouwde herkenning van de staffeltabel uit de '_bulk_discount_rules'-
 * postmeta — het formaat van de Mediakanjers-thema's (Cobweb/MKBase e.a.):
 * een JSON-object {"20":"7.03","80":"6.56",...} op het product of, bij een
 * variabel product, op de variatie zelf (met terugval op het hoofdproduct als
 * de variatie geen eigen regels heeft, zelfde volgorde als de thema-hook dit
 * zelf leest). Alleen actief als 'price_adjustment_tiers_autodetect' aanstaat
 * (zie Instellingen → Checkout) — géén aanname dat elke site dit formaat
 * gebruikt, puur een optionele, uitzetbare herkenning.
 */
function mkcp_get_builtin_price_adjustment_tiers( $cart_item ) {
    $lookup_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];

    $raw = get_post_meta( $lookup_id, '_bulk_discount_rules', true );
    if ( empty( $raw ) && ! empty( $cart_item['variation_id'] ) ) {
        $raw = get_post_meta( $cart_item['product_id'], '_bulk_discount_rules', true );
    }
    if ( empty( $raw ) ) return false;

    $rules = json_decode( $raw, true );
    if ( ! is_array( $rules ) || empty( $rules ) ) return false;

    $tiers = [];
    foreach ( $rules as $min_qty => $price ) {
        if ( ! is_numeric( $min_qty ) || ! is_numeric( $price ) ) continue;
        $tiers[] = [ 'min_qty' => (int) $min_qty, 'price' => (float) $price ];
    }
    return $tiers ?: false;
}

/**
 * Staffeltabel voor de (i)-tooltip bij de badge. Twee bronnen, in volgorde:
 * 1) het generieke filter 'mkcp_price_adjustment_tiers' — voor een thema of
 *    plugin met een eigen, afwijkend formaat (zie admin/docs.php voor een
 *    voorbeeld);
 * 2) als dat niets oplevert én de instelling 'price_adjustment_tiers_autodetect'
 *    aanstaat: de ingebouwde '_bulk_discount_rules'-herkenning hierboven.
 * Levert geen van beide iets op, dan blijft de badge gewoon bij het
 * kortingspercentage uit mkcp_get_price_adjustment_info() — dat werkt altijd,
 * op elke website, ongeacht welk (of geen) mechanisme daar actief is.
 *
 * Tier-vorm (van beide bronnen): ['min_qty' => int, 'price' => float
 * (excl.-btw, zelfde grondslag als het product zelf), 'discount_pct' =>
 * int (optioneel, wordt anders berekend)].
 */
function mkcp_get_price_adjustment_tiers( $cart_item, $info ) {
    $tiers = apply_filters( 'mkcp_price_adjustment_tiers', false, $cart_item, $info );

    if ( ! is_array( $tiers ) || empty( $tiers ) ) {
        if ( ! empty( mkcp_config()['price_adjustment_tiers_autodetect'] ) ) {
            $tiers = mkcp_get_builtin_price_adjustment_tiers( $cart_item );
        }
    }

    if ( ! is_array( $tiers ) || empty( $tiers ) ) return false;

    $normalized = [];
    foreach ( $tiers as $tier ) {
        if ( empty( $tier['min_qty'] ) || ! isset( $tier['price'] ) ) continue;
        $min_qty = (int) $tier['min_qty'];
        $price   = (float) $tier['price'];
        $pct     = isset( $tier['discount_pct'] )
            ? (int) $tier['discount_pct']
            : ( $info['catalog_price'] > 0 ? (int) round( ( 1 - $price / $info['catalog_price'] ) * 100 ) : 0 );
        $normalized[] = [ 'min_qty' => $min_qty, 'price' => $price, 'discount_pct' => $pct ];
    }
    if ( empty( $normalized ) ) return false;

    usort( $normalized, function( $a, $b ) { return $a['min_qty'] <=> $b['min_qty']; } );
    return $normalized;
}

/**
 * Bouwt de badge-HTML, gedeeld door pop-up en checkout. Bewust geen <svg> en
 * geen afhankelijkheid van attributen die niet overal overleven: deze HTML
 * gaat in checkout ook door WooCommerce's woocommerce_get_item_data →
 * wpautop() → wp_kses_post() (zie cart-item-data.php), dat standaard geen
 * svg/img toelaat en niet-overal-toegestane attributen (tabindex/role/
 * aria-label) stilletjes strip — in de pop-up (rechtstreeks ge-echode
 * template-output, geen kses) blijven die wel intact, dus daar is de tooltip
 * ook met toetsenbord te openen; in checkout werkt 'm alleen op hover, maar
 * blijft de inhoud (percentage, tabel) overal gewoon zichtbaar.
 * Elke tier-prijs wordt als DUBBEL bedrag opgenomen (.price-incl-tax /
 * .price-excl-tax, zelfde opzet als elders in checkout — zie
 * includes/checkout-frontend.php), zodat de bestaande incl./excl.-BTW-
 * schakelaar (assets/checkout-btw.js, window.mkcpBtwSwitch) 'm meteen
 * live mee laat schakelen, zonder dat deze tooltip zelf hoeft te weten
 * welke stand actief is.
 */
function mkcp_build_price_adjustment_badge_html( $cart_item, $info, $tiers = null ) {
    if ( $tiers === null ) $tiers = mkcp_get_price_adjustment_tiers( $cart_item, $info );

    $badge  = '<span class="mk-cart-popup__price-adjustment-badge">';
    $badge .= '<span class="mk-cart-popup__price-adjustment-check" aria-hidden="true"></span>';
    $badge .= sprintf( esc_html__( '%d%% staffelkorting', 'mk-cart-popup' ), $info['discount_pct'] );
    $badge .= '</span>';

    if ( ! $tiers ) {
        return '<span class="mk-cart-popup__price-adjustment">' . $badge . '</span>';
    }

    // <details>/<summary> i.p.v. een los gepositioneerde hover-tooltip: native,
    // JS-loze in-/uitklap (dus ook bruikbaar op touch-apparaten) die gewoon in
    // de normale documentstroom meegroeit. Een absoluut gepositioneerde
    // tooltip werd zowel in de pop-up (overflow-y:auto op de scrollbare
    // regel-lijst) als op checkout (overflow-x:auto op de adreskiezer-wrapper
    // elders in dezelfde voorouderketen) afgesneden door een voorouder met
    // overflow — dat probleem bestaat hier niet, want er is niets om af te
    // snijden: de tabel groeit gewoon de rij in, net als elk ander blokelement.
    $html  = '<details class="mk-cart-popup__price-adjustment">';
    $html .= '<summary class="mk-cart-popup__price-adjustment-summary" aria-label="' . esc_attr__( 'Toon staffelprijzen', 'mk-cart-popup' ) . '">';
    $html .= $badge;
    $html .= '<span class="mk-cart-popup__price-adjustment-info" aria-hidden="true">i</span>';
    $html .= '</summary>';
    // Welke staffel nu daadwerkelijk van toepassing is (hoogste min_qty die de
    // huidige winkelwagen-hoeveelheid nog haalt) krijgt een eigen achtergrond,
    // zodat in één oogopslag duidelijk is welke korting je al hebt i.p.v. een
    // kale lijst van alle mogelijke staffels.
    $cart_qty     = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 0;
    $active_index = -1;
    foreach ( $tiers as $i => $tier ) {
        if ( $cart_qty >= $tier['min_qty'] ) $active_index = $i;
    }

    $html .= '<div class="mk-cart-popup__price-adjustment-tiers">';
    $html .= '<div class="mk-cart-popup__price-adjustment-tooltip-header">' . esc_html__( 'Staffelprijzen voor dit product', 'mk-cart-popup' ) . '</div>';
    foreach ( $tiers as $i => $tier ) {
        $product    = $cart_item['data'];
        $price_incl = wc_get_price_including_tax( $product, [ 'qty' => 1, 'price' => $tier['price'] ] );
        $price_excl = wc_get_price_excluding_tax( $product, [ 'qty' => 1, 'price' => $tier['price'] ] );
        $row_class  = 'mk-cart-popup__price-adjustment-tooltip-row';
        if ( $i === $active_index ) $row_class .= ' mk-cart-popup__price-adjustment-tooltip-row--active';
        $html .= '<div class="' . esc_attr( $row_class ) . '">';
        $html .= '<span class="mk-cart-popup__price-adjustment-tooltip-qty">' . sprintf( esc_html__( 'Vanaf %d stuks', 'mk-cart-popup' ), $tier['min_qty'] ) . '</span>';
        $html .= '<span class="mk-cart-popup__price-adjustment-tier-price">'
               . '<span class="price-incl-tax">' . wc_price( $price_incl ) . '</span>'
               . '<span class="price-excl-tax">' . wc_price( $price_excl ) . '</span>'
               . '</span>';
        $html .= '<span class="mk-cart-popup__price-adjustment-tooltip-pct">-' . (int) $tier['discount_pct'] . '%</span>';
        $html .= '</div>';
    }
    $html .= '</div>';
    $html .= '</details>';

    return $html;
}

// Het aantal-veld in de pop-up is 40px breed, met een vaste font-size van 1em
// (16px) om iOS Safari's auto-zoom-bij-focus op kleinere invoervelden te
// voorkomen. Vanaf 4 cijfers (bv. 1200) past die 16px niet meer naast de
// +/- knoppen — schaalt dan iets terug, met 16px nog steeds als maximum voor
// het normale bereik (1-999) waar de iOS-bescherming dus intact blijft.
// Zelfde formule herhaald in assets/cart-popup.js (sizeQtyInputFontSize) voor
// client-side updates (+/- knoppen, handmatige invoer) zonder page reload.
function mkcp_qty_input_font_size( $digits ) {
    $digits = max( 1, (int) $digits );
    if ( $digits <= 3 ) return 16;
    if ( $digits === 4 ) return 13;
    return 11;
}

// Wordt direct vanuit templates/cart-popup.php aangeroepen (zelfde patroon als
// de voorraadbadge), niet via een generieke action — zo komt de badge in de
// item-infokolom terecht i.p.v. als los flex-item ná die kolom.
function mkcp_render_price_adjustment_badge( $cart_item, $config ) {
    if ( empty( $config['price_adjustment_indicator'] ) ) return;
    $info = mkcp_get_price_adjustment_info( $cart_item );
    if ( ! $info ) return;
    echo mkcp_build_price_adjustment_badge_html( $cart_item, $info );
}

// Zelfde indicator op het besteloverzicht (cart-pagina en checkout) — via
// WooCommerce's eigen standaard item-data-filter, werkt dus los van of de
// Cart Checkout-builder actief is. Let op: dit is een live-cart-weergave-
// filter; na het plaatsen van de bestelling leest WooCommerce de order-item-
// meta i.p.v. deze filter, dus dit label verschijnt niet meer op de
// bedankt-pagina of in de bestelbevestigingsmail.
//
// Key bewust zonder spatie ("Staffelprijs" i.p.v. "Let op") — WooCommerce's
// cart/cart-item-data.php-template genereert de dt/dd-class via
// sanitize_html_class('variation-' . $key), en die functie laat spaties
// gewoon staan. Met een spatie in de key zou de resulterende class-attribuut-
// waarde ("variation-Let op") door de browser als twee losse classes worden
// gelezen, waardoor de CSS-pill in checkout.scss 'm niet meer kan targeten.
add_filter( 'woocommerce_get_item_data', 'mkcp_checkout_add_price_adjustment_note', 10, 2 );

function mkcp_checkout_add_price_adjustment_note( $item_data, $cart_item ) {
    if ( empty( mkcp_config()['price_adjustment_indicator'] ) ) return $item_data;
    $info = mkcp_get_price_adjustment_info( $cart_item );
    if ( ! $info ) return $item_data;
    // Key bewust lowercase: dt.variation-staffelprijs wordt sowieso via CSS
    // verborgen (zie checkout.scss), dus de casing is alleen relevant voor de
    // class-naam die sanitize_html_class() er ongewijzigd van maakt — niet
    // voor wat de klant te zien krijgt (dat is $value hieronder).
    $item_data[] = [
        'key'     => 'staffelprijs',
        'value'   => mkcp_build_price_adjustment_badge_html( $cart_item, $info ),
        'display' => '',
    ];
    return $item_data;
}

// ── AJAX: re-add item (undo remove) ───────────────────────────────────────────

add_action( 'wp_ajax_mkcp_re_add_item',        'mkcp_ajax_re_add_item' );
add_action( 'wp_ajax_nopriv_mkcp_re_add_item', 'mkcp_ajax_re_add_item' );

function mkcp_ajax_re_add_item() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    $product_id   = absint( $_POST['product_id']   ?? 0 );
    $qty          = max( 1, intval( $_POST['qty']   ?? 1 ) );
    $variation_id = absint( $_POST['variation_id'] ?? 0 );
    $variation    = json_decode( wp_unslash( $_POST['variation'] ?? '{}' ), true );

    if ( ! $product_id ) {
        wp_send_json_error( [ 'message' => __( 'Ongeldig product.', 'mk-cart-popup' ) ] );
        return;
    }

    $result = mkcp_add_to_cart_validated(
        $product_id,
        $qty,
        $variation_id,
        is_array( $variation ) ? $variation : []
    );

    if ( $result ) {
        wp_send_json_success( [ 'fragments' => mkcp_get_fragment() ] );
    } else {
        wp_send_json_error( [ 'message' => __( 'Kon product niet terugplaatsen.', 'mk-cart-popup' ) ] );
    }
}


// ── AJAX: grouped product toevoegen (meerdere children in 1 request) ─────────
//
// WooCommerce's eigen wc-ajax=add_to_cart-endpoint ondersteunt geen meerdere
// producten in 1 call (WC_AJAX::add_to_cart() leest alleen een los product_id
// + quantity) — grouped-productformulieren (quantity[child_id]=n per rij)
// gaan daarom via dit eigen endpoint, dat alle children in 1 request-cyclus
// valideert en toevoegt.

add_action( 'wp_ajax_mkcp_add_grouped_to_cart',        'mkcp_ajax_add_grouped_to_cart' );
add_action( 'wp_ajax_nopriv_mkcp_add_grouped_to_cart', 'mkcp_ajax_add_grouped_to_cart' );

function mkcp_ajax_add_grouped_to_cart() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    $parent_id = absint( $_POST['parent_id'] ?? 0 );
    $items     = json_decode( wp_unslash( $_POST['items'] ?? '{}' ), true );

    if ( ! is_array( $items ) || empty( $items ) ) {
        wp_send_json_error( [ 'message' => __( 'Kies eerst een aantal.', 'mk-cart-popup' ) ] );
        return;
    }

    $parent = $parent_id ? wc_get_product( $parent_id ) : false;
    if ( ! $parent || ! $parent->is_type( 'grouped' ) ) {
        wp_send_json_error( [ 'message' => __( 'Ongeldig product.', 'mk-cart-popup' ) ] );
        return;
    }

    // Children altijd herverifiëren tegen de echte parent-children-lijst i.p.v.
    // blind te vertrouwen op wat de client meestuurt.
    $valid_children = array_map( 'absint', $parent->get_children() );
    $added          = 0;
    $error_messages = [];

    foreach ( $items as $child_id => $qty ) {
        $child_id = absint( $child_id );
        $qty      = max( 1, intval( $qty ) );

        if ( ! in_array( $child_id, $valid_children, true ) ) continue;

        wc_clear_notices();
        $result = mkcp_add_to_cart_validated( $child_id, $qty );

        if ( $result ) {
            $added++;
        } else {
            $notices = wc_get_notices( 'error' );
            if ( ! empty( $notices ) ) {
                $error_messages[] = wp_strip_all_tags( $notices[0]['notice'] );
            }
        }
        wc_clear_notices();
    }

    if ( ! $added ) {
        wp_send_json_error( [
            'message' => $error_messages
                ? implode( ' ', array_unique( $error_messages ) )
                : __( 'Kon niets toevoegen aan de winkelwagen.', 'mk-cart-popup' ),
        ] );
        return;
    }

    wp_send_json_success( [
        'fragments' => mkcp_get_fragment(),
        'message'   => $error_messages ? implode( ' ', array_unique( $error_messages ) ) : '',
    ] );
}


// ── Helpers ────────────────────────────────────────────────────────────────────

function mkcp_get_fragment() {
    ob_start();
    include mkcp_get_template_path();
    return [ '#mk-cart-popup' => ob_get_clean() ];
}

function mkcp_is_enabled() {
    $config = mkcp_config();
    return ! empty( $config['enabled'] );
}

/**
 * True op de checkout pagina wanneer de premium "Cart Checkout" (distraction-free
 * checkout) actief is. Op die pagina heeft de winkelwagen-popup geen functie —
 * er staat geen cart-icoon/trigger in de custom header — dus wordt de hele
 * (verborgen) popup-markup dan niet in de DOM gerenderd.
 */
function mkcp_is_distraction_free_checkout() {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) return false;
    if ( ! function_exists( 'mkcp_license_has' ) || ! mkcp_license_has( 'premium' ) ) return false;
    if ( ! function_exists( 'mkcp_checkout_config' ) ) return false;
    $cfg = mkcp_checkout_config();
    return ! empty( $cfg['checkout_enabled'] );
}

/**
 * Returns the free-shipping minimum order amount for the current customer.
 *
 * Resolution order:
 *   1. Manual override in plugin settings (use sparingly — overrides WC zones).
 *   2. Auto-detect: look up the WooCommerce shipping zone that matches the
 *      customer's country/state/postcode. WC picks the most specific zone,
 *      falling back to "Rest of the World" (zone 0) when nothing else matches.
 *      Different zones can have different thresholds — the correct one is shown.
 *
 * Results are cached per destination for the lifetime of the PHP request.
 */
function mkcp_get_free_shipping_threshold(): float {
    static $request_cache = [];

    $config = mkcp_config();
    $manual = (float) ( $config['free_shipping_threshold'] ?? 0 );
    if ( $manual > 0 ) return $manual;

    if ( ! class_exists( 'WC_Shipping_Zones' ) ) return 0.0;

    // Resolve customer destination; fall back to store base country when unknown.
    $customer = WC()->customer ?? null;
    $country  = $customer ? (string) $customer->get_shipping_country()  : '';
    $state    = $customer ? (string) $customer->get_shipping_state()    : '';
    $postcode = $customer ? (string) $customer->get_shipping_postcode() : '';

    if ( $country === '' ) {
        $country = (string) WC()->countries->get_base_country();
    }

    $cache_key = $country . '|' . $state . '|' . $postcode;
    if ( array_key_exists( $cache_key, $request_cache ) ) {
        return $request_cache[ $cache_key ];
    }

    $package = [
        'destination' => [
            'country'  => $country,
            'state'    => $state,
            'postcode' => $postcode,
        ],
    ];

    // WC returns the most specific matching zone (or zone 0 as catch-all).
    $zone   = WC_Shipping_Zones::get_zone_matching_package( $package );
    $result = mkcp_threshold_from_zone( $zone );

    $request_cache[ $cache_key ] = $result;
    return $result;
}

/**
 * Scan a shipping zone for an enabled free_shipping method with a displayable
 * minimum-amount threshold. Returns the amount, or 0.0 when none is found.
 *
 * Skipped requires values:
 *   'coupon' — only triggered by a coupon, no product-amount threshold.
 *   'both'   — requires coupon AND minimum amount; adding products alone won't
 *              unlock it, so displaying a threshold bar would be misleading.
 */
function mkcp_threshold_from_zone( WC_Shipping_Zone $zone ): float {
    foreach ( $zone->get_shipping_methods( true ) as $method ) {
        if ( $method->id !== 'free_shipping' ) continue;

        $requires = $method->get_option( 'requires' );
        if ( in_array( $requires, [ 'coupon', 'both' ], true ) ) continue;

        $min = (float) $method->get_option( 'min_amount' );
        if ( $min > 0 ) return $min;
    }
    return 0.0;
}

/**
 * Returns all WooCommerce shipping zones with their free-shipping threshold.
 * Used in the admin shipping panel to show a live overview of what WC has set.
 *
 * @return array<int, array{name: string, locations: string, threshold: float, is_default: bool}>
 */
function mkcp_get_all_zone_thresholds(): array {
    if ( ! class_exists( 'WC_Shipping_Zones' ) ) return [];

    $result = [];

    // Named zones (most specific) sorted by WooCommerce zone order.
    // get_zones() is indexed by zone_id; each entry contains 'formatted_zone_location'
    // (a WC-computed readable string) and 'zone_name'. We use these directly instead
    // of iterating zone_locations, which are stdClass objects — not plain arrays.
    foreach ( WC_Shipping_Zones::get_zones() as $zone_id => $zone_data ) {
        $zone      = new WC_Shipping_Zone( (int) $zone_id );
        $threshold = mkcp_threshold_from_zone( $zone );

        $result[] = [
            'name'       => $zone_data['zone_name'] ?? '',
            'locations'  => $zone_data['formatted_zone_location'] ?? '',
            'threshold'  => $threshold,
            'is_default' => false,
        ];
    }

    // Zone 0 = Rest of the World (catch-all fallback).
    $zone0     = new WC_Shipping_Zone( 0 );
    $result[]  = [
        'name'       => __( 'Rest van de wereld', 'mk-cart-popup' ),
        'locations'  => __( 'Alles wat niet in een andere zone valt', 'mk-cart-popup' ),
        'threshold'  => mkcp_threshold_from_zone( $zone0 ),
        'is_default' => true,
    ];

    return $result;
}


// ── Cart opslaan & herstellen ─────────────────────────────────────────────────

// Restore cart from transient when ?mkcp_restore=hash is in the URL.
// Uses 'wp' hook so WooCommerce session is ready.
add_action( 'wp', function() {
    if ( empty( $_GET['mkcp_restore'] ) ) return;
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) return;

    // De hash zelf is te groot om te raden, maar zonder drempel blijft dit een
    // publiek endpoint dat bij elke poging een lookup + cart-mutatie doet —
    // een lichte rem tegen geautomatiseerd aframmelen.
    if ( ! mkcp_rate_limit_guard( 'cart_restore', 30, 60 ) ) return;

    $hash  = sanitize_text_field( wp_unslash( $_GET['mkcp_restore'] ) );
    $items = get_transient( 'mkcp_saved_cart_' . $hash );

    if ( ! is_array( $items ) || empty( $items ) ) return;

    WC()->cart->empty_cart();
    foreach ( $items as $item ) {
        mkcp_add_to_cart_validated(
            absint( $item['product_id'] ),
            max( 1, intval( $item['qty'] ) ),
            absint( $item['variation_id'] ?? 0 ),
            is_array( $item['variation'] ?? null ) ? $item['variation'] : []
        );
    }

    delete_transient( 'mkcp_saved_cart_' . $hash );

    wp_safe_redirect( add_query_arg( 'mkcp_restored', '1', home_url( '/' ) ) );
    exit;
} );

// Show a WooCommerce notice when the cart was restored via ?mkcp_restored=1.
add_action( 'wp', function() {
    if ( empty( $_GET['mkcp_restored'] ) ) return;
    wc_add_notice( __( 'Je winkelmand is hersteld!', 'mk-cart-popup' ), 'success' );
} );


// ── Helper: bouw items-array op basis van scope ───────────────────────────────

function mkcp_build_items_from_scope( string $scope, array $saved_items ): array {
    $items = [];

    if ( $scope === 'cart' || $scope === 'both' ) {
        if ( function_exists( 'WC' ) && WC()->cart ) {
            foreach ( WC()->cart->get_cart() as $item ) {
                $items[] = [
                    'product_id'   => absint( $item['product_id'] ),
                    'qty'          => absint( $item['quantity'] ),
                    'variation_id' => absint( $item['variation_id'] ?? 0 ),
                    'variation'    => $item['variation'] ?? [],
                ];
            }
        }
    }

    if ( $scope === 'saved' || $scope === 'both' ) {
        foreach ( $saved_items as $si ) {
            if ( empty( $si['product_id'] ) ) continue;
            $items[] = [
                'product_id'   => absint( $si['product_id'] ),
                'qty'          => max( 1, intval( $si['qty'] ?? 1 ) ),
                'variation_id' => absint( $si['variation_id'] ?? 0 ),
                'variation'    => is_array( $si['variation'] ?? null ) ? $si['variation'] : [],
            ];
        }
    }

    return $items;
}

function mkcp_parse_saved_items_post(): array {
    $raw = wp_unslash( $_POST['saved_items'] ?? '[]' );
    $decoded = json_decode( $raw, true );
    return is_array( $decoded ) ? $decoded : [];
}


// ── AJAX: genereer winkelmand herstel-URL ────────────────────────────────────

add_action( 'wp_ajax_mkcp_generate_save_url',        'mkcp_ajax_generate_save_url' );
add_action( 'wp_ajax_nopriv_mkcp_generate_save_url', 'mkcp_ajax_generate_save_url' );

function mkcp_ajax_generate_save_url() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    $config = mkcp_config();
    if ( empty( $config['save_cart_url'] ) && empty( $config['save_cart_email'] ) ) {
        wp_send_json_error( [ 'message' => __( 'Functie niet ingeschakeld.', 'mk-cart-popup' ) ] );
        return;
    }

    $scope_raw   = sanitize_text_field( wp_unslash( $_POST['scope'] ?? 'cart' ) );
    $scope       = in_array( $scope_raw, [ 'cart', 'saved', 'both' ], true ) ? $scope_raw : 'cart';
    $saved_items = mkcp_parse_saved_items_post();
    $items       = mkcp_build_items_from_scope( $scope, $saved_items );

    if ( empty( $items ) ) {
        wp_send_json_error( [ 'message' => __( 'Geen producten om op te slaan.', 'mk-cart-popup' ) ] );
        return;
    }

    $hash   = wp_generate_password( 32, false );
    $expiry = max( 1, intval( $config['save_cart_expiry_days'] ?? 7 ) ) * DAY_IN_SECONDS;
    set_transient( 'mkcp_saved_cart_' . $hash, $items, $expiry );

    wp_send_json_success( [
        'url' => add_query_arg( 'mkcp_restore', $hash, home_url( '/' ) ),
    ] );
}


// ── AJAX: stuur winkelmand via e-mail ────────────────────────────────────────

add_action( 'wp_ajax_mkcp_send_cart_email',        'mkcp_ajax_send_cart_email' );
add_action( 'wp_ajax_nopriv_mkcp_send_cart_email', 'mkcp_ajax_send_cart_email' );

function mkcp_ajax_send_cart_email() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );

    $config = mkcp_config();
    if ( empty( $config['save_cart_email'] ) ) {
        wp_send_json_error( [ 'message' => __( 'Functie niet ingeschakeld.', 'mk-cart-popup' ) ] );
        return;
    }

    $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    if ( ! is_email( $email ) ) {
        wp_send_json_error( [ 'message' => __( 'Ongeldig e-mailadres.', 'mk-cart-popup' ) ] );
        return;
    }

    // Dit endpoint is anoniem bereikbaar en stuurt een echte e-mail naar een
    // door de aanvrager zelf opgegeven adres — zonder drempel is dit een
    // mail-relay/spam-misbruikvector (herhaald misbruikt worden om willekeurige
    // derden te bestoken), dus een strengere limiet dan de andere acties.
    if ( ! mkcp_rate_limit_guard( 'send_cart_email', 3, HOUR_IN_SECONDS ) ) {
        wp_send_json_error( [ 'message' => __( 'Te veel verzoeken. Probeer het over een uur opnieuw.', 'mk-cart-popup' ) ] );
        return;
    }

    $scope_raw   = sanitize_text_field( wp_unslash( $_POST['scope'] ?? 'cart' ) );
    $scope       = in_array( $scope_raw, [ 'cart', 'saved', 'both' ], true ) ? $scope_raw : 'cart';
    $saved_items = mkcp_parse_saved_items_post();
    $items       = mkcp_build_items_from_scope( $scope, $saved_items );

    if ( empty( $items ) ) {
        wp_send_json_error( [ 'message' => __( 'Geen producten om te versturen.', 'mk-cart-popup' ) ] );
        return;
    }

    $hash        = wp_generate_password( 32, false );
    $expiry_days = max( 1, intval( $config['save_cart_expiry_days'] ?? 7 ) );
    set_transient( 'mkcp_saved_cart_' . $hash, $items, $expiry_days * DAY_IN_SECONDS );

    $restore_url = add_query_arg( 'mkcp_restore', $hash, home_url( '/' ) );
    $subject     = ! empty( $config['save_cart_email_subject'] )
        ? $config['save_cart_email_subject']
        : __( 'Jouw bewaarde winkelmand', 'mk-cart-popup' );
    $body_text   = ! empty( $config['save_cart_email_body'] )
        ? $config['save_cart_email_body']
        : __( 'Je hebt een winkelmand bewaard. Klik op de knop hieronder om je producten terug te zetten.', 'mk-cart-popup' );
    $body_text   = str_replace( '{expiry_days}', $expiry_days, $body_text );

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
    ];

    $html = mkcp_build_cart_email( $restore_url, $body_text, $items, $expiry_days );
    $sent = wp_mail( $email, $subject, $html, $headers );

    if ( $sent ) {
        wp_send_json_success( [ 'message' => __( 'Mail verzonden! Controleer je inbox.', 'mk-cart-popup' ) ] );
    } else {
        wp_send_json_error( [ 'message' => __( 'Mail kon niet worden verzonden. Controleer de SMTP-instellingen.', 'mk-cart-popup' ) ] );
    }
}


// ── AJAX (admin): testmail "winkelmand delen" ────────────────────────────────
//
// Gebruikt een paar echte, willekeurige producten uit de winkel als
// voorbeeldinhoud i.p.v. losse placeholder-tekst — de herstel-link in de
// testmail werkt daardoor ook meteen echt (zelfde opslagmechanisme als de
// reguliere mail hierboven).

add_action( 'wp_ajax_mkcp_send_test_cart_email', 'mkcp_ajax_send_test_cart_email' );

function mkcp_ajax_send_test_cart_email() {
    check_ajax_referer( 'mkcp_test_email', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => __( 'Geen toegang.', 'mk-cart-popup' ) ] );
    }

    $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    if ( ! is_email( $email ) ) {
        wp_send_json_error( [ 'message' => __( 'Ongeldig e-mailadres.', 'mk-cart-popup' ) ] );
    }

    $config   = mkcp_config();
    $products = wc_get_products( [ 'limit' => 2, 'status' => 'publish', 'orderby' => 'rand' ] );
    $items    = array_map( fn( $p ) => [ 'product_id' => $p->get_id(), 'qty' => 1 ], $products );

    if ( empty( $items ) ) {
        wp_send_json_error( [ 'message' => __( 'Geen gepubliceerde producten gevonden om als voorbeeld te tonen.', 'mk-cart-popup' ) ] );
    }

    $hash        = wp_generate_password( 32, false );
    $expiry_days = max( 1, intval( $config['save_cart_expiry_days'] ?? 7 ) );
    set_transient( 'mkcp_saved_cart_' . $hash, $items, $expiry_days * DAY_IN_SECONDS );

    $restore_url = add_query_arg( 'mkcp_restore', $hash, home_url( '/' ) );
    $subject     = ! empty( $config['save_cart_email_subject'] )
        ? $config['save_cart_email_subject']
        : __( 'Jouw bewaarde winkelmand', 'mk-cart-popup' );
    $body_text   = ! empty( $config['save_cart_email_body'] )
        ? $config['save_cart_email_body']
        : __( 'Je hebt een winkelmand bewaard. Klik op de knop hieronder om je producten terug te zetten.', 'mk-cart-popup' );
    $body_text   = str_replace( '{expiry_days}', $expiry_days, $body_text );

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
    ];

    $html = mkcp_build_cart_email( $restore_url, $body_text, $items, $expiry_days );
    $sent = wp_mail( $email, '[TEST] ' . $subject, $html, $headers );

    if ( $sent ) {
        wp_send_json_success( [ 'message' => __( 'Testmail verzonden! Controleer je inbox.', 'mk-cart-popup' ) ] );
    } else {
        wp_send_json_error( [ 'message' => __( 'Versturen mislukt. Controleer je SMTP-instellingen.', 'mk-cart-popup' ) ] );
    }
}


// ── WC-native statistieken ────────────────────────────────────────────────────

add_action( 'woocommerce_cart_item_removed', function( $cart_item_key, $cart ) {
    $config = mkcp_config();
    if ( empty( $config['analytics_wc_stats'] ) ) return;

    $item       = $cart->removed_cart_contents[ $cart_item_key ] ?? null;
    $product_id = (int) ( $item['product_id'] ?? 0 );
    if ( ! $product_id ) return;

    $stats = get_option( 'mkcp_stats_removed', [] );
    if ( ! isset( $stats[ $product_id ] ) ) {
        $product = wc_get_product( $product_id );
        $stats[ $product_id ] = [ 'name' => $product ? $product->get_name() : "Product #{$product_id}", 'count' => 0 ];
    }
    $stats[ $product_id ]['count']++;
    update_option( 'mkcp_stats_removed', $stats, false );
}, 10, 2 );

add_action( 'wp_ajax_mkcp_record_gap',        'mkcp_ajax_record_gap' );
add_action( 'wp_ajax_nopriv_mkcp_record_gap', 'mkcp_ajax_record_gap' );

function mkcp_ajax_record_gap() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );
    $config = mkcp_config();
    if ( empty( $config['analytics_wc_stats'] ) ) { wp_send_json_success(); return; }

    $threshold  = mkcp_get_free_shipping_threshold();
    if ( $threshold <= 0 ) { wp_send_json_success(); return; }

    $cart_total = ( function_exists( 'WC' ) && WC()->cart ) ? (float) WC()->cart->get_cart_contents_total() : 0.0;
    $gap        = $threshold - $cart_total;
    if ( $gap <= 0 ) { wp_send_json_success(); return; }

    $stats = get_option( 'mkcp_stats_gap', [ 'total_gap' => 0.0, 'count' => 0 ] );
    $stats['total_gap'] = round( (float) $stats['total_gap'] + $gap, 2 );
    $stats['count']     = (int) $stats['count'] + 1;
    update_option( 'mkcp_stats_gap', $stats, false );

    wp_send_json_success();
}

add_action( 'wp_ajax_mkcp_mark_assist',        'mkcp_ajax_mark_assist' );
add_action( 'wp_ajax_nopriv_mkcp_mark_assist', 'mkcp_ajax_mark_assist' );

function mkcp_ajax_mark_assist() {
    check_ajax_referer( 'mkcp_nonce', 'nonce' );
    $config = mkcp_config();
    if ( empty( $config['analytics_wc_stats'] ) ) { wp_send_json_success(); return; }

    if ( function_exists( 'WC' ) && WC()->session ) {
        WC()->session->set( 'mkcp_popup_assist', 1 );
    }
    wp_send_json_success();
}

add_action( 'woocommerce_checkout_order_processed', function( $order_id, $posted_data, $order ) {
    $config = mkcp_config();
    if ( empty( $config['analytics_wc_stats'] ) ) return;
    if ( ! function_exists( 'WC' ) || ! WC()->session ) return;

    if ( WC()->session->get( 'mkcp_popup_assist' ) ) {
        $order->update_meta_data( '_mkcp_assisted', 1 );
        $order->save();
        WC()->session->set( 'mkcp_popup_assist', null );
    }
}, 10, 3 );

add_action( 'woocommerce_payment_complete', function( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( ! $order || ! $order->get_meta( '_mkcp_assisted' ) ) return;

    $stats = get_option( 'mkcp_stats_assisted', [ 'revenue' => 0.0, 'count' => 0 ] );
    $stats['revenue'] = round( (float) $stats['revenue'] + (float) $order->get_total(), 2 );
    $stats['count']   = (int) $stats['count'] + 1;
    update_option( 'mkcp_stats_assisted', $stats, false );
} );

add_action( 'admin_post_mkcp_clear_stats', function() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die();
    check_admin_referer( 'mkcp_clear_stats' );

    $which = sanitize_key( $_POST['mkcp_stat'] ?? 'all' );
    if ( $which === 'removed' || $which === 'all' ) delete_option( 'mkcp_stats_removed' );
    if ( $which === 'gap'     || $which === 'all' ) delete_option( 'mkcp_stats_gap' );
    if ( $which === 'assisted'|| $which === 'all' ) delete_option( 'mkcp_stats_assisted' );

    wp_safe_redirect( admin_url( 'admin.php?page=mkcp-settings&saved=1&tab=analytics' ) );
    exit;
} );


function mkcp_build_cart_email( string $url, string $body_text, array $items, int $expiry_days ): string {
    $site_name  = esc_html( get_bloginfo( 'name' ) );
    $accent     = apply_filters( 'mkcp_email_accent_color', '#2e7d32' );

    $products_html = '';
    foreach ( $items as $item ) {
        $product = wc_get_product( $item['product_id'] );
        if ( ! $product ) continue;
        $name      = esc_html( $product->get_name() );
        $qty       = absint( $item['qty'] );
        $price     = esc_html( html_entity_decode( strip_tags( wc_price( wc_get_price_to_display( $product ) ) ), ENT_HTML5, 'UTF-8' ) );

        // Prefer variation image when available, then parent product image, then placeholder.
        $image_id  = 0;
        if ( ! empty( $item['variation_id'] ) ) {
            $variation = wc_get_product( absint( $item['variation_id'] ) );
            if ( $variation ) $image_id = $variation->get_image_id();
        }
        if ( ! $image_id ) $image_id = $product->get_image_id();
        $thumb_url = esc_url( wp_get_attachment_image_url( $image_id, [ 60, 60 ] ) ?: wc_placeholder_img_src() );

        $products_html .= '
        <tr>
          <td style="padding:8px 0;border-bottom:1px solid #f0f0f0;vertical-align:middle;width:60px">
            <img src="' . $thumb_url . '" width="48" height="48" style="border-radius:6px;display:block;object-fit:cover" alt="">
          </td>
          <td style="padding:8px 12px;border-bottom:1px solid #f0f0f0;vertical-align:middle">
            <span style="font-size:14px;color:#1a1a1a;font-weight:500">' . $name . '</span><br>
            <span style="font-size:12px;color:#888">Aantal: ' . $qty . '</span>
          </td>
          <td style="padding:8px 0;border-bottom:1px solid #f0f0f0;vertical-align:middle;text-align:right;white-space:nowrap">
            <span style="font-size:14px;color:#1a1a1a">' . $price . '</span>
          </td>
        </tr>';
    }

    $body_html = nl2br( esc_html( $body_text ) );
    $accent    = esc_attr( $accent );

    return '<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>' . $site_name . '</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:Arial,Helvetica,sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5;padding:32px 16px">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%">

  <tr>
    <td style="background:' . $accent . ';border-radius:12px 12px 0 0;padding:24px 32px;text-align:center">
      <span style="font-size:20px;font-weight:700;color:#fff">' . $site_name . '</span>
    </td>
  </tr>

  <tr>
    <td style="background:#fff;padding:32px">
      <p style="font-size:16px;color:#1a1a1a;margin:0 0 20px;line-height:1.6">' . $body_html . '</p>
      <table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px">
        ' . $products_html . '
      </table>
      <table cellpadding="0" cellspacing="0" style="margin:0 auto">
        <tr>
          <td align="center" style="background:' . $accent . ';border-radius:8px">
            <a href="' . esc_url( $url ) . '" style="display:inline-block;padding:14px 32px;font-size:16px;font-weight:700;color:#fff;text-decoration:none;border-radius:8px">
              Herstel mijn winkelmand &rarr;
            </a>
          </td>
        </tr>
      </table>
      <p style="font-size:12px;color:#888;margin:24px 0 0;text-align:center;word-break:break-all">
        Of kopieer: <a href="' . esc_url( $url ) . '" style="color:' . $accent . '">' . esc_url( $url ) . '</a>
      </p>
    </td>
  </tr>

  <tr>
    <td style="background:#f0f0f0;border-radius:0 0 12px 12px;padding:16px 32px;text-align:center">
      <p style="font-size:11px;color:#888;margin:0">
        Deze link is ' . $expiry_days . ' ' . ( $expiry_days === 1 ? 'dag' : 'dagen' ) . ' geldig &nbsp;&middot;&nbsp; ' . $site_name . '
      </p>
    </td>
  </tr>

</table>
</td></tr>
</table>
</body></html>';
}
