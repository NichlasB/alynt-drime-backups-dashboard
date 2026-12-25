import './index.css';

const dashboard = document.querySelector( '.adbd-wrap' );

if ( dashboard ) {
	const actionNotice = dashboard.querySelector( '#adbd-action-notice' );

	if ( actionNotice ) {
		actionNotice.setAttribute( 'tabindex', '-1' );
	}

	const firstInvalidField = dashboard.querySelector( '[aria-invalid="true"]' );
	const motionSafe = ! window.matchMedia ||
		! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	const focusRecoverableTarget = ( element ) => {
		element.focus( { preventScroll: true } );
		element.scrollIntoView( {
			block: 'center',
			behavior: motionSafe ? 'smooth' : 'auto',
		} );
	};

	if ( firstInvalidField ) {
		focusRecoverableTarget( firstInvalidField );
	} else if ( actionNotice && actionNotice.classList.contains( 'notice-error' ) ) {
		focusRecoverableTarget( actionNotice );
	}

	const activeTransferFeedback = new WeakMap();
	const beginTransferFeedback = ( button ) => {
		const container = button.closest( '.adbd-panel' ) || button.parentElement;
		const status = container ? container.querySelector( '.adbd-copy-status' ) : null;
		// Copy and Download may share a panel. Only its newest action can request feedback or move focus.
		const feedback = {};

		if ( status ) {
			activeTransferFeedback.set( status, feedback );
			status.textContent = '';
		}

		const isCurrent = () => ! status || activeTransferFeedback.get( status ) === feedback;
		const announce = ( message ) => {
			if ( ! status || ! isCurrent() ) return;
			window.setTimeout( () => {
				if ( isCurrent() ) status.textContent = message;
			}, 10 );
		};
		return { announce, isCurrent };
	};

	const fallbackCopy = ( field ) => {
		field.focus();
		field.select();
		field.setSelectionRange( 0, field.value.length );

		return document.execCommand( 'copy' );
	};

	dashboard.querySelectorAll( '.adbd-copy-button' ).forEach( ( button ) => {
		button.hidden = false;
		button.addEventListener( 'click', async () => {
			const field = document.getElementById( button.dataset.copyTarget || '' );

			if ( ! field ) {
				return;
			}

			const { announce, isCurrent } = beginTransferFeedback( button );
			let copied = false;
			let usedFallback = false;
			const focusAtClick = document.activeElement;
			const originalLabel = button.textContent;
			const busyLabel = button.dataset.busyLabel || originalLabel;

			button.disabled = true;
			button.setAttribute( 'aria-disabled', 'true' );
			button.setAttribute( 'aria-busy', 'true' );
			button.textContent = busyLabel;

			try {
				let allowFallback = true;
				if ( navigator.clipboard && window.isSecureContext ) {
					try {
						await navigator.clipboard.writeText( field.value );
						copied = true;
					} catch ( error ) {
						// Legacy copy moves focus; do not interrupt navigation during a permission prompt.
						const currentFocus = document.activeElement;
						allowFallback = currentFocus === focusAtClick ||
							( focusAtClick === button && currentFocus === document.body );
					}
				}
				if ( ! copied && allowFallback && isCurrent() ) {
					usedFallback = true;
					copied = fallbackCopy( field );
				}
			} catch ( error ) {
				copied = false;
			} finally {
				button.disabled = false;
				button.removeAttribute( 'aria-disabled' );
				button.removeAttribute( 'aria-busy' );
				button.textContent = originalLabel;
				const currentFocus = document.activeElement;
				if ( copied && isCurrent() && focusAtClick === button && (
					currentFocus === document.body || ( usedFallback && currentFocus === field )
				) ) {
					button.focus( { preventScroll: true } );
				}
			}

			announce( copied ? button.dataset.successMessage : button.dataset.errorMessage );
		} );
	} );

	dashboard.querySelectorAll( '.adbd-download-button' ).forEach( ( button ) => {
		button.hidden = false;
		button.addEventListener( 'click', () => {
			const field = document.getElementById( button.dataset.downloadTarget || '' );

			if ( ! field ) {
				return;
			}

			const { announce } = beginTransferFeedback( button );
			let url;
			let link;
			try {
				const blob = new Blob( [ field.value ], { type: 'application/json' } );
				url = window.URL.createObjectURL( blob );
				link = document.createElement( 'a' );

				link.href = url;
				link.download = button.dataset.downloadFilename || 'alynt-drime-dashboard-support-summary.json';
				link.hidden = true;
				document.body.appendChild( link );
				link.click();

				announce( button.dataset.successMessage );
			} catch ( error ) {
				announce( button.dataset.errorMessage );
			} finally {
				// Allow the browser to consume the download before releasing our URL.
				if ( url ) window.setTimeout( () => window.URL.revokeObjectURL( url ), 1000 );
				if ( link ) link.remove();
			}
		} );
	} );

	dashboard.querySelectorAll( 'form' ).forEach( ( form ) => {
		form.addEventListener( 'submit', ( event ) => {
			const button = event.submitter;

			if ( ! button || ! button.dataset.busyLabel ) {
				return;
			}

			form.setAttribute( 'aria-busy', 'true' );
			button.disabled = true;
			button.setAttribute( 'aria-disabled', 'true' );
			button.textContent = button.dataset.busyLabel;
		} );
	} );

	const originField = dashboard.querySelector( '#alynt-dashboard-expected-origin' );
	const endpointPreview = dashboard.querySelector( '.adbd-endpoint-preview' );

	if ( originField && endpointPreview ) {
		const updateEndpointPreview = () => {
			try {
				const url = new URL( originField.value );

				endpointPreview.textContent = url.protocol === 'https:'
					? `${ url.origin }/wp-json/alynt-drime-backups-uploader/v1/status`
					: endpointPreview.dataset.emptyLabel;
			} catch ( error ) {
				endpointPreview.textContent = endpointPreview.dataset.emptyLabel;
			}
		};

		originField.addEventListener( 'input', updateEndpointPreview );
		updateEndpointPreview();
	}
}
