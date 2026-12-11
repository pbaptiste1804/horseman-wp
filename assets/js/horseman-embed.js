/*!
 * Horseman embed: <horseman-product>, <horseman-cart>, <horseman-checkout>.
 * Plain JavaScript with no dependencies, shipped readable. The same file
 * works on WordPress, custom-built sites and plain HTML pages.
 *
 * Every element reads these attributes:
 *   store  Horseman store ID
 *   key    publishable key (safe in the browser)
 *   api    service address, default https://api.horsemn.com
 *   lang   two-letter language code
 *   currencies  currencies buyers can choose, main first ("USD NGN EUR")
 *
 * Styling: set the --horseman-* custom properties on the element, or target
 * the exposed parts, for example horseman-product::part(button).
 */
( () => {
	'use strict';

	const CART_KEY = 'horseman-cart';
	const CART_CURRENCY_KEY = 'horseman-cart-currency';
	const CURRENCY_KEY = 'horseman-currency';

	const STRINGS = {
		en: { shipNote: 'Shipping is added at checkout.', shipping: 'Shipping', coupon: 'Discount code', apply: 'Apply', discount: 'Discount', subtotal: 'Subtotal', video: 'Play video', add: 'Add to cart', buy: 'Buy now', checkout: 'Checkout', empty: 'Your cart is empty.', total: 'Total', remove: 'Remove', notConnected: 'This store is not connected to Horseman yet.', error: 'Something went wrong. Please try again.', qty: 'Quantity', added: 'Added to your cart.', paying: 'Taking you to payment…', notSold: 'Not sold in %s', every: { one: '%s / %u', many: '%s every %n %u', day: 'day', week: 'week', month: 'month', year: 'year', days: 'days', weeks: 'weeks', months: 'months', years: 'years' } },
		fr: { shipNote: 'La livraison est ajoutée au paiement.', shipping: 'Livraison', coupon: 'Code de réduction', apply: 'Appliquer', discount: 'Remise', subtotal: 'Sous-total', video: 'Lire la vidéo', add: 'Ajouter au panier', buy: 'Acheter', checkout: 'Paiement', empty: 'Votre panier est vide.', total: 'Total', remove: 'Retirer', notConnected: 'Cette boutique n’est pas encore reliée à Horseman.', error: 'Une erreur est survenue. Veuillez réessayer.', qty: 'Quantité', added: 'Ajouté au panier.', paying: 'Redirection vers le paiement…', notSold: 'Non vendu en %s', every: { one: '%s / %u', many: '%s tous les %n %u', day: 'jour', week: 'semaine', month: 'mois', year: 'an', days: 'jours', weeks: 'semaines', months: 'mois', years: 'ans' } },
		es: { shipNote: 'El envío se añade al pagar.', shipping: 'Envío', coupon: 'Código de descuento', apply: 'Aplicar', discount: 'Descuento', subtotal: 'Subtotal', video: 'Ver el vídeo', add: 'Añadir al carrito', buy: 'Comprar', checkout: 'Pagar', empty: 'Tu carrito está vacío.', total: 'Total', remove: 'Quitar', notConnected: 'Esta tienda aún no está conectada a Horseman.', error: 'Algo salió mal. Inténtalo de nuevo.', qty: 'Cantidad', added: 'Añadido al carrito.', paying: 'Te llevamos al pago…', notSold: 'No se vende en %s', every: { one: '%s / %u', many: '%s cada %n %u', day: 'día', week: 'semana', month: 'mes', year: 'año', days: 'días', weeks: 'semanas', months: 'meses', years: 'años' } },
		de: { shipNote: 'Der Versand kommt an der Kasse hinzu.', shipping: 'Versand', coupon: 'Rabattcode', apply: 'Anwenden', discount: 'Rabatt', subtotal: 'Zwischensumme', video: 'Video abspielen', add: 'In den Warenkorb', buy: 'Jetzt kaufen', checkout: 'Zur Kasse', empty: 'Ihr Warenkorb ist leer.', total: 'Summe', remove: 'Entfernen', notConnected: 'Dieser Shop ist noch nicht mit Horseman verbunden.', error: 'Etwas ist schiefgelaufen. Bitte erneut versuchen.', qty: 'Menge', added: 'Zum Warenkorb hinzugefügt.', paying: 'Weiter zur Zahlung…', notSold: 'Nicht in %s erhältlich', every: { one: '%s / %u', many: '%s alle %n %u', day: 'Tag', week: 'Woche', month: 'Monat', year: 'Jahr', days: 'Tage', weeks: 'Wochen', months: 'Monate', years: 'Jahre' } },
		ht: { shipNote: 'Livrezon an ap ajoute lè w ap peye.', shipping: 'Livrezon', coupon: 'Kòd rabè', apply: 'Aplike', discount: 'Rabè', subtotal: 'Soutotal', video: 'Gade videyo a', add: 'Mete nan panye', buy: 'Achte kounye a', checkout: 'Peye', empty: 'Panye w vid.', total: 'Total', remove: 'Retire', notConnected: 'Magazen sa a poko konekte ak Horseman.', error: 'Gen yon pwoblèm. Tanpri eseye ankò.', qty: 'Kantite', added: 'Li nan panye w.', paying: 'N ap mennen w al peye…', notSold: 'Pa vann an %s', every: { one: '%s / %u', many: '%s chak %n %u', day: 'jou', week: 'semèn', month: 'mwa', year: 'ane', days: 'jou', weeks: 'semèn', months: 'mwa', years: 'ane' } }
	};

	/* Players a product video may load. Anything else is ignored. */
	const VIDEO_PLAYER = /^https:\/\/(www\.youtube-nocookie\.com\/embed\/|player\.vimeo\.com\/video\/|iframe\.videodelivery\.net\/|customer-[a-z0-9]+\.cloudflarestream\.com\/)/;
	const videoFrame = ( src, title ) => {
		if ( ! VIDEO_PLAYER.test( src ) ) { return null; }
		const frame = document.createElement( 'iframe' );
		frame.src = src;
		frame.title = title || 'Video';
		frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
		frame.allowFullscreen = true;
		frame.referrerPolicy = 'strict-origin-when-cross-origin';
		return frame;
	};

	const SHARED_CSS = `
		:host { display: block; font: inherit; font-family: var(--horseman-font, inherit); color: var(--horseman-text, currentColor); }
		* { box-sizing: border-box; }
		[hidden] { display: none !important; }
		.box { background: var(--horseman-surface, transparent); border: 1px solid var(--horseman-line, #ddd); border-radius: var(--horseman-radius, 0.75rem); padding: 1.25rem; display: grid; gap: 0.875rem; }
		h2 { font-size: 1.25em; margin: 0; }
		p { margin: 0; }
		.muted { color: var(--horseman-muted, #666); }
		.price { font-size: 1.25em; font-weight: 700; }
		.videos { display: flex; flex-wrap: wrap; gap: 0.5rem; }
		.player { inline-size: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: calc(var(--horseman-radius, 0.75rem) * 0.66); background: #000; }
		.photo img { display: block; inline-size: 100%; block-size: auto; border-radius: calc(var(--horseman-radius, 0.75rem) * 0.66); }
		button { font: inherit; font-weight: 700; min-block-size: 2.75rem; padding: 0 1.25rem; border-radius: calc(var(--horseman-radius, 0.75rem) * 0.75); border: 0; background: var(--horseman-accent, #141210); color: var(--horseman-accent-text, #fff); cursor: pointer; }
		button.secondary { background: transparent; color: inherit; border: 1px solid var(--horseman-line, #ddd); }
		button:disabled { opacity: 0.6; cursor: progress; }
		button:focus-visible, select:focus-visible, input:focus-visible { outline: 3px solid var(--horseman-accent, #141210); outline-offset: 2px; }
		label { display: grid; gap: 0.25rem; font-weight: 600; }
		select, input { font: inherit; min-block-size: 2.75rem; padding: 0 0.75rem; border: 1px solid var(--horseman-line, #ddd); border-radius: 0.5rem; background: transparent; color: inherit; }
		.row { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: end; }
		ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 0.75rem; }
		li { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem; align-items: center; }
		li .row { align-items: center; }
	`;

	const sheet = new CSSStyleSheet();
	sheet.replaceSync( SHARED_CSS );

	/* Cart id kept in the browser. Storage can be unavailable (private
	 * modes, embedded frames), so every access is guarded. */
	const cartStore = {
		get() {
			try { return localStorage.getItem( CART_KEY ) || ''; } catch { return ''; }
		},
		currency() {
			try { return localStorage.getItem( CART_CURRENCY_KEY ) || ''; } catch { return ''; }
		},
		set( id, currency ) {
			try {
				localStorage.setItem( CART_KEY, id );
				if ( currency ) { localStorage.setItem( CART_CURRENCY_KEY, currency ); }
			} catch { /* ignore */ }
			document.dispatchEvent( new CustomEvent( 'horseman:cart-changed' ) );
		}
	};

	/* The currency the shopper picked, if the store offers more than one.
	 * The first currency in the list is the store's main one. */
	const currencyStore = {
		get( list ) {
			if ( ! list.length ) { return ''; }
			let saved = '';
			try { saved = localStorage.getItem( CURRENCY_KEY ) || ''; } catch { /* ignore */ }
			return list.includes( saved ) ? saved : list[ 0 ];
		},
		set( code ) {
			try { localStorage.setItem( CURRENCY_KEY, code ); } catch { /* ignore */ }
			document.dispatchEvent( new CustomEvent( 'horseman:currency-changed', { detail: { currency: code } } ) );
		}
	};
	const listOf = ( raw ) => ( raw || '' ).split( /[\s,]+/ ).filter( ( c ) => /^[A-Z]{3}$/.test( c ) );
	// Currencies without cents: the engine sends 15000 for 15,000 XAF.
	const ZERO_DECIMAL = new Set( [ 'BIF', 'CLP', 'DJF', 'GNF', 'HUF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'TWD', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' ] );
	const formatMoney = ( amount, currency, lang ) => {
		const zero = ZERO_DECIMAL.has( currency );
		const value = zero ? amount : amount / 100;
		try {
			const opts = { style: 'currency', currency };
			if ( zero ) {
				opts.minimumFractionDigits = 0;
				opts.maximumFractionDigits = 0;
			}
			return new Intl.NumberFormat( lang || undefined, opts ).format( value );
		} catch {
			return `${ value.toFixed( zero ? 0 : 2 ) } ${ currency }`;
		}
	};

	class HorsemanElement extends HTMLElement {
		constructor() {
			super();
			this.attachShadow( { mode: 'open' } );
			this.shadowRoot.adoptedStyleSheets = [ sheet ];
		}

		get t() {
			const lang = ( this.getAttribute( 'lang' ) || document.documentElement.lang || 'en' ).slice( 0, 2 );
			return STRINGS[ lang ] || STRINGS.en;
		}

		get connected() {
			return Boolean( this.getAttribute( 'store' ) && this.getAttribute( 'key' ) );
		}

		async api( path, options = {} ) {
			const base = ( this.getAttribute( 'api' ) || 'https://api.horsemn.com' ).replace( /\/$/, '' );
			const url = `${ base }/v1/stores/${ encodeURIComponent( this.getAttribute( 'store' ) ) }${ path }`;
			const response = await fetch( url, {
				...options,
				headers: {
					'Authorization': `Bearer ${ this.getAttribute( 'key' ) }`,
					'Horseman-Version': '2027-01-15',
					'Content-Type': 'application/json',
					...( options.headers || {} )
				}
			} );
			if ( ! response.ok ) {
				const err = new Error( `Horseman ${ response.status }` );
				try {
					const body = await response.json();
					// The engine explains conflicts (sold out, payments not set up) in plain words.
					if ( response.status === 409 && body && body.error ) { err.userMessage = body.error.message; }
					// So are problems with a discount code (expired, used up, minimum not met).
					if ( body && body.error && ( body.error.code === 'invalid_coupon' || body.error.code === 'nothing_to_pay' ) ) { err.userMessage = body.error.message; }
				} catch { /* no JSON body */ }
				throw err;
			}
			return response.status === 204 ? null : response.json();
		}

		money( amount, currency ) {
			return formatMoney( amount, currency, this.getAttribute( 'lang' ) );
		}

		get currencies() {
			return listOf( this.getAttribute( 'currencies' ) );
		}

		/* The shopper's currency, or '' when the store sells in one only. */
		get currency() {
			return currencyStore.get( this.currencies );
		}

		/* "$15.00 / month", "$40.00 every 3 months". */
		per( price, r ) {
			if ( ! r || ! r.interval ) { return price; }
			const e = this.t.every || STRINGS.en.every;
			const n = r.interval_count || 1;
			return n === 1 ? e.one.replace( '%s', price ).replace( '%u', e[ r.interval ] ) : e.many.replace( '%s', price ).replace( '%n', String( n ) ).replace( '%u', e[ r.interval + 's' ] );
		}

		message( text ) {
			this.shadowRoot.replaceChildren();
			const p = document.createElement( 'p' );
			p.className = 'muted';
			p.setAttribute( 'part', 'message' );
			p.textContent = text;
			this.shadowRoot.append( p );
		}

		status( region, text ) {
			region.textContent = text;
		}

		async ensureCart() {
			let id = cartStore.get();
			const cur = this.currency;
			if ( id && cur && cartStore.currency() !== cur ) {
				id = await this.moveCart( id, cur );
			}
			if ( ! id ) {
				const cart = await this.api( '/carts', { method: 'POST', body: JSON.stringify( cur ? { currency: cur } : {} ) } );
				id = cart.id;
				cartStore.set( id, cart.currency );
			}
			return id;
		}

		/* A cart has one currency. When the shopper switches, start a cart in
		 * the new currency with the same items; items without a price in it
		 * show as unavailable there. */
		async moveCart( oldId, cur ) {
			let old;
			try { old = await this.api( `/carts/${ encodeURIComponent( oldId ) }` ); } catch { return ''; }
			if ( old.currency === cur ) { cartStore.set( old.id, cur ); return old.id; }
			const cart = await this.api( '/carts', { method: 'POST', body: JSON.stringify( { currency: cur } ) } );
			for ( const l of old.lines || [] ) {
				try {
					await this.api( `/carts/${ encodeURIComponent( cart.id ) }/lines`, { method: 'POST', body: JSON.stringify( { variant: l.variant, quantity: l.quantity } ) } );
				} catch { /* not sold in this currency */ }
			}
			cartStore.set( cart.id, cur );
			return cart.id;
		}

		async goToCheckout( body ) {
			if ( body.lines && this.currency ) { body = { ...body, currency: this.currency }; }
			// The pay page and renewal emails use the site's language.
			body = { ...body, lang: ( this.getAttribute( 'lang' ) || document.documentElement.lang || 'en' ).slice( 0, 2 ) };
			const checkout = await this.api( '/checkouts', { method: 'POST', body: JSON.stringify( { ...body, return_url: location.href } ) } );
			if ( checkout && checkout.url ) {
				location.assign( checkout.url );
			}
		}
	}

	class HorsemanProduct extends HorsemanElement {
		async connectedCallback() {
			if ( this.querySelector( '[data-horseman-page]' ) ) {
				// The server already drew the page in light DOM; show it and add behaviour.
				this.shadowRoot.replaceChildren( document.createElement( 'slot' ) );
				this.enhancePage();
				return;
			}
			if ( ! this.connected ) { this.message( this.t.notConnected ); return; }
			const id = this.getAttribute( 'product' );
			if ( ! id ) { this.message( this.t.error ); return; }
			try {
				this.product = await this.api( `/products/${ encodeURIComponent( id ) }` );
				this.render();
			} catch {
				this.message( this.t.error );
			}
		}

		/* ---------- Server-rendered product page ---------- */

		enhancePage() {
			const page = this.querySelector( '[data-horseman-page]' );
			const snapEl = page.querySelector( 'script[data-horseman-snapshot]' );
			let data;
			try { data = JSON.parse( snapEl.textContent ); } catch { return; }
			this.data = data;

			const form = page.querySelector( '[data-buy]' );
			const fieldsets = [ ...form.querySelectorAll( '.hm-option' ) ];
			const priceNow = page.querySelector( '[data-price-now]' );
			const priceWas = page.querySelector( '[data-price-was]' );
			const addBtn = form.querySelector( '[data-add]' );
			const addLabel = form.querySelector( '[data-add-label]' );
			const addPrice = form.querySelector( '[data-add-price]' );
			const buyNow = form.querySelector( '[data-buynow]' );
			const qty = form.querySelector( 'input[name="quantity"]' );
			const note = form.querySelector( '[data-status]' );
			const bar = page.querySelector( '[data-bar]' );
			const barPrice = page.querySelector( '[data-bar-price]' );
			const barAdd = page.querySelector( '[data-bar-add]' );
			const L = form.dataset;

			const every = L.every && L.every.includes( '%s' ) ? L.every : '%s';
			const money = ( v ) => ( v === null || v === undefined ) ? '' : this.money( v, data.currency );
			const perMoney = ( v ) => { const m = money( v ); return m ? every.replace( '%s', m ) : ''; };
			const fromLabel = () => {
				if ( data.price_min === null ) { return ( L.labelNotSold || '%s' ).replace( '%s', data.currency ); }
				return data.price_min === data.price_max ? perMoney( data.price_min ) : every.replace( '%s', ( L.labelFrom || 'From %s' ).replace( '%s', money( data.price_min ) ) );
			};

			// Prices per currency. this.base keeps the main-currency figures;
			// applyCurrency() rewrites data for the shopper's currency.
			const main = data.currency;
			this.base = {
				variants: data.variants.map( ( v ) => ( { ...v, prices: v.prices || {} } ) ),
				price: data.base_price,
				prices: data.base_prices || {}
			};
			const applyCurrency = () => {
				const cur = this.currency || main;
				const b = this.base;
				data.currency = cur;
				data.variants.forEach( ( v, i ) => {
					const bv = b.variants[ i ];
					const p = cur === main ? bv.price : ( bv.prices[ cur ] ?? null );
					v.price = p;
					v.compare = cur === main ? bv.compare : null;
					v.in_stock = bv.in_stock && p !== null;
				} );
				data.base_price = cur === main ? b.price : ( b.prices[ cur ] ?? null );
				const all = data.variants.length ? data.variants.map( ( v ) => v.price ).filter( ( p ) => p !== null ) : ( data.base_price === null ? [] : [ data.base_price ] );
				data.price_min = all.length ? Math.min( ...all ) : null;
				data.price_max = all.length ? Math.max( ...all ) : null;
			};

			const chosen = () => {
				const out = {};
				fieldsets.forEach( ( fs ) => {
					const input = fs.querySelector( 'input:checked' );
					if ( input ) { out[ fs.dataset.option ] = input.value; }
				} );
				return out;
			};
			const matches = ( v, sel ) => Object.entries( sel ).every( ( [ k, val ] ) => v.options[ k ] === val );
			const current = () => {
				if ( ! data.variants.length ) { return { id: data.id, price: data.base_price ?? data.price_min, in_stock: data.price_min !== null }; }
				const sel = chosen();
				if ( Object.keys( sel ).length < fieldsets.length ) { return null; }
				return data.variants.find( ( v ) => matches( v, sel ) ) || false;
			};

			// Grey out values that cannot be bought with the other choices.
			const markAvailability = () => {
				const sel = chosen();
				fieldsets.forEach( ( fs ) => {
					const name = fs.dataset.option;
					const others = { ...sel };
					delete others[ name ];
					fs.querySelectorAll( 'input' ).forEach( ( input ) => {
						const ok = data.variants.some( ( v ) => v.in_stock && v.options[ name ] === input.value && matches( v, others ) );
						const pill = input.closest( '.hm-pill' );
						const off = data.variants.length > 0 && ! ok;
						pill.toggleAttribute( 'data-unavailable', off );
						// Say it to screen readers too, not only with the crossed-out look.
						const na = pill.querySelector( '[data-na]' );
						if ( na ) { na.textContent = off ? ' ' + ( L.labelNa || '' ) : ''; }
					} );
					const picked = fs.querySelector( 'input:checked' );
					fs.querySelector( '[data-chosen]' ).textContent = picked ? picked.value : '';
				} );
			};

			const setPrice = ( text ) => {
				if ( priceNow.textContent === text ) { return; }
				priceNow.textContent = text;
				priceNow.classList.remove( 'is-changing' );
				void priceNow.offsetWidth; // restart the tick animation
				priceNow.classList.add( 'is-changing' );
			};

			const update = () => {
				applyCurrency();
				markAvailability();
				const v = current();
				let ready = false;
				if ( v === null ) {
					setPrice( fromLabel() );
					addLabel.textContent = L.labelChoose;
					addPrice.textContent = '';
				} else if ( v === false ) {
					setPrice( fromLabel() );
					addLabel.textContent = L.labelUnavailable;
					addPrice.textContent = '';
				} else if ( ! v.in_stock ) {
					setPrice( perMoney( v.price ) || fromLabel() );
					addLabel.textContent = L.labelSoldout;
					addPrice.textContent = '';
				} else {
					const n = Math.max( 1, parseInt( qty.value, 10 ) || 1 );
					setPrice( perMoney( v.price ) );
					addLabel.textContent = L.labelBuy || L.labelAdd;
					addPrice.textContent = money( v.price * n );
					ready = true;
				}
				priceWas.hidden = ! ( v && v.compare && v.compare > v.price );
				priceWas.textContent = v && v.compare ? money( v.compare ) : '';
				setOff( addBtn, ! ready );
				setOff( buyNow, ! ready );
				barPrice.textContent = priceNow.textContent;
				barAdd.textContent = addLabel.textContent;
				if ( v && Number.isInteger( v.image ) ) { this.showSlide( v.image, false ); }
			};

			fieldsets.forEach( ( fs ) => fs.addEventListener( 'change', () => { note.textContent = ''; update(); } ) );
			form.querySelectorAll( '[data-step]' ).forEach( ( b ) => b.addEventListener( 'click', () => {
				qty.value = String( Math.max( 1, ( parseInt( qty.value, 10 ) || 1 ) + Number( b.dataset.step ) ) );
				update();
			} ) );
			qty.addEventListener( 'input', update );

			const line = () => ( { variant: current().id, quantity: Math.max( 1, parseInt( qty.value, 10 ) || 1 ) } );
			// Pressing a button that cannot be used yet says why and moves to the first open choice.
			const explain = () => {
				note.textContent = addLabel.textContent;
				( fieldsets.find( ( fs ) => ! fs.querySelector( 'input:checked' ) ) )?.querySelector( 'input' )?.focus();
			};
			form.addEventListener( 'submit', async ( e ) => {
				e.preventDefault();
				if ( isOff( addBtn ) ) { explain(); return; }
				if ( ! this.connected ) { note.textContent = this.t.notConnected; return; }
				setOff( addBtn, true );
				try {
					const cartId = await this.ensureCart();
					await this.api( `/carts/${ encodeURIComponent( cartId ) }/lines`, { method: 'POST', body: JSON.stringify( line() ) } );
					cartStore.set( cartId );
					note.textContent = this.t.added;
				} catch ( e ) {
					note.textContent = e.userMessage || this.t.error;
				} finally {
					update();
				}
			} );
			buyNow.addEventListener( 'click', async () => {
				if ( isOff( buyNow ) ) { explain(); return; }
				if ( ! this.connected ) { note.textContent = this.t.notConnected; return; }
				setOff( buyNow, true );
				note.textContent = this.t.paying;
				try {
					await this.goToCheckout( { lines: [ line() ] } );
				} catch ( e ) {
					note.textContent = e.userMessage || this.t.error;
					setOff( buyNow, false );
				}
			} );

			// Phone buy bar: shows once the main button scrolls out of view.
			if ( bar ) {
				bar.hidden = false;
				let queued = false;
				const place = () => {
					queued = false;
					bar.toggleAttribute( 'data-show', buyNow.getBoundingClientRect().bottom < 0 );
				};
				addEventListener( 'scroll', () => {
					if ( ! queued ) { queued = true; requestAnimationFrame( place ); }
				}, { passive: true } );
				place();
				barAdd.addEventListener( 'click', () => {
					if ( isOff( buyNow ) ) {
						form.scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'center' } );
						( fieldsets.find( ( fs ) => ! fs.querySelector( 'input:checked' ) ) || fieldsets[ 0 ] )?.querySelector( 'input' )?.focus( { preventScroll: true } );
					} else {
						buyNow.click();
					}
				} );
			}

			this.wireStage( page );
			update();
			document.addEventListener( 'horseman:currency-changed', () => { note.textContent = ''; update(); } );
			// Back from checkout: thank the buyer, or say a transfer is on its way.
			const back = new URLSearchParams( location.search ).get( 'horseman_status' );
			if ( back === 'paid' && L.labelPaid ) {
				note.textContent = L.labelPaid;
			} else if ( back === 'pending' && L.labelPending ) {
				note.textContent = L.labelPending;
			}
			this.refreshLive( update );
		}

		/* Photo track: native scroll snap, thumbnail buttons, status after settling. */
		wireStage( page ) {
			const track = page.querySelector( '.hm-stage__track' );
			const thumbs = [ ...page.querySelectorAll( '.hm-thumb' ) ];
			const status = page.querySelector( '[data-stage-status]' );
			if ( ! track ) { return; }
			this.track = track;
			const slides = [ ...track.children ];
			const active = () => Math.round( track.scrollLeft / Math.max( 1, track.clientWidth ) );
			const sync = ( announce ) => {
				const i = active();
				thumbs.forEach( ( t, n ) => t.setAttribute( 'aria-current', String( n === i ) ) );
				slides.forEach( ( slide, n ) => { if ( n !== i && slide.hmPlay ) { slide.replaceChildren( slide.hmPlay ); slide.hmPlay = null; } } );
				if ( announce && status && slides[ i ] ) { status.textContent = slides[ i ].getAttribute( 'aria-label' ); }
			};
			thumbs.forEach( ( t ) => t.addEventListener( 'click', () => this.showSlide( Number( t.dataset.go ), true ) ) );
			track.addEventListener( 'click', ( event ) => {
				const play = event.target.closest( '[data-horseman-video]' );
				const frame = play && videoFrame( play.dataset.horsemanVideo, play.dataset.title );
				if ( ! frame ) { return; }
				const slide = play.parentElement;
				slide.hmPlay = play;
				slide.replaceChildren( frame );
			} );
			if ( 'onscrollend' in window ) {
				track.addEventListener( 'scrollend', () => sync( true ) );
			} else {
				let timer;
				track.addEventListener( 'scroll', () => { clearTimeout( timer ); timer = setTimeout( () => sync( true ), 120 ); } );
			}
			sync( false );
		}

		showSlide( index, fromUser ) {
			const track = this.track;
			if ( ! track || ! track.children[ index ] ) { return; }
			const left = index * track.clientWidth;
			if ( Math.abs( track.scrollLeft - left ) < 2 ) { return; }
			track.scrollTo( { left, behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
			if ( fromUser ) { track.focus( { preventScroll: true } ); }
		}

		/* When connected, replace synced prices and stock with live values. */
		async refreshLive( update ) {
			if ( ! this.connected || ! this.data.id ) { return; }
			try {
				const live = await this.api( `/products/${ encodeURIComponent( this.data.id ) }` );
				const byId = new Map( ( live.variants || [] ).map( ( v ) => [ String( v.id ), v ] ) );
				this.base.variants.forEach( ( v ) => {
					const l = byId.get( v.id );
					if ( l ) {
						v.price = l.price;
						v.compare = l.compare_at_price || null;
						v.prices = l.prices || {};
						v.in_stock = l.in_stock !== false;
					}
				} );
				if ( ! this.data.variants.length && live.variants && live.variants[ 0 ] ) {
					this.base.price = live.variants[ 0 ].price;
					this.base.prices = live.variants[ 0 ].prices || {};
				}
				update();
			} catch {
				// Keep the synced snapshot; checkout re-prices on the server anyway.
			}
		}

		render() {
			const p = this.product;
			const t = this.t;
			const box = document.createElement( 'section' );
			box.className = 'box';
			box.setAttribute( 'part', 'box' );
			box.setAttribute( 'aria-label', p.name );

			const title = document.createElement( 'h2' );
			title.setAttribute( 'part', 'title' );
			title.textContent = p.name;

			const price = document.createElement( 'p' );
			price.className = 'price';
			price.setAttribute( 'part', 'price' );

			const row = document.createElement( 'div' );
			row.className = 'row';

			let variantSelect = null;
			const variants = Array.isArray( p.variants ) ? p.variants : [];
			if ( variants.length > 1 ) {
				const label = document.createElement( 'label' );
				label.textContent = p.option_label || '';
				variantSelect = document.createElement( 'select' );
				variants.forEach( ( v ) => {
					const o = document.createElement( 'option' );
					o.value = v.id;
					o.textContent = v.name;
					o.disabled = v.in_stock === false;
					variantSelect.append( o );
				} );
				label.append( variantSelect );
				row.append( label );
			}

			const qtyLabel = document.createElement( 'label' );
			qtyLabel.textContent = t.qty;
			const qty = document.createElement( 'input' );
			qty.type = 'number';
			qty.min = '1';
			qty.value = '1';
			qty.inputMode = 'numeric';
			qty.style.inlineSize = '5.5rem';
			qtyLabel.append( qty );
			row.append( qtyLabel );

			const current = () => variants.find( ( v ) => v.id === variantSelect?.value ) || variants[ 0 ] || p;
			const showPrice = () => {
				const v = current();
				const cur = this.currency || p.currency;
				const amount = cur === p.currency ? v.price : ( v.prices || {} )[ cur ];
				price.textContent = amount === undefined || amount === null ? t.notSold.replace( '%s', cur ) : this.per( this.money( amount, cur ), v.recurring );
			};
			document.addEventListener( 'horseman:currency-changed', showPrice );
			variantSelect?.addEventListener( 'change', showPrice );
			showPrice();

			const actions = document.createElement( 'div' );
			actions.className = 'row';
			const add = document.createElement( 'button' );
			add.type = 'button';
			add.className = 'secondary';
			add.setAttribute( 'part', 'button button-secondary' );
			add.textContent = t.add;
			const buy = document.createElement( 'button' );
			buy.type = 'button';
			buy.setAttribute( 'part', 'button' );
			buy.textContent = t.buy;
			actions.append( add, buy );

			const live = document.createElement( 'p' );
			live.className = 'muted';
			live.setAttribute( 'role', 'status' );

			const line = () => ( { variant: current().id || p.id, quantity: Math.max( 1, parseInt( qty.value, 10 ) || 1 ) } );

			add.addEventListener( 'click', async () => {
				add.disabled = true;
				try {
					const cartId = await this.ensureCart();
					await this.api( `/carts/${ encodeURIComponent( cartId ) }/lines`, { method: 'POST', body: JSON.stringify( line() ) } );
					cartStore.set( cartId );
					this.status( live, t.added );
				} catch {
					this.status( live, t.error );
				} finally {
					add.disabled = false;
				}
			} );

			buy.addEventListener( 'click', async () => {
				buy.disabled = true;
				this.status( live, t.paying );
				try {
					await this.goToCheckout( { lines: [ line() ] } );
				} catch {
					this.status( live, t.error );
					buy.disabled = false;
				}
			} );

			// Main photo, loaded at the size the element is drawn at. Photos kept by
			// Horseman come in three widths and, when available, WebP.
			const shot = Array.isArray( p.image_sources ) && p.image_sources[ 0 ] ? p.image_sources[ 0 ] : ( p.images && p.images[ 0 ] ? { url: p.images[ 0 ] } : null );
			if ( shot && /^https:\/\//.test( shot.url ) && ! this.hasAttribute( 'no-photo' ) ) {
				const wide = Math.ceil( this.getBoundingClientRect().width );
				const sizes = wide > 0 ? `${ wide }px` : '100vw';
				const pic = document.createElement( 'picture' );
				pic.className = 'photo';
				if ( shot.webp_srcset ) {
					const src = document.createElement( 'source' );
					src.type = 'image/webp';
					src.srcset = shot.webp_srcset;
					src.sizes = sizes;
					pic.append( src );
				}
				const img = document.createElement( 'img' );
				img.setAttribute( 'part', 'photo' );
				img.alt = p.name;
				img.decoding = 'async';
				if ( shot.width && shot.height ) { img.width = shot.width; img.height = shot.height; }
				if ( shot.srcset ) { img.sizes = sizes; img.srcset = shot.srcset; }
				img.src = shot.url;
				pic.append( img );
				box.append( pic );
			}
			const clips = ( Array.isArray( p.video_sources ) ? p.video_sources : [] ).filter( ( v ) => v && VIDEO_PLAYER.test( v.embed_url || '' ) );
			if ( clips.length && ! this.hasAttribute( 'no-video' ) ) {
				const list = document.createElement( 'div' );
				list.className = 'videos';
				clips.forEach( ( clip, n ) => {
					const play = document.createElement( 'button' );
					play.type = 'button';
					play.className = 'secondary';
					play.textContent = clips.length > 1 ? `${ t.video } ${ n + 1 }` : t.video;
					play.addEventListener( 'click', () => {
						const frame = videoFrame( clip.embed_url, `${ p.name }: ${ t.video }` );
						frame.className = 'player';
						( box.querySelector( '.player, .photo' ) || list ).replaceWith( frame );
						if ( ! list.isConnected ) { frame.after( list ); }
					} );
					list.append( play );
				} );
				box.append( list );
			}
			box.append( title );
			if ( p.summary ) {
				const s = document.createElement( 'p' );
				s.className = 'muted';
				s.textContent = p.summary;
				box.append( s );
			}
			box.append( price, row, actions, live );
			this.shadowRoot.replaceChildren( box );
		}
	}

	class HorsemanCart extends HorsemanElement {
		connectedCallback() {
			this.refresh = () => this.load();
			document.addEventListener( 'horseman:cart-changed', this.refresh );
			document.addEventListener( 'horseman:currency-changed', this.refresh );
			this.load();
		}

		disconnectedCallback() {
			document.removeEventListener( 'horseman:cart-changed', this.refresh );
			document.removeEventListener( 'horseman:currency-changed', this.refresh );
		}

		async load() {
			if ( ! this.connected ) { this.message( this.t.notConnected ); return; }
			const id = cartStore.get();
			if ( ! id ) { this.message( this.t.empty ); return; }
			try {
				let cart = await this.api( `/carts/${ encodeURIComponent( id ) }` );
				const cur = this.currency;
				if ( cur && cart.currency !== cur ) {
					const moved = await this.moveCart( id, cur ); // fires cart-changed, which loads again
					if ( moved ) { return; }
				}
				this.render( cart );
			} catch {
				this.message( this.t.error );
			}
		}

		render( cart ) {
			const t = this.t;
			const lines = Array.isArray( cart.lines ) ? cart.lines : [];
			if ( ! lines.length ) { this.message( t.empty ); return; }
			const box = document.createElement( 'section' );
			box.className = 'box';
			box.setAttribute( 'part', 'box' );
			box.setAttribute( 'aria-label', t.checkout );
			const list = document.createElement( 'ul' );
			lines.forEach( ( l ) => {
				const li = document.createElement( 'li' );
				const name = document.createElement( 'span' );
				name.textContent = l.name;
				const right = document.createElement( 'span' );
				right.className = 'row';
				const qty = document.createElement( 'input' );
				qty.type = 'number';
				qty.min = '0';
				qty.max = '9999';
				qty.value = String( l.quantity );
				qty.inputMode = 'numeric';
				qty.style.inlineSize = '4.5rem';
				qty.setAttribute( 'part', 'quantity' );
				qty.setAttribute( 'aria-label', `${ t.qty }, ${ l.name }` );
				qty.addEventListener( 'change', async () => {
					const n = Math.floor( Number( qty.value ) );
					if ( ! Number.isFinite( n ) || n < 0 || n > 9999 ) { qty.value = String( l.quantity ); return; }
					if ( n === l.quantity ) { return; }
					qty.disabled = true;
					try {
						await this.api( `/carts/${ encodeURIComponent( cart.id ) }/lines/${ encodeURIComponent( l.id ) }`, { method: 'PATCH', body: JSON.stringify( { quantity: n } ) } );
						cartStore.set( cart.id );
					} catch {
						qty.value = String( l.quantity );
						qty.disabled = false;
					}
				} );
				const amount = document.createElement( 'span' );
				amount.textContent = this.per( this.money( l.total, cart.currency ), l.recurring );
				const remove = document.createElement( 'button' );
				remove.type = 'button';
				remove.className = 'secondary';
				remove.setAttribute( 'part', 'button button-secondary' );
				remove.textContent = t.remove;
				remove.setAttribute( 'aria-label', `${ t.remove } ${ l.name }` );
				remove.addEventListener( 'click', async () => {
					remove.disabled = true;
					try {
						await this.api( `/carts/${ encodeURIComponent( cart.id ) }/lines/${ encodeURIComponent( l.id ) }`, { method: 'DELETE' } );
						cartStore.set( cart.id );
					} catch {
						remove.disabled = false;
					}
				} );
				right.append( qty, amount, remove );
				li.append( name, right );
				list.append( li );
			} );
			const total = document.createElement( 'p' );
			total.className = 'price';
			total.setAttribute( 'part', 'price' );
			total.textContent = `${ t.total }: ${ this.money( cart.total, cart.currency ) }`;
			box.append( list );
			// A code the buyer typed, or a discount that applies by itself.
			if ( cart.discount > 0 ) {
				const sums = document.createElement( 'p' );
				sums.className = 'muted';
				sums.setAttribute( 'part', 'discount' );
				sums.textContent = `${ t.subtotal }: ${ this.money( cart.subtotal, cart.currency ) } · ${ t.discount }${ cart.discount_label ? ` (${ cart.discount_label })` : '' }: -${ this.money( cart.discount, cart.currency ) }`;
				box.append( sums );
			}
			// Items that ship: the price, once the cart knows where it goes, or a note.
			if ( cart.shipping_required ) {
				const ship = document.createElement( 'p' );
				ship.className = 'muted';
				ship.setAttribute( 'part', 'shipping' );
				ship.textContent = cart.shipping_rate
					? `${ t.shipping }${ cart.shipping_label ? ` (${ cart.shipping_label })` : '' }: ${ this.money( cart.shipping, cart.currency ) }`
					: t.shipNote;
				box.append( ship );
			}
			if ( ! this.hasAttribute( 'no-coupon' ) ) {
				const form = document.createElement( 'form' );
				form.className = 'row';
				const field = document.createElement( 'label' );
				field.textContent = t.coupon;
				const code = document.createElement( 'input' );
				code.name = 'coupon';
				code.autocomplete = 'off';
				code.autocapitalize = 'characters';
				code.spellcheck = false;
				code.maxLength = 30;
				code.value = cart.coupon || '';
				code.setAttribute( 'part', 'coupon' );
				field.append( code );
				const apply = document.createElement( 'button' );
				apply.type = 'submit';
				apply.className = 'secondary';
				apply.setAttribute( 'part', 'button button-secondary' );
				apply.textContent = t.apply;
				const said = document.createElement( 'p' );
				said.className = 'muted';
				said.setAttribute( 'role', 'status' );
				said.textContent = cart.coupon_problem || '';
				form.append( field, apply );
				form.addEventListener( 'submit', async ( event ) => {
					event.preventDefault();
					const typed = code.value.trim();
					if ( ! typed && ! cart.coupon ) { return; }
					apply.disabled = true;
					try {
						const path = `/carts/${ encodeURIComponent( cart.id ) }/coupon`;
						await this.api( path, typed ? { method: 'PUT', body: JSON.stringify( { code: typed } ) } : { method: 'DELETE' } );
						cartStore.set( cart.id );
					} catch ( err ) {
						said.textContent = err.userMessage || t.error;
						apply.disabled = false;
					}
				} );
				box.append( form, said );
			}
			box.append( total );
			if ( this.getAttribute( 'checkout-button' ) !== 'false' ) {
				const go = document.createElement( 'button' );
				go.type = 'button';
				go.setAttribute( 'part', 'button' );
				go.textContent = t.checkout;
				go.addEventListener( 'click', async () => {
					go.disabled = true;
					try { await this.goToCheckout( { cart: cart.id } ); } catch { go.disabled = false; }
				} );
				box.append( go );
			}
			this.shadowRoot.replaceChildren( box );
		}
	}

	class HorsemanCheckout extends HorsemanElement {
		connectedCallback() {
			if ( ! this.connected ) { this.message( this.t.notConnected ); return; }
			const t = this.t;
			const box = document.createElement( 'section' );
			box.className = 'box';
			box.setAttribute( 'part', 'box' );
			box.setAttribute( 'aria-label', t.checkout );
			const go = document.createElement( 'button' );
			go.type = 'button';
			go.setAttribute( 'part', 'button' );
			go.textContent = t.checkout;
			const live = document.createElement( 'p' );
			live.className = 'muted';
			live.setAttribute( 'role', 'status' );
			go.addEventListener( 'click', async () => {
				go.disabled = true;
				this.status( live, t.paying );
				const product = this.getAttribute( 'product' );
				try {
					const body = product ? { lines: [ { variant: product, quantity: 1 } ] } : { cart: cartStore.get() };
					await this.goToCheckout( body );
				} catch {
					this.status( live, t.error );
					go.disabled = false;
				}
			} );
			box.append( go, live );
			this.shadowRoot.replaceChildren( box );
		}
	}

	/* Shop grid: collection filters over server-rendered cards. */
	class HorsemanShop extends HTMLElement {
		connectedCallback() {
			const bar = this.querySelector( '[data-filters]' );
			if ( ! bar ) { return; }
			const cards = [ ...this.querySelectorAll( '.hm-card' ) ];
			const count = this.querySelector( '[data-count]' );
			const status = this.querySelector( '[data-filter-status]' );
			const buttons = [ ...bar.querySelectorAll( 'button' ) ];
			bar.hidden = false;
			const apply = ( key, label ) => {
				let shown = 0;
				const change = () => {
					cards.forEach( ( c ) => {
						const show = ! key || c.dataset.collection === key;
						c.hidden = ! show;
						if ( show ) { shown++; }
					} );
					buttons.forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.filter === key ) ) );
					const text = shown === 1 ? count.dataset.one : ( count.dataset.many || '%s' ).replace( '%s', String( shown ) );
					count.textContent = text;
					if ( status ) { status.textContent = `${ label }: ${ text }`; }
				};
				// Cards glide to their new places where view transitions exist.
				if ( document.startViewTransition && ! matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
					cards.forEach( ( c, i ) => { c.style.viewTransitionName = `hm-card-${ i }`; } );
					document.startViewTransition( change ).finished.finally( () => cards.forEach( ( c ) => { c.style.viewTransitionName = ''; } ) );
				} else {
					change();
				}
			};
			buttons.forEach( ( b ) => b.addEventListener( 'click', () => apply( b.dataset.filter, b.textContent.trim() ) ) );
		}
	}

	// Buttons that cannot be used yet stay in the tab order (aria-disabled), so
	// keyboard and screen reader users can still reach them and hear why.
	const setOff = ( btn, off ) => { if ( off ) { btn.setAttribute( 'aria-disabled', 'true' ); } else { btn.removeAttribute( 'aria-disabled' ); } };
	const isOff = ( btn ) => btn.getAttribute( 'aria-disabled' ) === 'true';

	const define = ( name, ctor ) => { if ( ! customElements.get( name ) ) customElements.define( name, ctor ); };
	define( 'horseman-product', HorsemanProduct );
	define( 'horseman-cart', HorsemanCart );
	define( 'horseman-checkout', HorsemanCheckout );
	define( 'horseman-shop', HorsemanShop );

	/* Currency pickers and shop prices. Pickers are plain selects printed
	 * by the plugin; the first option is the store's main currency. */
	const wireCurrency = () => {
		const pickers = [ ...document.querySelectorAll( 'select[data-hm-currency]' ) ];
		const list = pickers.length ? [ ...pickers[ 0 ].options ].map( ( o ) => o.value ) : listOf( document.querySelector( '[currencies]' )?.getAttribute( 'currencies' ) );
		if ( list.length < 2 ) { return; }
		const lang = document.documentElement.lang || undefined;
		let names = null;
		try { names = new Intl.DisplayNames( lang ? [ lang ] : undefined, { type: 'currency' } ); } catch { /* code only */ }
		const show = () => {
			const cur = currencyStore.get( list );
			pickers.forEach( ( s ) => { s.value = cur; } );
			document.querySelectorAll( '[data-hm-prices]' ).forEach( ( el ) => {
				let ranges = {};
				try { ranges = JSON.parse( el.dataset.hmPrices ); } catch { /* keep server text */ }
				if ( ! el.dataset.hmDefault ) { el.dataset.hmDefault = el.textContent; }
				const r = ranges[ cur ];
				if ( ! r ) { el.textContent = cur === list[ 0 ] ? el.dataset.hmDefault : ( STRINGS[ ( lang || 'en' ).slice( 0, 2 ) ] || STRINGS.en ).notSold.replace( '%s', cur ); return; }
				const low = formatMoney( r[ 0 ], cur, lang );
				const text = r[ 0 ] === r[ 1 ] ? low : ( el.dataset.hmFrom || 'From %s' ).replace( '%s', low );
				el.textContent = el.dataset.hmEvery && el.dataset.hmEvery.includes( '%s' ) ? el.dataset.hmEvery.replace( '%s', text ) : text;
			} );
		};
		pickers.forEach( ( s ) => {
			if ( names ) {
				[ ...s.options ].forEach( ( o ) => { const n = names.of( o.value ); if ( n && n !== o.value ) { o.textContent = `${ o.value } · ${ n }`; } } );
			}
			s.addEventListener( 'change', () => currencyStore.set( s.value ) );
		} );
		document.addEventListener( 'horseman:currency-changed', show );
		show();
	};
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', wireCurrency );
	} else {
		wireCurrency();
	}
} )();
