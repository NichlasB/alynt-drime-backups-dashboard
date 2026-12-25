import test from 'node:test';
import assert from 'node:assert/strict';
import { adminFixture } from './support/admin-dom.mjs';

function downloadFixture() {
	const f = adminFixture();
	f.button = f.element( { dataset: {
		downloadTarget: 'summary', downloadFilename: 'summary.json', successMessage: 'Started', errorMessage: 'Try copy',
	} } );
	f.fields.set( 'summary', f.element( { value: '{"redacted":true}' } ) );
	f.groups.set( '.adbd-download-button', [ f.button ] );
	return f;
}

test( 'successful download defers URL release, removes link and preserves content', async () => {
	const f = downloadFixture();
	f.boot();
	let blob;
	f.window.URL.createObjectURL = value => { blob = value; return 'blob:owned-test'; };
	await f.button.emit( 'click' );
	assert.equal( await blob.text(), '{"redacted":true}' );
	assert.equal( blob.type, 'application/json' );
	assert.equal( f.links[ 0 ].download, 'summary.json' );
	assert.equal( f.links[ 0 ].attached, false );
	assert.deepEqual( f.revoked, [] );
	f.flush();
	assert.deepEqual( f.revoked, [ 'blob:owned-test' ] );
	assert.equal( f.status.textContent, 'Started' );
} );

test( 'click failure removes only owned link and releases its URL', async () => {
	const f = downloadFixture();
	f.boot();
	f.clickError = true;
	await f.button.emit( 'click' );
	assert.equal( f.links[ 0 ].attached, false );
	f.flush();
	assert.deepEqual( f.revoked, [ 'blob:owned-test' ] );
	assert.equal( f.status.textContent, 'Try copy' );
} );

test( 'link construction failure after URL creation still releases the URL', async () => {
	const f = downloadFixture();
	f.boot();
	f.document.createElement = () => { throw new Error( 'unavailable' ); };
	await f.button.emit( 'click' );
	f.flush();
	assert.deepEqual( f.revoked, [ 'blob:owned-test' ] );
	assert.equal( f.status.textContent, 'Try copy' );
} );

function transferFixture() {
	const f = downloadFixture();
	f.copy = f.element( { dataset: {
		copyTarget: 'summary', successMessage: 'Copied', errorMessage: 'Select manually',
	} } );
	f.groups.set( '.adbd-copy-button', [ f.copy ] );
	return f;
}

for ( const clipboardSucceeded of [ true, false ] ) {
	test( `late clipboard ${ clipboardSucceeded ? 'success' : 'denial' } preserves newer download feedback`, async () => {
		const f = transferFixture();
		f.boot();
		let settle;
		f.navigator.clipboard.writeText = () => new Promise( ( resolve, reject ) => {
			settle = clipboardSucceeded ? resolve : () => reject( new Error( 'denied' ) );
		} );
		f.clickError = clipboardSucceeded;
		const expected = clipboardSucceeded ? 'Try copy' : 'Started';
		f.copy.focus();
		const pending = f.copy.emit( 'click' );
		f.button.focus();
		await f.button.emit( 'click' );
		f.flush();
		assert.equal( f.status.textContent, expected );
		settle();
		await pending;
		f.flush();
		assert.equal( f.status.textContent, expected );
		assert.equal( f.copy.disabled, false );
		assert.equal( f.document.activeElement, f.button );
	} );
}

test( 'a queued download announcement does not appear after a newer copy starts', async () => {
	const f = transferFixture();
	f.boot();
	let complete;
	f.navigator.clipboard.writeText = () => new Promise( resolve => { complete = resolve; } );
	await f.button.emit( 'click' );
	const pending = f.copy.emit( 'click' );
	f.flush();
	assert.equal( f.status.textContent, '' );
	assert.deepEqual( f.revoked, [ 'blob:owned-test' ] );
	complete();
	await pending;
	f.flush();
	assert.equal( f.status.textContent, 'Copied' );
} );

test( 'a download does not suppress a pending result from a different panel', async () => {
	const f = transferFixture();
	const eventStatus = { textContent: '' };
	const eventCopy = f.element( {
		closest: () => ( { querySelector: () => eventStatus } ),
		dataset: { copyTarget: 'event', successMessage: 'Events copied' },
	} );
	f.fields.set( 'event', f.element( { value: '[]' } ) );
	f.groups.set( '.adbd-copy-button', [ eventCopy ] );
	f.boot();
	let complete;
	f.navigator.clipboard.writeText = () => new Promise( resolve => { complete = resolve; } );
	const pending = eventCopy.emit( 'click' );
	await f.button.emit( 'click' );
	complete();
	await pending;
	f.flush();
	assert.equal( f.status.textContent, 'Started' );
	assert.equal( eventStatus.textContent, 'Events copied' );
} );

test( 'a newer download prevents stale clipboard fallback even when focus has not moved', async () => {
	const f = transferFixture();
	f.boot();
	let deny;
	let fallbackCalls = 0;
	f.navigator.clipboard.writeText = () => new Promise( ( resolve, reject ) => { deny = reject; } );
	f.document.execCommand = () => { fallbackCalls++; return true; };
	const previouslyFocused = f.element();
	previouslyFocused.focus();
	const pending = f.copy.emit( 'click' );
	await f.button.emit( 'click' );
	deny( new Error( 'clipboard permission denied' ) );
	await pending;
	f.flush();
	assert.equal( fallbackCalls, 0 );
	assert.equal( f.fields.get( 'summary' ).selected, undefined );
	assert.equal( f.document.activeElement, previouslyFocused );
	assert.equal( f.copy.disabled, false );
	assert.equal( f.status.textContent, 'Started' );
} );

test( 'a newer download prevents stale focus restoration after native copy succeeds', async () => {
	const f = transferFixture();
	f.boot();
	let finish;
	f.navigator.clipboard.writeText = () => new Promise( resolve => { finish = resolve; } );
	f.copy.focus();
	const pending = f.copy.emit( 'click' );
	// A browser can leave focus on the document when the Copy button becomes disabled.
	f.document.activeElement = f.document.body;
	await f.button.emit( 'click' );
	finish();
	await pending;
	f.flush();
	assert.equal( f.document.activeElement, f.document.body );
	assert.equal( f.copy.disabled, false );
	assert.equal( f.status.textContent, 'Started' );
} );
