/**
 * MK Cart Popup — Checkout BTW Switch
 *
 * Mirrors the popup's BTW switch using the same localStorage key
 * (mkcp_btw_pref) so both stay in sync across the session.
 *
 * Tax row labels ("BTW 21%") are wrapped in dual spans by initTaxRowLabels()
 * so CSS can toggle between "Waarvan BTW 21%" and "Nog bij te tellen BTW 21%"
 * without a WooCommerce template override.
 */
( function () {
    'use strict';

    var PREF_KEY = 'mkcp_btw_pref';
    var LOCK_KEY = 'mkcp_btw_locked_by_vat';
    var BODY     = document.body;
    var CLS_INCL = 'is-btw-incl';
    var CLS_EXCL = 'is-btw-excl';

    // Vergrendeling (bv. bij BTW-verlegging na een geldig BTW-nummer, zie
    // includes/checkout-frontend.php) — de toggle blijft dan uitgeschakeld,
    // ongeacht wat een klik of een AJAX-refresh nog zou proberen te doen.
    var locked        = false;
    var prefBeforeLock = null;

    function setButtonsDisabled( disabled ) {
        document.querySelectorAll( '.js-mkcp-btw-toggle' ).forEach( function ( input ) {
            input.disabled = disabled;
        } );
    }

    function getPref() {
        try { return localStorage.getItem( PREF_KEY ) || 'incl'; } catch (e) { return 'incl'; }
    }

    function setPref( val ) {
        try { localStorage.setItem( PREF_KEY, val ); } catch (e) {}
    }

    // Eén centraal punt dat elke daadwerkelijke voorkeurswijziging meldt —
    // zodat een thema-integratie niet meer zelf op localStorage/'storage'
    // moet pollen of (de eerder gebruikte workaround) de .js-mkcp-btw-toggle
    // checkbox moet simuleren + een native change-event erop afvuren.
    function notifyChanged( pref, source ) {
        try {
            document.dispatchEvent( new CustomEvent( 'mkcp:btw-changed', {
                detail: { pref: pref, source: source || 'checkout' }
            } ) );
        } catch (e) {}
    }

    // Fix thead/tfoot alignment when a theme adds extra columns (thumbnail, quantity)
    // to the checkout review-order table. The standard WC template has 2 columns;
    // themes may add more. Without this, "SUBTOTAAL" header and tfoot values land
    // in column 2 while the actual product-total cells are in column 4.
    function fixReviewTableColspans() {
        var table = document.querySelector( '#order_review .woocommerce-checkout-review-order-table' );
        if ( ! table ) return;

        var maxCols = 0;
        table.querySelectorAll( 'tbody tr' ).forEach( function ( row ) {
            var cols = 0;
            Array.from( row.cells ).forEach( function ( cell ) { cols += cell.colSpan || 1; } );
            if ( cols > maxCols ) maxCols = cols;
        } );

        if ( maxCols <= 2 ) return;

        // For each thead/tfoot row with fewer cells than maxCols, widen the
        // first cell so the last cell (price) lands in the rightmost column.
        table.querySelectorAll( 'thead tr, tfoot tr' ).forEach( function ( row ) {
            if ( row.cells.length < 1 ) return;
            var currentCols = Array.from( row.cells ).reduce( function ( n, c ) { return n + ( c.colSpan || 1 ); }, 0 );
            var extra = maxCols - currentCols;
            if ( extra > 0 ) {
                row.cells[0].colSpan = ( row.cells[0].colSpan || 1 ) + extra;
            }
        } );
    }

    // Wrap the WooCommerce tax row <th> text with dual label spans so CSS can
    // toggle between "Waarvan BTW X%" (incl) and "Nog bij te tellen BTW X%" (excl).
    // Idempotent — skips rows that are already wrapped.
    function initTaxRowLabels() {
        document.querySelectorAll( '#order_review .tax-rate th' ).forEach( function ( th ) {
            if ( th.querySelector( '.mkcp-btw-label-incl' ) ) return;
            var orig = th.textContent.trim();
            th.innerHTML =
                '<span class="mkcp-btw-label-incl">Waarvan ' + orig + '</span>' +
                '<span class="mkcp-btw-label-excl">Nog bij te tellen ' + orig + '</span>';
        } );
    }

    function applyPref( animate ) {
        var pref = getPref();

        if ( animate ) {
            document.querySelectorAll( '.mkcp-co-price' ).forEach( function ( el ) {
                el.style.opacity = '0';
            } );
        }

        function apply() {
            BODY.classList.remove( CLS_INCL, CLS_EXCL );
            BODY.classList.add( pref === 'excl' ? CLS_EXCL : CLS_INCL );

            document.querySelectorAll( '.js-mkcp-btw-toggle' ).forEach( function ( input ) {
                input.checked = pref === 'incl';
            } );

            if ( animate ) {
                document.querySelectorAll( '.mkcp-co-price' ).forEach( function ( el ) {
                    el.style.opacity = '';
                } );
            }
        }

        if ( animate ) {
            setTimeout( apply, 130 );
        } else {
            apply();
        }
    }

    // Ripple-effect bij het klikken op de toggle — puur decoratief, los van
    // de 'change'-handler hieronder (die de eigenlijke stand bijwerkt).
    // Mirrort de popup-toggle (assets/cart-popup.js) 1-op-1.
    document.addEventListener( 'click', function ( e ) {
        var input = e.target.closest( '.js-mkcp-btw-toggle' );
        if ( ! input ) return;
        var thumb = input.closest( '.mk-cart-popup__btw-toggle' ).querySelector( '.mk-cart-popup__btw-toggle-thumb' );
        if ( ! thumb ) return;
        thumb.classList.remove( 'is-rippling' );
        void thumb.offsetWidth;
        thumb.classList.add( 'is-rippling' );
    } );

    // Change on the BTW toggle checkbox.
    document.addEventListener( 'change', function ( e ) {
        if ( locked ) return;
        var input = e.target.closest( '.js-mkcp-btw-toggle' );
        if ( ! input ) return;
        var pref = input.checked ? 'incl' : 'excl';
        setPref( pref );
        applyPref( true );
        notifyChanged( pref, 'toggle' );
    } );

    // Publieke, minimale API zodat andere checkout-integraties (bv. de
    // BTW-verlegging bij een geldig BTW-nummer, of een thema-eigen BTW-
    // schakelaar in de header) de prijsweergave kunnen lezen/forceren zonder
    // de private pref-state hier te hoeven kennen/dupliceren. Wordt hier
    // samengevoegd i.p.v. overschreven: assets/cart-popup.js (sitewide, ook
    // op checkout aanwezig) definieert hetzelfde object met get()/set(), de
    // laadvolgorde van de twee scripts maakt dan niet uit.
    window.mkcpBtwSwitch = Object.assign( window.mkcpBtwSwitch || {}, {
        get: getPref,

        // set(pref, source): forceer 'incl'/'excl', negeert ongeldige waarden
        // en een actieve lock. source is puur informatief, komt terug in het
        // mkcp:btw-changed-event (bv. zodat een thema zijn EIGEN schakelaar
        // niet nog eens bijwerkt op een event dat het zelf veroorzaakte).
        set: function ( pref, source ) {
            if ( locked ) return false;
            if ( pref !== 'incl' && pref !== 'excl' ) return false;
            setPref( pref );
            applyPref( true );
            notifyChanged( pref, source || 'api' );
            return true;
        },

        lock: function ( pref ) {
            if ( ! locked ) prefBeforeLock = getPref();
            locked = true;
            setPref( pref || 'excl' );
            try { localStorage.setItem( LOCK_KEY, '1' ); } catch (e) {}
            applyPref( true );
            setButtonsDisabled( true );
            notifyChanged( pref || 'excl', 'vat-lock' );
        },
        // forcePref (optioneel, 'incl'|'excl'): forceer deze stand na het
        // ontgrendelen i.p.v. terug te gaan naar wat de klant vóór de
        // vergrendeling had. Zo springt de weergave bv. automatisch naar "incl.
        // BTW" als de klant aangeeft toch BTW te willen betalen, ook als hij
        // eerder zelf op "excl." had gestaan. Daarna is hij weer vrij om
        // handmatig te wisselen (de toggle is dan niet meer uitgeschakeld).
        unlock: function ( forcePref ) {
            if ( ! locked ) return;
            locked = false;
            setButtonsDisabled( false );
            try { localStorage.removeItem( LOCK_KEY ); } catch (e) {}
            var pref = forcePref === 'incl' || forcePref === 'excl' ? forcePref : ( prefBeforeLock || 'incl' );
            setPref( pref );
            applyPref( true );
            prefBeforeLock = null;
            notifyChanged( pref, 'vat-unlock' );
        }
    } );

    // Vangnet voor als de BTW-verlegging zelf niet (meer) draait op deze
    // pagina — bv. omdat een winkelier de "BTW-integratie" uitzet, de
    // VAT-plugin deactiveert, of het BTW-nummerveld hier simpelweg niet
    // bestaat. mkcp_btw_locked_by_vat overleeft dan als wees in localStorage
    // (gezet in een eerdere sessie toen de vergrendeling wél actief was) en
    // niets zou 'm ooit meer opheffen: de klant zit dan voorgoed vast op
    // excl. BTW. Een vergrendeling mag nooit langer leven dan het script dat
    // 'm kan opheffen: draait de BTW-verlegging niet (geen
    // window.mkcpVatIntegrationActive-marker, gezet door het inline script
    // in includes/checkout-frontend.php dat vóór dit bestand print), dan
    // wordt de lock hier onvoorwaardelijk opgeruimd — óók als het veld nog
    // een waarde bevat, want niets gaat die waarde nog valideren of
    // ontgrendelen. Alleen mét draaiende integratie laten we een gevuld veld
    // met rust: de integratie bevestigt of ontgrendelt dan zelf.
    function reconcileStaleVatLock() {
        var wasLocked;
        try { wasLocked = localStorage.getItem( LOCK_KEY ) === '1'; } catch (e) { wasLocked = false; }
        if ( ! wasLocked ) return;

        if ( window.mkcpVatIntegrationActive ) {
            var vatInput = document.getElementById( 'billing_eu_vat_number' );
            if ( vatInput && vatInput.value.trim() ) return; // aan de VAT-integratie zelf om dit te bevestigen/ontgrendelen
        }

        try { localStorage.removeItem( LOCK_KEY ); } catch (e) {}
        setPref( 'incl' );
    }

    // Sync when popup changes pref in another tab.
    window.addEventListener( 'storage', function ( e ) {
        if ( e.key === PREF_KEY ) applyPref( true );
    } );

    // Sync on the SAME page/tab: 'storage' hierboven vuurt alleen in ANDERE
    // tabs. window.mkcpBtwSwitch.set()/get() kan hier of vanuit
    // assets/cart-popup.js (sitewide, ook op checkout geladen) aangeroepen
    // worden — wie als laatste laadt "wint" die functie-definitie, dus deze
    // pagina moet ook op het event zelf re-syncen, niet alleen op de eigen
    // aanroep van setPref() hierboven.
    document.addEventListener( 'mkcp:btw-changed', function () {
        applyPref( true );
    } );

    // After WooCommerce AJAX refreshes the order review (address/shipping change),
    // re-init labels and re-apply preference so prices stay in the right mode.
    if ( window.jQuery ) {
        jQuery( document.body ).on( 'updated_checkout', function () {
            fixReviewTableColspans();
            initTaxRowLabels();
            applyPref( false );
        } );
    }

    // Initial apply.
    function init() {
        reconcileStaleVatLock();
        fixReviewTableColspans();
        initTaxRowLabels();
        applyPref( false );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }

} )();
