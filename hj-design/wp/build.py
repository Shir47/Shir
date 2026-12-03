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
        'Ceiling restoration': 'residential interior'}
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
    extra = open(os.path.join(HERE, 'extra.css')).read()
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
        p = re.search(r'(\d+)%', ba['style']).group(1)
        big = 'big' if 'big' in ba.get('class', []) else ''
        ba.replace_with('{{ba:%d|%s|%s|%s}}' % (IMG[f], p, ALT[f], big))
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
        body.select_one('section.process')['id'] = 'how-we-work'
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
    html = ''.join(str(c) for c in body.contents).strip()
    html = html.replace('usually within one business day', 'shortly')
    return re.sub(r'\n\s*\n+', '\n', html)


if __name__ == '__main__':
    os.makedirs(os.path.join(HERE, 'out'), exist_ok=True)
    open(os.path.join(HERE, 'out', 'site.css'), 'w').write(css())
    pages = {k: page(k) for k in FILES}
    json.dump(pages, open(os.path.join(HERE, 'out', 'pages.json'), 'w'))
    for k, v in pages.items():
        open(os.path.join(HERE, 'out', k + '.html'), 'w').write(v)
        print(k, len(v))
