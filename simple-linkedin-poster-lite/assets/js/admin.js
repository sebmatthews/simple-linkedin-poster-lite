/* Simple LinkedIn Poster Lite – admin JS */
jQuery( function ( $ ) {

	// ----- Character counter for intro text -----
	var $textarea  = $( '#slpl_intro_text' );
	var $charCount = $( '#slpl-char-count' );

	function updateCount() {
		$charCount.text( $textarea.val().length );
	}
	$textarea.on( 'input', updateCount );
	updateCount();

	// ----- Post Now / Re-post button -----
	$( '#slpl-post-now' ).on( 'click', function () {
		var $btn     = $( this );
		var $result  = $( '#slpl-post-result' );
		var postId   = $btn.data( 'post-id' );
		var isRepost = $btn.data( 'repost' ) === true || $btn.data( 'repost' ) === 'true';

		// If already posted, ask the user to confirm before re-posting.
		if ( isRepost ) {
			var postedAt = $btn.data( 'posted-at' );
			var msg = postedAt
				? 'This post was already shared on LinkedIn on ' + postedAt + '.\n\nPost to LinkedIn again?'
				: 'This post has already been shared on LinkedIn.\n\nPost again?';
			if ( ! window.confirm( msg ) ) {
				return;
			}
		}

		$btn.prop( 'disabled', true ).text( 'Posting\u2026' );
		$result.text( '' ).css( 'color', '' );

		$.post( slplData.ajaxUrl, {
			action:  'slpl_post_now',
			nonce:   slplData.nonce,
			post_id: postId,
		} )
		.done( function ( response ) {
			if ( response.success ) {
				$result.text( '\u2713 ' + response.data.message ).css( 'color', '#2ecc71' );

				// Switch to re-post mode.
				$btn
					.removeClass( 'button-primary' )
					.attr( 'data-repost', 'true' )
					.attr( 'data-posted-at', response.data.posted_at || '' )
					.prop( 'disabled', false )
					.text( 'Re-post to LinkedIn' );

			} else {
				$result.text( '\u2717 ' + response.data ).css( 'color', '#e74c3c' );
				$btn.prop( 'disabled', false )
					.text( isRepost ? 'Re-post to LinkedIn' : 'Post to LinkedIn Now' );
			}
		} )
		.fail( function () {
			$result.text( '\u2717 Request failed. Please try again.' ).css( 'color', '#e74c3c' );
			$btn.prop( 'disabled', false )
				.text( isRepost ? 'Re-post to LinkedIn' : 'Post to LinkedIn Now' );
		} );
	} );

} );
