"""Extra pages: one page per service plus a common-questions page. Writes out/more.json."""
import json, os
from build import CALLBAR

HERE = os.path.dirname(os.path.abspath(__file__))
CHECK = '<li><span><svg class="ic"><use href="#check"></use></svg></span>%s</li>'
CALL = ('<div class="cta-row"><a class="btn btn-blue btn-call" href="tel:+61470531245"><svg class="ic" aria-hidden="true"><use href="#phone"></use></svg>Call 0470 531 245</a>'
        '<a class="btn btn-line" href="#quote">Get a free quote</a></div>')
WHY = ('<section class="process"><div class="wrap"><div class="sec-head"><h2>Why choose us?</h2><p>Skilled painters, premium materials and a team that puts your satisfaction first.</p></div>'
       '<div class="steps three"><div class="step"><b>1</b><h3>Experienced painters</h3><p>Our team is skilled, experienced and committed to delivering top-quality work on every project.</p></div>'
       '<div class="step"><b>2</b><h3>Premium materials</h3><p>We use only the best paints and tools to ensure a durable, beautiful finish.</p></div>'
       '<div class="step"><b>3</b><h3>Customer satisfaction</h3><p>Your satisfaction is our top priority, and we work closely with you to meet and exceed your expectations.</p></div></div>'
       '</div></section><div style="height:120px"></div>')
CONTACT = ('<section class="contact" id="quote"><div class="wrap"><div class="panel"><div><h2>Ready to transform your space?</h2>'
           '<p>Tell us about your project and we will get back to you shortly with a free, no-obligation quote.</p><ul class="info">'
           '<li><span><svg class="ic"><use href="#phone"></use></svg></span><div><small>Call us</small><b><a href="tel:+61470531245">0470 531 245</a></b></div></li>'
           '<li><span><svg class="ic"><use href="#mail"></use></svg></span><div><small>Email</small><b><a href="mailto:info.hjpainting@gmail.com">info.hjpainting@gmail.com</a></b></div></li>'
           '<li><span><svg class="ic"><use href="#pin"></use></svg></span><div><small>Location</small><b>Adelaide, Australia</b></div></li>'
           '<li><span><svg class="ic"><use href="#clock"></use></svg></span><div><small>Working hours</small><b>Mon–Fri 7am–4pm, Sat 8am–1pm</b></div></li>'
           '</ul></div><div class="form"><h2 class="h3">Request a free quote</h2>{{form}}</div></div></div></section>')

FAQ = {
    'cost': ('How much does it cost to paint a house in Adelaide?',
             'Every job is different, so we look at the size of the area, the condition of the surfaces and the finish you want, then give you a clear price. Quotes are free and there is no obligation.'),
    'time': ('How long will the painting take?',
             'It depends on the size of the job and how much preparation the surfaces need. We give you a timeframe with your quote and keep you updated so the work is delivered on time.'),
    'licence': ('Are you licensed and insured?',
                'Yes. HJ Painting holds Builders Licence BLD283374, WorkCover and $20 million public liability cover on every job. Our painters also hold a National Police Certificate.'),
    'furniture': ('How do you protect my floors and furniture?',
                  'We look after your floors and furniture and cover the work area with drop sheets before we start. Tell us what is in the room when you ask for a quote and we will plan around it.'),
    'paint': ('What paint do you use?',
              'We use premium, top-quality paints and the right tools for each surface, so the finish looks good and lasts. Outside, we use paints made to stand up to the weather.'),
    'colour': ('Can you help me choose colours?',
               'Yes. Our colour matching and consultation service helps you find the shade that suits your light, your furniture and your style.'),
    'commercial': ('Do you paint offices, shops and warehouses?',
                   'Yes. We paint offices and retail spaces, restaurants and cafes, warehouses and factories. We plan around your business and our team is ticketed for elevated work platforms.'),
    'hours': ('When are you open and how do I get a quote?',
              'We are open Monday to Friday 7am to 4pm and Saturday 8am to 1pm. Call 0470 531 245 or send the quote form and we will get back to you shortly.'),
}


def faq_block(keys):
    return '<div class="faq">' + ''.join('<details><summary>%s</summary><p>%s</p></details>' % FAQ[k] for k in keys) + '</div>'


SERVICES = {
    'residential': dict(
        title='Residential painting', slug='residential-painting', label='Residential painting',
        seo_title='Residential Painters Adelaide | House Painting | HJ Painting',
        seo_desc='Licensed and insured house painters in Adelaide. Interior and exterior home painting with careful preparation and a clean finish. Free quotes: 0470 531 245.',
        h1='Residential painting in Adelaide.',
        intro='A fresh coat of paint can completely transform your home. We look after your floors and furniture, prepare every surface properly and leave a flawless finish that lasts.',
        img1=(2503, 'Bright bedroom with freshly painted white walls'), img2=(2692, 'Freshly painted hallway in an Adelaide home'),
        h2a='What is included', pa='Whether you want a fresh interior update or a full exterior transformation, our team takes care of the whole home.',
        checks=['Interior walls and ceilings', 'Exterior walls and fences', 'Doors, windows and trims', 'Detailed surface preparation'],
        h2b='A tidy, respectful team in your home',
        pb=['From the first drop sheet to the final coat, every detail is handled with care and precision.',
            'Our painters hold a National Police Certificate, and every job is covered by WorkCover and $20 million public liability.'],
        faq=['cost', 'furniture', 'time', 'colour'], cta='Quote my home'),
    'commercial': dict(
        title='Commercial painting', slug='commercial-painting', label='Commercial painting',
        seo_title='Commercial Painters Adelaide | Offices, Shops & Warehouses | HJ Painting',
        seo_desc='Commercial painting in Adelaide for offices, retail, restaurants, warehouses and factories. Licensed, insured and EWP ticketed. Free quotes: 0470 531 245.',
        h1='Commercial painting in Adelaide.',
        intro='From offices to warehouses, we plan around your business and deliver on time. Our team is licensed, insured and ticketed for elevated work platforms.',
        img1=(2664, 'HJ Painting team rolling a commercial ceiling'), img2=(2643, 'Deep green feature wall in a commercial fit-out painted by HJ Painting'),
        h2a='What is included', pa='We paint working businesses of every size, inside and out, with colour schemes that match your brand.',
        checks=['Offices and retail spaces', 'Restaurants and cafes', 'Warehouses and factories', 'Custom branding and colour schemes'],
        h2b='Planned around your business',
        pb=['Clear communication and on-time delivery keep your project moving, so your team and customers are disturbed as little as possible.',
            'We are ticketed for elevated work platforms and height work, with WorkCover and $20 million public liability on every job.'],
        faq=['commercial', 'licence', 'time', 'cost'], cta='Quote my business'),
    'interior': dict(
        title='Interior painting', slug='interior-painting', label='Interior painting',
        seo_title='Interior Painters Adelaide | Walls, Ceilings & Trims | HJ Painting',
        seo_desc='Interior painting in Adelaide: walls, ceilings, trims, feature walls, staining and varnishing, with colour matching and consultation. Free quotes: 0470 531 245.',
        h1='Interior painting in Adelaide.',
        intro='Walls, ceilings and trims finished with precision, plus feature walls and accent designs that give a room its character.',
        img1=(2691, 'Freshly painted living room interior by HJ Painting'), img2=(2676, 'Teal painted office door'),
        h2a='What is included', pa='From a single room to the whole property, we prepare every surface properly before any paint goes on.',
        checks=['Walls, ceilings and trims', 'Feature walls and accent designs', 'Staining and varnishing', 'Colour matching and consultation'],
        h2b='The right colour, properly applied',
        pb=['Not sure which colour? Our colour matching and consultation service helps you find the shade that suits your light, your furniture and your style.',
            'We look after your floors and furniture while we work and leave a clean, flawless finish.'],
        faq=['colour', 'furniture', 'paint', 'time'], cta='Quote my interior'),
    'exterior': dict(
        title='Exterior painting', slug='exterior-painting', label='Exterior painting',
        seo_title='Exterior Painters Adelaide | Houses, Fences & Decks | HJ Painting',
        seo_desc='Exterior painting in Adelaide for houses, fences and decks. Weatherproof finishes, detailed preparation and EWP ticketed painters. Free quotes: 0470 531 245.',
        h1='Exterior painting in Adelaide.',
        intro='Protect and refresh the outside of your property with top-quality paints made to stand up to the weather.',
        img1=(2665, 'Repainted apartment building exterior by HJ Painting'), img2=(2647, 'Two-storey house exterior being repainted from scaffold'),
        h2a='What is included', pa='Homes and commercial buildings, single storey or multi level, prepared and painted to last.',
        checks=['Houses, fences and decks', 'Weatherproofing and surface protection', 'Exterior walls and fences', 'Detailed surface preparation'],
        h2b='Safe at height, built to last',
        pb=['Our team is ticketed for elevated work platforms and height work, so multi-storey exteriors are handled safely.',
            'Detailed surface preparation comes first, then premium paints that protect your property from the weather.'],
        faq=['paint', 'time', 'licence', 'cost'], cta='Quote my exterior'),
}


def service(key):
    s = SERVICES[key]
    others = ''.join(
        '<article class="card"><div class="im">{{img:%d|%s|lazy}}</div><h3>%s</h3><ul><li><svg class="ic"><use href="#check"></use></svg>%s</li>'
        '<li><svg class="ic"><use href="#check"></use></svg>%s</li></ul><a href="{{url:%s}}">Explore %s</a></article>'
        % (o['img1'][0], o['img1'][1], o['title'], o['checks'][0], o['checks'][1], k, o['title'].lower())
        for k, o in SERVICES.items() if k != key)
    return (
        '<section class="ph"><div class="wrap"><div><nav aria-label="Breadcrumb" class="crumb"><a href="{{url:home}}">Home</a> / '
        '<a href="{{url:services}}">Services</a> / <b aria-current="page">%s</b></nav><h1>%s</h1></div><p>%s</p></div></section>'
        % (s['title'], s['h1'], s['intro'])
        + '<section class="rows"><div class="wrap">'
        + '<div class="srow"><div class="im">{{img:%d|%s|eager}}</div><div><h2>%s</h2><p>%s</p><ul class="checks">%s</ul>%s</div></div>'
        % (s['img1'][0], s['img1'][1], s['h2a'], s['pa'], ''.join(CHECK % c for c in s['checks']), CALL)
        + '<div class="srow"><div class="im">{{img:%d|%s|lazy}}</div><div><h2>%s</h2>%s<a class="btn btn-blue" href="#quote" style="margin-top:28px">%s</a></div></div>'
        % (s['img2'][0], s['img2'][1], s['h2b'], ''.join('<p%s>%s</p>' % (' style="margin-top:14px"' if i else '', p) for i, p in enumerate(s['pb'])), s['cta'])
        + '</div></section>' + WHY
        + '<section class="faqs"><div class="wrap"><div class="sec-head"><h2>Common questions</h2><a class="btn btn-line" href="{{url:faq}}">See all questions</a></div>%s</div></section>'
        % faq_block(s['faq'])
        + '<section class="more"><div class="wrap"><div class="sec-head"><h2>Other painting services</h2><a class="btn btn-line" href="{{url:services}}">All services</a></div><div class="cards">%s</div></div></section>'
        % others
        + CONTACT + CALLBAR % '#quote')


def faq_page():
    keys = ['cost', 'time', 'licence', 'furniture', 'paint', 'colour', 'commercial', 'hours']
    ld = {'@context': 'https://schema.org', '@type': 'FAQPage',
          'mainEntity': [{'@type': 'Question', 'name': FAQ[k][0], 'acceptedAnswer': {'@type': 'Answer', 'text': FAQ[k][1]}} for k in keys]}
    return (
        '<section class="ph"><div class="wrap"><div><nav aria-label="Breadcrumb" class="crumb"><a href="{{url:home}}">Home</a> / '
        '<b aria-current="page">Common questions</b></nav><h1>Painting questions, answered.</h1></div>'
        '<p>The things Adelaide home and business owners ask us most before they book a painter. Don\'t see your question? Call 0470 531 245.</p></div></section>'
        '<section class="faqs first"><div class="wrap">%s</div></section>' % faq_block(keys)
        + '<script type="application/ld+json">%s</script>' % json.dumps(ld)
        + CONTACT + CALLBAR % '#quote')


if __name__ == '__main__':
    out = {k: dict(title=s['title'], slug=s['slug'], seo_title=s['seo_title'], seo_desc=s['seo_desc'], html=service(k)) for k, s in SERVICES.items()}
    out['faq'] = dict(title='Common questions', slug='faq',
                      seo_title='Painting FAQ | Costs, Timing & Insurance | HJ Painting Adelaide',
                      seo_desc='Answers to common questions about hiring a painter in Adelaide: quotes, timing, licence and insurance, paint, colours and commercial work.',
                      html=faq_page())
    json.dump(out, open(os.path.join(HERE, 'out', 'more.json'), 'w'))
    for k, v in out.items():
        print(k, len(v['html']))
