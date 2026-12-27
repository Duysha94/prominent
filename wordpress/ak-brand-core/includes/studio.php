<?php
/**
 * Studio details: one option, owned by the plugin, so the values survive a
 * theme switch (theme mods do not — see docs/THEME-PLUGIN-ARCHITECTURE.md).
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every editable studio value, grouped for the settings screen.
 * Each field: label, default, type (text|email|url|textarea|date|select), help.
 *
 * @return array<string,array<string,array<int,mixed>>>
 */
function ak_brand_studio_fields(): array {
	return array(
		'studio'  => array(
			'name'        => array( 'Studio name', 'AK Brand Development Studio', 'text' ),
			'tagline'     => array( 'Home page title in Google (after the name)', 'Brands, websites, photo & film and shows in London', 'text', 'A title written for the home page in Yoast SEO comes first.' ),
			'promise'     => array( 'Promise', 'From the initial idea to international presence.', 'text', 'The site tagline. The line at the bottom of the footer is edited in the “Site footer — last line” pattern.' ),
			'description' => array( 'Description', 'AK Brand Development Studio is an independent London studio that helps people and businesses build brands that get noticed: strategy and identity, websites and online stores, photo and film, shows and events, PR and promotion.', 'textarea', 'Used for search engines and social previews when a page has no excerpt.' ),
			'email'       => array( 'Studio email', 'ak@akbrand.studio', 'email' ),
			'phone'       => array( 'Phone', '', 'text', 'Search engines get it. To show it on a page or in the footer, write [ak_studio_phone] there: it stays hidden while this is empty.' ),
			'city'        => array( 'City', 'London', 'text', 'Shown in the phone menu and given to search engines.' ),
			'area'        => array( 'Where you work (for search engines)', "United Kingdom\nEurope\nUkraine\nOnline, worldwide", 'textarea', 'One per line.' ),
			'founders'    => array( 'Founders (for search engines)', "Andrii Karakushan | Co-founder — digital, identity and media\nKostiantyn Lieontiev | Co-founder — fashion production and brand strategy", 'textarea', 'One per line: name | role. The founders’ cards on the pages are edited on those pages.' ),
			'own'         => array( 'Own projects (for search engines)', "London Fashion Day | https://londonfashionday.co.uk/\nOdessa Fashion Day | https://ofd.org.ua/\nKEKA | https://keka.design/\nPROMINENT Magazine | https://prominentmagazine.co.uk/", 'textarea', 'One per line: name | address. The cards on the Home page and the list in the footer are edited there.' ),
		),
		'legal'   => array(
			'legal_name'      => array( 'Legal entity name', '', 'text', 'Add “AK Brand Development Studio Ltd” here once the company is registered — not before. It then appears in the footer and as the data controller in the privacy policy. Hidden while empty.' ),
			'company_number'  => array( 'Company number', '', 'text', 'Hidden while empty.' ),
			'registered_addr' => array( 'Registered address', '', 'textarea', 'Hidden while empty.' ),
		),
		'social'  => array(
			'instagram' => array( 'Studio Instagram URL', 'https://www.instagram.com/akbrand_studio/', 'url', 'The “Instagram” line in the Site footer pattern becomes a link once this is filled; search engines also get the address.' ),
			'facebook'  => array( 'Studio Facebook URL', '', 'url', 'The “Facebook” line in the Site footer pattern is shown, with its link, once this is filled; search engines also get the address.' ),
			'linkedin'  => array( 'Studio LinkedIn URL', '', 'url', 'The “LinkedIn” line in the Site footer pattern is shown, with its link, once this is filled; search engines also get the address.' ),
			'tiktok'    => array( 'Studio TikTok URL', '', 'url', 'Add a “TikTok” line to the Site footer pattern and it links here.' ),
		),
		'brief'   => array(
			'brief_to'     => array( 'Send briefs to', '', 'email', 'Leave empty to use the studio email. Every brief is also saved under Briefs in the dashboard.' ),
			'brief_retain' => array( 'Delete unconverted briefs after (months)', '12', 'text', 'Matches the privacy policy. Briefs marked “Won” are kept.' ),
			'reply_on'      => array( 'Automatic reply to the client', 'on', 'select', 'Sent by email right after a brief arrives, from the studio email. Replies to it come to the address above.', array( 'on' => 'Send', 'off' => 'Do not send' ) ),
			'reply_subject' => array( 'Automatic reply — subject', 'We have your brief — AK Brand Development Studio', 'text' ),
			'reply_body'    => array( 'Automatic reply — text', "Hello {name},\n\nThank you for your brief — it has reached AK Brand Development Studio. We read every brief ourselves and will come back to you personally with questions, a time to talk, or a proposal.\n\nFor reference, this is what you sent us:\n\n{summary}\n\nIf you would like to add anything, simply reply to this email.\n\nAK Brand Development Studio\nLondon · {email}", 'textarea', 'You can use {name}, {brand}, {needs}, {date}, {message}, {summary} (everything the client sent), {studio} and {email} (the studio email).' ),
			'reply_kicker' => array( 'Automatic reply — small line above the heading', 'Start a project', 'text' ),
			'reply_title'  => array( 'Automatic reply — heading', 'We have *your brief.*', 'text', 'Words between *asterisks* are set in the orange italic, as on the site.' ),
			'reply_button' => array( 'Automatic reply — button', 'See our work', 'text', 'Leads to the Work page. Write a dash to have no button.' ),
			'reply_why'    => array( 'Automatic reply — small print', 'You are receiving this because this address was given in the brief form on our website.', 'text' ),
			'turnstile_site'   => array( 'Cloudflare Turnstile site key', '', 'text', 'Spam protection for the brief form. Not needed when the Simple Cloudflare Turnstile plugin is set up: the form uses its keys and settings automatically.' ),
			'turnstile_secret' => array( 'Cloudflare Turnstile secret key', '', 'text', 'Only together with the site key above.' ),
		),
		'privacy' => array(
			'consent' => array( 'Cookie banner', 'auto', 'select', 'Auto shows the banner only when Google Site Kit or a tag ID is active. Its text is edited in the “Cookie banner” pattern.', array( 'auto' => 'Auto', 'on' => 'Always', 'off' => 'Never' ) ),
			'ga_id'   => array( 'Google tag ID (optional)', '', 'text', 'Only if you are not using Site Kit. Loaded after consent.' ),
		),
		'safety'  => array(
			'alerts'    => array( 'Letters', 'on', 'select', 'A new administrator, a sign-in from a new device, a new plugin, changed files. Everything is also kept in Settings → Security.', array( 'on' => 'Send', 'off' => 'Do not send' ) ),
			'alerts_to' => array( 'Send them to', '', 'email', 'Leave empty to use the administration email of WordPress (Settings → General).' ),
		),
		'media'   => array(
			'sizes' => array( 'Sizes of a new photo', 'core', 'select', 'WordPress makes its own six sizes so phones do not download the large file. Themes and plugins can ask for more; those are extra copies and this site does not need them.', array( 'core' => 'Only WordPress’s own sizes', 'all' => 'Also sizes requested by plugins and themes' ) ),
			'webp'  => array( 'Format of those sizes', 'on', 'select', 'WebP files look the same and weigh about half as much. The photo you upload stays as it is. Photos already here can be converted in Media → Photo copies.', array( 'on' => 'WebP (lighter)', 'off' => 'The same as the photo' ) ),
			'shots_source' => array( 'Website screenshots', 'https://raw.githubusercontent.com/duysha94/prominent/site-shots/manifest.json', 'text', 'Where the robot that photographs the portfolio websites leaves its report. Leave empty to switch automatic screenshots off. See Work → Website screenshots.' ),
		),
		'words'   => array(
			'w_menu'       => array( 'Menu button', 'Menu', 'text' ),
			'w_close'      => array( 'Close button (menu and photos)', 'Close', 'text' ),
			'w_all'        => array( 'First button of the filters', 'All', 'text' ),
			'w_play'       => array( 'Play button on films', 'Play film', 'text' ),
			'w_stop_motion'  => array( 'Button that stops the films and moving lines', 'Pause the motion', 'text' ),
			'w_start_motion' => array( 'The same button once they are stopped', 'Play the motion', 'text' ),
			'w_upcoming'   => array( 'Label on a project whose date is ahead', 'Upcoming', 'text' ),
			'w_min_read'   => array( 'Reading time of an entry', '%d min read', 'text', '%d is the number of minutes.' ),
			'w_all_work'   => array( 'Button under a project type', 'All work', 'text' ),
			'w_type_page'  => array( 'Search results: a page', 'Page', 'text' ),
			'w_type_post'  => array( 'Search results: a journal entry', 'Journal', 'text' ),
			'w_type_work'  => array( 'Search results: a project', 'Project', 'text' ),
			'w_company_no' => array( 'Company number', 'Company no. %s', 'text', '%s is the number from Legal details.' ),
			'w_registered' => array( 'Registered office', 'Registered office: %s', 'text', '%s is the address from Legal details.' ),
			'w_skip'       => array( 'Keyboard users: skip link', 'Skip to content', 'text' ),
			'w_main_menu'  => array( 'Screen readers: the menu', 'Main menu', 'text' ),
			'w_filter'     => array( 'Screen readers: project filters', 'Filter projects', 'text' ),
			'w_categories' => array( 'Screen readers: journal categories', 'Journal categories', 'text' ),
			'w_prev_image' => array( 'Screen readers: previous photo', 'Previous photo', 'text' ),
			'w_next_image' => array( 'Screen readers: next photo', 'Next photo', 'text' ),
			'w_enlarge'    => array( 'Screen readers: enlarge a screenshot', 'Enlarge the screenshot', 'text' ),
			'w_next_work'  => array( 'Screen readers: next project', 'Next project', 'text' ),
		),
	);
}

/**
 * A small word of the interface (menu, close, pointer labels…), editable in
 * Settings → AK Studio → Small words. Everything longer lives in blocks.
 */
function ak_brand_word( string $key ): string {
	return ak_brand_studio( 'w_' . $key );
}

/**
 * Flat defaults.
 *
 * @return array<string,string>
 */
function ak_brand_studio_defaults(): array {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	foreach ( ak_brand_studio_fields() as $group ) {
		foreach ( $group as $key => $field ) {
			$out[ $key ] = (string) $field[1];
		}
	}
	return $out;
}

/**
 * One studio value, filtered so a theme or site can override it.
 *
 * @param string $key Key from ak_brand_studio_defaults().
 */
function ak_brand_studio( string $key ): string {
	static $saved = null;
	if ( null === $saved ) {
		$saved = get_option( 'akbrand_studio', array() );
		$saved = is_array( $saved ) ? $saved : array();
	}
	$defaults = ak_brand_studio_defaults();
	$value    = isset( $saved[ $key ] ) && '' !== $saved[ $key ] ? $saved[ $key ] : ( $defaults[ $key ] ?? '' );
	return (string) apply_filters( 'ak_brand_studio_' . $key, $value );
}

/**
 * Settings → AK Studio.
 */
add_action(
	'admin_menu',
	static function () {
		add_options_page(
			__( 'AK Studio', 'ak-brand-core' ),
			__( 'AK Studio', 'ak-brand-core' ),
			'manage_options',
			'ak-studio',
			'ak_brand_render_settings'
		);
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting(
			'ak_studio',
			'akbrand_studio',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'ak_brand_sanitize_studio',
				'default'           => array(),
			)
		);
	}
);

/**
 * @param mixed $input Raw form input.
 * @return array<string,string>
 */
function ak_brand_sanitize_studio( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$clean = array();
	foreach ( ak_brand_studio_fields() as $group ) {
		foreach ( $group as $key => $field ) {
			$raw = isset( $input[ $key ] ) ? (string) $input[ $key ] : ''; // options.php has already removed the slashes.
			$clean[ $key ] = match ( $field[2] ) {
				'email'    => sanitize_email( $raw ),
				'url'      => esc_url_raw( $raw ),
				'textarea' => sanitize_textarea_field( $raw ),
				'date'     => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '',
				'select'   => array_key_exists( $raw, $field[4] ?? array() ) ? $raw : '',
				default    => sanitize_text_field( $raw ),
			};
		}
	}
	return $clean;
}

function ak_brand_render_settings(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$saved  = get_option( 'akbrand_studio', array() );
	$titles = array(
		'studio'  => __( 'Studio', 'ak-brand-core' ),
		'legal'   => __( 'Legal details', 'ak-brand-core' ),
		'social'  => __( 'Studio profiles', 'ak-brand-core' ),
		'brief'   => __( 'Project briefs', 'ak-brand-core' ),
		'privacy' => __( 'Cookies & analytics', 'ak-brand-core' ),
		'safety'  => __( 'Letters about security', 'ak-brand-core' ),
		'media'   => __( 'Photos', 'ak-brand-core' ),
		'words'   => __( 'Small words', 'ak-brand-core' ),
	);
	$notes  = array(
		'words' => __( 'Single words of the interface that belong to no page. Empty fields use the text shown in grey.', 'ak-brand-core' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AK Studio', 'ak-brand-core' ); ?></h1>
		<p><?php esc_html_e( 'The few details used across the whole site: how the studio is reached, its legal details, where briefs go and the cookie banner. Everything you see on a page — texts, films, images, buttons — is edited in that page’s editor.', 'ak-brand-core' ); ?></p>
		<h2 class="title"><?php esc_html_e( 'Texts that are not on a page', 'ak-brand-core' ); ?></h2>
		<p><?php esc_html_e( 'These are built from blocks too. Click one to edit it; a change shows everywhere it is used.', 'ak-brand-core' ); ?></p>
		<ul class="ul-disc">
			<?php foreach ( ak_brand_seed_patterns() as $key => $pattern ) : ?>
				<?php $pid = ak_brand_pattern_id( $key ); ?>
				<li><?php if ( $pid ) : ?><a href="<?php echo esc_url( (string) get_edit_post_link( $pid ) ); ?>"><strong><?php echo esc_html( get_the_title( $pid ) ); ?></strong></a><?php else : ?><strong><?php echo esc_html( $pattern['title'] ); ?></strong><?php endif; ?> — <?php echo esc_html( $pattern['where'] ); ?></li>
			<?php endforeach; ?>
		</ul>
		<form method="post" action="options.php">
			<?php settings_fields( 'ak_studio' ); ?>
			<?php foreach ( ak_brand_studio_fields() as $group => $fields ) : ?>
				<h2 class="title"><?php echo esc_html( $titles[ $group ] ?? $group ); ?></h2>
				<?php if ( 'brief' === $group ) : ?>
					<p><?php esc_html_e( 'Every letter the site sends has the same design: these, the ones about security and those of WordPress itself.', 'ak-brand-core' ); ?>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ak_letter&which=reply' ), 'ak_letter' ) ); ?>" target="_blank"><?php esc_html_e( 'See the reply to the client', 'ak-brand-core' ); ?></a> ·
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ak_letter&which=brief' ), 'ak_letter' ) ); ?>" target="_blank"><?php esc_html_e( 'See the letter to the studio', 'ak-brand-core' ); ?></a></p>
				<?php endif; ?>
				<?php if ( isset( $notes[ $group ] ) ) : ?><p><?php echo esc_html( $notes[ $group ] ); ?></p><?php endif; ?>
				<table class="form-table" role="presentation">
					<?php
					foreach ( $fields as $key => $field ) :
						$id    = 'akbrand-' . $key;
						$name  = 'akbrand_studio[' . $key . ']';
						$value = (string) ( $saved[ $key ] ?? '' );
						?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
							<td>
								<?php if ( 'textarea' === $field[2] ) : ?>
									<textarea class="large-text" rows="<?php echo 'reply_body' === $key ? 14 : 3; ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" placeholder="<?php echo esc_attr( $field[1] ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
								<?php elseif ( 'select' === $field[2] ) : ?>
									<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
										<option value=""><?php echo esc_html( sprintf( /* translators: %s: default option */ __( 'Default (%s)', 'ak-brand-core' ), $field[4][ $field[1] ] ?? $field[1] ) ); ?></option>
										<?php foreach ( $field[4] as $opt => $label ) : ?>
											<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $value, $opt ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								<?php else : ?>
									<input class="regular-text" type="<?php echo esc_attr( 'date' === $field[2] ? 'date' : ( 'email' === $field[2] ? 'email' : ( 'url' === $field[2] ? 'url' : 'text' ) ) ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $field[1] ); ?>">
								<?php endif; ?>
								<?php if ( ! empty( $field[3] ) ) : ?>
									<p class="description"><?php echo esc_html( $field[3] ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * [ak_studio_email] — the studio address as a protected mailto link.
 */
add_shortcode(
	'ak_studio_email',
	static function () {
		$email = antispambot( ak_brand_studio( 'email' ) );
		return '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
	}
);

/**
 * [ak_studio_phone] — the studio phone as a tel: link; nothing while it is empty.
 */
add_shortcode(
	'ak_studio_phone',
	static function () {
		$phone = ak_brand_studio( 'phone' );
		return '' === $phone ? '' : '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>';
	}
);

/**
 * [ak_controller] — who the data controller is: the trading name until the
 * company is registered, then the legal name, number and registered office.
 */
add_shortcode(
	'ak_controller',
	static function () {
		$parts = array( ak_brand_studio( 'legal_name' ) ?: ak_brand_studio( 'name' ) );
		if ( ak_brand_studio( 'company_number' ) ) {
			/* translators: %s: company number */
			$parts[] = sprintf( __( 'company number %s', 'ak-brand-core' ), ak_brand_studio( 'company_number' ) );
		}
		if ( ak_brand_studio( 'registered_addr' ) ) {
			/* translators: %s: registered office address */
			$parts[] = sprintf( __( 'registered office: %s', 'ak-brand-core' ), preg_replace( '/\s*\n\s*/', ', ', ak_brand_studio( 'registered_addr' ) ) );
		}
		return esc_html( implode( ', ', $parts ) );
	}
);
