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
         'Explore residential': 'services', 'Explore commercial': 'services', 'Explore finishes': 'services',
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
CALLBAR = ('<div class="callbar"><a href="tel:+61470531245"><svg class="ic" aria-hidden="true"><use href="#phone"></use></svg>Call now</a>'
           '<a href="{{url:contact}}"><svg class="ic" aria-hidden="true"><use href="#mail"></use></svg>Free quote</a></div>')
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
            ba.replace_with(BeautifulSoup('<div class="hero-art">' + HERO + FAN + '</div>', 'html.parser'))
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
        for c in body.select('.colours .chip'):
            c['class'] = ['chip']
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
            '<a class="btn btn-line" href="{{url:contact}}">Get a free quote</a>', 'html.parser'))
        cta.insert_after(BeautifulSoup('<p class="cta-note">Mon to Fri 7am to 4pm, Sat 8am to 1pm. Free, no-obligation quotes.</p>', 'html.parser'))
    html = ''.join(str(c) for c in body.contents).strip()
    html += CALLBAR
    html = html.replace('usually within one business day', 'shortly')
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
