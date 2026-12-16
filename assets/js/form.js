/* Back in stock signup: AJAX submit, and showing the form for out-of-stock variations. */
/* global bisnData */
( function () {
	'use strict';
	var data = window.bisnData || {};

	function selectedAttributes( scope ) {
		var out = {};
		var fields = scope.querySelectorAll( 'select[name^="attribute_"], input[name^="attribute_"]:checked, input[type="hidden"][name^="attribute_"]' );
		Array.prototype.forEach.call( fields, function ( el ) {
			out[ el.name ] = el.value;
		} );
		return out;
	}

	function matchVariation( variations, chosen ) {
		for ( var i = 0; i < variations.length; i++ ) {
			var v = variations[ i ];
			var ok = true;
			for ( var key in v.attributes ) {
				if ( ! Object.prototype.hasOwnProperty.call( v.attributes, key ) ) {
					continue;
				}
				var want = v.attributes[ key ];
				var have = chosen[ key ];
				if ( ! have || ( want !== '' && want !== have ) ) {
					ok = false;
					break;
				}
			}
			if ( ok ) {
				return v;
			}
		}
		return null;
	}

	function setupVariable( wrap ) {
		var variations;
		try {
			variations = JSON.parse( wrap.getAttribute( 'data-bisn-variations' ) || '[]' );
		} catch ( e ) {
			variations = [];
		}
		if ( ! variations.length ) {
			return;
		}
		var scope = wrap.closest( '.product, .wp-block-woocommerce-single-product, main' ) || document;
		var idField = wrap.querySelector( 'input[name="bisn_product_id"]' );
		function update() {
			var match = matchVariation( variations, selectedAttributes( scope ) );
			if ( match && ! match.in_stock ) {
				idField.value = match.id;
				wrap.hidden = false;
			} else {
				idField.value = 0;
				wrap.hidden = true;
			}
		}
		scope.addEventListener( 'change', update );
		scope.addEventListener( 'click', function () {
			setTimeout( update, 50 );
		} );
		if ( window.jQuery ) {
			window.jQuery( scope ).on( 'found_variation reset_data woocommerce_variation_has_changed', update );
		}
		update();
	}

	function setupForm( form ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( ! window.fetch || ! data.ajaxUrl ) {
				return;
			}
			event.preventDefault();
			var message = form.querySelector( '.bisn-message' );
			var button = form.querySelector( '.bisn-submit' );
			button.disabled = true;
			fetch( data.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: new FormData( form )
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( result ) {
					message.textContent = result.message || data.error;
					message.className = 'bisn-message ' + ( result.success ? 'bisn-message--success' : 'bisn-message--error' );
					if ( result.success ) {
						form.querySelector( '.bisn-row' ).hidden = true;
						var consent = form.querySelector( '.bisn-consent' );
						if ( consent ) {
							consent.hidden = true;
						}
					}
				} )
				.catch( function () {
					message.textContent = data.error;
					message.className = 'bisn-message bisn-message--error';
				} )
				.finally( function () {
					button.disabled = false;
				} );
		} );
	}

	document.querySelectorAll( '.bisn-form-wrap' ).forEach( function ( wrap ) {
		if ( wrap.getAttribute( 'data-bisn-variations' ) ) {
			setupVariable( wrap );
		}
		setupForm( wrap.querySelector( 'form' ) );
	} );
}() );
