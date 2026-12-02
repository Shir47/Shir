#!/usr/bin/env python3
"""Builds the MDI Homes site into ./dist as plain, fast HTML pages.

Run:  python3 build.py            (preview build: pages carry noindex)
      python3 build.py --launch   (launch build: indexable, with sitemap)
"""
import json, os, shutil, sys, html
from pathlib import Path
from PIL import Image

HERE = Path(__file__).parent
SRC = HERE.parent                      # mdi-redesign/
DIST = HERE / "dist"
LAUNCH = "--launch" in sys.argv
DOMAIN = "https://mdihomes.com.au"     # final address, used for canonical links and the sitemap
PHONE, PHONE_TEL, EMAIL = "0424 969 702", "+61424969702", "info@mdihomes.com.au"

# ---------------------------------------------------------------- content (the client's own wording)
SERVICES = [
    dict(slug="new-homes", name="New homes", short="We design and build custom new homes tailored to your block, budget, and vision.",
         body=["Your home should be a reflection of your lifestyle. We design and build <strong>custom new homes</strong> tailored to your block, budget, and vision.",
               "With high-quality finishes and attention to detail, we ensure your new home is everything you’ve dreamed of, and more."],
         title="Custom New Home Builders", desc="MDI Homes designs and builds custom new homes tailored to your block, budget and vision, with high-quality finishes and attention to detail.",
         cover="16", photos=["16", "9", "g11"]),
    dict(slug="duplex-developments", name="Duplex developments", short="A smart way to maximise your land and investment. Live in one and rent the other, or sell both.",
         body=["A duplex build is a smart way to <strong>maximise your land and investment</strong>.",
               "Whether you’re looking to live in one and rent the other, or sell both properties, we specialise in modern duplex designs that combine practicality with stunning architecture."],
         title="Duplex Builders", desc="Duplex developments by MDI Homes. Maximise your land and investment with modern duplex designs that combine practicality with stunning architecture.",
         cover="g11", photos=["g11", "9", "13"]),
    dict(slug="knockdown-rebuild", name="Knockdown & rebuild", short="We’ll manage the demolition and construction, delivering a brand-new home on the block you already love.",
         body=["Love your location but not your current home? Our <strong>knockdown and rebuild service</strong> gives you the best of both worlds.",
               "We’ll manage the demolition and construction process, delivering a brand-new home on the block you already love."],
         title="Knockdown Rebuild Builders", desc="Love your location but not your home? MDI Homes manages demolition and construction, delivering a brand-new home on the block you already love.",
         cover="19", photos=["19", "17", "22"]),
    dict(slug="granny-flats-studios", name="Granny flats & studios", short="Functional and affordable extra space that adds value to your property.",
         body=["Need extra space for family, guests, or rental income?",
               "We build <strong>functional and affordable granny flats and studios</strong> that add value to your property while giving you flexibility for the future."],
         title="Granny Flat & Studio Builders", desc="MDI Homes builds functional and affordable granny flats and studios for family, guests or rental income, adding value to your property.",
         cover="g12", photos=["g12", "g2", "g4"]),
    dict(slug="commercial-projects", name="Commercial projects", short="From office fit-outs to retail refurbishments, we create modern, efficient spaces that support your business needs.",
         body=["From <strong>office fit-outs to retail refurbishments</strong>, MDI Homes brings professionalism and precision to every commercial project.",
               "We create modern, efficient spaces that support your business needs."],
         title="Commercial Builders & Fit-Outs", desc="Commercial projects by MDI Homes, from office fit-outs to retail refurbishments. Modern, efficient spaces delivered with professionalism and precision.",
         cover="8", photos=["8", "g6", "g8"]),
    dict(slug="renovations-additions", name="Renovations & additions", short="From first-floor extensions to full home makeovers, we help you update and expand your space without the stress.",
         body=["Transform your existing home with our <strong>renovation and addition services</strong>.",
               "From first-floor extensions to full home makeovers, our team helps you update and expand your space without the stress."],
         title="Home Renovations & Additions", desc="Renovations and additions by MDI Homes. From first-floor extensions to full home makeovers, update and expand your space without the stress.",
         cover="12", photos=["12", "g10", "g5"]),
]
ALT = {
 "16": "Two-storey home with white stone-look panels, timber battens and dark framed windows", "9": "Two-storey rendered home on a corner block",
 "g11": "Two-storey rendered home seen from the street", "19": "Two-storey family home with weatherboard upper level", "17": "Cleared block with MDI Building and Construction signage on the fence",
 "22": "MDI team member on site in front of a timber-framed home under scaffold", "18": "MDI Building and Construction signage on a site fence",
 "g12": "Bedroom with upholstered bedhead", "g2": "Living room opening to the garden", "g4": "Kitchen with dark island bench and pendant lighting",
 "8": "Office fit-out with glazed meeting room and lounge seating", "g6": "Kitchen with stone island and feature pendant", "g8": "Stone island bench with sheer curtains behind",
 "12": "Living room opening to a courtyard", "g10": "Before and after of an open-plan living renovation", "g5": "Timber stair with glass balustrade",
 "13": "Open-plan kitchen and dining area", "20": "Stone benchtop looking into the living area", "11": "Stair void with pendant lighting",
 "g1": "Open-plan living and kitchen with dark joinery", "g7": "Kitchen wall ovens and stone splashback", "g9": "Kitchen with stone island and brass pendant",
 "21": "Kitchen with stone island bench and pendant lights", "10": "Two-storey home lit at dusk", "14": "Two-storey white rendered home at dusk", "15": "Three-level contemporary home with garage",
}
GALLERY = ["16", "g4", "g11", "13", "g6", "20", "g2", "12", "9", "g5", "11", "g8", "g12", "19", "g1", "g9", "21", "g10", "22", "17", "10", "14", "15", "g7", "18"]
REVIEWS = [
 ("Sarah &amp; Michael", "Knockdown &amp; rebuild", "S", "We were nervous about starting such a big project, but the MDI Homes team made everything so smooth. From the first meeting to the final handover, they kept us updated and delivered our dream home exactly how we envisioned it. The quality of finishes is outstanding!"),
 ("James", "Duplex development", "J", "MDI Homes helped me turn my block into two modern duplexes. The whole process was handled professionally, and I was impressed by their knowledge and attention to detail. Great communication and on-time delivery. Highly recommend them!"),
 ("Amira", "Granny flat build", "A", "We needed extra space for family, and MDI Homes built us a beautiful granny flat that feels like a complete home of its own. The design, workmanship, and care they put into every detail exceeded our expectations. We couldn’t be happier!"),
]
ABOUT = [
 "At MDI Homes, we believe every build should be a balance of quality, design, and functionality. With years of experience in residential and commercial construction <strong>across Australia</strong>, we deliver tailored building solutions that meet local requirements, council regulations, and client expectations in every state.",
 "From concept to completion, our focus is simple: to create homes and spaces that reflect your lifestyle, your vision, and your future. Whether it’s a custom-designed home, a duplex development, a granny flat, or a complete knockdown and rebuild, our experienced team works closely with trusted professionals nationwide to ensure every detail is delivered with precision and care.",
 "What sets MDI Homes apart is our commitment to transparency, quality finishes, and personalised service. No matter where you’re building in Australia, you’re not just another project. You’re a valued partner.",
]

FONT_CSS = """@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:400 800;font-display:swap;src:url(fonts/pjs-latin-ext.woff2) format("woff2");unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:400 800;font-display:swap;src:url(fonts/pjs-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
"""

# ---------------------------------------------------------------- images
SIZES = {}
def prep_images():
    out = DIST / "assets" / "img"; out.mkdir(parents=True, exist_ok=True)
    need = set(GALLERY) | {p for s in SERVICES for p in s["photos"]} | {"22", "g5", "g6"}
    for n in sorted(need):
        im = Image.open(SRC / "img" / f"{n}.jpg").convert("RGB")
        if max(im.size) > 1400: im.thumbnail((1400, 1400), Image.LANCZOS)
        im.save(out / f"{n}.webp", "WEBP", quality=80, method=6)
        small = im.copy(); small.thumbnail((640, 640), Image.LANCZOS); small.save(out / f"{n}-s.webp", "WEBP", quality=78, method=6)
        SIZES[n] = im.size
    logo = Image.open(SRC / "img" / "23.png").convert("RGBA"); logo.thumbnail((360, 360), Image.LANCZOS); logo.save(out / "logo.png", optimize=True)
    SIZES["logo"] = logo.size
    Image.open(SRC / "img" / "16.jpg").convert("RGB").resize((1200, 630), Image.LANCZOS).save(out / "share.jpg", quality=84)
    seq = DIST / "assets" / "seq"; seq.mkdir(parents=True, exist_ok=True)
    for i in range(1, 94):
        Image.open(SRC / "seq" / f"f{i:03d}.jpg").convert("RGB").resize((1120, 630), Image.LANCZOS).save(seq / f"f{i:03d}.webp", "WEBP", quality=68, method=4)

def img(n, root, cls="", sizes="(max-width:860px) 100vw, 50vw", lazy=True, alt=None):
    w, h = SIZES[n]; a = html.escape(ALT.get(n, "") if alt is None else alt, quote=True)
    return (f'<img src="{root}assets/img/{n}.webp" srcset="{root}assets/img/{n}-s.webp 640w, {root}assets/img/{n}.webp {w}w" sizes="{sizes}" '
            f'width="{w}" height="{h}" alt="{a}"' + (' loading="lazy" decoding="async"' if lazy else ' fetchpriority="high"') + (f' class="{cls}"' if cls else "") + ">")

# ---------------------------------------------------------------- shared pieces
NAV = [("", "Home"), ("about/", "About"), ("services/", "Services"), ("projects/", "Projects"), ("contact/", "Contact")]

def head(root, path, title, desc, ld):
    canon = f"{DOMAIN}/{path}"
    robots = "" if LAUNCH else '<meta name="robots" content="noindex, nofollow">\n'
    lds = "".join(f'<script type="application/ld+json">{json.dumps(x, ensure_ascii=False, separators=(",", ":"))}</script>\n' for x in ld)
    return f'''<!doctype html>
<html lang="en-AU">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title}</title>
<meta name="description" content="{html.escape(desc, quote=True)}">
{robots}<link rel="canonical" href="{canon}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="MDI Homes">
<meta property="og:title" content="{html.escape(title, quote=True)}">
<meta property="og:description" content="{html.escape(desc, quote=True)}">
<meta property="og:url" content="{canon}">
<meta property="og:image" content="{DOMAIN}/assets/img/share.jpg">
<meta property="og:locale" content="en_AU">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0F1720">
<link rel="icon" href="{root}assets/img/logo.png">
<link rel="preload" href="{root}assets/fonts/pjs-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{root}assets/site.css">
{lds}</head>
<body>
<a class="skip" href="#main">Skip to content</a>
'''

def nav(root, current):
    lw, lh = SIZES["logo"]
    items = "".join(f'<li><a href="{root}{p}"' + (' class="on" aria-current="page"' if p == current else "") + f'>{n}</a></li>' for p, n in NAV)
    return f'''<div class="navwrap"><div class="w">
<nav aria-label="Main"><a href="{root}" aria-label="MDI Homes home"><img src="{root}assets/img/logo.png" width="{lw}" height="{lh}" alt="MDI Building &amp; Construction"></a>
<ul id="menu">{items}</ul>
<a class="btn" href="{root}contact/">Get a free quote <span class="arr" aria-hidden="true">↗</span></a>
<button class="burger" type="button" aria-controls="menu" aria-expanded="false" aria-label="Menu"><i></i><i></i></button></nav></div></div>
'''

def contact_block(root, heading="h2"):
    return f'''<section class="end" id="contact"><div><span class="pill dark"><i></i>Get in touch</span>
<{heading} class="h2" style="margin-top:16px">Contact us today for a free consultation</{heading}>
<p class="sub">We’d love to hear from you. Whether you’re ready to start building, have a question about our services, or simply want to discuss your ideas, the team at MDI Homes is here to help.</p>
<small>Phone</small><a class="big" href="tel:{PHONE_TEL}">{PHONE}</a><small>Email</small><a class="big" href="mailto:{EMAIL}">{EMAIL}</a>
<small>Service area</small><p class="area">Servicing all states across Australia</p></div>
<form class="form" id="quote"><h3>Get a free quote</h3>
<div class="r"><label><span class="sr">Name</span><input class="inp" name="name" placeholder="Name" autocomplete="name" required></label><label><span class="sr">Phone number</span><input class="inp" name="phone" type="tel" placeholder="Phone number" autocomplete="tel"></label></div>
<label><span class="sr">Email</span><input class="inp" name="email" type="email" placeholder="Email" autocomplete="email" required></label>
<label><span class="sr">Comment or message</span><textarea class="inp ta" name="message" placeholder="Comment or message" required></textarea></label>
<input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><button class="btn g">Get a free quote</button><p class="note" id="note" role="status"></p></form></section>
'''

def footer(root):
    lw, lh = SIZES["logo"]
    sv = "".join(f'<li><a href="{root}services/{s["slug"]}/">{s["name"]}</a></li>' for s in SERVICES)
    return f'''<footer class="foot"><div class="fg">
<div><img src="{root}assets/img/logo.png" width="{lw}" height="{lh}" alt="MDI Building &amp; Construction" loading="lazy"><p>Residential &amp; commercial builders. Servicing all states across Australia.</p></div>
<div><b>Services</b><ul>{sv}</ul></div>
<div><b>Company</b><ul><li><a href="{root}about/">About</a></li><li><a href="{root}projects/">Projects</a></li><li><a href="{root}contact/">Contact</a></li></ul></div>
<div><b>Contact</b><ul><li><a href="tel:{PHONE_TEL}">{PHONE}</a></li><li><a href="mailto:{EMAIL}">{EMAIL}</a></li></ul></div>
</div><p class="copy"><span>© <span id="yr">2026</span> MDI Homes. All rights reserved.</span><span>Website by <a href="https://afgweb.com.au/" target="_blank" rel="noopener">AFG Web</a></span></p></footer>
</div>
<div class="lb" id="lb" hidden><button type="button" class="lbx" aria-label="Close">×</button><img alt=""></div>
<script src="{root}assets/site.js" defer></script>
</body>
</html>
'''

def service_cards(root, skip=None, h="h3"):
    out = []
    for s in SERVICES:
        if s["slug"] == skip: continue
        out.append(f'<a class="card rv" href="{root}services/{s["slug"]}/"><figure>{img(s["cover"], root, sizes="(max-width:860px) 100vw, 33vw")}</figure>'
                   f'<{h}>{s["name"]}</{h}><p>{s["short"]}</p><span class="go" aria-hidden="true">↗</span></a>')
    return '<div class="cards">' + "\n".join(out) + "</div>"

def reviews():
    return '<div class="revs">' + "".join(
        f'<figure class="rev rv"><blockquote>“{q}”</blockquote><figcaption class="who"><i aria-hidden="true">{i}</i><div>{n}<span>{r}</span></div></figcaption></figure>'
        for n, r, i, q in REVIEWS) + "</div>"

def stats():
    return ('<dl class="stats rv"><div><dt data-n="15" data-s="+">15+</dt><dd>Years in business</dd></div><div><dt data-n="1.5" data-s="k" data-d="1">1.5k</dt><dd>Happy clients</dd></div>'
            '<div><dt data-n="2.5" data-s="k" data-d="1">2.5k</dt><dd>Projects completed</dd></div><div><dt data-n="150" data-s="+">150+</dt><dd>Trained staff</dd></div></dl>')

def crumbs(root, trail):
    parts = [f'<a href="{root}">Home</a>'] + [f'<a href="{root}{p}">{n}</a>' if p is not None else f'<span aria-current="page">{n}</span>' for p, n in trail]
    return '<nav class="crumbs" aria-label="Breadcrumb">' + '<span aria-hidden="true">/</span>'.join(parts) + "</nav>"

def crumb_ld(trail):
    items = [("", "Home")] + [(p, n) for p, n in trail]
    return {"@context": "https://schema.org", "@type": "BreadcrumbList", "itemListElement": [
        {"@type": "ListItem", "position": i + 1, "name": html.unescape(n), "item": f"{DOMAIN}/{p}"} for i, (p, n) in enumerate(items)]}

ORG = {"@context": "https://schema.org", "@type": "GeneralContractor", "@id": f"{DOMAIN}/#business", "name": "MDI Homes",
       "alternateName": "MDI Building & Construction Pty Ltd", "url": f"{DOMAIN}/", "telephone": PHONE_TEL, "email": EMAIL,
       "image": f"{DOMAIN}/assets/img/share.jpg", "logo": f"{DOMAIN}/assets/img/logo.png",
       "description": "Residential and commercial builders delivering quality homes and commercial projects across Australia.",
       "areaServed": {"@type": "Country", "name": "Australia"},
       "hasOfferCatalog": {"@type": "OfferCatalog", "name": "Building services", "itemListElement": [
           {"@type": "Offer", "itemOffered": {"@type": "Service", "name": s["name"].replace("&", "and"), "url": f"{DOMAIN}/services/{s['slug']}/"}} for s in SERVICES]}}

PAGES = []
def page(path, title, desc, body, current, ld=()):
    depth = path.count("/")
    root = "../" * depth
    full = head(root, path, title, desc, list(ld)) + nav(root, current) + f'<div class="w">\n<main id="main">\n{body(root)}\n</main>\n' + footer(root)
    out = DIST / path / "index.html"; out.parent.mkdir(parents=True, exist_ok=True); out.write_text(full, encoding="utf-8")
    PAGES.append(path)

# ---------------------------------------------------------------- pages
def home(root):
    bento = "".join(f'<a class="{c}" href="{root}projects/">{img(n, root, sizes="(max-width:860px) 50vw, 33vw")}</a>' for n, c in
                    [("9", "b2"), ("g4", "bt"), ("13", ""), ("g2", ""), ("20", ""), ("g8", "bw"), ("11", "")])
    return f'''<header class="hero">
<div class="t"><span class="pill"><i></i>Residential &amp; commercial builders across Australia</span>
<h1>Building your vision. <em>Creating reality.</em></h1>
<p>Delivering quality homes and commercial projects nationwide.</p>
<div class="cta"><a class="btn" href="{root}contact/">Get a free quote <span class="arr" aria-hidden="true">↗</span></a><a class="btn o" href="tel:{PHONE_TEL}">Call {PHONE}</a></div></div>
<figure id="frame" data-seq="{root}assets/seq/"><canvas id="seq" width="1120" height="630" role="img" aria-label="An MDI home going from a line drawing, to frame and brickwork, to the finished house"></canvas><button type="button" id="replay">Replay build</button></figure>
<div class="badge"><b>2.5k</b>Projects<br>completed</div>
</header>
<form class="insp" id="insp"><b>Send inspection request<small>Quick service request</small></b>
<label><span class="sr">Name</span><input class="inp" name="name" placeholder="Name" autocomplete="name" required></label>
<label><span class="sr">Phone number</span><input class="inp" name="phone" type="tel" placeholder="Phone number" autocomplete="tel" required></label>
<input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><button class="btn g">Send</button><p class="note" id="insp-note" role="status"></p></form>
{stats()}

<section class="about" id="about">
<div class="col rv"><figure>{img("g5", root, sizes="(max-width:860px) 50vw, 25vw")}</figure><figure>{img("g6", root, sizes="(max-width:860px) 50vw, 25vw")}</figure><figure>{img("22", root, sizes="(max-width:860px) 50vw, 25vw")}</figure></div>
<div><span class="pill"><i></i>About company</span><h2 style="margin-top:16px">Residential &amp; commercial builders</h2>
<p class="sub">{ABOUT[0]}</p>
<ul class="ticks"><li>Certified company</li><li>Quality finishes</li><li>Transparency</li><li>Personalised service</li></ul>
<div class="cta"><a class="btn" href="{root}about/">About MDI Homes <span class="arr" aria-hidden="true">↗</span></a></div></div>
</section>

<section id="services"><span class="pill"><i></i>Our services</span>
<div class="hd"><h2>Six ways we build</h2><p class="sub" style="margin:0">Our services are available across all Australian states, delivered in compliance with local building codes and council requirements.</p></div>
{service_cards(root)}
</section>

<section id="projects"><span class="pill"><i></i>Projects</span>
<div class="hd"><h2>Let’s build your dream home</h2><a class="btn o" href="{root}projects/">View all projects</a></div>
<div class="bento rv">{bento}</div>
</section>

<section id="clients"><span class="pill"><i></i>Testimonials</span><div class="hd"><h2>What our clients have to say</h2></div>
{reviews()}
</section>

{contact_block(root)}'''

def about(root):
    paras = "".join(f"<p>{p}</p>" for p in ABOUT)
    return f'''<header class="ph">{crumbs(root, [(None, "About")])}
<span class="pill"><i></i>About company</span><h1>Residential &amp; commercial builders across Australia</h1></header>
<section class="about first">
<div class="col rv"><figure>{img("22", root, sizes="(max-width:860px) 50vw, 25vw", lazy=False)}</figure><figure>{img("g6", root, sizes="(max-width:860px) 50vw, 25vw")}</figure><figure>{img("g5", root, sizes="(max-width:860px) 50vw, 25vw")}</figure></div>
<div class="prose">{paras}
<ul class="ticks"><li>Certified company</li><li>Quality finishes</li><li>Transparency</li><li>Personalised service</li></ul></div>
</section>
{stats()}
<section><span class="pill"><i></i>Our services</span><div class="hd"><h2>What we build</h2><a class="btn o" href="{root}services/">All services</a></div>
{service_cards(root)}</section>
<section><span class="pill"><i></i>Testimonials</span><div class="hd"><h2>What our clients have to say</h2></div>{reviews()}</section>
{contact_block(root)}'''

def services(root):
    return f'''<header class="ph">{crumbs(root, [(None, "Services")])}
<span class="pill"><i></i>Our services</span><h1>Building services across Australia</h1>
<p class="lede">Our services are available across all Australian states, delivered in compliance with local building codes and council requirements.</p></header>
<section class="first">{service_cards(root, h="h2")}</section>
{stats()}
{contact_block(root)}'''

def service(s):
    def body(root):
        paras = "".join(f"<p>{p}</p>" for p in s["body"])
        pics = "".join(f'<a href="{root}assets/img/{n}.webp" class="zoom">{img(n, root, sizes="(max-width:860px) 100vw, 33vw", lazy=i > 0)}</a>' for i, n in enumerate(s["photos"]))
        return f'''<header class="ph">{crumbs(root, [("services/", "Services"), (None, s["name"])])}
<span class="pill"><i></i>Our services</span><h1>{s["name"]}</h1></header>
<section class="svc first">
<div class="prose">{paras}
<p>Our services are available across all Australian states, delivered in compliance with local building codes and council requirements.</p>
<div class="cta"><a class="btn" href="#contact">Get a free quote <span class="arr" aria-hidden="true">↗</span></a><a class="btn o" href="tel:{PHONE_TEL}">Call {PHONE}</a></div></div>
<div class="pics rv">{pics}</div>
</section>
<section class="why"><span class="pill"><i></i>Why MDI Homes</span><div class="hd"><h2>A valued partner, not just another project</h2></div>
<div class="prose wide"><p>{ABOUT[2]}</p></div>{stats()}</section>
<section><span class="pill"><i></i>More services</span><div class="hd"><h2>Other ways we build</h2><a class="btn o" href="{root}services/">All services</a></div>
{service_cards(root, skip=s["slug"])}</section>
{contact_block(root)}'''
    return body

def projects(root):
    grid = "".join(f'<a href="{root}assets/img/{n}.webp" class="zoom rv">{img(n, root, sizes="(max-width:860px) 50vw, 33vw", lazy=i > 2)}</a>' for i, n in enumerate(GALLERY))
    return f'''<header class="ph">{crumbs(root, [(None, "Projects")])}
<span class="pill"><i></i>Projects</span><h1>Let’s build your dream home</h1>
<p class="lede">Homes, interiors and sites from MDI Homes projects.</p></header>
<section class="first"><div class="masonry">{grid}</div></section>
{contact_block(root)}'''

def contact(root):
    return f'''<header class="ph">{crumbs(root, [(None, "Contact")])}
<span class="pill"><i></i>Get in touch</span><h1>Contact us</h1>
<p class="lede">Don’t know what to start with? Contact us today for a free consultation.</p></header>
<div class="first">{contact_block(root)}</div>
<section><span class="pill"><i></i>Our services</span><div class="hd"><h2>What we build</h2><a class="btn o" href="{root}services/">All services</a></div>
{service_cards(root)}</section>'''

# ---------------------------------------------------------------- build
def main():
    (DIST / "assets").mkdir(parents=True, exist_ok=True)   # files are overwritten in place
    prep_images()
    (DIST / "assets" / "fonts").mkdir(exist_ok=True)
    for f in ("pjs-latin.woff2", "pjs-latin-ext.woff2"): shutil.copy(HERE / "fonts" / f, DIST / "assets" / "fonts" / f)
    (DIST / "assets" / "site.css").write_text(FONT_CSS + (HERE / "_base.css").read_text() + (HERE / "extra.css").read_text(), encoding="utf-8")
    (DIST / "assets" / "site.js").write_text((HERE / "site.js").read_text(), encoding="utf-8")
    page("", "MDI Homes | Residential & Commercial Builders Across Australia",
         "MDI Homes builds custom new homes, duplexes, knockdown rebuilds, granny flats, commercial projects and renovations. Quality homes and commercial projects across Australia.",
         home, "", [ORG, {"@context": "https://schema.org", "@type": "WebSite", "name": "MDI Homes", "url": f"{DOMAIN}/"}])
    page("about/", "About MDI Homes | Residential & Commercial Builders",
         "MDI Homes balances quality, design and functionality in every build, with transparency, quality finishes and personalised service across Australia.",
         about, "about/", [ORG, crumb_ld([("about/", "About")])])
    page("services/", "Building Services | New Homes, Duplexes, Rebuilds & More | MDI Homes",
         "New homes, duplex developments, knockdown rebuilds, granny flats, commercial projects and renovations, delivered to local building codes across Australia.",
         services, "services/", [ORG, crumb_ld([("services/", "Services")])])
    for s in SERVICES:
        p = f"services/{s['slug']}/"
        ld = {"@context": "https://schema.org", "@type": "Service", "name": s["name"].replace("&", "and"), "serviceType": s["title"].replace("&", "and"),
              "description": s["desc"], "url": f"{DOMAIN}/{p}", "provider": {"@id": f"{DOMAIN}/#business"}, "areaServed": {"@type": "Country", "name": "Australia"}}
        page(p, f"{s['title']} | MDI Homes", s["desc"], service(s), "services/", [ORG, ld, crumb_ld([("services/", "Services"), (p, s["name"])])])
    page("projects/", "Projects & Gallery | MDI Homes Builders",
         "See homes, kitchens, living spaces and building sites from MDI Homes projects across Australia.",
         projects, "projects/", [ORG, crumb_ld([("projects/", "Projects")])])
    page("contact/", "Contact MDI Homes | Free Consultation & Quote",
         f"Contact MDI Homes for a free consultation and quote. Call {PHONE} or email {EMAIL}. Servicing all states across Australia.",
         contact, "contact/", [ORG, crumb_ld([("contact/", "Contact")])])
    sm = '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n' + "".join(f"  <url><loc>{DOMAIN}/{p}</loc></url>\n" for p in PAGES) + "</urlset>\n"
    (DIST / "sitemap.xml").write_text(sm)
    (DIST / "robots.txt").write_text(f"User-agent: *\nAllow: /\nSitemap: {DOMAIN}/sitemap.xml\n" if LAUNCH else "User-agent: *\nDisallow: /\n")
    size = sum(f.stat().st_size for f in DIST.rglob("*") if f.is_file())
    print(f"built {len(PAGES)} pages, {size/1e6:.1f} MB, launch={LAUNCH}")

if __name__ == "__main__":
    main()
