/* global o2, QUnit */

QUnit.module( 'rawToFiltered', {
	beforeEach: function() {
		this.originalConfig = window.o2Config;
		window.o2Config = {
			allowedTags: {
				comment: {
					a: { href: true, title: true },
					blockquote: { cite: true },
					strong: {},
					img: { src: true, alt: true }
				}
			}
		};
	},
	afterEach: function() {
		window.o2Config = this.originalConfig;
	}
} );

function o2Render( raw ) {
	var container = document.createElement( 'div' );
	container.innerHTML = o2.Utilities.rawToFiltered( raw, 'comment' );
	return container;
}

QUnit.test( 'a sourcecode block cannot expose markup an HTML comment hid', function( assert ) {
	var rendered = o2Render( '[sourcecode]<!--[/sourcecode]<img src="x" alt="hidden">-->' );

	assert.strictEqual( rendered.querySelectorAll( 'img' ).length, 0 );
	assert.strictEqual( rendered.innerHTML.indexOf( '<!--' ), -1 );
} );

QUnit.test( 'script and data URLs lose their attribute', function( assert ) {
	var links = o2Render( '<a href="javascript:void(0)">one</a> <a href=" data:text/html,x">two</a>' ).querySelectorAll( 'a' );

	assert.strictEqual( links.length, 2 );
	assert.false( links[0].hasAttribute( 'href' ) );
	assert.false( links[1].hasAttribute( 'href' ) );
} );

QUnit.test( 'ordinary markup renders as before', function( assert ) {
	var rendered = o2Render( 'Hello\n\n<strong>bold</strong> <a href="https://example.com">link</a> <blockquote>quoted</blockquote> [sourcecode]a < b[/sourcecode]' );

	assert.strictEqual( rendered.querySelectorAll( 'p' ).length > 1, true );
	assert.strictEqual( rendered.querySelector( 'a' ).getAttribute( 'href' ), 'https://example.com' );
	assert.strictEqual( rendered.querySelectorAll( 'strong' ).length, 1 );
	assert.strictEqual( rendered.querySelector( 'blockquote p' ).textContent, 'quoted' );
	assert.strictEqual( rendered.querySelector( 'pre' ).className, 'brush:plain; notranslate' );
} );
