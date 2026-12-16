/**
 * Loads the Trustindex reviews loader (held back by
 * lc_tidyjs2026_lazy_trustindex_loader() in inc/enqueue.php) once a widget
 * is near the viewport, or on first user interaction as a fallback.
 */
export function initLazyTrustindex() {
	const held = document.querySelector( 'script[data-lc-src]' );
	if ( ! held ) {
		return;
	}

	let done = false;
	const load = () => {
		if ( done ) {
			return;
		}
		done = true;
		const s = document.createElement( 'script' );
		s.src = held.dataset.lcSrc;
		s.async = true;
		document.head.appendChild( s );
	};

	const widget = document.querySelector( '[data-src*="cdn.trustindex.io/loader.js"], .ti-widget' );
	const target = widget && ( widget.parentElement || widget );

	if ( target && 'IntersectionObserver' in window ) {
		const io = new IntersectionObserver( ( entries ) => {
			if ( entries.some( ( e ) => e.isIntersecting ) ) {
				io.disconnect();
				load();
			}
		}, { rootMargin: '400px 0px' } );
		io.observe( target );
	} else {
		load();
	}
}
