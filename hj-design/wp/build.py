"""Turn the static mockups into WordPress assets: site.css, site.js, tokenised page content."""
import re, os, json
from bs4 import BeautifulSoup

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.dirname(HERE)
IMG = {'res.jpg': 2503, 'int.jpg': 2506, 'wall1.jpg': 2723, 'p0012.jpg': 2643, 'p0044.jpg': 2684,
       'p0042.jpg': 2680, 'p0022.jpg': 2676, 'p0032.jpg': 2677, 'p0024.jpg': 2664, 'p0043.jpg': 2647,
       'p0005.jpg': 2686}
ALT = {'res.jpg': 'Bright bedroom with freshly painted white walls',
       'int.jpg': 'White panelled bedroom door and trims after painting',
       'wall1.jpg': 'Roller applying blue-grey paint to a white wall',
       'p0012.jpg': 'Deep green feature wall in a commercial fit-out painted by HJ Painting',
       'p0044.jpg': 'Repainted rendered house exterior and garage door',
       'p0042.jpg': 'Hall interior with repainted walls and ceiling',
       'p0022.jpg': 'Teal painted office door',
       'p0032.jpg': 'Painted commercial building exterior',
       'p0024.jpg': 'HJ Painting team rolling a commercial ceiling',
       'p0043.jpg': 'Two-storey house exterior being repainted from scaffold',
       'p0005.jpg': 'Painter restoring a bedroom ceiling'}
LINKS = {'Get a free quote': 'contact', 'View our work': 'projects', 'View all projects': 'projects',
         'Explore residential': 'residential', 'Explore commercial': 'commercial', 'Explore finishes': 'interior',
         'Book a colour consultation': 'contact', 'Quote my home': 'contact', 'Quote my business': 'contact',
         'Quote my interior': 'contact', 'Quote my exterior': 'contact'}
CATS = {'Hall interior repaint': 'commercial interior', 'Commercial fit-out': 'commercial interior',
        'Exterior and garage': 'residential exterior', 'Commercial exterior': 'commercial exterior',
        'Bedroom refresh': 'residential interior', 'Office doors': 'commercial interior',
        'Commercial ceiling': 'commercial interior', 'Two-storey exterior': 'residential exterior',
        'Ceiling restoration': 'residential interior', 'Hallway repaint': 'residential interior'}
HERO = ('<div class="ba big pair" style="--p:50%" tabindex="0" role="group" aria-label="Interior and exterior painting by HJ Painting. Use the arrow keys to move the divider.">'
        '{{img:2665|Repainted apartment building exterior by HJ Painting|eager}}'
        '<div class="before">{{img:2691|Freshly painted living room interior by HJ Painting|eager}}</div>'
        '<span class="tag l">Interior</span><span class="tag r">Exterior</span>'
        '<div class="line"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5"/></svg></span></div></div>')
MAP = ('<div class="map live"><iframe title="Map of Adelaide, Australia" loading="lazy" referrerpolicy="no-referrer-when-downgrade" '
       'src="https://maps.google.com/maps?q=Adelaide%20Australia&amp;t=m&amp;z=12&amp;output=embed&amp;iwloc=near"></iframe></div>')
# wording taken from the current site (About: "What We Offer", Services: "Why Choose Us?")
OFFER = ('What we offer',
         'Top-quality painting services with a focus on professionalism, precision and customer satisfaction.',
         [('High-quality workmanship', 'From surface preparation to the final coat, every detail is handled with care and precision, leaving a beautiful, long-lasting finish.'),
          ('Affordable pricing', 'Competitive pricing without compromising on quality, so you get the best value for your money.'),
          ('Customised solutions', 'We work closely with you to create tailored painting solutions that fit your style, preferences and budget.')])
OFFER_SERVICES = ('Why choose us?',
                  'Skilled painters, premium materials and a team that puts your satisfaction first.',
                  [('Experienced painters', 'Our team is skilled, experienced and committed to delivering top-quality work on every project.'),
                   ('Premium materials', 'We use only the best paints and tools to ensure a durable, beautiful finish.'),
                   ('Customer satisfaction', 'Your satisfaction is our top priority, and we work closely with you to meet and exceed your expectations.')])
FAN = ('<div class="fan" aria-hidden="true"><i style="--c:#F3EFE7"></i><i style="--c:#F6C445"></i><i style="--c:#F28C28"></i>'
       '<i style="--c:#2F5BEA"></i><i style="--c:#17443F"></i></div>')
STRIP_ITEMS = ['Interior painting', 'Exterior painting', 'Residential', 'Commercial', 'Feature walls', 'Staining and varnishing',
               'Fences and decks', 'Colour consultation']
STRIP = ('<div class="strip" aria-hidden="true"><div class="strip-in">'
         + ''.join('<span>%s</span>' % t for t in STRIP_ITEMS * 2) + '</div></div>')
SWATCHES = [('Warm white', '#F3EFE7'), ('Soft sand', '#D9CFC0'), ('Butter yellow', '#F3D98B'), ('Dusty pink', '#E3B7AE'),
            ('Sky blue', '#A9C4E6'), ('Pale sage', '#C9D3CC'), ('Sea mist', '#7FA7A3'), ('Deep green', '#17443F'), ('Charcoal', '#2B3140')]
ROOM_START = 'Sea mist'
ROOM_SVG = (
    '<svg viewBox="0 0 600 560" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Sample living room. Tap a colour to repaint the wall.">'
    '<defs><linearGradient id="rl" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".28"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#0F172A" stop-opacity=".2"/></linearGradient>'
    '<linearGradient id="rg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#CFE6FA"/><stop offset="1" stop-color="#F4FAFF"/></linearGradient>'
    '<linearGradient id="rf" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#B98B5E"/><stop offset="1" stop-color="#D2A77C"/></linearGradient></defs>'
    '<rect class="wall" width="600" height="400"/><rect class="wall-new" width="600" height="400"/>'
    '<rect width="600" height="400" fill="url(#rl)"/><rect width="600" height="16" fill="#F7F5F0"/><rect y="16" width="600" height="5" fill="#0F172A" opacity=".08"/>'
    '<rect y="400" width="600" height="160" fill="url(#rf)"/><g stroke="#8A6238" stroke-opacity=".35" stroke-width="1.5"><path d="M0 438H600M0 484H600M0 528H600M90 400v38M260 400v38M450 400v38M170 438v46M380 438v46M540 438v46M70 484v44M300 484v44M480 484v44"/></g>'
    '<rect y="382" width="600" height="20" fill="#F7F5F0"/><rect y="402" width="600" height="6" fill="#0F172A" opacity=".14"/>'
    '<g><rect x="38" y="70" width="170" height="226" rx="4" fill="#F7F5F0"/><rect x="50" y="82" width="146" height="202" fill="url(#rg)"/><path d="M123 82v202M50 176h146" stroke="#F7F5F0" stroke-width="8"/><rect x="30" y="294" width="186" height="12" rx="3" fill="#F7F5F0"/><rect x="30" y="306" width="186" height="5" fill="#0F172A" opacity=".1"/></g>'
    '<g><rect x="318" y="96" width="88" height="112" rx="3" fill="#fff"/><rect x="328" y="106" width="68" height="92" fill="#F3EFE7"/><circle cx="352" cy="140" r="20" fill="#F6C445"/><path d="M328 198l26-40 20 24 12-14 10 30z" fill="#2F5BEA"/>'
    '<rect x="424" y="96" width="88" height="112" rx="3" fill="#fff"/><rect x="434" y="106" width="68" height="92" fill="#F3EFE7"/><path d="M434 170c20-30 44-30 68-8v36h-68z" fill="#F28C28"/><circle cx="484" cy="130" r="11" fill="#17443F"/></g>'
    '<ellipse cx="420" cy="470" rx="230" ry="46" fill="#F1EADC"/><ellipse cx="420" cy="470" rx="230" ry="46" fill="none" stroke="#0F172A" stroke-opacity=".08" stroke-width="2"/>'
    '<g><ellipse cx="420" cy="448" rx="170" ry="12" fill="#0F172A" opacity=".2"/><path d="M286 440v10M554 440v10" stroke="#4A3320" stroke-width="8" stroke-linecap="round"/>'
    '<rect x="278" y="268" width="284" height="130" rx="26" fill="#A9682F"/><rect x="262" y="318" width="54" height="122" rx="22" fill="#B9793F"/><rect x="524" y="318" width="54" height="122" rx="22" fill="#B9793F"/>'
    '<rect x="306" y="352" width="228" height="62" rx="16" fill="#C98A4B"/><rect x="306" y="402" width="228" height="38" rx="12" fill="#B9793F"/><path d="M420 354v58" stroke="#8E5626" stroke-width="2" opacity=".5"/>'
    '<rect x="318" y="300" width="74" height="62" rx="14" fill="#F3EFE7" transform="rotate(-8 355 331)"/><rect x="452" y="300" width="74" height="62" rx="14" fill="#2F5BEA" transform="rotate(7 489 331)"/></g>'
    '<g><ellipse cx="232" cy="446" rx="34" ry="7" fill="#0F172A" opacity=".2"/><path d="M210 386h44l-6 58h-32z" fill="#F7F5F0"/><path d="M232 388c-4-50-30-76-46-84 6 30 22 60 46 84zM232 388c0-60 14-92 30-106-2 40-10 76-30 106zM232 388c14-36 36-52 56-56-10 26-28 46-56 56zM232 388c-18-24-40-32-58-30 12 18 32 28 58 30z" fill="#2E7D5B"/></g>'
    '<g><ellipse cx="96" cy="498" rx="46" ry="9" fill="#0F172A" opacity=".2"/><rect x="58" y="430" width="76" height="68" rx="6" fill="#DDE2EA"/><rect x="58" y="446" width="76" height="34" class="can"/><ellipse cx="96" cy="430" rx="38" ry="9" fill="#C3CAD6"/><ellipse cx="96" cy="430" rx="30" ry="6" class="can"/><path d="M58 436c-14 6-14 40 0 46" fill="none" stroke="#8792A6" stroke-width="3"/>'
    '<rect x="150" y="474" width="64" height="24" rx="12" class="can"/><path d="M214 486h14v-34h-70" fill="none" stroke="#8792A6" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g>'
    '</svg>')
ROOM = ('<div class="room paint-room" style="--wall:%s">' % dict(SWATCHES)[ROOM_START] + ROOM_SVG +
        '<div class="roomtag"><i></i><div><span>%s</span><small>Tap a colour to try it on the wall</small></div></div></div>' % ROOM_START)
CHIPS = ''.join('<button type="button" class="chip%s" data-c="%s" aria-pressed="%s"><i style="background:%s"></i>%s</button>'
                % (' on' if n == ROOM_START else '', c, 'true' if n == ROOM_START else 'false', c, n) for n, c in SWATCHES)
ROLLER = '<div class="roller" aria-hidden="true"></div>'
CALLBAR = ('<div class="callbar"><a class="cb-call" href="tel:+61470531245"><span class="cb-ic"><svg class="ic" aria-hidden="true"><use href="#phone"></use></svg></span>'
           '<span><b>Call now</b><small class="cb-open">0470 531 245</small></span></a>'
           '<a class="cb-quote" href="%s"><span class="cb-ic"></span><span><b>Free quote</b><small>No obligation</small></span></a></div>')
FILES = {'home': 'index.html', 'services': 'services.html', 'projects': 'projects.html',
         'about': 'about.html', 'contact': 'contact.html'}


def css():
    s = open(os.path.join(SRC, 'services.html')).read()
    c = s[s.index('<style>') + 7:s.index('</style>')]
    c = c.replace('.wrap{width:1200px;margin:0 auto}', '.wrap{width:min(1200px,100% - 48px);margin:0 auto}')
    c = c.replace('.nav li.on{color:var(--blue)}', '.nav li.on a{color:var(--blue)}')
    c = c.replace('.cred h4{', '.cred h3{').replace('.fg h4{', '.fg .fh{color:var(--ink);font-weight:600;')
    font = ("@font-face{font-family:'Plus Jakarta Sans';font-style:normal;font-weight:400 700;font-display:swap;"
            "src:url(fonts/plus-jakarta-sans.woff2) format('woff2')}\n"
            "html{scroll-behavior:smooth}\n")
    extra = open(os.path.join(HERE, 'extra.css')).read() + open(os.path.join(HERE, 'paint.css')).read()
    return font + c + '\n' + extra


def page(key):
    soup = BeautifulSoup(open(os.path.join(SRC, FILES[key])).read(), 'html.parser')
    body = soup.body
    for t in body.find_all(['header', 'footer', 'script']):
        t.decompose()
    body.find('svg').decompose()  # icon sprite, printed by the template
    # before/after sliders
    for ba in body.select('.ba'):
        f = ba.img['src'].split('/')[-1]
        if 'big' in ba.get('class', []):
            # no real before/after pairs exist on the current site: compare two real jobs instead
            ba.replace_with(BeautifulSoup('<div class="hero-art">' + HERO + FAN + ROLLER + '</div>', 'html.parser'))
            continue
        art = ba.find_parent('article')
        if f == 'int.jpg':  # stock photo, swap for one of the client's own jobs
            tok = '{{img:2692|Freshly painted hallway in an Adelaide home|lazy}}'
            art.h3.string = 'Hallway repaint'
        else:
            tok = '{{img:%d|%s|lazy}}' % (IMG[f], ALT[f])
        pim = soup.new_tag('div', attrs={'class': 'pim'})
        pim.string = tok
        ba.replace_with(pim)
    for art in body.find_all('article'):
        if art.h3 and art.h3.get_text() in CATS and art.p:
            c = CATS[art.h3.get_text()]
            art.p.string = ('Residential' if 'residential' in c else 'Commercial') + ' painting project, Adelaide'
    for sec in body.select('section.process'):
        h, p, items = OFFER_SERVICES if key == 'services' else OFFER
        sec.select_one('.sec-head h2').string = h
        sec.select_one('.sec-head p').string = p
        st = sec.select_one('.steps'); st.clear(); st['class'] = ['steps', 'three']
        for i, (t, d) in enumerate(items):
            st.append(BeautifulSoup('<div class="step"><b>%d</b><h3>%s</h3><p>%s</p></div>' % (i + 1, t, d), 'html.parser'))
    for m in body.select('.map'):
        m.replace_with(BeautifulSoup(MAP, 'html.parser'))
    first = True
    for im in body.find_all('img'):
        f = im['src'].split('/')[-1]
        eager = 'eager' if (first and key != 'home') else 'lazy'
        first = False
        im.replace_with('{{img:%d|%s|%s}}' % (IMG[f], ALT[f], eager))
    for a in body.find_all('a'):
        txt = a.get_text(strip=True)
        if txt in LINKS:
            a['href'] = '{{url:%s}}' % LINKS[txt]
    # real WPForms form in place of the mock form
    for f in body.select('form.form'):
        new = soup.new_tag('div', attrs={'class': 'form'})
        h = soup.new_tag('h2', attrs={'class': 'h3'})
        h.string = 'Request a free quote'
        new.append(h)
        new.append('{{form}}')
        f.replace_with(new)
    # contact details become real links
    for b in body.select('.info b'):
        t = b.get_text()
        if t.startswith('0470'):
            b.string = ''
            a = soup.new_tag('a', href='tel:+61470531245'); a.string = t; b.append(a)
        elif '@' in t:
            b.string = ''
            a = soup.new_tag('a', href='mailto:' + t); a.string = t; b.append(a)
    # heading order
    for h in body.select('.cred h4'):
        h.name = 'h3'
    for c in body.select('section.creds .wrap'):
        h = soup.new_tag('h2', attrs={'class': 'sr'}); h.string = 'Why choose HJ Painting'
        c.insert_before(h)
    # breadcrumb
    for sm in body.select('.ph small'):
        cur = sm.b.get_text()
        nav = soup.new_tag('nav', attrs={'class': 'crumb', 'aria-label': 'Breadcrumb'})
        a = soup.new_tag('a', href='{{url:home}}'); a.string = 'Home'
        nav.append(a); nav.append(' / ')
        b = soup.new_tag('b', attrs={'aria-current': 'page'}); b.string = cur
        nav.append(b); sm.replace_with(nav)
    if key == 'home':
        h1 = body.select_one('.hero h1'); pill = body.select_one('.hero .pill')
        pill.extract(); pill.name = 'span'; pill.clear()
        pill.append(soup.new_tag('i')); pill.append('Licensed painters in Adelaide')
        h1.insert(0, pill)
        body.select_one('.hint').decompose() if body.select_one('.hint') else None
        body.select_one('section.process')['id'] = 'what-we-offer'
        body.select_one('section.hero').insert_after(BeautifulSoup(STRIP, 'html.parser'))
        body.select_one('.colours p').string = ('Our colour matching and consultation service helps you find '
                                                 'the shade that suits your light, your furniture and your style.')
        body.select_one('.colours h2').string = 'Try a colour on the wall'
        body.select_one('.colours p').string = ('Tap a swatch to see it in the room. Our colour matching and consultation '
                                                 'service then helps you find the exact shade for your light and furniture.')
        ch = body.select_one('.colours .chips'); ch.clear(); ch.append(BeautifulSoup(CHIPS, 'html.parser'))
        body.select_one('.colours .room').replace_with(BeautifulSoup(ROOM, 'html.parser'))
    if key == 'projects':
        for art in body.select('.pgrid article'):
            art['data-cat'] = CATS[art.h3.get_text()]
        for sp in body.select('.filters span'):
            sp.name = 'button'; sp['type'] = 'button'
            t = sp.get_text().lower()
            sp['data-filter'] = 'all' if t.startswith('all') else t
    for sec in body.select('.contact'):
        sec['id'] = 'quote'
    if key == 'home':
        cta = body.select_one('.hero .cta')
        cta.clear()
        cta.append(BeautifulSoup(
            '<a class="btn btn-blue btn-call" href="tel:+61470531245"><svg class="ic" aria-hidden="true"><use href="#phone"></use></svg>Call 0470 531 245</a>'
            '<a class="btn btn-line" href="#quick-quote">Get a free quote</a>', 'html.parser'))
        cta.insert_after(BeautifulSoup(
            '<p class="open-note"><i></i><span>Mon to Fri 7am to 4pm, Sat 8am to 1pm</span></p>'
            '<ul class="ticks">' + ''.join('<li><svg class="ic" aria-hidden="true"><use href="#check"></use></svg>%s</li>' % t
                                           for t in ('Free quote', 'No obligation', 'Licensed and insured')) + '</ul>', 'html.parser'))
        top = body.select_one('.hero-top')
        left, right = top.find_all('div', recursive=False)
        for el in list(right.contents):
            left.append(el.extract())
        F = json.load(open(os.path.join(HERE, 'forms.json')))
        right.replace_with(BeautifulSoup(
            '<div class="form qq" id="quick-quote"><p class="h3">Get a free quote</p>'
            '<p class="qq-lead">Three quick details and we will call you with a free quote.</p>{{form:%d}}'
            '<p class="qq-foot">We only use your number to call about your job.</p></div>' % F['quick'], 'html.parser'))
    if key == 'services':
        for row, k in zip(body.select('.srow'), ('residential', 'commercial', 'interior', 'exterior')):
            btn = row.select_one('a.btn')
            wrap = soup.new_tag('div'); wrap['class'] = ['cta-row']
            btn.wrap(wrap)
            wrap.append(BeautifulSoup('<a class="btn btn-line" href="{{url:%s}}">More about %s</a>' % (k, row.h2.get_text().lower()), 'html.parser'))
    if key == 'home':
        from more_pages import faq_block
        body.select_one('section.contact').insert_before(BeautifulSoup(
            '<section class="faqs"><div class="wrap"><div class="sec-head"><h2>Common questions</h2>'
            '<a class="btn btn-line" href="{{url:faq}}">See all questions</a></div>%s</div></section>'
            % faq_block(['cost', 'time', 'licence', 'colour']), 'html.parser'))
    html = ''.join(str(c) for c in body.contents).strip()
    html += CALLBAR % ('#quick-quote' if key == 'home' else '{{url:contact}}')
    html = html.replace('usually within one business day', 'shortly')
    for a, z in (('<h1>Painting services for every space.</h1>', '<h1>Painting services in Adelaide for every space.</h1>'),
                 ('<h1>Your trusted painting experts.</h1>', '<h1>Your trusted Adelaide painting experts.</h1>'),
                 ('<h1>Get in touch.</h1>', '<h1>Get a free painting quote in Adelaide.</h1>'),
                 ('<h2>Painting services</h2>', '<h2>Painting services in Adelaide</h2>'),
                 ('<h2>Recent projects</h2>', '<h2>Recent painting projects in Adelaide</h2>'),
                 ('<h2>Why choose us?</h2>', '<h2>Why choose HJ Painting?</h2>')):
        html = html.replace(a, z)
    html = html.replace('Render and fascia', 'Exterior walls and fences').replace('Height access with EWP', 'Detailed surface preparation')
    html = html.replace('A simple process with no surprises, from your first call to the final walkthrough.', '')
    html = html.replace('a fresh coat makes.', 'a <span class="brush">fresh coat</span> makes.')
    return re.sub(r'\n\s*\n+', '\n', html)


if __name__ == '__main__':
    os.makedirs(os.path.join(HERE, 'out'), exist_ok=True)
    open(os.path.join(HERE, 'out', 'site.css'), 'w').write(css())
    pages = {k: page(k) for k in FILES}
    json.dump(pages, open(os.path.join(HERE, 'out', 'pages.json'), 'w'))
    for k, v in pages.items():
        open(os.path.join(HERE, 'out', k + '.html'), 'w').write(v)
        print(k, len(v))
