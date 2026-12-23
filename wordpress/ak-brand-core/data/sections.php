<?php
/**
 * Texts added to project pages in 3.5.0: what a site, film or show of this kind
 * needs (the studio's advice), and the studio's part in each season (from the
 * facts already on the page). Heading, opening, points, closing.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

$ak_web  = '<a href="/services/website-development/">website development</a>';
$ak_film = '<a href="/services/photo-video-production/">photo and film production</a>';
$ak_show = '<a href="/services/fashion-show-production/">show production</a>';
$ak_pr   = '<a href="/services/pr-and-promotion/">PR</a>';
$ak_team = 'The same team takes on client work: ' . $ak_film . ', ' . $ak_show . ' and ' . $ak_pr . '.';
$ak_join = 'Designers who would like to take part in a future season can start with <a href="/show-in-london/">Show in London</a>.';

return array(
	'show-me-your-nails'         => array(
		'What a nail salon website needs',
		'Most people look for a salon on a phone, often in the street and in a hurry. A nail salon website has one job: to turn that moment into a booking. This is what we plan for in every beauty salon website.',
		array(
			'A booking button on every screen, linked to the system the salon already uses, such as Fresha.',
			'Treatments and prices as text, not as a photograph of a price list: people can read it, and so can search engines.',
			'The address, the map and the opening hours one tap from anywhere.',
			'Photographs of real work, light enough to open on a slow connection.',
			'The words clients type: the treatment, the street, the neighbourhood.',
		),
		'Our ' . $ak_web . ' for salons, studios and other small businesses starts in London and works online across the UK, Europe and Ukraine. <a href="/contact/">Tell us about your salon</a>.',
	),
	'lenie-boya'                 => array(
		'What a luxury fashion store needs',
		'Luxury is bought slowly, and on a phone as often as in a boutique. A luxury fashion website has to feel as considered as the clothes, and still make it simple to order.',
		array(
			'Large, calm photographs: the fabric and the cut, front, back and in movement.',
			'Size, fit and care explained where the decision is made, next to the price.',
			'A clear route to bespoke orders, and a person to talk to.',
			'Checkout in as few steps as possible, with delivery and returns stated before payment.',
			'A store the label runs itself: new pieces, prices and stories added without a developer.',
		),
		'We build online stores for fashion brands in the UK, Europe and Ukraine: see ' . $ak_web . '. If the collection still has to be photographed, our ' . $ak_film . ' covers that too.',
	),
	'wolax-interiors'            => array(
		'What an interiors company website needs',
		'A fit-out is a large decision, made by several people over several weeks. An interiors company website has to give each of them what they look for: the style, the proof and the next step.',
		array(
			'Finished projects photographed large and grouped by type: office, hospitality, home.',
			'The process in plain words: design, budget, manufacture, installation.',
			'What is made to measure, and what the client can choose.',
			'A short request form that asks only what a quote needs.',
			'A page for each service, so that a search for bespoke furniture or an office fit-out lands on the right one.',
		),
		'Our ' . $ak_web . ' covers interior designers, furniture makers and contractors in the UK, Europe and Ukraine. <a href="/contact/">Tell us about your company</a>.',
	),
	'keka-website'               => array(
		'What a fashion brand website needs',
		'People come to a fashion brand website to feel the brand first and to shop second. The site has to do both without making them wait.',
		array(
			'Film and photography first, compressed so that the page still opens quickly.',
			'A lookbook for every season that stays online: editors and buyers come back to it.',
			'News from shows and shoots, so the label looks alive between collections.',
			'The brand’s own words: what it stands for and who makes it.',
			'Room to grow: an online store added to the same site when the label is ready.',
		),
		'We design websites for clothing brands and designers in the UK, Europe and Ukraine: see ' . $ak_web . ' and <a href="/services/brand-identity/">brand identity</a>.',
	),
	'ultimate-trend-store'       => array(
		'What a multi-brand store needs',
		'In a multi-brand store shoppers arrive with a brand, a size or a price in mind. The store should take them there in seconds and leave the browsing for later.',
		array(
			'Filters by category, brand and size that work with one thumb.',
			'Consistent product photographs, whatever each supplier has sent.',
			'Delivery cost and time stated before the basket.',
			'New arrivals and popular pieces at the front, changed by the store’s own team.',
			'Fast category pages: the longer a list loads, the fewer people reach the end of it.',
		),
		'Our ' . $ak_web . ' includes online stores that ship across the UK, Europe, Ukraine and worldwide. <a href="/contact/">Tell us what you sell</a>.',
	),
	'prominent-magazine'         => array(
		'What a fashion magazine website needs',
		'A magazine lives on its next page. A fashion magazine website has to make one story lead to another, and let the editors publish without calling a developer.',
		array(
			'A template for each kind of story: a collection, an interview, a conversation.',
			'Full-height photographs that stay light on a phone.',
			'Related stories at the end of every article.',
			'An editor the team can use on a deadline.',
			'Clear headlines, dates and authors in the code, which news and image search rely on.',
		),
		'We build magazine and media websites in English and Ukrainian: see ' . $ak_web . '. For press and partnerships around a launch, see ' . $ak_pr . '.',
	),
	'fashion-frontier'           => array(
		'What a fashion news website needs',
		'News is read in passing, on a phone, from a link in a social post. A fashion news website has to say what matters and what is new at one glance.',
		array(
			'A lead story and a running list, side by side.',
			'Sections that stay the same, so regular readers find their way without thinking.',
			'Publishing in minutes: a headline, a photograph, a text, and the story is live.',
			'Pages that open fast for readers who arrive from social media.',
			'A share picture and a description set for every story.',
		),
		'Our ' . $ak_web . ' covers news sites, magazines and blogs for publishers in the UK, Europe and Ukraine. <a href="/contact/">Tell us about your title</a>.',
	),
	'coolbaba'                   => array(
		'What a magazine with an archive needs',
		'COOL’BABA has been online since 2009. A magazine with that much history needs order as much as it needs design.',
		array(
			'A cover story for the reader with an evening, and a short digest for the reader with five minutes.',
			'Clear sections: fashion, culture, beauty, lifestyle.',
			'A menu on the phone that works like an app’s.',
			'An archive that readers and search engines can walk through by section and date.',
			'Typography that carries Ukrainian text well at every size.',
		),
		'We build magazine and media websites in Ukrainian and English, for publishers in Ukraine, the UK and Europe: see ' . $ak_web . '.',
	),
	'london-fashion-day-website' => array(
		'What an event website with registration needs',
		'An event website works hardest in the last week, when everybody arrives at once with a different question. The London Fashion Day website is planned around that week.',
		array(
			'A separate route for each visitor: designers, models, media, guests.',
			'A form that asks one thing at a time.',
			'Tickets with a QR code, so the door moves quickly.',
			'The running order in one place: corrected once, right everywhere.',
			'An archive of past seasons, the best argument for the next one.',
		),
		'If you run a festival, a conference or a show in the UK, Europe or Ukraine, our ' . $ak_web . ' can give it the same system, and our ' . $ak_show . ' can run the day itself.',
	),
	'odessa-fashion-day-website' => array(
		'What a bilingual website needs',
		'Two languages are two audiences, not one text translated twice. A bilingual website has to work as well for the reader who never sees the other version.',
		array(
			'Every page in both languages, with a switch that leads to the same page and not back to the start.',
			'Titles and descriptions for search written separately in each language.',
			'Layouts that hold long Ukrainian words as easily as short English ones.',
			'Forms, emails and legal pages translated too, not only the front page.',
			'One editor for both versions, so news goes out in both on the same day.',
		),
		'Our ' . $ak_web . ' includes multilingual sites: for Ukrainian companies entering the UK and Europe, and for European businesses speaking to Ukraine.',
	),
	'campaign-film-westminster'  => array(
		'What a fashion campaign film gives a brand',
		'One morning of shooting can carry a brand for a season, if the film is planned for every place where it will be shown.',
		array(
			'A long cut for the website and the runway, short vertical cuts for social media.',
			'Stills from the same set for press, lookbooks and shop windows.',
			'One strong idea, one look, one location: easier to remember and kinder to the budget.',
			'The same first frame opening a show, a page and an email.',
			'Permissions, crew and light planned in advance, so the morning is spent shooting.',
		),
		'We direct campaigns in London, in Ukraine and across Europe: see ' . $ak_film . ', or <a href="/contact/">tell us what you want to show</a>.',
	),
	'london-fashion-day-season-8' => array(
		'The studio’s part in Season 8',
		'London Fashion Day is owned and managed by AK Brand Development Studio. For this season we directed the campaign, produced the film and the photographs, ran the show day at Porchester Hall and worked with the press.',
		array(),
		$ak_team . ' ' . $ak_join,
	),
	'london-fashion-day-season-7' => array(
		'The studio’s part in Season 7',
		'London Fashion Day is owned and managed by AK Brand Development Studio. For this season we directed the campaign film on Regent Street, ran the show day in Hyde Park and worked with the press.',
		array(),
		$ak_team . ' ' . $ak_join,
	),
	'london-fashion-day-season-6' => array(
		'The studio’s part in Season 6',
		'London Fashion Day is owned and managed by AK Brand Development Studio. For this season we took care of the casting, the show day and the press, and opened a pop-up space next to the runway.',
		array(),
		$ak_team . ' ' . $ak_join,
	),
	'london-fashion-day-season-5' => array(
		'The studio’s part in Season 5',
		'London Fashion Day is owned and managed by AK Brand Development Studio, and so is <a href="/work/keka/">KEKA</a>, the label that made the campaign with us. We managed the season, produced the campaign and ran the show day.',
		array(),
		$ak_team . ' ' . $ak_join,
	),
	'odessa-fashion-day-season-32' => array(
		'The studio’s part in Season 32',
		'Odessa Fashion Day is owned and managed by AK Brand Development Studio. For this season we directed the campaign and produced the shows in Odesa, in wartime.',
		array(),
		$ak_team . ' Everything about the platform is on the <a href="/work/odessa-fashion-day/">Odessa Fashion Day</a> page.',
	),
	'odessa-fashion-day-season-31' => array(
		'The studio’s part in Season 31',
		'Odessa Fashion Day is owned and managed by AK Brand Development Studio. For this season we directed the campaign film and produced two days of shows in two very different rooms: a gallery in a shopping centre and a historic hotel.',
		array(),
		$ak_team . ' Everything about the platform is on the <a href="/work/odessa-fashion-day/">Odessa Fashion Day</a> page.',
	),
	'summer-weekend-by-ofd-2026' => array(
		'The studio’s part in the summer season',
		'SUMMER WEEKEND by OFD belongs to Odessa Fashion Day, the platform AK Brand Development Studio owns and manages. We managed the whole summer season of shows, indoors on the first day and in the open air on the second.',
		array(),
		$ak_team . ' More about the weekend is in the <a href="/summer-weekend-by-ofd-2026-went-ahead/">Journal</a>.',
	),
	'keka'                       => array(
		'KEKA: how we develop a fashion brand',
		'KEKA is where we test on ourselves what we offer to other labels. A fashion brand grows when every part says the same thing, so we plan them together.',
		array(
			'<a href="/services/brand-strategy/">Positioning</a>: what the label stands for and who wears it.',
			'<a href="/services/brand-identity/">Identity</a>: a name, a mark and a label that work on a garment and on a phone.',
			'<a href="/services/photo-video-production/">Campaigns and lookbooks</a> for every collection.',
			'<a href="/services/fashion-show-production/">The runway</a>: in London, in Odesa and on partner platforms abroad.',
			'<a href="/services/website-development/">A website</a> that grows into an online store.',
		),
		'If you are launching a label in the UK, Europe or Ukraine, <a href="/contact/">tell us where you are now</a>.',
	),
);
