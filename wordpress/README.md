# WordPress deliverable — AK Brand Development Studio

The site is a plugin and a theme. Every page, project and journal entry is built from **blocks in the page editor**, and the texts around them (footer, page not found, search, cookie banner, end of a project or an entry) are blocks too: nothing a visitor reads is written into the theme.

| Piece | What it is |
|---|---|
| `ak-brand-core/` → **AK Brand Core** plugin | What the site *knows and does*: the AK blocks, block styles, the project model behind `/work/`, the brief form and its inbox, search and sharing data, cookie consent, photo sizes. |
| `ak-studio/` → **AK Studio** theme | How the site *looks and moves*: header, footer, the design of every block on the site and in the editor, starter patterns, and the motion layer (written for this site on the browser's own animation tools; only smooth scrolling for a mouse, Lenis, is a bundled library). It carries no photographs and no films. |
| `site-shots/` | A small robot for GitHub Actions: opens the portfolio websites once a day, photographs those that have changed and films their home page being scrolled. Not installed on the site. |
| `ak-launch-content/` → **AK Launch Content** plugin | All copy, photographs, screenshots and films for a **new** installation. An existing site does not need it. It can be deleted once the content is in. |

**Needs WordPress 7.2 and PHP 8.4 or newer.** WordPress refuses to install the ZIPs on anything older, so switch the hosting first.

The three pieces are released together and always carry **one version number**. Build the ZIPs with `./build-zips.sh` (they land in `dist/`, which is not committed); it stops if the numbers differ. `./build-zips.sh 3.6.1` writes a new number into all of them first. The numbers in the file names are the order of installation.

## Updating a site that already runs 2.x

1. **Back up** the database and `wp-content/uploads`.
2. **Plugins → Add New → Upload** `1-ak-brand-core.zip` → **Replace current with uploaded**. Then open any screen of the dashboard once. The plugin moves the first-screen films from the old theme into the Media Library, turns the texts that used to live in the theme into blocks, and puts the sentences about the November 2026 seasons into the past tense. A notice lists what it did. Pages you have edited keep your edits; the previous wording is in each page's revisions.
3. **Appearance → Themes → Add New → Upload** `2-ak-studio.zip` → **Replace current with uploaded**. Do this *after* the plugin: the old theme still holds the short films. In the other order the first screen plays longer films from the library instead.
4. **Media → Photo copies**: look for extra copies and delete them; tick the launch pictures no page uses; then **Convert to WebP** (about two seconds per photo, keep the page open).

5. **Settings → Connections**: everything should be green. See *Yoast SEO, W3 Total Cache and Cloudflare* below.
6. **Settings → Security**: press **Send a test letter**, **Check the files now** and **Close the server’s doors**, then do what the red lines say. See *Security* below.

## A new installation, step by step

1. **Back up the site** (database and `wp-content/uploads`).
2. **Plugins → Add New → Upload** `1-ak-brand-core.zip`, then **Activate**.
3. **Appearance → Themes → Add New → Upload** `2-ak-studio.zip`, then **Activate**.
4. **Plugins → Add New → Upload** `3-ak-launch-content-new-sites-only.zip` (about 130 MB; if the host's upload limit is lower, copy the `ak-launch-content` folder to `wp-content/plugins/` with SFTP), **Activate**, then **Tools → AK launch content → Install.** It imports the media, creates 15 pages, 21 projects and 6 journal entries, the shared texts, the menus, the front page, the journal, the site icon and the privacy page, in small steps so shared hosting does not time out.
   - Pages that already exist at the same address are kept unless you tick **Replace them with the launch copy**. Old content stays in revisions.
   - Running it again only adds what is missing and refreshes items nobody has edited since.
   - Afterwards the plugin can be deactivated and deleted.
5. **Settings → AK Studio** — check the studio email (`ak@akbrand.studio`); add a phone number and the Facebook and LinkedIn addresses when you have them (the footer shows a network only once its address is saved; Instagram is already set to `@akbrand_studio`). Legal details wait for the company registration; empty fields stay hidden.
6. **Email delivery.** Every brief is saved under **Briefs** in the dashboard first, so no lead is lost. Then two emails go out: the brief to the studio (*Send briefs to*, or the studio email) and an automatic reply to the client with a copy of what they sent. Send a test brief from `/contact/` with your own address in it and check that both arrive (and not in spam). If they do not, install an SMTP plugin (for example *WP Mail SMTP*) with the studio mailbox. Until mail works, the dashboard shows a warning.
7. **Spam protection (Cloudflare Turnstile).** The brief form only accepts a brief after Cloudflare's check. If the *Simple Cloudflare Turnstile* plugin is set up (site key and secret key in its settings), the form uses it automatically — nothing to paste: the `[cf7_simple_turnstile]` code is only for Contact Form 7 forms, which this site does not use. Set its **Theme** to *Dark* to match the site. Without that plugin, put the two keys from Cloudflare (Turnstile → your site) in **Settings → AK Studio → Project briefs**.
8. **Search engines (Yoast SEO).** The AK Brand Core plugin fills in Yoast by itself, on an update and on a new site: SEO title, meta description, focus keyphrase, four related keyphrases and their synonyms for every page, project, journal entry and section. Fields you have filled in by hand are kept. See and copy everything under **Settings → SEO core**; the same sheet is in [`SEO.md`](SEO.md). In the editor the plugin also shows Yoast the text of the studio's blocks, so its scores are real. Then add the site to Google Search Console and submit `sitemap_index.xml`.
9. **Analytics.** If Google Site Kit stays active, the cookie banner appears automatically and Google Analytics only stores cookies after a visitor accepts (Google Consent Mode).
10. **Speed.** Install *W3 Total Cache* and the *Cloudflare* plugin, then follow **Settings → Connections** (see below). Then go through **Settings → Security**.
11. When everything looks right, the old theme and Elementor can be deactivated.

## Editing the site

**Pages → (page) → Edit.** The editor shows the page as it looks on the site.

- **Type straight into the blocks.** Headings, paragraphs, button labels, the hero lines, the page header — click and type. In large headings, *italic* words turn into the orange serif accent.
- **Films, photographs, links and numbers** of the AK blocks are in the right-hand sidebar (**Block** tab): the hero reel's films and posters, captions, numbers and button links; a page header's photo or silent film; the event's date, image and buttons; which projects a Work block shows.
- **Looks** are chosen under **Block → Styles**: paragraphs (Eyebrow, Lead, Letter plate), headings (Display, Display XL), lists (Steps, Steps in a row, Cards, Timeline, Marquee, Credits), groups (Section, Statement, Panel, Call to action, Founder), columns (Split), galleries (Masonry with lightbox) and videos (Film with play button; Silent film, plays by itself).
- **A photograph beside the text** (*You bring the idea* on the home page): select it and choose **Replace**. Any group in the *Statement* style works this way: an Image block inside it stands to the right of the text, as tall as the text, and under it on a phone; without one the letters A and K are drawn there.
- **Add a section:** the **+** inserter → **Patterns → AK Studio** (heading and text, projects, steps, questions, photographs, project brief).
- **Shared texts** are synced patterns under **Appearance → Patterns** (also listed with links in **Settings → AK Studio**): *Call to action*, *Site footer* (its large heading leads to the form, so it is left out on the pages that have the form, Home and Contact, and on those that end with a *Call to action* of their own), *Site footer — last line*, *Page not found (404)*, *Search results*, *End of a journal entry*, *End of a project*, *Cookie banner*. Edit one and every page that shows it updates.
- **The brief form**: click the *Project brief form* block and type over any label, example, choice, button or the thank-you text; error messages are in its sidebar. Clear the label of an optional field to remove that field.
- **Small words** that belong to no page (Menu, Close, “min read”, labels for screen readers) are in **Settings → AK Studio → Small words**.
- **Menus:** **Appearance → Menus** — *AK Primary* is the main menu, *AK Call to action* is the orange header button (its first item's label and link).
- **Logo:** the header shows the full AK logo with the name in white (it is built into the theme and changes with the light and the dark look); the sign-in screen uses the dark-text version. Both versions, as SVG and transparent PNG, are in `wordpress/brand/` for print, social media and documents. The browser icon is set in **Appearance → Customize → Site Identity**.
- **What stays in frame:** every photograph has a focus point (set at launch on the main face), used wherever the image is cropped — cards, headers, the event. Change it in **Media → (image) → Focus point**, or click the subject in the Page header block's sidebar.

### Light and dark

The sun or moon in the header switches the site between the dark and the light look. The visitor's choice is kept in their own browser (`ak-theme`, named in the Cookie Policy) and holds on every page. What a *first* visitor sees is set in **Settings → AK Studio → Light and dark**: dark (as delivered), light, the same as the visitor's device, or always dark without the button. The label of the button is under *Small words*. The light look is white with neutral greys and the AK orange, without cream or beige. Films and photographs with a heading on them look the same in both, and the header lies on them without a panel of its own.

For developers: all colours are tokens at the top of `ak-studio/assets/css/main.css`, one set per look; the choice is applied by a few lines in the `<head>` before the page is drawn, so stored pages (W3 Total Cache, Cloudflare) work for both.

### The studio's reel

The film on the **Studio** page is an ordinary Video block in the style *Silent film, plays by itself*: it is fetched and played only while it is on the screen, has no sound, and has a pause button. To change it, select the film and choose **Replace**; its first picture is **Poster image** in the sidebar. For a film with sound choose the style *Film with play button* instead. How the reel and the Instagram films are made is in the `reel/` folder of the repository.

### A new service

**Pages → Add New** → choose **Service page** → set **Parent: Services** and an **Order** (Page panel). The service joins the Services list on the home page and the Services page, and the brief form's checkboxes, automatically. Its name in those lists is the **Short title** in the sidebar; its photograph there is the one in its page header. It follows the pointer on a computer and stands above the name on a phone or tablet. At the foot of the page, the Work block shows related projects: pick the project type or service in its sidebar.

### A new project

**Work → Add New** → choose **Website project** or **Shoot, show or brand project**, then in the sidebar:

- **Featured image** — the card picture;
- **Project card** — card title, label, city, year or status (e.g. “In development”), event date (a future date shows “Upcoming”) and *Show on the home page*;
- **Project type** — Websites, Photo & film, Shows & events, Brands, Platforms;
- **Disciplines** — the services involved.

The project then appears by itself on **Work** (with its filter, e.g. `/work/?type=website`), on the service pages whose Work block shows that type or service, and on the home page.

### Website screenshots

Each website project shows the site in a browser window and on a phone, and these pictures keep themselves up to date:

1. Once a day a robot in this repository (`.github/workflows/site-shots.yml`, code in `site-shots/`) opens every portfolio website, on a computer and on a phone, compares it with its last picture and photographs it again if it has changed. With a new first screen comes a new film: about ten seconds of the home page scrolled from top to bottom, without sound. The pictures and films go to the branch `site-shots`: the job that opens the websites can only read this repository, a second one saves what it has made. GitHub runs the schedule only when the workflow file is in the default branch. To check at once: **Actions → Website screenshots → Run workflow**.
2. Once a day WordPress collects new pictures, puts them on the projects and on the wall of websites behind the headings of *Work* and *Websites*, and deletes the robot's previous ones. To collect at once: **Work → Website screenshots → Get the latest pictures**. The same screen shows when each site was last checked and changed, and whether something is wrong with it (does not open, first film cannot be played in many browsers).

If the host of a website does not let the robot in, the website keeps its last pictures and the screen says so. The first pictures and films of keka.design and utrendstore.co.uk come with the plugin (`ak-brand-core/assets/shots/`) for this reason. Allow the robot in the security settings of that website's Cloudflare account, and it takes over.

A new website project joins by itself as soon as its block has an address. In the block's sidebar you can name the two inner pages to show, or switch **Keep up to date** off and use pictures of your own. The address of the robot's report is in **Settings → AK Studio**.

The frames are drawn by the site. To put in your own plain screenshots, use the **Website screens** block on the project page:

- click the browser window to add or replace the **computer** screenshot — the first screen of the site in a wide browser window (about 1440 px wide, without the browser's own toolbar; on a Mac ⌘⇧4 then drag over the page, on Windows Win+Shift+S);
- click the phone to add or replace the **phone** screenshot — an ordinary screenshot taken on the phone;
- in the block's sidebar: the address shown in the browser bar, the colour of the glow behind, and **More pages** (more computer and phone screenshots shown below).

The project's card on Work, on the home page and on the service pages uses the same two screenshots, so a new screenshot updates everywhere at once. While a pointer rests on the card (or the keyboard is on it), the browser window plays the film; it is fetched only then, so it costs the page nothing. Phones, visitors who asked for less motion or for less data, and websites of a single screen keep the still picture. In the block's sidebar **Scroll the website on its card** switches it off for one project, and an MP4 of your own can take its place.

### Photographs

WordPress makes six smaller sizes of every photo you upload and serves the one that fits the screen. This site makes no others, and saves those six as WebP, at about half the weight. Both can be changed in **Settings → AK Studio → Photos**.

### Events

The **Event** block (home page, Show in London) shows the event as upcoming until its date, then as the latest season, with the texts from its *After the date* panel. Both pages show one shared block, so the next season is announced in one place: open **Appearance → Patterns → Next season** (or the block on either page) and change the date, title, venue, poster and buttons.

### Briefs

Briefs arrive under **Briefs** with a status (New, Replied, Won, Closed). The client gets an automatic reply at once: its subject and text are in **Settings → AK Studio → Project briefs** (with placeholders such as `{name}` and `{summary}`), and it can be switched off there. It comes from the studio email, and the client's answer to it goes to the studio. Briefs not marked “Won” are deleted automatically after the retention period in **Settings → AK Studio** (12 months by default, as the privacy policy says). Data export and erasure requests under **Tools → Export/Erase Personal Data** include briefs.

### Yoast SEO, W3 Total Cache and Cloudflare

**Settings → Connections** shows the state of all three, says what is left to do, and has the buttons.

- **Yoast SEO.** Titles, descriptions, keyphrases and synonyms are written into it; the studio's name, email, phone, social addresses, founders, brands and places of work go into its structured data from **Settings → AK Studio**; its sitemap lists every photograph of the AK blocks. Whatever you change in Yoast by hand stays.
- **W3 Total Cache.** **Set up W3 Total Cache for this site** switches on the page cache and the browser cache for files, has pages built again from the sitemap after a clearing, and leaves off what the site already does itself (minifying, late loading of pictures, caching of the database on disk). **Put back my previous settings** undoes it.
- **Cloudflare.** Sign in to the *Cloudflare* plugin and switch on **Automatic Cache Management**. The Cloudflare extension inside W3 Total Cache does the same job: use one of the two. For Automatic Platform Optimization, Cloudflare advises switching other cache plugins off while it is first set up, and testing the site afterwards.

Any change visitors can see — a page, a project, a shared text, a menu, a setting, a photograph's description — clears the stored pages once: the server's copies first, Cloudflare's after them. So does a date that passes (a season becomes the latest one, the year in the footer). Drafts, new briefs and uploads clear nothing. The page that confirms a brief is never stored, and the form still works from a page stored weeks ago.

Stored pages do not start WordPress, so its scheduled tasks can run late. Ask the hosting to open `https://akbrand.studio/wp-cron.php` every 15 minutes.

### Security

**Settings → Security** shows what protects the site, what is still open and what has happened, and has the buttons.

- **Signing in.** Eight wrong passwords stop a connection for 15 minutes, 40 for a day, 60 an hour an account. A browser that has signed in before is counted apart, so strangers cannot lock the owner out; a new password by *Lost your password?* ends a pause. The answers never say whether an account exists. The second step (a code from the phone) comes from the free plugin *Two-Factor*: install it and switch it on for every administrator.
- **Letters** go to the administration email, or to the address in **Settings → AK Studio → Letters about security**: a new administrator, a sign-in from a new device, a password for an app, a new plugin, registration opened, changed files. They need working mail, as the briefs do.
- **Files.** Once a day WordPress and the plugins from its directory are compared with the lists of WordPress.org, this plugin and theme with the list packed into the ZIP by `build-zips.sh`, and everything else with the day before; programs among the uploads and administrators nobody added are looked for. After a change of your own press **I made these changes myself**.
- **The server.** **Close the server’s doors** writes rules into `.htaccess`, tries them and takes them out again if the site answers differently or the server does not follow them. For nginx the screen has the same rules as a text for the hosting.
- **For browsers** every page says that no other site may show it inside itself and that it needs no camera, microphone or location. XML-RPC and the code editor of the dashboard are closed.

For developers: `ak_brand_headers` filters the headers, `ak_brand_shots_source_ok` the address of the robot's report (https only). Never edit the files of the plugin or the theme on the server: the daily check reports it.

No code replaces copies of the site kept elsewhere, updates and strong passwords.

## Agreed with the founders

- **One name everywhere: AK Brand Development Studio.** The company is being registered as *AK Brand Development Studio Ltd*. Add the legal name, company number and registered office in **Settings → AK Studio → Legal details** only once the company exists — using “Ltd” before incorporation is not allowed in the UK. Then the footer and the privacy policy name the company automatically.
- **Facebook and LinkedIn** are not shown in the footer until their addresses are added in **Settings → AK Studio**.
- **No prices or budget brackets on the site.** Budgets are discussed on request: every enquiry gets a written proposal.
- **Rights:** the studio holds the rights and model agreements for every photograph and film used.
- **The studio's own projects:** London Fashion Day, Odessa Fashion Day, the fashion label KEKA and PROMINENT Magazine. They stand together on the home page (“Our own projects”), in the footer and on *Studio*; the list for search engines is in **Settings → AK Studio**. The studio did not create London and Odessa Fashion Day.
- **The studio's role in client work:** it **designed and built** the websites; it **directed** the shoots, campaigns and films.
- **Seasons:** Odessa Fashion Day — 33 seasons since 2010 (the 33rd on 6–8 November 2026) and SUMMER WEEKEND by OFD since 2015; London Fashion Day — 8 seasons since 2023 (the 8th on 8 November 2026).
- **Websites in the portfolio:** the nine sites from the previous build plus **showmeyournails.co.uk** (the Marylebone salon) — ten in all; the `.com` address is not shown. When the salon's full site goes live, replace its screenshots (they show the current holding page).

Still worth a look: the hero numbers (15+ years, 10 websites, 40+ runway seasons) and Odessa Fashion Day's founding year (2010 on the site; OFD's own pages say 2010 and 2009).

## Legacy

`ak-zeyna-child/` and `import/ak-content.xml` are the previous Zeyna-based build, kept for reference and for rolling back.
