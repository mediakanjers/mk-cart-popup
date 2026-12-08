/**
 * MK Cart Popup — Staffelprijs-indicator: hover + zwevende tooltip
 *
 * De <details>/<summary>-opbouw (zie mkcp_build_price_adjustment_badge_html()
 * in mk-cart-popup.php) werkt zonder JS al volledig: klik om de staffeltabel
 * in de documentstroom open/dicht te klappen. Dit bestand is puur progressive
 * enhancement bovenop die basis — het voegt toe:
 *   1) openen op :hover/:focus (niet alleen klik), en
 *   2) de tabel als zwevend "popup"-kaartje tonen (position: fixed, berekend
 *      t.o.v. het (i)-icoon), i.p.v. de rij naar beneden te duwen.
 * Zonder dit script (of als JS uitstaat) blijft de in-flow accordion gewoon
 * werken — dat is dus altijd de veilige terugval, nooit andersom.
 *
 * BELANGRIJK #1: .mk-cart-popup__drawer (de schuivende pop-up-container) heeft
 * een permanente CSS "transform" (voor de slide-in-animatie) én
 * "overflow: hidden" (voor de afgeronde hoeken). Een voorouder met transform
 * wordt volgens de CSS-spec de containing block voor ELK position:fixed-
 * nakomeling erin — dus zonder "portOut()" hieronder werd deze tooltip
 * helemaal niet t.o.v. het scherm gepositioneerd, maar t.o.v. die drawer, én
 * alsnog afgesneden door diens overflow:hidden. Het paneel wordt daarom bij
 * het openen tijdelijk naar <body> verplaatst (dus buiten bereik van beide),
 * en bij het sluiten weer teruggezet op zijn oorspronkelijke plek.
 *
 * BELANGRIJK #2: de browser toggelt een <details> bij klik/toets synchroon,
 * maar vuurt het 'toggle'-EVENT pas later (als losse "task"). Als je dus op
 * dát event wacht om de tabel zwevend te maken, rendert de browser er vlak
 * vóór dat moment nog eventjes een heel frame "gewoon in de documentstroom"
 * van — en dát is precies wat de rest van de checkout-tabel zichtbaar liet
 * springen. Daarom wordt het native klikgedrag hier volledig overgenomen
 * (preventDefault + zelf open/dicht zetten) i.p.v. erop te vertrouwen: zo
 * bestaat dat ene tussenframe met de in-flow-weergave helemaal niet meer.
 */
( function () {
    'use strict';

    var OPEN_CLASS     = 'mkcp-pa-floating';
    var VISIBLE_CLASS  = 'mkcp-pa-visible';
    var HOVER_DELAY_MS = 120;
    var FADE_MS        = 120;
    var closeTimer     = null;

    // Blijft werken nádat het paneel naar <body> is verplaatst (dan is
    // details.querySelector(...) niet meer bruikbaar, want niet langer een
    // nakomeling) — vandaar cachen op het element zelf i.p.v. elke keer
    // opnieuw zoeken.
    function panelOf( details ) {
        if ( details._mkcpPanel ) return details._mkcpPanel;
        var panel = details.querySelector( '.mk-cart-popup__price-adjustment-tiers' );
        if ( panel ) details._mkcpPanel = panel;
        return panel;
    }

    // Vindt het bijbehorende <details>-element terug, of de hover-doelspan nu
    // op de summary/badge zit, of (ná het verplaatsen) op het losstaande
    // paneel ergens anders in <body>.
    function resolveDetails( target ) {
        if ( ! target || ! target.closest ) return null;
        var details = target.closest( '.mk-cart-popup__price-adjustment' );
        if ( details ) return details;
        var panel = target.closest( '.mk-cart-popup__price-adjustment-tiers' );
        return panel && panel._mkcpDetails ? panel._mkcpDetails : null;
    }

    // De incl./excl.-btw-schakelaar van de pop-up zet zijn is-btw-incl/-excl-
    // klasse op .mk-cart-popup zelf (zie cart-popup.js) — een voorouder die we
    // hieronder net hebben "ontsnapt" door naar <body> te verplaatsen. Zonder
    // dit zou de tabel na het floaten altijd de CSS-standaardweergave tonen,
    // ongeacht de ingestelde btw-voorkeur. Checkout heeft dit probleem niet:
    // die klasse staat daar al op <body> zelf, wat sowieso de nieuwe ouder is.
    function syncBtwClass( panel, details ) {
        var popup = details.closest( '.mk-cart-popup' );
        if ( ! popup ) return;
        panel.classList.toggle( 'is-btw-excl', popup.classList.contains( 'is-btw-excl' ) );
    }

    function portOut( panel, details ) {
        if ( panel._mkcpHome ) return; // al verplaatst
        panel._mkcpHome    = { parent: panel.parentNode, next: panel.nextSibling };
        panel._mkcpDetails = details;
        document.body.appendChild( panel );
        syncBtwClass( panel, details );
    }

    function portBack( panel ) {
        var home = panel._mkcpHome;
        if ( ! home ) return;
        if ( home.next && home.next.parentNode === home.parent ) {
            home.parent.insertBefore( panel, home.next );
        } else {
            home.parent.appendChild( panel );
        }
        panel._mkcpHome = null;
    }

    function positionPanel( panel, summary ) {
        var rect      = summary.getBoundingClientRect();
        var panelRect = panel.getBoundingClientRect();
        var vw        = window.innerWidth;
        var vh        = window.innerHeight;
        var margin    = 8;

        var top = rect.bottom + 6;
        if ( top + panelRect.height + margin > vh ) {
            top = rect.top - panelRect.height - 6; // past niet onder de rij: open omhoog
        }

        var left = rect.left;
        if ( left + panelRect.width + margin > vw ) {
            left = vw - panelRect.width - margin;
        }
        left = Math.max( margin, left );

        panel.style.top  = Math.round( top ) + 'px';
        panel.style.left = Math.round( left ) + 'px';
    }

    // Opent de tabel. Volgorde is cruciaal: eerst verplaatsen + zwevend maken
    // + positioneren, PAS DAARNA open=true zetten — zo heeft de browser nooit
    // de kans om de (grotere) in-flow-weergave te tekenen.
    function openDetails( details ) {
        if ( details.open ) return;
        var panel   = panelOf( details );
        var summary = details.querySelector( '.mk-cart-popup__price-adjustment-summary' );
        if ( ! panel || ! summary ) { details.open = true; return; }

        clearTimeout( panel._mkcpCloseTimer );
        portOut( panel, details );
        panel.classList.add( OPEN_CLASS );
        positionPanel( panel, summary );
        details.open = true; // vooral voor ARIA/semantiek; de inhoud staat al elders

        // Forceer een reflow tussen het toevoegen van OPEN_CLASS (opacity:0) en
        // VISIBLE_CLASS (opacity:1) — zonder dit commit de browser beide
        // klassewijzigingen als één stap en speelt de fade-in-transitie niet af.
        panel.offsetHeight; // eslint-disable-line no-unused-expressions
        panel.classList.add( VISIBLE_CLASS );
    }

    function closeDetails( details ) {
        if ( ! details.open ) return;
        details.open = false;
        var panel = panelOf( details );
        if ( ! panel ) return;

        panel.classList.remove( VISIBLE_CLASS );
        clearTimeout( panel._mkcpCloseTimer );
        panel._mkcpCloseTimer = setTimeout( function () {
            panel.classList.remove( OPEN_CLASS );
            panel.style.top  = '';
            panel.style.left = '';
            portBack( panel );
        }, FADE_MS );
    }

    function closeAllFloating() {
        document.querySelectorAll( '.mk-cart-popup__price-adjustment[open]' ).forEach( closeDetails );
    }

    // Vangnet: als een WooCommerce-fragment-refresh de hele rij (dus ook het
    // <details>-element) vervangt terwijl het paneel toevallig geport en
    // zichtbaar was, blijft er anders een weeskind achter in <body> — die
    // hoort nergens meer bij en wordt dan gewoon verwijderd.
    document.addEventListener( 'wc_fragments_refreshed', function () {
        document.querySelectorAll( 'body > .mk-cart-popup__price-adjustment-tiers' ).forEach( function ( panel ) {
            var details = panel._mkcpDetails;
            if ( ! details || ! details.isConnected ) panel.remove();
        } );
    } );

    // Als de incl./excl.-btw-schakelaar wordt omgezet terwijl een paneel
    // toevallig al zwevend open staat, moet de klasse op het geporte paneel
    // meteen meeveranderen — anders blijft die tot aan de volgende keer
    // openen op de oude stand staan.
    document.addEventListener( 'mkcp:btw-changed', function () {
        document.querySelectorAll( 'body > .mk-cart-popup__price-adjustment-tiers' ).forEach( function ( panel ) {
            if ( panel._mkcpDetails ) syncBtwClass( panel, panel._mkcpDetails );
        } );
    } );

    // Klik/toets op de summary: het native toggle-gedrag volledig overnemen
    // (zie toelichting "BELANGRIJK #2" bovenaan) i.p.v. op het 'toggle'-event
    // te reageren. Een druk op Enter/spatie op een gefocuste <summary>
    // resulteert in dezelfde browsers altijd ook in een 'click'-event, dus dit
    // dekt klik én toetsenbord in één handler.
    document.addEventListener( 'click', function ( e ) {
        var summary = e.target.closest && e.target.closest( '.mk-cart-popup__price-adjustment-summary' );
        if ( ! summary ) return;
        e.preventDefault();

        var details = summary.closest( '.mk-cart-popup__price-adjustment' );
        if ( ! details ) return;

        if ( details.open ) closeDetails( details ); else openDetails( details );
    }, true );

    document.addEventListener( 'mouseenter', function ( e ) {
        // Herkent zowel de summary/badge als het (inmiddels naar <body>
        // verplaatste) tiers-paneel als "nog steeds erop staan": anders telt
        // bewegen náár de tabel zelf niet mee, blijft de sluit-timer van
        // mouseleave hieronder gewoon doorlopen, en verdwijnt het paneel na
        // ~120ms vanzelf weer terwijl de muis er nog gewoon op staat.
        var details = resolveDetails( e.target );
        if ( ! details ) return;
        clearTimeout( closeTimer );

        var summary = e.target.closest && e.target.closest( '.mk-cart-popup__price-adjustment-summary' );
        if ( ! summary ) return; // alleen de summary zelf mag 'm openen

        openDetails( details );
    }, true );

    // Wegbewegen van de badge ÉN van het tabelletje sluit de tabel altijd,
    // ongeacht of 'ie via hover of via een klik werd geopend — simpeler en
    // voorspelbaarder dan proberen te onthouden hoe 'ie geopend is.
    document.addEventListener( 'mouseleave', function ( e ) {
        var details = resolveDetails( e.target );
        if ( ! details ) return;

        clearTimeout( closeTimer );
        closeTimer = setTimeout( function () { closeDetails( details ); }, HOVER_DELAY_MS );
    }, true );

    // Scrollen (binnen de scrollbare pop-up-lijst óf de pagina zelf) laat een
    // zwevend paneel los van zijn anker ogen — gewoon sluiten i.p.v. live
    // herpositioneren, zelfde patroon als een native title-tooltip.
    document.addEventListener( 'scroll', closeAllFloating, true );
    window.addEventListener( 'resize', closeAllFloating );
} )();
