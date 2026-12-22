#!/usr/bin/env python3
"""Builds index.html from the studio's own content (names, lines and credits come from wordpress/ak-brand-core/includes)."""
import html, pathlib, re
H = html.escape
MARK = re.findall(r'd="([^"]+)"', pathlib.Path(__file__).with_name('js').joinpath('mark.js').read_text())
LFD, OFD = 'London Fashion Day', 'Odessa Fashion Day'
# key, short name, name, the client's question, line, what is included, what is on the screen, still for the simple view
services = [
 ('strategy', 'Strategy', 'Brand strategy', 'Who are we?', 'Concept, positioning and the story the brand tells, for labels, companies and founders.', ['Brand concept', 'Positioning', 'Relaunch and repositioning', 'Personal brand'], f'{LFD}, Westminster film', 'media/film/lfd-westminster.jpg'),
 ('identity', 'Identity', 'Identity and creative direction', 'What do we look like?', 'Logo, visual language and guidelines built to hold up from a woven label to a billboard.', ['Logo and identity', 'Visual direction', 'Guidelines', 'Storytelling'], f'{OFD}, Season 31 campaign', 'media/film/ofd-s31-campaign.jpg'),
 ('digital', 'Websites', 'Websites and digital', 'Who builds the site?', 'Websites, online stores and social presence that turn attention into orders.', ['Design and development', 'Online stores', 'Social media', 'Content production'], 'Lenie Boya online store', 'media/web/lenieboya.webp'),
 ('image', 'Photo and film', 'Photo and film', 'Who shoots this?', 'Campaigns, lookbooks and films: concept, casting, crew and post-production.', ['Photo campaigns', 'Promotional films', 'Lookbooks', 'Creative direction'], f'{LFD}, Season 8 campaign', 'media/photo/lfd-s8-campaign-portrait.webp'),
 ('experience', 'Shows', 'Fashion shows and events', 'Who produces the show?', 'Runway shows, presentations and launches from the team behind London Fashion Day.', ['Show production', 'Presentations', 'Product launches', 'Creative events'], f'{LFD}, Season 7 runway', 'media/film/lfd-s7-runway.jpg'),
 ('visibility', 'PR', 'PR and promotion', 'Who gets us seen?', 'Press, partnerships and paid campaigns on Google, YouTube, Instagram and Facebook.', ['Press and partnerships', 'Marketing strategy', 'Paid advertising', 'Audience growth'], f'{LFD}, Season 7 campaign on Regent Street', 'media/film/lfd-s7-campaign.jpg'),
]
sites = [
 ('lenieboya', 'Lenie Boya', 'Online store for a British luxury womenswear label'),
 ('wolax', 'Wolax Interiors', 'Website for a London maker of bespoke furniture and interiors'),
 ('keka', 'KEKA', 'Film-led brand site for a fashion label'),
 ('smyn-salon', 'Show Me Your Nails', 'Salon website in Marylebone, booking a few taps away'),
 ('prominent', 'PROMINENT Magazine', 'London fashion and culture magazine'),
 ('utrend', 'Ultimate Trend Store', 'Online store for designer clothing, shipping worldwide'),
 ('coolbaba', 'COOL’BABA', 'Ukrainian magazine about fashion, culture and beauty'),
 ('lfd', LFD, 'Home of the runway platform, with registration and tickets'),
 ('frontier', 'Fashion Frontier', 'Independent fashion news from London'),
 ('ofd', OFD, 'Bilingual home for news, seasons and registrations'),
]
films = [('lfd-s7-runway', 'Season 7 runway', LFD), ('lfd-s7-campaign', 'Season 7 campaign', 'Shot at sunrise on Regent Street'), ('ofd-s31-campaign', 'Season 31 campaign', OFD), ('lfd-westminster', 'Westminster film', LFD)]
steps = [('Brief', 'Tell us about the brand, the date you are working towards and what you need. We read every brief ourselves.'), ('Proposal', 'A written proposal: scope, team, timeline and fee, agreed before any work begins.'), ('Production', 'Strategy, design, shoots, shows and builds in one plan, with one team accountable for all of it.'), ('Presence', 'Launch, press and promotion. Then the numbers, so you know what worked and what to do next.')]
mark = ''.join(f'<path d="{d}"/>' for d in MARK)
def stop(i, s):
    k, _, n, q, l, caps, on, img = s
    side = 'left' if i % 2 == 0 else 'right'
    return f'''  <section class="stop service {side}" id="{k}" data-u="{i + 1}" aria-labelledby="h-{k}">
    <div class="panel">
      <img class="still" src="{img}" alt="" loading="lazy">
      <p class="ask">{q}</p>
      <h2 id="h-{k}">{H(n)}</h2>
      <p class="line">{H(l)}</p>
      <ul>{''.join(f'<li>{H(c)}</li>' for c in caps)}</ul>
      <p class="credit">On the screen: {H(on)}</p>
    </div>
  </section>'''
row = lambda part: ''.join(f'<li><img src="media/web/{k}.webp" alt="{H(n)} website" width="1280" height="800" loading="lazy"><h3>{H(n)}</h3><p>{H(d)}</p></li>' for k, n, d in part)
page = f'''<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>AK Studio 3D concept</title>
<meta name="claude:search" content="Interactive 3D website concept for AK Brand Development Studio. Scrolling flies a camera over the Thames at blue hour, across a bridge and up a city avenue where the studio's real campaigns, films and websites play on giant LED screens, one service per stop. At the end the visitor types a brand name and sees it on every screen in the city. Landing page redesign preview.">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#070c1a">
<link rel="preload" href="fonts/onest-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="style.css">
<script>document.documentElement.className = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'simple' : 'live'</script>
<script type="importmap">{{"imports":{{"three":"./vendor/three.module.min.js","three/addons/":"./vendor/jsm/"}}}}</script>
</head>
<body>
<a class="skip" href="#work">Skip to our work</a>
<div id="sky" aria-hidden="true"><picture><source media="(max-aspect-ratio: 4/5)" srcset="media/city-tall.webp"><img src="media/city.webp" alt="" fetchpriority="high"></picture><canvas id="world"></canvas><i id="shade"></i></div>

<header id="top">
  <a class="brand" href="#open" aria-label="AK Brand Development Studio, back to the start"><svg viewBox="0 0 2000 905" aria-hidden="true">{mark}</svg><span>Brand Development Studio</span></a>
  <button id="menu" type="button" aria-expanded="false" aria-controls="nav">Menu</button>
  <nav id="nav" aria-label="Main"><a href="#strategy">Services</a><a href="#work">Work</a><a href="#studio">Studio</a><a class="btn" href="#brief">Start a project</a></nav>
</header>

<main id="main">
<div id="ride">
  <section class="stop" id="open" data-u="0">
    <div class="panel">
      <h1>Brands that get noticed</h1>
      <p class="line">We take people and businesses from the first idea to international presence: strategy, identity, websites, photo and film, shows, PR.</p>
      <p class="acts"><a class="btn" href="#brief">Start a project</a><a class="btn quiet" href="#strategy">Take the ride</a></p>
    </div>
  </section>
{chr(10).join(stop(i, s) for i, s in enumerate(services))}
  <section class="stop" id="yours" data-u="7" aria-labelledby="h-yours">
    <div class="panel">
      <h2 id="h-yours">Now put your name up there</h2>
      <p class="acts"><label for="name">Your brand</label><input id="name" maxlength="16" autocomplete="organization" spellcheck="false" placeholder="Type a name"><button class="btn" id="fill" type="button">Fill the city with it</button></p>
      <p><a class="line-link" href="#brief">Start this project</a></p>
    </div>
  </section>
</div>
<nav id="stops" aria-label="Services">{''.join(f'<a href="#{s[0]}" data-u="{i + 1}">{s[1]}</a>' for i, s in enumerate(services))}</nav>
<p id="tour" role="status"><span></span><button type="button" id="undo">Show our work again</button></p>

<div id="after">
<section id="work" aria-labelledby="h-work">
  <div class="head"><h2 id="h-work">Ten websites, designed and built by us</h2><p>Fashion labels, magazines, a salon, an interiors workshop and two fashion weeks.</p></div>
  <div class="wall"><div class="tilt"><ul class="row a">{row(sites[:5])}</ul><ul class="row b">{row(sites[5:])}</ul></div></div>
</section>

<section id="films" aria-labelledby="h-films">
  <div class="cinema"><video id="player" muted loop playsinline preload="none" poster="media/film/{films[0][0]}.jpg" src="media/film/{films[0][0]}.mp4" aria-label="{films[0][1]}" width="960" height="540"></video>
    <div class="reel"><h2 id="h-films">Shot and produced by the studio</h2><div class="picks">{''.join(f'<button type="button" data-film="{k}" aria-pressed="{"true" if i == 0 else "false"}"><b>{H(t)}</b> {H(w)}</button>' for i, (k, t, w) in enumerate(films))}</div></div>
  </div>
</section>

<section id="studio" aria-labelledby="h-studio">
  <div class="words">
    <h2 id="h-studio">Two founders who run two fashion weeks</h2>
    <p>Every service we offer, we use on our own platforms first: {LFD} and {OFD}.</p>
    <dl><div><dt>seasons in London since 2023</dt><dd>8</dd></div><div><dt>seasons in Odesa since 2010</dt><dd>33</dd></div></dl>
    <h3>Andrii Karakushan</h3><p>Digital, identity and media. A creative entrepreneur in brand development, digital presence and visual communication.</p>
    <h3>Kostiantyn Lieontiev</h3><p>Fashion production and brand strategy. Heads London Fashion Day and Odessa Fashion Day.</p>
  </div>
  <div class="prints"><figure class="p1"><img src="media/photo/lfd-s6-kostiantyn-lieontiev-backstage.webp" alt="Kostiantyn Lieontiev backstage with a headset and a radio" loading="lazy" width="900" height="1350"><figcaption>Kostiantyn Lieontiev, London Fashion Day, Season 6</figcaption></figure><figure class="p2"><img src="media/photo/lfd-s7-campaign-on-set.webp" alt="A camera filming a model on a London street" loading="lazy" width="900" height="1350"><figcaption>On set, Season 7 campaign</figcaption></figure></div>
</section>

<section id="how" aria-labelledby="h-how">
  <h2 id="h-how">How a project runs</h2>
  <ol>{''.join(f'<li><h3>{a}</h3><p>{H(b)}</p></li>' for a, b in steps)}</ol>
</section>

<section id="brief" aria-labelledby="h-brief">
  <div class="words"><h2 id="h-brief">Tell us about <span id="who">your brand</span></h2><p>A few lines are enough. We read every brief ourselves and reply in writing.</p></div>
  <form id="form" novalidate>
    <p><label for="f-name">Your name</label><input id="f-name" name="name" autocomplete="name" required></p>
    <p><label for="f-mail">Email</label><input id="f-mail" name="email" type="email" autocomplete="email" required></p>
    <p class="wide"><label for="f-brand">Brand or company</label><input id="f-brand" name="brand" autocomplete="organization"></p>
    <fieldset class="wide"><legend>What do you need?</legend>{''.join(f'<label for="f-{s[0]}"><input type="checkbox" id="f-{s[0]}" name="need" value="{s[0]}">{H(s[2])}</label>' for s in services)}</fieldset>
    <p class="wide"><label for="f-text">About the project</label><textarea id="f-text" name="message" rows="4"></textarea></p>
    <p class="wide"><button class="btn" type="submit">Send the brief</button> <span id="sent" role="status"></span></p>
  </form>
</section>
<footer><svg viewBox="0 0 2000 905" aria-hidden="true">{mark}</svg><p>AK Brand Development Studio, London</p><p>Concept preview. The form does not send anything yet.</p></footer>
</div>
</main>
<p id="tools"><button type="button" id="pause" aria-pressed="false">Pause motion</button><button type="button" id="simple">Simple view</button></p>
<script type="module" src="js/app.js"></script>
</body>
</html>
'''
pathlib.Path(__file__).with_name('index.html').write_text(page)
