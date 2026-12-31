( function () {
	'use strict';

	var selects = document.querySelectorAll( '.cccc-year-picker select' );
	for ( var i = 0; i < selects.length; i++ ) {
		selects[ i ].addEventListener( 'change', function () {
			if ( this.form ) {
				this.form.submit();
			}
		} );
	}
}() );
