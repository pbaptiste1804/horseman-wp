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
 *
 * Styling: set the --horseman-* custom properties on the element, or target
 * the exposed parts, for example horseman-product::part(button).
 */
( () => {
	'use strict';

	const CART_KEY = 'horseman-cart';

	const STRINGS = {
		en: { add: 'Add to cart', buy: 'Buy now', checkout: 'Checkout', empty: 'Your cart is empty.', total: 'Total', remove: 'Remove', notConnected: 'This store is not connected to Horseman yet.', error: 'Something went wrong. Please try again.', qty: 'Quantity', added: 'Added to your cart.', paying: 'Taking you to payment…' },
		fr: { add: 'Ajouter au panier', buy: 'Acheter', checkout: 'Paiement', empty: 'Votre panier est vide.', total: 'Total', remove: 'Retirer', notConnected: 'Cette boutique n’est pas encore reliée à Horseman.', error: 'Une erreur est survenue. Veuillez réessayer.', qty: 'Quantité', added: 'Ajouté au panier.', paying: 'Redirection vers le paiement…' },
		es: { add: 'Añadir al carrito', buy: 'Comprar', checkout: 'Pagar', empty: 'Tu carrito está vacío.', total: 'Total', remove: 'Quitar', notConnected: 'Esta tienda aún no está conectada a Horseman.', error: 'Algo salió mal. Inténtalo de nuevo.', qty: 'Cantidad', added: 'Añadido al carrito.', paying: 'Te llevamos al pago…' },
		de: { add: 'In den Warenkorb', buy: 'Jetzt kaufen', checkout: 'Zur Kasse', empty: 'Ihr Warenkorb ist leer.', total: 'Summe', remove: 'Entfernen', notConnected: 'Dieser Shop ist noch nicht mit Horseman verbunden.', error: 'Etwas ist schiefgelaufen. Bitte erneut versuchen.', qty: 'Menge', added: 'Zum Warenkorb hinzugefügt.', paying: 'Weiter zur Zahlung…' },
		ht: { add: 'Mete nan panye', buy: 'Achte kounye a', checkout: 'Peye', empty: 'Panye w vid.', total: 'Total', remove: 'Retire', notConnected: 'Magazen sa a poko konekte ak Horseman.', error: 'Gen yon pwoblèm. Tanpri eseye ankò.', qty: 'Kantite', added: 'Li nan panye w.', paying: 'N ap mennen w al peye…' }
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
		button { font: inherit; font-weight: 700; min-block-size: 2.75rem; padding: 0 1.25rem; border-radius: calc(var(--horseman-radius, 0.75rem) * 0.75); border: 0; background: var(--horseman-accent, #141210); color: var(--horseman-accent-text, #fff); cursor: pointer; }
		button.secondary { background: transparent; color: inherit; border: 1px solid var(--horseman-line, #ddd); }
		button:disabled { opacity: 0.6; cursor: progress; }
		button:focus-visible, select:focus-visible, input:focus-visible { outline: 3px solid var(--horseman-accent, #141210); outline-offset: 2px; }
		label { display: grid; gap: 0.25rem; font-weight: 600; }
		select, input { font: inherit; min-block-size: 2.75rem; padding: 0 0.75rem; border: 1px solid var(--horseman-line, #ddd); border-radius: 0.5rem; background: transparent; color: inherit; }
		.row { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: end; }
		ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 0.75rem; }
		li { display: flex; justify-content: space-between; gap: 1rem; align-items: center; }
	`;

	const sheet = new CSSStyleSheet();
	sheet.replaceSync( SHARED_CSS );

	/* Cart id kept in the browser. Storage can be unavailable (private
	 * modes, embedded frames), so every access is guarded. */
	const cartStore = {
		get() {
			try { return localStorage.getItem( CART_KEY ) || ''; } catch { return ''; }
		},
		set( id ) {
			try { localStorage.setItem( CART_KEY, id ); } catch { /* ignore */ }
			document.dispatchEvent( new CustomEvent( 'horseman:cart-changed' ) );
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
				throw new Error( `Horseman ${ response.status }` );
			}
			return response.status === 204 ? null : response.json();
		}

		money( amount, currency ) {
			try {
				return new Intl.NumberFormat( this.getAttribute( 'lang' ) || undefined, { style: 'currency', currency } ).format( amount / 100 );
			} catch {
				return `${ ( amount / 100 ).toFixed( 2 ) } ${ currency }`;
			}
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
			if ( ! id ) {
				const cart = await this.api( '/carts', { method: 'POST', body: '{}' } );
				id = cart.id;
				cartStore.set( id );
			}
			return id;
		}

		async goToCheckout( body ) {
			const checkout = await this.api( '/checkouts', { method: 'POST', body: JSON.stringify( { ...body, return_url: location.href } ) } );
			if ( checkout && checkout.url ) {
				location.assign( checkout.url );
			}
		}
	}

	class HorsemanProduct extends HorsemanElement {
		async connectedCallback() {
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
			const showPrice = () => { const v = current(); price.textContent = this.money( v.price, v.currency || p.currency ); };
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
			this.load();
		}

		disconnectedCallback() {
			document.removeEventListener( 'horseman:cart-changed', this.refresh );
		}

		async load() {
			if ( ! this.connected ) { this.message( this.t.notConnected ); return; }
			const id = cartStore.get();
			if ( ! id ) { this.message( this.t.empty ); return; }
			try {
				this.render( await this.api( `/carts/${ encodeURIComponent( id ) }` ) );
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
				name.textContent = `${ l.quantity } × ${ l.name }`;
				const right = document.createElement( 'span' );
				right.className = 'row';
				const amount = document.createElement( 'span' );
				amount.textContent = this.money( l.total, cart.currency );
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
				right.append( amount, remove );
				li.append( name, right );
				list.append( li );
			} );
			const total = document.createElement( 'p' );
			total.className = 'price';
			total.setAttribute( 'part', 'price' );
			total.textContent = `${ t.total }: ${ this.money( cart.total, cart.currency ) }`;
			box.append( list, total );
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

	const define = ( name, ctor ) => { if ( ! customElements.get( name ) ) customElements.define( name, ctor ); };
	define( 'horseman-product', HorsemanProduct );
	define( 'horseman-cart', HorsemanCart );
	define( 'horseman-checkout', HorsemanCheckout );
} )();
