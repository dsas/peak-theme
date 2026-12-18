/**
 * Footnote previews: hovering (or tabbing to) a footnote number shows the footnote in a
 * small card beside it. Clicking still jumps to the footnote at the bottom of the page.
 *
 * Only on wide screens with a mouse or trackpad. On phones and tablets, tapping a number
 * jumps to the footnote as before. The card is aria-hidden: screen readers follow the
 * link instead, so they don't hear the footnote twice.
 *
 * Works with the core Footnotes block's markup:
 *   <sup data-fn="…" class="fn"><a href="#…" id="…-link">1</a></sup>
 *   <ol class="wp-block-footnotes"><li id="…">Text <a href="#…-link">↩︎</a></li></ol>
 * (Newer footnote IDs start with "fn-"; older ones are bare UUIDs.)
 */
( () => {
	// Re-checked on every show, and the card closes when it stops matching, so resizing
	// the window across the breakpoint turns previews on and off.
	const canPreview = window.matchMedia( '(hover: hover) and (pointer: fine) and (min-width: 40em)' );

	const links = document.querySelectorAll( 'sup.fn > a[href^="#"]' );
	if ( ! links.length ) {
		return;
	}

	const GAP = 8; // Space between the footnote number and the card, in px.
	const EDGE = 12; // Closest the card gets to the edge of the window, in px.
	const HIDE_DELAY = 200; // Time to move the pointer from the number into the card, in ms.

	const card = document.createElement( 'div' );
	card.className = 'peak-footnote-card';
	card.setAttribute( 'aria-hidden', 'true' );
	card.hidden = true;
	document.body.append( card );

	let current = null;
	let hideTimer = 0;
	let pointerInCard = false;

	/** The footnote's content, without its "↩︎" back-link. */
	function contentFor( link ) {
		const note = document.getElementById( decodeURIComponent( link.hash.slice( 1 ) ) );
		if ( ! note ) {
			return null;
		}
		const copy = note.cloneNode( true );
		// Only the link back to this reference, not other links that happen to end in "-link".
		copy.querySelectorAll( `a[href="#${ CSS.escape( link.id ) }"]` ).forEach( ( back ) => back.remove() );
		copy.querySelectorAll( '[id]' ).forEach( ( el ) => el.removeAttribute( 'id' ) );
		// Links inside the card can't be reached by keyboard (the card is aria-hidden).
		copy.querySelectorAll( 'a, button, input, select, textarea' ).forEach( ( el ) => el.setAttribute( 'tabindex', '-1' ) );
		return copy.childNodes;
	}

	function place( link ) {
		const anchor = link.getBoundingClientRect();
		const viewportWidth = document.documentElement.clientWidth;
		const viewportHeight = document.documentElement.clientHeight;
		const roomAbove = anchor.top - GAP - EDGE;
		const roomBelow = viewportHeight - anchor.bottom - GAP - EDGE;

		// Measure the card at its natural height first.
		card.style.maxHeight = '';
		const box = card.getBoundingClientRect();

		// Above the number if it fits, else below if it fits, else whichever side has more
		// room, with the card's height limited to that room (it scrolls).
		const below = box.height > roomAbove && ( box.height <= roomBelow || roomBelow > roomAbove );
		const room = below ? roomBelow : roomAbove;
		const height = Math.min( box.height, room );
		if ( box.height > room ) {
			card.style.maxHeight = `${ room }px`;
		}

		// Centred on the number, kept inside the window.
		let left = anchor.left + anchor.width / 2 - box.width / 2;
		left = Math.max( EDGE, Math.min( left, viewportWidth - box.width - EDGE ) );

		const top = below ? anchor.bottom + GAP : anchor.top - height - GAP;

		card.style.left = `${ left + window.scrollX }px`;
		card.style.top = `${ top + window.scrollY }px`;
		card.dataset.side = below ? 'below' : 'above';
	}

	function show( link ) {
		clearTimeout( hideTimer );
		if ( current === link || ! canPreview.matches ) {
			return;
		}
		const content = contentFor( link );
		if ( ! content ) {
			return;
		}
		current = link;
		card.replaceChildren( ...content );
		card.hidden = false;
		place( link );
	}

	function hide() {
		clearTimeout( hideTimer );
		current = null;
		card.hidden = true;
		card.replaceChildren();
	}

	function hideSoon() {
		clearTimeout( hideTimer );
		hideTimer = setTimeout( () => {
			// Keep it open while its number has keyboard focus; Escape or a click closes it.
			// :focus-visible, not just focus: pressing the mouse on the number focuses it too.
			if ( current && ! current.matches( ':focus-visible' ) ) {
				hide();
			}
		}, HIDE_DELAY );
	}

	links.forEach( ( link ) => {
		link.addEventListener( 'mouseenter', () => show( link ) );
		link.addEventListener( 'mouseleave', hideSoon );
		link.addEventListener( 'focus', () => show( link ) );
		// Clicking a link in the card takes focus from the number first: keep the card open
		// then, so the click lands. Leaving the card closes it afterwards.
		link.addEventListener( 'blur', () => pointerInCard || hide() );
		link.addEventListener( 'click', hide );
	} );

	// Keep the card open while the pointer is over it, so its links can be clicked.
	card.addEventListener( 'mouseenter', () => {
		pointerInCard = true;
		clearTimeout( hideTimer );
	} );
	card.addEventListener( 'mouseleave', () => {
		pointerInCard = false;
		hideSoon();
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && current ) {
			hide();
		}
	} );

	window.addEventListener( 'resize', () => current && place( current ) );
	canPreview.addEventListener( 'change', () => canPreview.matches || hide() );
} )();
