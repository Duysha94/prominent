/**
 * AK Studio blocks — editor side. Texts are typed straight into the block;
 * films, photos, links, numbers and lists are set in the block sidebar.
 * The front end is rendered by PHP (includes/blocks.php), so the design
 * stays the same whatever is typed here.
 */
( function ( wp ) {
	'use strict';

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var be = wp.blockEditor;
	var useBlockProps = be.useBlockProps;
	var RichText = be.RichText;
	var InspectorControls = be.InspectorControls;
	var MediaUpload = be.MediaUpload;
	var MediaUploadCheck = be.MediaUploadCheck;
	var c = wp.components;
	var SSR = wp.serverSideRender;
	var useSelect = wp.data.useSelect;
	var data = window.akBlocks || { types: [], disciplines: [], services: [], brief: [] };

	/* ── Field helpers ─────────────────────────────────────────────── */

	function setter( props, key ) {
		return function ( value ) {
			var o = {};
			o[ key ] = value;
			props.setAttributes( o );
		};
	}

	function text( props, key, label, help, type ) {
		return el( c.TextControl, { label: label, help: help, type: type || 'text', value: props.attributes[ key ] || '', onChange: setter( props, key ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } );
	}

	function toggle( props, key, label, help ) {
		return el( c.ToggleControl, { label: label, help: help, checked: !! props.attributes[ key ], onChange: setter( props, key ), __nextHasNoMarginBottom: true } );
	}

	/** A media picker. value: { id, url }; onPick receives the media object (or null to clear). */
	function media( value, onPick, label, type ) {
		var url = value && value.url;
		return el( MediaUploadCheck, null, el( MediaUpload, {
			allowedTypes: [ type ],
			value: value && value.id,
			onSelect: function ( m ) { onPick( m ); },
			render: function ( r ) {
				return el( 'div', { className: 'ak-field-media' },
					el( 'p', { className: 'ak-field-media__label' }, label ),
					url ? ( 'video' === type
						? el( 'video', { src: url, muted: true, playsInline: true, className: 'ak-field-media__preview' } )
						: el( 'img', { src: url, alt: '', className: 'ak-field-media__preview' } ) ) : null,
					el( 'div', { className: 'ak-field-media__actions' },
						el( c.Button, { variant: 'secondary', onClick: r.open }, url ? 'Replace' : 'Choose' ),
						url ? el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { onPick( null ); } }, 'Remove' ) : null
					)
				);
			},
		} ) );
	}

	/**
	 * A list of items, each a small form. fields: [ { key, label, type: text|textarea|video|image } ].
	 */
	function repeater( props, key, fields, itemName, titleKey ) {
		var list = ( props.attributes[ key ] || [] ).slice();
		var update = function ( i, patch ) {
			var next = list.slice();
			next[ i ] = Object.assign( {}, next[ i ], patch );
			setter( props, key )( next );
		};
		var move = function ( i, d ) {
			var j = i + d;
			if ( j < 0 || j >= list.length ) { return; }
			var next = list.slice();
			var t = next[ i ]; next[ i ] = next[ j ]; next[ j ] = t;
			setter( props, key )( next );
		};
		return el( 'div', { className: 'ak-repeater' },
			list.map( function ( item, i ) {
				var title = ( item[ titleKey ] || '' ).replace( /<[^>]+>/g, '' ) || ( itemName + ' ' + ( i + 1 ) );
				return el( c.PanelBody, { key: i, title: ( i + 1 ) + '. ' + title, initialOpen: false },
					fields.map( function ( f ) {
						if ( 'video' === f.type || 'image' === f.type ) {
							return el( 'div', { key: f.key }, media( { id: item[ f.key + 'Id' ], url: item[ f.key ] }, function ( m ) {
								var p = {};
								p[ f.key ] = m ? m.url : '';
								p[ f.key + 'Id' ] = m ? m.id : 0;
								update( i, p );
							}, f.label, f.type ) );
						}
						var Control = 'textarea' === f.type ? c.TextareaControl : c.TextControl;
						return el( Control, { key: f.key, label: f.label, help: f.help, value: item[ f.key ] || '', onChange: function ( v ) { var p = {}; p[ f.key ] = v; update( i, p ); }, __nextHasNoMarginBottom: true } );
					} ),
					el( 'div', { className: 'ak-repeater__actions' },
						el( c.Button, { variant: 'tertiary', label: 'Move up', onClick: function () { move( i, -1 ); }, disabled: 0 === i }, '↑' ),
						el( c.Button, { variant: 'tertiary', label: 'Move down', onClick: function () { move( i, 1 ); }, disabled: i === list.length - 1 }, '↓' ),
						el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { var next = list.slice(); next.splice( i, 1 ); setter( props, key )( next ); } }, 'Remove' )
					)
				);
			} ),
			el( c.Button, { variant: 'secondary', className: 'ak-repeater__add', onClick: function () { setter( props, key )( list.concat( [ {} ] ) ); } }, '+ Add ' + itemName.toLowerCase() )
		);
	}

	function rich( props, key, tag, className, placeholder, formats ) {
		return el( RichText, { tagName: tag, className: className, value: props.attributes[ key ] || '', onChange: setter( props, key ), placeholder: placeholder, allowedFormats: formats || [ 'core/italic', 'core/bold', 'core/link' ] } );
	}

	/** One text of a block, typed in place; the shipped text shows when it has not been changed. */
	function words( props, key, tag, className, placeholder, formats ) {
		return rich( props, key, tag || 'span', className || '', placeholder, formats || [] );
	}

	function preview( name, props, extraClass ) {
		var blockProps = useBlockProps( { className: 'ak-ssr ' + ( extraClass || '' ) } );
		return el( 'div', blockProps, el( SSR, { block: name, attributes: props.attributes, EmptyResponsePlaceholder: function () { return el( 'p', { className: 'ak-empty' }, 'Nothing to show yet — check the settings in the sidebar.' ); } } ) );
	}

	var save = function () { return null; };
	var LINK = [ 'core/link' ];

	/* ── Page header ───────────────────────────────────────────────── */

	registerBlockType( 'ak/page-header', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'page-head page-head--' + a.size + ( a.mediaUrl ? ' page-head--media' : '' ) + ' ak-full' } );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Header' },
						el( c.SelectControl, { label: 'Size', value: a.size, onChange: setter( props, 'size' ), __nextHasNoMarginBottom: true, options: [
							{ label: 'Large', value: 'large' }, { label: 'Compact', value: 'compact' }, { label: 'Article', value: 'article' }, { label: 'Full-screen cover', value: 'cover' } ] } ),
						el( c.SelectControl, { label: 'Background', value: a.mediaType, onChange: setter( props, 'mediaType' ), __nextHasNoMarginBottom: true, options: [
							{ label: 'Photo', value: 'image' }, { label: 'Silent looping film', value: 'video' } ] } ),
						media( { id: a.mediaId, url: a.mediaUrl }, function ( m ) { props.setAttributes( { mediaId: m ? m.id : 0, mediaUrl: m ? m.url : '' } ); }, 'video' === a.mediaType ? 'Film' : 'Photo', 'video' === a.mediaType ? 'video' : 'image' ),
						'video' === a.mediaType ? media( { url: a.posterUrl }, function ( m ) { props.setAttributes( { posterUrl: m ? m.url : '' } ); }, 'Poster (shown while the film loads)', 'image' ) : null,
						( a.mediaUrl && 'video' !== a.mediaType && c.FocalPointPicker ) ? el( c.FocalPointPicker, { label: 'What stays in frame', help: 'Click the face or the subject. Without a choice, the point set for the image in the Media Library is used.', url: a.mediaUrl, value: a.focus || { x: 0.5, y: 0.3 }, onChange: function ( v ) { props.setAttributes( { focus: v } ); }, __nextHasNoMarginBottom: true } ) : null,
						a.focus ? el( c.Button, { variant: 'link', onClick: function () { props.setAttributes( { focus: undefined } ); } }, 'Use the image’s own focus point' ) : null
					)
				),
				el( 'header', blockProps,
					a.mediaUrl ? el( 'div', { className: 'page-head__media' },
						'video' === a.mediaType ? el( 'video', { src: a.mediaUrl, poster: a.posterUrl, muted: true } ) : el( 'img', { src: a.mediaUrl, alt: '', style: a.focus ? { objectPosition: ( a.focus.x * 100 ) + '% ' + ( a.focus.y * 100 ) + '%' } : undefined } ),
						el( 'div', { className: 'page-head__scrim' } ) ) : null,
					el( 'div', { className: 'ak-wrap page-head__inner' },
						rich( props, 'eyebrow', 'p', 'eyebrow', 'Eyebrow (small line above)', [ 'core/link' ] ),
						rich( props, 'heading', 'h1', 'display page-head__title', 'Heading — italic words turn orange', [ 'core/italic' ] ),
						el( 'div', { className: 'page-head__foot' },
							rich( props, 'lede', 'p', 'lede', 'Lead paragraph' ),
							el( 'div', { className: 'page-head__q' }, a.question ? words( props, 'questionLabel', 'span', '', 'Label' ) : null, rich( props, 'question', 'span', '', 'Question (optional)', [] ) )
						)
					)
				)
			);
		},
		save: save,
	} );

	/* ── Hero reel ─────────────────────────────────────────────────── */

	registerBlockType( 'ak/hero', {
		edit: function ( props ) {
			var a = props.attributes;
			var clips = a.clips || [];
			var poster = clips[ 0 ] && clips[ 0 ].poster;
			var blockProps = useBlockProps( { className: 'hero hero--editor ak-full' } );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Films in the reel', initialOpen: true },
						el( 'p', { className: 'ak-help' }, 'They play in this order, one after another, without sound. Films and posters come from the Media Library.' ),
						repeater( props, 'clips', [
							{ key: 'video', label: 'Film (silent, wide)', type: 'video' },
							{ key: 'videoSm', label: 'Smaller film for phones (optional)', type: 'video' },
							{ key: 'poster', label: 'Poster image', type: 'image' },
							{ key: 'label', label: 'Caption — first line' },
							{ key: 'kind', label: 'Caption — second line' },
							{ key: 'focus', label: 'What stays in frame on phones', help: 'From the left and from the top, e.g. 40% 30%. Empty: the centre.' },
						], 'Film', 'label' )
					),
					el( c.PanelBody, { title: 'Numbers', initialOpen: false },
						repeater( props, 'stats', [
							{ key: 'value', label: 'Number or text', help: 'Numbers count up, e.g. 15' },
							{ key: 'suffix', label: 'After the number', help: 'e.g. +' },
							{ key: 'label', label: 'Label' },
						], 'Number', 'label' )
					),
					el( c.PanelBody, { title: 'Links', initialOpen: false },
						text( props, 'primaryUrl', 'Main button link' ),
						text( props, 'secondaryUrl', 'Second button link' ),
						text( props, 'pillUrl', 'Small badge link (optional)' )
					)
				),
				el( 'section', blockProps,
					poster ? el( 'div', { className: 'hero__media' }, el( 'img', { src: poster, alt: '', className: 'hero__poster' } ), el( 'div', { className: 'hero__scrim' } ) ) : null,
					el( 'div', { className: 'hero__inner' },
						el( 'div', { className: 'hero__meta ak-wrap' }, el( 'p', { className: 'slate' }, el( 'span', { className: 'rec' } ), words( props, 'rec', 'span', '', 'REC' ), el( 'span', { className: 'slate__sep' }, '/' ), rich( props, 'slate', 'span', '', 'Small line at the top', [] ) ) ),
						el( 'div', { className: 'kinetic' },
							el( 'div', { className: 'kinetic__row kinetic__row--outline' }, rich( props, 'row1', 'span', 'kinetic__phrase', 'First line (outline)', [ 'core/italic' ] ) ),
							el( 'div', { className: 'kinetic__row' }, rich( props, 'row2', 'span', 'kinetic__phrase', 'Second line — italic words turn orange', [ 'core/italic' ] ) ),
							el( 'div', { className: 'kinetic__row kinetic__row--outline' }, rich( props, 'row3', 'span', 'kinetic__phrase', 'Third line (outline)', [ 'core/italic' ] ) )
						),
						el( 'div', { className: 'hero__intro ak-wrap' },
							el( 'div', { className: 'hero__lede' },
								el( 'p', { className: 'pill' }, el( 'span', { className: 'pill__dot' } ), rich( props, 'pillText', 'span', '', 'Small badge (optional)', [] ) ),
								rich( props, 'lede', 'p', 'hero__text', 'What the studio does, in two sentences' ),
								el( 'div', { className: 'hero__ctas' },
									rich( props, 'primaryLabel', 'span', 'btn btn--accent', 'Main button', [] ),
									rich( props, 'secondaryLabel', 'span', 'btn btn--ghost', 'Second button', [] )
								)
							),
							( a.stats && a.stats.length ) ? el( 'dl', { className: 'stats' }, a.stats.map( function ( s, i ) {
								var put = function ( v ) { var next = a.stats.slice(); next[ i ] = Object.assign( {}, s, { label: v } ); props.setAttributes( { stats: next } ); };
								return el( 'div', { className: 'stat', key: i }, el( RichText, { tagName: 'dt', value: s.label || '', onChange: put, placeholder: 'Label', allowedFormats: [] } ), el( 'dd', null, ( s.value || '' ) + ( s.suffix || '' ) ) );
							} ) ) : null
						)
					)
				)
			);
		},
		save: save,
	} );

	/* ── Moving band ───────────────────────────────────────────────── */

	registerBlockType( 'ak/marquee', {
		edit: function ( props ) {
			var a = props.attributes;
			var items = a.items || [];
			var blockProps = useBlockProps( { className: 'band ak-full' + ( 'outline' === a.variant ? ' band--outline' : '' ) } );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Band' },
						el( c.TextareaControl, { label: 'Words, one per line', rows: 9, value: items.join( '\n' ), onChange: function ( v ) { props.setAttributes( { items: v.split( '\n' ) } ); }, __nextHasNoMarginBottom: true } ),
						el( c.SelectControl, { label: 'Look', value: a.variant, onChange: setter( props, 'variant' ), __nextHasNoMarginBottom: true, options: [ { label: 'Orange band', value: 'band' }, { label: 'Outline on dark', value: 'outline' } ] } ),
						el( c.RangeControl, { label: 'Seconds per loop (higher is slower)', min: 10, max: 120, value: a.speed, onChange: setter( props, 'speed' ) } )
					)
				),
				el( 'div', blockProps, el( 'div', { className: 'band__strip' }, el( 'div', { className: 'band__track band__track--static' },
					items.filter( Boolean ).map( function ( w, i ) { return el( Fragment, { key: i }, el( 'span', { className: 'band__item' }, w ), el( 'span', { className: 'band__dot' }, '✦' ) ); } ) ) ) )
			);
		},
		save: save,
	} );

	/* ── Services list ─────────────────────────────────────────────── */

	registerBlockType( 'ak/services', {
		edit: function ( props ) {
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Services' },
						el( 'p', { className: 'ak-help' }, 'Lists the pages under Services. To change a service’s name, question or photo, edit that service’s page.' ),
						text( props, 'parent', 'Parent page address', 'e.g. services' ),
						toggle( props, 'excludeCurrent', 'Hide the page you are on' )
					)
				),
				preview( 'ak/services', props )
			);
		},
		save: save,
	} );

	/* ── Work ──────────────────────────────────────────────────────── */

	function slugChecks( props, key, options, label ) {
		var chosen = ( props.attributes[ key ] || '' ).split( ',' ).map( function ( s ) { return s.trim(); } ).filter( Boolean );
		return el( c.BaseControl, { label: label, __nextHasNoMarginBottom: true }, options.map( function ( o ) {
			return el( c.CheckboxControl, { key: o.slug, label: o.name, checked: chosen.indexOf( o.slug ) > -1, __nextHasNoMarginBottom: true, onChange: function ( on ) {
				var next = chosen.filter( function ( s ) { return s !== o.slug; } );
				if ( on ) { next.push( o.slug ); }
				setter( props, key )( next.join( ',' ) );
			} } );
		} ) );
	}

	function ProjectPicker( props ) {
		var projects = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'postType', 'ak_project', { per_page: 100, _fields: 'id,title', status: 'publish' } );
		}, [] ) || [];
		var byId = {};
		var byTitle = {};
		projects.forEach( function ( p ) {
			var t = ( p.title && p.title.rendered ? p.title.rendered : '#' + p.id ).replace( /&#8217;/g, '’' ).replace( /&amp;/g, '&' );
			byId[ p.id ] = t;
			byTitle[ t ] = p.id;
		} );
		var ids = props.attributes.ids || [];
		return el( c.FormTokenField, {
			label: 'Choose projects (optional)',
			value: ids.map( function ( id ) { return byId[ id ] || ( '#' + id ); } ),
			suggestions: Object.keys( byTitle ),
			onChange: function ( tokens ) { props.setAttributes( { ids: tokens.map( function ( t ) { return byTitle[ t ]; } ).filter( Boolean ) } ); },
			__experimentalExpandOnFocus: true,
			__nextHasNoMarginBottom: true,
		} );
	}

	registerBlockType( 'ak/work', {
		edit: function ( props ) {
			var a = props.attributes;
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Work' },
						el( c.SelectControl, { label: 'Layout', value: a.layout, onChange: setter( props, 'layout' ), __nextHasNoMarginBottom: true, options: [
							{ label: 'Grid', value: 'grid' }, { label: 'Moving rail', value: 'rail' }, { label: 'Large feature cards', value: 'feature' } ] } ),
						el( ProjectPicker, props ),
						el( 'p', { className: 'ak-help' }, 'Or leave empty and filter:' ),
						slugChecks( props, 'types', data.types, 'Types' ),
						slugChecks( props, 'disciplines', data.disciplines, 'Services' ),
						toggle( props, 'featured', 'Only projects marked for the home page' ),
						el( c.RangeControl, { label: 'How many', min: 1, max: 60, value: a.count, onChange: setter( props, 'count' ) } ),
						'grid' === a.layout ? el( c.SelectControl, { label: 'Columns', value: String( a.columns ), onChange: function ( v ) { props.setAttributes( { columns: Number( v ) } ); }, __nextHasNoMarginBottom: true, options: [ { label: 'Large: websites two in a row, photographs three', value: '2' }, { label: 'Three in a row', value: '3' } ] } ) : null,
						'grid' === a.layout ? toggle( props, 'showFilters', 'Show type filters', 'Links like /work/?type=website open with that filter on.' ) : null,
						text( props, 'moreLabel', 'Button label (optional)', 'Words between *asterisks* turn into the orange italic' ),
						text( props, 'moreUrl', 'Button link' )
					),
					el( c.PanelBody, { title: 'Words', initialOpen: false },
						'grid' === a.layout && a.showFilters ? text( props, 'allLabel', 'First filter' ) : null,
						'feature' === a.layout ? text( props, 'goLabel', 'Link on each card', 'Empty hides it.' ) : null,
						text( props, 'emptyText', 'When there is nothing to show' )
					)
				),
				preview( 'ak/work', props )
			);
		},
		save: save,
	} );

	/* ── Website screens ───────────────────────────────────────────── */

	function shotPicker( value, onPick, label, className ) {
		return el( MediaUploadCheck, null, el( MediaUpload, {
			allowedTypes: [ 'image' ],
			value: value && value.id,
			onSelect: function ( m ) { onPick( m ); },
			render: function ( r ) {
				return value && value.url
					? el( Fragment, null, el( 'img', { src: value.url, alt: '' } ), el( c.Button, { variant: 'primary', className: 'screens__replace', onClick: r.open }, 'Replace' ) )
					: el( c.Button, { variant: 'secondary', className: 'screens__add ' + ( className || '' ), onClick: r.open }, label );
			},
		} ) );
	}

	function shotList( props, key, label, help ) {
		var list = props.attributes[ key ] || [];
		// Pictures chosen by hand stay: the automatic screenshots step aside.
		var save = function ( v ) { var o = { auto: false }; o[ key ] = v; props.setAttributes( o ); };
		return el( c.BaseControl, { label: label, help: help, __nextHasNoMarginBottom: true },
			el( 'div', { className: 'ak-shots' }, list.map( function ( p, i ) { return el( 'img', { key: i, src: p.url, alt: '' } ); } ) ),
			el( MediaUploadCheck, null, el( MediaUpload, {
				allowedTypes: [ 'image' ], multiple: true, gallery: false,
				value: list.map( function ( p ) { return p.id; } ),
				onSelect: function ( items ) { save( ( items || [] ).map( function ( m ) { return { id: m.id, url: m.url }; } ) ); },
				render: function ( r ) { return el( 'div', { className: 'ak-repeater__actions' }, el( c.Button, { variant: 'secondary', onClick: r.open }, list.length ? 'Change' : 'Choose' ), list.length ? el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { save( [] ); } }, 'Remove all' ) : null ); },
			} ) )
		);
	}

	registerBlockType( 'ak/screens', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'screens ak-wide', style: a.accent ? { '--glow': a.accent } : undefined } );
			var pick = function ( key ) { return function ( m ) { var o = { auto: false }; o[ key + 'Id' ] = m ? m.id : 0; o[ key + 'Url' ] = m ? m.url : ''; props.setAttributes( o ); }; };
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Website' },
						el( 'p', { className: 'ak-help' }, 'Computer: a screenshot of the first screen in a wide browser window. Phone: an ordinary screenshot from the phone. The browser and phone frames are drawn by the site — upload plain screenshots.' ),
						text( props, 'domain', 'Address shown in the browser bar', 'e.g. lenieboya.com' ),
						el( c.ToggleControl, { label: 'Keep up to date', checked: a.auto !== false, onChange: setter( props, 'auto' ), __nextHasNoMarginBottom: true,
							help: a.auto !== false ? 'The website is checked every day; when it changes, new screenshots appear here by themselves. Choosing a picture by hand switches this off.' : 'Your own pictures are shown and nothing replaces them.' } ),
						a.auto !== false ? el( c.TextareaControl, { label: 'Pages to show below (optional)', value: a.paths, onChange: setter( props, 'paths' ), rows: 2, placeholder: '/shop/\n/about/', help: 'Up to two, one per line. Left empty, the robot takes two from the website’s menu.', __nextHasNoMarginBottom: true } ) : null,
						el( c.BaseControl, { label: 'Glow behind the screens', __nextHasNoMarginBottom: true },
							el( c.ColorPalette, { value: a.accent, onChange: setter( props, 'accent' ), colors: [ { name: 'AK orange', color: '#f37021' }, { name: 'Burgundy', color: '#8c1c2b' }, { name: 'Blue', color: '#2f5bd3' }, { name: 'Gold', color: '#b8892d' }, { name: 'Stone', color: '#6f665c' } ] } ) )
					),
					el( c.PanelBody, { title: 'More pages', initialOpen: false },
						shotList( props, 'pages', 'More computer screenshots', 'Other pages of the site, shown in browser windows below.' ),
						shotList( props, 'phones', 'More phone screenshots', 'Shown as a row of phones.' )
					)
				),
				el( 'div', blockProps,
					el( 'div', { className: 'screens__stage' },
						el( 'figure', { className: 'screens__browser' },
							el( 'div', { className: 'screens__bar' }, el( 'i' ), el( 'i' ), el( 'i' ), el( 'span', null, a.domain ) ),
							el( 'div', { className: 'screens__view' }, shotPicker( { id: a.desktopId, url: a.desktopUrl }, pick( 'desktop' ), 'Add the computer screenshot' ) ) ),
						el( 'figure', { className: 'screens__phone' }, el( 'div', { className: 'screens__screen' }, shotPicker( { id: a.mobileId, url: a.mobileUrl }, pick( 'mobile' ), 'Add the phone screenshot' ) ) )
					),
					( a.pages && a.pages.length ) ? el( 'div', { className: 'screens__pages' }, a.pages.map( function ( p, i ) {
						return el( 'figure', { key: i, className: 'screens__browser' }, el( 'div', { className: 'screens__bar' }, el( 'i' ), el( 'i' ), el( 'i' ), el( 'span', null, a.domain ) ), el( 'div', { className: 'screens__view' }, el( 'img', { src: p.url, alt: '' } ) ) );
					} ) ) : null,
					( a.phones && a.phones.length ) ? el( 'div', { className: 'screens__phones' }, a.phones.map( function ( p, i ) {
						return el( 'figure', { key: i, className: 'screens__phone' }, el( 'div', { className: 'screens__screen' }, el( 'img', { src: p.url, alt: '' } ) ) );
					} ) ) : null
				)
			);
		},
		save: save,
	} );

	/* ── Facts ─────────────────────────────────────────────────────── */

	registerBlockType( 'ak/facts', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'facts ak-wide' } );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Facts' },
						repeater( props, 'items', [ { key: 'label', label: 'Label', help: 'e.g. When' }, { key: 'value', label: 'Value', type: 'textarea' } ], 'Fact', 'label' ),
						text( props, 'linkUrl', 'Link (optional)' ),
						text( props, 'linkLabel', 'Link text', 'Empty uses the site address' )
					)
				),
				el( 'div', blockProps,
					( a.items && a.items.length ) ? el( 'dl', { className: 'facts__list' }, a.items.map( function ( f, i ) {
						var put = function ( key ) { return function ( v ) { var next = a.items.slice(); next[ i ] = Object.assign( {}, f ); next[ i ][ key ] = v; props.setAttributes( { items: next } ); }; };
						return el( 'div', { key: i },
							el( RichText, { tagName: 'dt', value: f.label || '', onChange: put( 'label' ), placeholder: 'Label', allowedFormats: [] } ),
							el( RichText, { tagName: 'dd', value: f.value || '', onChange: put( 'value' ), placeholder: 'Value', allowedFormats: [] } ) );
					} ) ) : el( 'p', { className: 'ak-empty' }, 'Add facts in the sidebar.' ),
					a.linkUrl ? el( 'span', { className: 'link-arrow' }, a.linkLabel || a.linkUrl ) : null
				)
			);
		},
		save: save,
	} );

	/* ── Task, work, result ────────────────────────────────────────── */

	registerBlockType( 'ak/case', {
		edit: function ( props ) {
			var a = props.attributes;
			var ask = { task: 'What did the client need, and why now? One or two sentences.', work: 'What did the studio do?', result: 'What changed for the client?' };
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'The result in numbers' },
						el( 'p', { className: 'ak-help' }, 'Only real figures the client is happy to see published. Two to four are enough.' ),
						repeater( props, 'numbers', [ { key: 'value', label: 'Number', help: 'e.g. 12, +40%, 3 weeks' }, { key: 'label', label: 'What it counts', help: 'e.g. orders in the first month' } ], 'Number', 'value' ) )
				),
				el( 'section', useBlockProps( { className: 'case ak-wide' } ),
					a.task || a.work || a.result || ( a.numbers && a.numbers.length ) ? null : el( 'p', { className: 'ak-empty' }, 'Visitors do not see this block until something is written here.' ),
					el( 'div', { className: 'case__parts' }, [ 'task', 'work', 'result' ].map( function ( k ) {
						return el( 'div', { key: k, className: 'case__part' }, words( props, k + 'Label', 'h2', 'eyebrow', 'Heading' ), rich( props, k, 'p', '', ask[ k ] ) );
					} ) ),
					( a.numbers && a.numbers.length ) ? el( 'dl', { className: 'case__numbers' }, a.numbers.map( function ( n, i ) { return el( 'div', { key: i }, el( 'dt', null, n.label ), el( 'dd', null, n.value ) ); } ) ) : null
				)
			);
		},
		save: save,
	} );

	/* ── Founders’ photograph ──────────────────────────────────────── */

	registerBlockType( 'ak/founders', {
		edit: function ( props ) {
			var a = props.attributes;
			var put = function ( m ) { props.setAttributes( { imageId: m ? m.id : 0, imageUrl: m ? m.url : '' } ); };
			return el( Fragment, null,
				el( InspectorControls, null, el( c.PanelBody, { title: 'Photograph' }, media( { id: a.imageId, url: a.imageUrl }, put, 'One photograph of both founders, at least 2000 px wide', 'image' ) ) ),
				el( 'figure', useBlockProps( { className: 'founders ak-wide' } ),
					a.imageUrl
						? el( Fragment, null, el( 'div', { className: 'founders__photo' }, el( 'img', { src: a.imageUrl, alt: '' } ) ), rich( props, 'caption', 'figcaption', '', 'Caption (optional)' ) )
						: el( c.Placeholder, { label: 'Founders’ photograph', instructions: 'Choose one photograph of both founders. It then replaces the letters A and K on Home and on Studio. Until then visitors see the letters.' }, media( null, put, '', 'image' ) ) )
			);
		},
		save: save,
	} );

	/* ── Event ─────────────────────────────────────────────────────── */

	registerBlockType( 'ak/event', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'event ak-full' + ( a.poster ? ' event--poster' : '' ) } );
			var d = a.date ? new Date( a.date + 'T12:00:00' ) : null;
			var past = d && new Date( a.date + 'T23:59:59' ) < new Date();
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'When and where' },
						text( props, 'date', 'Date', 'Shown as upcoming until this day, then as the latest.', 'date' ),
						text( props, 'venue', 'Venue' ),
						text( props, 'address', 'Address of the venue', 'For Google only. E.g. Porchester Road, London W2 5HS' ),
						media( { id: a.imageId, url: a.imageUrl }, function ( m ) { props.setAttributes( { imageId: m ? m.id : 0, imageUrl: m ? m.url : '' } ); }, 'Image', 'image' ),
						el( c.ToggleControl, { label: 'The image is a poster', checked: !! a.poster, onChange: setter( props, 'poster' ), help: 'Shown whole and wide, with the text below. Otherwise the image is cropped beside the text.', __nextHasNoMarginBottom: true } ),
						a.poster ? media( { id: a.phoneId, url: a.phoneUrl }, function ( m ) { props.setAttributes( { phoneId: m ? m.id : 0, phoneUrl: m ? m.url : '' } ); }, 'Upright poster for phones (optional)', 'image' ) : null
					),
					el( c.PanelBody, { title: 'Before the date', initialOpen: false },
						text( props, 'eyebrowUpcoming', 'Small line above' ),
						text( props, 'primaryLabel', 'Button label' ),
						text( props, 'primaryUrl', 'Button link' )
					),
					el( c.PanelBody, { title: 'After the date', initialOpen: false },
						text( props, 'eyebrowPast', 'Small line above' ),
						el( c.TextareaControl, { label: 'Line about the event', help: 'Replaces the line typed in the block once the day has passed. Empty: the same line stays.', value: a.notePast || '', onChange: setter( props, 'notePast' ), __nextHasNoMarginBottom: true } ),
						text( props, 'pastLabel', 'Button label' ),
						text( props, 'pastUrl', 'Button link' )
					),
					el( c.PanelBody, { title: 'Second button', initialOpen: false },
						text( props, 'secondaryLabel', 'Label' ),
						text( props, 'secondaryUrl', 'Link' ),
						text( props, 'anchor', 'Section id', 'For links like #event' )
					)
				),
				el( 'section', blockProps, el( 'div', { className: 'ak-wrap event__grid' },
					el( 'div', { className: 'event__media' }, a.imageUrl ? el( 'img', { src: a.imageUrl, alt: '' } ) : null ),
					el( 'div', { className: 'event__body' },
						el( 'p', { className: 'eyebrow' }, words( props, past ? 'eyebrowPast' : 'eyebrowUpcoming', 'span', '', 'Small line' ), ' — ', rich( props, 'label', 'span', '', 'Event name', [] ) ),
						rich( props, 'title', 'h2', 'event__title display', 'Title', [ 'core/italic' ] ),
						el( 'div', { className: 'event__when' }, el( 'span', { className: 'event__day' }, d ? String( d.getDate() ) : '—' ),
							el( 'span', { className: 'event__month' }, d ? d.toLocaleDateString( 'en-GB', { month: 'long', year: 'numeric' } ) : 'Set a date in the sidebar', el( 'br' ), a.venue ) ),
						rich( props, past && a.notePast ? 'notePast' : 'note', 'p', 'lede', 'A line about the event' ),
						el( 'div', { className: 'event__ctas' }, words( props, past ? 'pastLabel' : 'primaryLabel', 'span', 'btn btn--accent', 'Main button' ), words( props, 'secondaryLabel', 'span', 'btn btn--ghost', 'Second button (optional)' ) )
					)
				) )
			);
		},
		save: save,
	} );

	/* ── Brief form ────────────────────────────────────────────────── */

	registerBlockType( 'ak/brief', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'ak-brief' } );
						var group = function ( name, title, note, open ) {
				return el( c.PanelBody, { title: title, initialOpen: !! open },
					note ? el( 'p', { className: 'ak-help' }, note ) : null,
					data.brief.filter( function ( t ) { return name === t.group; } ).map( function ( t ) {
						return el( c.TextareaControl, { key: t.key, label: t.label, rows: 2, value: a[ t.key ] || '', onChange: setter( props, t.key ), __nextHasNoMarginBottom: true } );
					} )
				);
			};
			var field = function ( key, hint, required, area ) {
				var empty = ! ( a[ key ] || '' ).trim();
				return el( 'div', { key: key, className: 'field' + ( empty && ! required ? ' is-off' : '' ) },
					el( 'label', null, words( props, key, 'span', '', required ? 'Label' : 'Hidden — type a label to show this field' ), required ? ' *' : null ),
					el( 'span', { className: 'ak-input' + ( area ? ' ak-input--area' : '' ) }, hint ? words( props, hint, 'span', '', 'Example (optional)' ) : ' ' ) );
			};
			var chips = data.services.map( function ( name ) { return el( 'span', { className: 'chip', key: name }, el( 'span', null, name ) ); } );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Form' },
						el( 'p', { className: 'ak-help' }, 'Type over any text in the form itself. Clear a label to take an optional field off. The choices under the question are the pages under Services.' ),
						toggle( props, 'compact', 'Short version', 'Name, email, needs and message only.' ),
						text( props, 'service', 'Preselected service (optional)', 'The address of a service page, e.g. website-development' ),
						text( props, 'source', 'Name in the brief notification', 'e.g. Home page' )
					),
					group( 'messages', 'Messages', '{email} becomes the studio’s address.' )
				),
				el( 'div', blockProps, el( 'div', { className: 'brief brief--editor' + ( a.compact ? ' brief--compact' : '' ) },
					el( 'div', { className: 'brief__body' },
						el( 'div', { className: 'brief__grid' },
							field( 'nameLabel', '', true ), field( 'emailLabel', '', true ),
							a.compact ? null : field( 'brandLabel' ), a.compact ? null : field( 'linkLabel', 'linkPlaceholder' ),
							a.compact ? null : field( 'phoneLabel' ), a.compact ? null : field( 'timelineLabel', 'timelinePlaceholder' ) ),
						el( 'div', { className: 'brief__chips' },
							el( 'div', { className: 'field', style: { width: '100%' } }, el( 'label', null, words( props, 'needsLabel', 'span', '', 'Question' ) ) ),
							chips, el( 'span', { className: 'chip' }, words( props, 'runwayLabel', 'span', '', 'One more choice' ) ) ),
						field( 'messageLabel', '', true, true ),
						el( 'div', { className: 'field field--check' }, el( 'label', null, el( 'span', { className: 'ak-box' } ), words( props, 'consentText', 'span', '', 'Consent', LINK ) ) ),
						el( 'div', { className: 'brief__submit' }, words( props, 'submitLabel', 'span', 'btn btn--accent', 'Button' ), words( props, 'note', 'p', 'brief__note', 'Note (optional)' ) )
					),
					props.isSelected ? el( 'div', { className: 'brief__done' },
						words( props, 'doneTitle', 'p', 'brief__done-title', 'After sending: heading' ),
						words( props, 'doneText', 'p', '', 'After sending: text. {email} becomes the studio’s address.', LINK ) ) : null
				) )
			);
		},
		save: save,
	} );

	/* ── Lists and shared texts ────────────────────────────────────── */

	registerBlockType( 'ak/listing', {
		edit: function ( props ) {
			var blockProps = useBlockProps( { className: 'ak-wide ak-listing--editor' } );
			var a = props.attributes;
			return el( Fragment, null,
				el( InspectorControls, null, el( c.PanelBody, { title: 'List' },
					el( 'p', { className: 'ak-help' }, 'Shows the entries of the page it is on: the journal, a category or search results. On the site it fills in by itself.' ),
					toggle( props, 'showCategories', 'Show the categories above' ) ) ),
				el( 'div', blockProps,
					a.showCategories ? el( 'div', { className: 'filters' }, words( props, 'allLabel', 'span', 'filter is-on', 'All' ), el( 'span', { className: 'filter' }, 'Category' ), el( 'span', { className: 'filter' }, 'Category' ) ) : null,
					el( 'p', { className: 'ak-empty' }, 'The entries appear here.' ),
					el( 'p', null, words( props, 'emptyText', 'span', '', 'Text when there is nothing to list', LINK ) ),
					el( 'div', { className: 'nav-links' }, words( props, 'newerLabel', 'span', 'page-numbers', 'Newer' ), el( 'span', { className: 'page-numbers current' }, '1' ), words( props, 'olderLabel', 'span', 'page-numbers', 'Older' ) )
				)
			);
		},
		save: save,
	} );

	registerBlockType( 'ak/next-project', {
		edit: function ( props ) {
			var blockProps = useBlockProps( { className: 'next-project ak-full' } );
			return el( 'div', blockProps, el( 'div', { className: 'ak-wrap', style: { paddingBlock: '64px' } },
				words( props, 'label', 'p', 'eyebrow', 'Small line (optional)' ),
				el( 'p', { className: 'display next-project__title' }, 'Name of the next project' ) ) );
		},
		save: save,
	} );

	registerBlockType( 'ak/site-end', {
		edit: function ( props ) {
			var blockProps = useBlockProps( { className: 'site-foot site-foot--editor ak-full' } );
			return el( Fragment, null,
				el( InspectorControls, null, el( c.PanelBody, { title: 'Last line' },
					el( 'p', { className: 'ak-help' }, '{year} is the current year. {company} is the legal name, company number and registered office from Settings → AK Studio (the studio’s name until they are filled in).' ) ) ),
				el( 'div', blockProps,
					el( 'div', { className: 'site-foot__word' }, words( props, 'word', 'span', '', 'Large outlined name (optional)', [ 'core/italic' ] ) ),
					el( 'div', { className: 'ak-wrap site-foot__base' }, words( props, 'left', 'p', '', 'Left', LINK ), words( props, 'right', 'p', '', 'Right', LINK ) ) )
			);
		},
		save: save,
	} );

	registerBlockType( 'ak/cookie-banner', {
		edit: function ( props ) {
			var blockProps = useBlockProps( { className: 'consent consent--editor' } );
			return el( Fragment, null,
				el( InspectorControls, null, el( c.PanelBody, { title: 'Cookie banner' },
					el( 'p', { className: 'ak-help' }, 'When the banner appears is set in Settings → AK Studio.' ),
					text( props, 'label', 'Name for screen readers' ) ) ),
				el( 'div', blockProps,
					words( props, 'text', 'p', 'consent__text', 'The question', [ 'core/link', 'core/bold' ] ),
					el( 'div', { className: 'consent__actions' }, words( props, 'decline', 'span', 'btn btn--sm btn--ghost', 'No' ), words( props, 'accept', 'span', 'btn btn--sm btn--accent', 'Yes' ) ) )
			);
		},
		save: save,
	} );

	/* ── Journal ───────────────────────────────────────────────────── */

	registerBlockType( 'ak/journal', {
		edit: function ( props ) {
			var a = props.attributes;
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Journal' },
						el( c.RangeControl, { label: 'How many entries', min: 1, max: 12, value: a.count, onChange: setter( props, 'count' ) } ),
						text( props, 'category', 'Only this category (optional)', 'e.g. news' )
					)
				),
				preview( 'ak/journal', props )
			);
		},
		save: save,
	} );

	/* ── Card details for projects (and short titles for pages) ────── */

	var plugins = wp.plugins;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( plugins && Panel && wp.coreData ) {
		plugins.registerPlugin( 'ak-card-details', {
			render: function () {
				var postType = useSelect( function ( select ) { return select( 'core/editor' ).getCurrentPostType(); }, [] );
				var entity = wp.coreData.useEntityProp( 'postType', postType || 'post', 'meta' );
				var meta = entity[ 0 ];
				var setMeta = entity[ 1 ];
				if ( ( 'ak_project' !== postType && 'page' !== postType ) || ! meta ) { return null; }
				var field = function ( key, label, help, type ) {
					return el( c.TextControl, { key: key, label: label, help: help, type: type || 'text', value: meta[ key ] || '', __nextHasNoMarginBottom: true, onChange: function ( v ) { var p = {}; p[ key ] = v; setMeta( Object.assign( {}, meta, p ) ); } } );
				};
				if ( 'page' === postType ) {
					return el( Panel, { name: 'ak-card-details', title: 'Short title' }, field( 'ak_short_title', 'Short title for lists', 'Used by the Services list, e.g. “Photo & film”.' ) );
				}
				return el( Panel, { name: 'ak-card-details', title: 'Project card' },
					field( 'ak_short_title', 'Card title', 'Short name on cards, e.g. “LFD Season 8”.' ),
					field( 'ak_kind', 'Card label', 'e.g. Online store, Magazine, Runway season.' ),
					field( 'ak_location', 'City' ),
					field( 'ak_year', 'Year', 'Shown in the card corner.' ),
					field( 'ak_status', 'Status', 'Replaces the year, e.g. “In development”.' ),
					field( 'ak_date', 'Event date', 'A future date shows “Upcoming”.', 'date' ),
					el( c.ToggleControl, { label: 'Show on the home page', checked: !! meta.ak_featured, __nextHasNoMarginBottom: true, onChange: function ( v ) { setMeta( Object.assign( {}, meta, { ak_featured: v } ) ); } } )
				);
			},
		} );

		// The searches a page is written for (the SEO core); Yoast holds the focus keyphrase.
		plugins.registerPlugin( 'ak-seo-keywords', {
			render: function () {
				var postType = useSelect( function ( select ) { return select( 'core/editor' ).getCurrentPostType(); }, [] );
				var entity = wp.coreData.useEntityProp( 'postType', postType || 'post', 'meta' );
				var meta = entity[ 0 ];
				var setMeta = entity[ 1 ];
				if ( [ 'page', 'post', 'ak_project' ].indexOf( postType ) < 0 || ! meta || undefined === meta.ak_seo_keywords ) { return null; }
				return el( Panel, { name: 'ak-seo-keywords', title: 'SEO keywords' },
					el( c.TextareaControl, {
						label: 'Extended keywords',
						help: 'The searches this page is written for, separated by commas. Use them in headings and text where they read naturally. The focus keyphrase, synonyms, SEO title and meta description are in the Yoast SEO panel. The whole list for every page: Settings → SEO core.',
						rows: 8,
						value: meta.ak_seo_keywords || '',
						__nextHasNoMarginBottom: true,
						onChange: function ( v ) { setMeta( Object.assign( {}, meta, { ak_seo_keywords: v } ) ); },
					} )
				);
			},
		} );
	}
}( window.wp ) );
