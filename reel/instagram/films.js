// The Instagram films of the studio. 25 frames a second, 125 beats a minute: one beat is 12 frames, one bar 48.
// A scene: [frames, kind, what, options]. A text: [from, to, place, theme, ...lines]; a line: "h:…" heading, "b:…" text, "s:…" small print, "g:…" giant; "h@30:…" comes 30 frames later.
// Film shots: 'source@seconds'. Photographs: 'photo:name'.
const F = (n, ...shots) => [n, 'film', shots];
const END = (say) => [72, 'end', say];
window.FILMS = [
{ id: '01-you-bring-the-idea', scenes: [
	F(72, 'c8@8.23:36', 'c8@13.0:12', 'c8@24.99:12', 'c8@12.98:12'), F(72, 's7@14.07:24', 's7@11.98:12', 's7@24.35:12', 's7@32.0:24'),
	[24, 'type', 'orange'], [24, 'mark', 'ink', 1], [24, 'phones', ['lenieboya', 'frontier', 'prominent'], { still: 1 }], F(24, 'c8@5.85:24'), F(24, 's8@8.62:12', 's8@16.42:12'), F(24, 's8@22.03:24'),
	F(72, 's7@39.2:36', 's7@34.14:12', 's8@24.42:12', 'c8@13.0:12'), END('Tell us your idea') ],
  text: [ [3, 70, 'low', 'dark', 'h:You bring', 'h:<em>the idea.</em>'], [80, 142, 'low', 'dark', 'h:We make', 'h:<em>it seen.</em>'],
	[145, 168, 'low', 'orange', 'h:Strategy'], [169, 192, 'low', 'ink', 'h:Identity'], [193, 216, 'low', 'dark', 'h:Websites'], [217, 240, 'low', 'dark', 'h:Photo', 'h:<em>&amp; film</em>'], [241, 264, 'low', 'dark', 'h:Shows', 'h:<em>&amp; events</em>'], [265, 288, 'low', 'dark', 'h:PR <em>&amp;</em>', 'h:<em>promotion</em>'],
	[296, 358, 'low', 'dark', 'h:Six services.', 'h:<em>One team.</em>'] ], cover: 58 },

{ id: '02-who-are-we', scenes: [
	F(84, 's7@25.34:24', 's7@10.42:12', 's7@11.2:12', 's7@37.0:12', 'c8@24.99:12', 's7@22.12:12'), F(96, 'c8@22.7:36', 's7@33.12:24', 'c8@9.82:12', 's7@16.06:24'),
	[132, 'type', 'ink'], [48, 'type', 'orange'], END('Start with strategy') ],
  text: [ [3, 82, 'low', 'dark', 'h:Who', 'h:<em>are we?</em>'], [92, 178, 'low', 'dark', 'h:The work', 'h:<em>before the logo.</em>', 'b:Brand strategy decides three things.'],
	[184, 308, 'mid', 'ink', 'h:What', 'h:<em>your brand is.</em>', 'h@30:Who', 'h@30:<em>it is for.</em>', 'h@60:Why', 'h@60:<em>choose it.</em>'],
	[316, 356, 'low', 'orange', 'g:Let’s', 'g:find out.'] ],
  cover: 54 },

{ id: '03-what-do-we-look-like', scenes: [
	F(72, 'photo:ofd-s32-runway-poppies:24', 'photo:lfd-s5-keka-by-novikov-2:24', 'photo:lfd-s8-campaign-portrait:24'),
	[36, 'mark', 'ink', 3.4], [36, 'mark', 'paper', 1.15], [36, 'mark', 'orange', .42], [36, 'mark', 'ink', .16],
	F(96, 'photo:lfd-s5-keka-by-novikov:24', 'photo:lfd-s8-campaign-fringe:24', 'photo:ofd-s32-runway-blue:24', 'photo:lfd-s7-gorsset:24'), [48, 'type', 'orange'], END('Give your brand a face') ],
  text: [ [3, 70, 'low', 'dark', 'h:What do we', 'h:<em>look like?</em>'], [76, 106, 'low', 'ink', 'h:On a sign.'], [110, 142, 'low', 'paper', 'h:On a website.'], [146, 178, 'low', 'orange', 'h:On a label.'], [182, 214, 'low', 'ink', 'h:In a feed.'],
	[222, 310, 'low', 'dark', 'h:One identity.', 'h:<em>Every size.</em>', 'b:Logo, type, colour, packaging,', 'b:and the direction that keeps them together.'],
	[316, 358, 'low', 'orange', 'g:We’ll', 'g:draw it.'] ], cover: 60 },

{ id: '04-who-builds-the-site', scenes: [
	[72, 'wall', ''], [48, 'phone', 'lenieboya'], [48, 'phone', 'frontier'], [48, 'phone', 'wolax'], [48, 'phone', 'prominent'],
	[96, 'type', 'ink'], [36, 'type', 'orange'], END('Start your website') ],
  text: [ [3, 70, 'low', 'dark', 'h:Who builds', 'h:<em>the site?</em>'],
	[76, 118, 'low', 'ink', 'h:Lenie Boya', 's:Online store'], [124, 166, 'low', 'ink', 'h:Fashion Frontier', 's:News site'], [172, 214, 'low', 'ink', 'h:Wolax Interiors', 's:Company website'], [220, 262, 'low', 'ink', 'h:Prominent', 's:Online magazine'],
	[270, 358, 'mid', 'ink', 'h:Fast', 'h:<em>on a phone.</em>', 'h@20:Clear', 'h@20:<em>at first sight.</em>', 'h@40:Yours', 'h@40:<em>to edit.</em>'],
	[363, 395, 'low', 'orange', 'g:We do.'] ], cover: 58 },

{ id: '05-who-shoots-this', scenes: [
	[96, 'tri', [['wb@17.62:60', 'wb@21.72:36'], 'r7@23.86:76', 'of@0.1:72'], {}], [36, 'mid', ['wb@7.12:36']], [36, 'mid', ['r7@10.1:24', 'r7@18.5:12']], [36, 'mid', ['of@18.85:36']], [36, 'mid', ['wb@20.5:24', 'wb@16.45:12']],
	F(72, 'photo:lfd-s7-campaign-on-set:36', 'c8@5.85:24', 'c8@13.0:12'), [36, 'type', 'orange'], END('Plan a shoot') ],
  text: [ [3, 94, 'low', 'dark', 'h:Who shoots', 'h:<em>this?</em>'],
	[100, 130, 'under', 'ink', 'h:Concept', 's:Westminster Bridge, London'], [136, 166, 'under', 'ink', 'h:Casting', 's:Regent Street, London'], [172, 202, 'under', 'ink', 'h:Crew', 's:Odessa Fashion Day Season 31'], [208, 238, 'under', 'ink', 'h:Edit', 's:Westminster Bridge, London'],
	[246, 310, 'low', 'dark', 'h:One producer,', 'h:<em>start to finish.</em>'], [315, 347, 'low', 'orange', 'g:We do.'] ], cover: 88 },

{ id: '06-who-produces-the-show', scenes: [
	F(72, 's7@8.2:48', 's7@11.2:12', 's7@11.98:12'), F(24, 's8@5.76:24'), F(24, 's7@24.35:24'), F(24, 's8@28.55:12', 's8@8.62:12'), F(24, 's7@14.07:24'),
	F(84, 's7@37.6:36', 's7@39.2:48'), [36, 'type', 'orange'], END('Plan a show') ],
  text: [ [3, 70, 'low', 'dark', 'h:Who produces', 'h:<em>the show?</em>'], [74, 95, 'low', 'dark', 'h:Backstage'], [98, 119, 'low', 'dark', 'h:Casting'], [122, 143, 'low', 'dark', 'h:Staging'], [146, 167, 'low', 'dark', 'h:Running', 'h:<em>order</em>'],
	[176, 250, 'low', 'dark', 'h:40+ seasons', 'h:<em>on the runway.</em>', 's:London Fashion Day and Odessa Fashion Day'], [255, 287, 'low', 'orange', 'g:We do.'] ], cover: 60 },

{ id: '07-who-gets-us-seen', scenes: [
	F(72, 's8@22.03:24', 's8@20.79:36', 's8@20.22:12'), F(72, 's7@22.84:36', 'photo:lfd-s6-mogardi:36'), [48, 'phone', 'frontier'], [48, 'phone', 'prominent'],
	[84, 'type', 'ink'], [36, 'type', 'orange'], END('Plan your launch') ],
  text: [ [3, 70, 'low', 'dark', 'h:Who gets', 'h:<em>us seen?</em>'], [80, 142, 'low', 'dark', 'h:Be written about.', 'h:<em>Be seen.</em>'], [148, 190, 'low', 'ink', 'h:Press'], [196, 238, 'low', 'ink', 'h:Our own', 'h:<em>magazine</em>'],
	[246, 322, 'mid', 'ink', 'g:20', 'h:media partners', 's:London Fashion Day Season 8'], [327, 359, 'low', 'orange', 'g:We do.'] ], cover: 60 },

{ id: '08-we-practise-what-we-sell', scenes: [
	F(60, 's8@30.0:24', 's8@8.62:12', 's7@32.0:24'), F(48, 'photo:lfd-s6-relique-london:24', 'photo:lfd-s7-gorsset:24'), F(48, 'photo:ofd-s32-runway-poppies:24', 'photo:ofd-s31-londonska-hotel:24'), F(48, 'photo:lfd-s5-keka-by-novikov-2:24', 'photo:lfd-s7-keka:24'), [48, 'phone', 'prominent'],
	F(60, 'photo:sw26-botanical-garden:24', 's7@14.07:24', 's8@16.42:12'), END('See our work') ],
  text: [ [3, 58, 'low', 'dark', 'h:We practise', 'h:<em>what we sell.</em>'], [64, 106, 'low', 'dark', 'h:London', 'h:<em>Fashion Day</em>', 's:Runway platform since 2023'], [112, 154, 'low', 'dark', 'h:Odessa', 'h:<em>Fashion Day</em>', 's:Runway platform since 2010'], [160, 202, 'low', 'dark', 'h:KEKA', 's:Fashion label'], [208, 250, 'low', 'ink', 'h:Prominent', 's:Fashion and culture magazine'],
	[258, 310, 'low', 'dark', 'h:Four projects', 'h:<em>of our own.</em>'] ], cover: 48 },

{ id: '09-london-fashion-day-season-9', scenes: [
	F(72, 's7@26.38:24', 's7@12.82:12', 's7@22.12:12', 's7@19.86:12', 's7@11.98:12'), F(48, 's8@8.62:12', 's8@16.42:12', 's8@28.55:12', 's8@7.2:12'), [72, 'poster', 's9'], F(72, 's7@39.2:60', 's8@23.65:12'), [84, 'end', 'Designers, apply now', { url: 'londonfashionday.co.uk', small: '25 April 2027, Porchester Hall, London' }] ],
  text: [ [3, 70, 'low', 'dark', 'h:Your collection,', 'h:<em>on a London runway.</em>'], [78, 118, 'low', 'dark', 'h:Season 9', 's:London Fashion Day'], [200, 262, 'low', 'dark', 'h:Applications', 'h:<em>are open.</em>', 'b:The number of runway slots is limited.'] ], cover: 42 },

{ id: '10-one-letter-each', scenes: [
	F(72, 'photo:founders:72'), [36, 'letter', 'A'], F(36, 'photo:founders:36:L'), [36, 'letter', 'K'], F(36, 'photo:founders:36:R'), F(84, 's8@5.76:24', 's8@18.45:12', 'photo:lfd-s6-kostiantyn-lieontiev-backstage:48'), END('Meet the studio') ],
  text: [ [3, 70, 'low', 'dark', 'h:Two founders.', 'h:<em>One letter each.</em>'], [112, 142, 'low', 'dark', 'h:Andrii', 's:Digital, identity and media'], [184, 214, 'low', 'dark', 'h:Kostiantyn', 's:Fashion production and brand strategy'],
	[224, 298, 'low', 'dark', 'h:We lead every', 'h:<em>project ourselves.</em>'] ], cover: 60 },

{ id: '11-what-happens-when-you-write', scenes: [
	F(72, 'photo:lfd-s7-campaign-on-set:36', 's8@5.76:24', 's8@18.45:12'), [60, 'type', 'ink'], [60, 'type', 'ink'], [60, 'type', 'ink'], END('Start a project') ],
  text: [ [3, 70, 'low', 'dark', 'h:What happens', 'h:<em>when you write</em>', 'h:<em>to us?</em>'], [76, 130, 'mid', 'ink', 'g:<i>1</i>', 'h:We read', 'h:your brief.', 'b:Every one, ourselves.'], [136, 190, 'mid', 'ink', 'g:<i>2</i>', 'h:You get', 'h:a proposal.', 'b:Scope, team, timeline and fee, in writing.'], [196, 250, 'mid', 'ink', 'g:<i>3</i>', 'h:You approve,', 'h:we start.', 'b:The team and the dates are booked.'] ], cover: 64 },

{ id: '12-fix-the-website-first', scenes: [
	[96, 'type', 'paper'], [72, 'type', 'orange'], [132, 'type', 'ink'], [60, 'type', 'paper'], END('Send us your link') ],
  text: [ [-7, 94, 'mid', 'paper', 'h:Fix', 'h:the website', 'h:<em>before you buy</em>', 'h:<em>the traffic.</em>'], [102, 166, 'mid', 'orange', 'h:Ads multiply', 'h:whatever', 'h:they land on.'],
	[174, 298, 'mid', 'ink', 'h:Opens', 'h:<em>in a second.</em>', 'h@32:Says', 'h@32:<em>who you are.</em>', 'h@64:Shows', 'h@64:<em>what to do next.</em>'], [306, 358, 'mid', 'paper', 'h:Site first.', 'h:<em>Then ads.</em>'] ], cover: 60 },

{ id: '13-what-a-fashion-show-costs', scenes: [
	F(72, 's7@22.84:36', 's7@26.38:24', 's7@11.98:12'), [156, 'cost', ''], F(60, 's7@37.6:36', 's8@17.0:12', 's7@34.14:12'), END('Talk to us first') ],
  text: [ [3, 70, 'low', 'dark', 'h:What a runway', 'h:<em>show really costs</em>'], [236, 286, 'low', 'dark', 'h:Plan all three', 'h:<em>before you book.</em>'] ], cover: 50 },

{ id: '14-company-and-personal-brand', scenes: [
	F(72, 'c8@22.7:36', 's7@25.34:24', 's7@16.06:12'), [120, 'split', ''], F(60, 'c8@25.62:48', 'c8@13.0:12'), END('Work on your brand') ],
  text: [ [3, 70, 'low', 'dark', 'h:Your company is', 'h:<em>not your</em>', 'h:<em>personal brand.</em>'], [200, 250, 'low', 'dark', 'h:Two accounts,', 'h:<em>two jobs.</em>'] ], cover: 62 },

{ id: '15-six-questions-one-studio', scenes: [
	[36, 'type', 'ink'], [36, 'type', 'paper'], [36, 'type', 'orange'], [36, 'type', 'ink'], [36, 'type', 'paper'], [36, 'type', 'orange'], F(72, 'c8@8.23:12', 's8@24.42:12', 's7@24.35:12', 'c8@5.85:12', 's8@16.42:12', 's7@14.07:12'), END('Ask us') ],
  text: [ [-7, 34, 'mid', 'ink', 'h:Who', 'h:<em>are we?</em>'], [38, 70, 'mid', 'paper', 'h:What do we', 'h:<em>look like?</em>'], [74, 106, 'mid', 'orange', 'h:Who builds', 'h:<em>the site?</em>'], [110, 142, 'mid', 'ink', 'h:Who shoots', 'h:<em>this?</em>'], [146, 178, 'mid', 'paper', 'h:Who produces', 'h:<em>the show?</em>'], [182, 214, 'mid', 'orange', 'h:Who gets', 'h:<em>us seen?</em>'],
	[224, 286, 'low', 'dark', 'h:Six questions.', 'h:<em>One studio.</em>'] ], cover: 249 },
];
