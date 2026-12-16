/* global jQuery, o2Editor, QUnit */

QUnit.module( 'Editor', {
	afterEach: function() {
		jQuery( '#qunit-fixture' ).empty();
	}
} );

QUnit.test( 'rebuild keeps stored content inside the textarea', function( assert ) {
	var content = 'Ordinary text </textarea><div id="o2-editor-proof">markup-like text</div>',
		fixture = jQuery( '#qunit-fixture' );

	fixture.html(
		'<textarea class="o2-editor" title="Quoted &quot;title&quot;" placeholder="Write something">' +
		'Ordinary text &lt;/textarea&gt;&lt;div id=&quot;o2-editor-proof&quot;&gt;markup-like text&lt;/div&gt;' +
		'</textarea>'
	);

	o2Editor.detectAndRender( fixture );

	assert.strictEqual(
		fixture.find( '#o2-editor-proof' ).length,
		0,
		'stored content does not create sibling elements'
	);
	assert.strictEqual(
		fixture.find( '.o2-editor-text' ).val(),
		content,
		'stored content remains the editor value'
	);
	assert.strictEqual(
		fixture.find( '.o2-editor-text' ).attr( 'placeholder' ),
		'Write something',
		'the placeholder is preserved'
	);
	assert.strictEqual(
		fixture.find( '.o2-editor-title' ).val(),
		'Quoted "title"',
		'the title is preserved'
	);
} );

QUnit.test( 'rebuild decodes an entity-encoded placeholder without parsing markup', function( assert ) {
	var fixture = jQuery( '#qunit-fixture' );

	fixture.html(
		'<textarea class="o2-editor" placeholder="What&amp;#039;s happening?"></textarea>' +
		'<textarea class="o2-editor" placeholder="&amp;lt;img id=&quot;o2-placeholder-proof&quot;&amp;gt;"></textarea>' +
		'<textarea class="o2-editor" placeholder="&lt;img id=&quot;o2-placeholder-proof&quot;&gt;"></textarea>'
	);

	o2Editor.detectAndRender( fixture );

	var editors = fixture.find( '.o2-editor-text' );

	assert.strictEqual( editors.eq( 0 ).attr( 'placeholder' ), 'What\'s happening?', 'entities in the prompt are decoded' );
	assert.strictEqual( editors.eq( 1 ).attr( 'placeholder' ), '<img id="o2-placeholder-proof">', 'markup in the prompt stays text' );
	assert.strictEqual( editors.eq( 2 ).attr( 'placeholder' ), '<img id="o2-placeholder-proof">', 'raw markup in the attribute stays text' );
	assert.strictEqual( fixture.find( '#o2-placeholder-proof' ).length, 0, 'the prompt does not create elements' );
} );

QUnit.test( 'rebuild does not run markup from a placeholder that jQuery would parse as HTML', function( assert ) {
	var done = assert.async(),
		fixture = jQuery( '#qunit-fixture' );

	window.o2PlaceholderMarkupRan = false;

	// jQuery's .html() appends these instead of setting innerHTML, which builds live elements.
	fixture.html(
		'<textarea class="o2-editor" placeholder="&lt;style&gt;&lt;/style&gt;&lt;img src=&quot;x&quot; onerror=&quot;window.o2PlaceholderMarkupRan = true&quot;&gt;"></textarea>'
	);

	o2Editor.detectAndRender( fixture );

	assert.strictEqual(
		fixture.find( '.o2-editor-text' ).attr( 'placeholder' ),
		'<style></style><img src="x" onerror="window.o2PlaceholderMarkupRan = true">',
		'the prompt stays text'
	);

	setTimeout( function() {
		assert.false( window.o2PlaceholderMarkupRan, 'markup in the prompt does not run' );
		delete window.o2PlaceholderMarkupRan;
		done();
	}, 500 );
} );

QUnit.test( 'preview runs only for an editor o2 built', function( assert ) {
	var fixture = jQuery( '#qunit-fixture' ),
		ajax = jQuery.ajax,
		requests = 0;

	jQuery.ajax = function() {
		requests++;
	};
	o2.options.readURL = '/read';
	o2.strings.previewPlaceholder = 'Loading preview';

	// Post content that copies the editor's markup.
	fixture.html(
		'<div class="o2-editor" id="planted"><textarea class="o2-editor-text">&lt;b&gt;x&lt;/b&gt;</textarea>' +
		'<div class="o2-editor-preview"></div><a href="#" class="o2-editor-preview-button">Show details</a></div>' +
		'<div class="o2-editor" id="real"><textarea class="o2-editor">x</textarea>' +
		'<a href="#" class="o2-editor-preview-button">Preview</a></div>'
	);
	o2Editor.detectAndRender( fixture.find( '#real' ) );

	o2Editor.showPreview.call( fixture.find( '#planted .o2-editor-preview-button' )[0], jQuery.Event( 'click' ) );
	assert.strictEqual( requests, 0, 'copied editor markup sends no preview request' );

	o2Editor.showPreview.call( fixture.find( '#real .o2-editor-preview-button' )[0], jQuery.Event( 'click' ) );
	assert.strictEqual( requests, 1, 'a real editor still previews' );

	jQuery.ajax = ajax;
	delete o2.options.readURL;
	delete o2.strings.previewPlaceholder;
} );
