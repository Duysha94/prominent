/* Yoast SEO reads the text of a page as it is stored. The studio's blocks store
   settings and draw their text on the server, so the editor's analysis would see
   empty pages. This hands it what a visitor reads. */
( function () {
	var seen = {};

	function sorted( value ) {
		if ( Array.isArray( value ) ) {
			return value.map( sorted );
		}
		if ( value && 'object' === typeof value ) {
			return Object.keys( value ).sort().reduce( function ( out, key ) {
				out[ key ] = sorted( value[ key ] );
				return out;
			}, {} );
		}
		return value;
	}

	function key( name, attrs ) {
		var json = JSON.stringify( sorted( attrs || {} ) );
		return name + ( '[]' === json ? '{}' : json );
	}

	/* Words a visitor reads, without labels, icons and the copies that keep a line moving. The page has one main heading, its title. */
	function clean( html ) {
		var body = new DOMParser().parseFromString( html, 'text/html' ).body;
		body.querySelectorAll( 'svg,script,style,template,button,[hidden],[aria-hidden="true"],.eyebrow' ).forEach( function ( el ) {
			el.remove();
		} );
		body.querySelectorAll( '*' ).forEach( function ( el ) {
			Array.from( el.attributes ).forEach( function ( a ) {
				if ( ! /^(href|src|alt)$/.test( a.name ) ) {
					el.removeAttribute( a.name );
				}
			} );
		} );
		return body.innerHTML.replace( /<(\/?)h1\b/g, '<$1h2' );
	}

	/* A block changed since the page was opened: its texts, straight from its settings. */
	function plain( attrs ) {
		var html = '';
		var walk = function ( value, name ) {
			if ( Array.isArray( value ) ) {
				value.forEach( function ( v ) { walk( v, '' ); } );
			} else if ( value && 'object' === typeof value ) {
				Object.keys( value ).forEach( function ( k ) { walk( value[ k ], k ); } );
			} else if ( 'string' === typeof value && value && ! /(url|id|type|size|accent|date|anchor|layout|video|poster)$/i.test( name ) ) {
				html += 'heading' === name || 'title' === name ? '<h2>' + value + '</h2>' : '<p>' + value + '</p>';
			}
		};
		walk( attrs, '' );
		return html;
	}

	function draw( content ) {
		return String( content ).replace( /<!-- wp:ak\/([a-z-]+) (?:(\{[\s\S]*?\}) )?\/-->/g, function ( whole, name, json ) {
			var attrs = {};
			if ( 'cookie-banner' === name ) {
				return '';
			}
			try {
				attrs = json ? JSON.parse( json ) : {};
			} catch ( e ) {
				return '';
			}
			var known = seen[ key( name, attrs ) ];
			return undefined === known ? plain( attrs ) : known;
		} );
	}

	function start() {
		if ( start.done || ! window.YoastSEO || ! window.YoastSEO.app || ! window.YoastSEO.app.registerPlugin ) {
			return;
		}
		start.done = true;
		( window.akYoast || [] ).forEach( function ( b ) {
			seen[ key( b.name, Array.isArray( b.attrs ) ? {} : b.attrs ) ] = clean( b.html );
		} );
		window.YoastSEO.app.registerPlugin( 'akBlocks', { status: 'ready' } );
		window.YoastSEO.app.registerModification( 'content', draw, 'akBlocks', 20 );
	}

	start();
	window.jQuery( window ).on( 'YoastSEO:ready', start );
}() );
