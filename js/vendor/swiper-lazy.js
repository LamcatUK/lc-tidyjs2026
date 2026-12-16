/**
 * Lazy loader for Swiper. Project code, not third-party — lives in
 * js/vendor/ beside swiper-bundle.min.js and its init scripts.
 *
 * window.lcWhenVisible( selector, init ) waits until the first element
 * matching `selector` is within 300px of the viewport, loads
 * swiper-bundle.min.js (URL in window.lcSwiperSrc, set by inc/enqueue.php)
 * once, then calls init(). Keeps Swiper's download, parse and init
 * layout reads off the critical path for below-the-fold sliders.
 */
( function () {
	var loading = null;

	function loadSwiper() {
		if ( 'undefined' !== typeof Swiper ) {
			return Promise.resolve();
		}
		if ( ! loading ) {
			loading = new Promise( function ( resolve, reject ) {
				var s = document.createElement( 'script' );
				s.src = window.lcSwiperSrc;
				s.onload = resolve;
				s.onerror = reject;
				document.head.appendChild( s );
			} );
		}
		return loading;
	}

	window.lcWhenVisible = function ( selector, init ) {
		function start() {
			var el = document.querySelector( selector );
			if ( ! el ) {
				return;
			}
			function go() {
				loadSwiper().then( init );
			}
			if ( ! ( 'IntersectionObserver' in window ) ) {
				go();
				return;
			}
			var io = new IntersectionObserver( function ( entries ) {
				if ( entries.some( function ( e ) { return e.isIntersecting; } ) ) {
					io.disconnect();
					go();
				}
			}, { rootMargin: '300px 0px' } );
			io.observe( el );
		}
		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', start );
		} else {
			start();
		}
	};
}() );
