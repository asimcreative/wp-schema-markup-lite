/* Settings screen helpers: logo picker, "other city" field and copy button. */
( function ( $ ) {
	'use strict';

	var frame;

	$( document ).on( 'click', '.wpsml-logo-choose', function ( event ) {
		event.preventDefault();
		var $field = $( this ).closest( '.wpsml-logo-field' );

		if ( ! frame ) {
			frame = wp.media( {
				title: wpsmlAdmin.chooseLogo,
				button: { text: wpsmlAdmin.useLogo },
				library: { type: 'image' },
				multiple: false
			} );
		}

		frame.off( 'select' ).on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			var url = image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url;
			$field.find( '.wpsml-logo-id' ).val( image.id );
			$field.find( '.wpsml-logo-preview' ).attr( 'src', url ).show();
			$field.find( '.wpsml-logo-remove' ).show();
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.wpsml-logo-remove', function ( event ) {
		event.preventDefault();
		var $field = $( this ).closest( '.wpsml-logo-field' );
		$field.find( '.wpsml-logo-id' ).val( '0' );
		$field.find( '.wpsml-logo-preview' ).attr( 'src', '' ).hide();
		$( this ).hide();
	} );

	function toggleOtherCity() {
		var $select = $( '.wpsml-city' );
		$( '.wpsml-city-other' ).toggle( 'other' === $select.val() );
	}

	$( document ).on( 'change', '.wpsml-city', toggleOtherCity );
	$( toggleOtherCity );

	$( document ).on( 'click', '.wpsml-copy', function () {
		var $button = $( this );
		var input = $( $button.data( 'target' ) ).get( 0 );
		if ( ! input ) {
			return;
		}
		var done = function () {
			var label = $button.text();
			$button.text( wpsmlAdmin.copied );
			setTimeout( function () {
				$button.text( label );
			}, 1500 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( input.value ).then( done );
		} else {
			input.select();
			document.execCommand( 'copy' );
			done();
		}
	} );
}( jQuery ) );
