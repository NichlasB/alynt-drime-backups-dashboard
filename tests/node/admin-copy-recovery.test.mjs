import test from 'node:test';
import assert from 'node:assert/strict';
import { adminFixture } from './support/admin-dom.mjs';

function copyFixture() {
	const f = adminFixture();
	f.button = f.element( { textContent: 'Copy', dataset: {
		copyTarget: 'summary', busyLabel: 'Copying…', successMessage: 'Copied', errorMessage: 'Select manually',
	} } );
	f.field = f.element( { value: '{"redacted":true}' } );
	f.fields.set( 'summary', f.field );
	f.groups.set( '.adbd-copy-button', [ f.button ] );
	f.boot();
	return f;
}

test( 'late clipboard denial preserves the next control and offers manual copy', async () => {
	const f = copyFixture();
	let deny;
	let fallbackCalls = 0;
	f.navigator.clipboard.writeText = () => new Promise( ( resolve, reject ) => { deny = reject; } );
	f.document.execCommand = () => { fallbackCalls++; return true; };
	f.button.focus();
	const pending = f.button.emit( 'click' );
	const next = f.element();
	next.focus();
	deny( new Error( 'clipboard permission denied' ) );
	await pending;
	f.flush();
	assert.equal( f.document.activeElement, next );
	assert.equal( f.field.selected, undefined );
	assert.equal( fallbackCalls, 0 );
	assert.equal( f.status.textContent, 'Select manually' );
	assert.equal( f.button.disabled, false );
	assert.equal( f.button.textContent, 'Copy' );
} );

test( 'an unavailable native clipboard gets only one legacy copy attempt', async () => {
	const f = copyFixture();
	let fallbackCalls = 0;
	f.window.isSecureContext = false;
	f.document.execCommand = () => { fallbackCalls++; throw new Error( 'copy denied' ); };
	f.button.focus();
	await f.button.emit( 'click' );
	f.flush();
	assert.equal( fallbackCalls, 1 );
	assert.equal( f.document.activeElement, f.field );
	assert.equal( f.field.selected, true );
	assert.equal( f.status.textContent, 'Select manually' );
	assert.equal( f.button.disabled, false );
} );
