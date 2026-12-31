( function ( wp ) {
	if ( ! wp || ! wp.plugins ) {
		return;
	}
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel ) {
		return;
	}
	var el = wp.element.createElement;

	function SfePanel() {
		var postId = wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostId();
		}, [] );
		return el( Panel, { name: 'sfe-schema-panel', title: 'Schema for Everyone', className: 'sfe-panel' },
			el( 'div', { className: 'sfe-mount', 'data-post-id': postId } )
		);
	}

	wp.plugins.registerPlugin( 'schema-for-everyone', { render: SfePanel } );
} )( window.wp );
