/* Shared editor UI for Peak's server-rendered blocks: a live server preview, plus layout variations and sidebar settings where a block has them. */
( function ( wp, names ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, ToggleControl, RangeControl } = wp.components;
	const { __ } = wp.i18n;
	const ServerSideRender = wp.serverSideRender;

	const isTimeline = ( attributes ) => 'list' !== attributes.variant;

	// Layouts offered in the inserter and the sidebar's variation switcher, per block.
	const variations = {
		'peak/timeline': [
			{
				name: 'timeline',
				title: __( 'Writing timeline', 'peak' ),
				description: __( 'Writing grouped by year.', 'peak' ),
				attributes: { variant: 'timeline', limit: 0, showAllLink: false },
				isDefault: true,
			},
			{
				name: 'list',
				title: __( 'Recent writing', 'peak' ),
				description: __( 'A short list of the newest posts: dates and titles only.', 'peak' ),
				attributes: { variant: 'list', limit: 3, showAllLink: true },
			},
		].map( ( v ) => ( { ...v, scope: [ 'inserter', 'transform' ], isActive: ( attributes ) => ( attributes.variant || 'timeline' ) === v.attributes.variant } ) ),
	};

	// Sidebar settings per block. `when` hides a setting that doesn't apply to the current layout.
	const sidebar = {
		'peak/timeline': [
			{ type: 'range', attribute: 'limit', label: __( 'Number of posts', 'peak' ), help: __( '0 shows every post.', 'peak' ), min: 0, max: 12 },
			{ attribute: 'showAllLink', label: __( 'Show “All writing” link', 'peak' ), help: __( 'Links to the Writing page.', 'peak' ) },
			{ attribute: 'showExcerpt', label: __( 'Show excerpts', 'peak' ), help: __( 'Only hand-written excerpts are shown.', 'peak' ), when: isTimeline },
			{ attribute: 'showThumbnails', label: __( 'Show thumbnails', 'peak' ), help: __( 'For posts with a featured image.', 'peak' ), when: isTimeline },
		],
	};

	const control = ( s, props ) =>
		'range' === s.type
			? el( RangeControl, {
					key: s.attribute,
					label: s.label,
					help: s.help,
					min: s.min,
					max: s.max,
					value: props.attributes[ s.attribute ] || 0,
					onChange: ( value ) => props.setAttributes( { [ s.attribute ]: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
			  } )
			: el( ToggleControl, {
					key: s.attribute,
					label: s.label,
					help: s.help,
					checked: !! props.attributes[ s.attribute ],
					onChange: ( value ) => props.setAttributes( { [ s.attribute ]: value } ),
					__nextHasNoMarginBottom: true,
			  } );

	// Template-only blocks (set by PHP on the post editor screen) are kept out of the inserter.
	const templateOnly = window.peakTemplateOnlyBlocks || [];
	wp.hooks.addFilter( 'blocks.registerBlockType', 'peak/template-only', ( settings, name ) =>
		templateOnly.includes( name ) ? { ...settings, supports: { ...settings.supports, inserter: false } } : settings
	);

	( names || [] ).forEach( ( name ) => {
		registerBlockType( name, {
			variations: variations[ name ] || [],
			edit: ( props ) => {
				const preview = el( 'div', useBlockProps(), el( ServerSideRender, { block: name, attributes: props.attributes } ) );
				const shown = ( sidebar[ name ] || [] ).filter( ( s ) => ! s.when || s.when( props.attributes ) );
				if ( ! shown.length ) {
					return preview;
				}
				const controls = el( InspectorControls, null, el( PanelBody, { title: __( 'Settings', 'peak' ) }, shown.map( ( s ) => control( s, props ) ) ) );
				return el( Fragment, null, controls, preview );
			},
			save: () => null,
		} );
	} );
} )( window.wp, window.peakBlocks );
