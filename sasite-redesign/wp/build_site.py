"""Builds the WordPress page content for every page of the SA Site redesign.
Shared CSS, nav, footer and JS come from ../index.html plus the additions below."""
import re,os
s=open('../index.html',encoding='utf-8').read()
css=re.search(r'<style>(.*?)</style>',s,re.S).group(1)
body=re.search(r'<body>(.*?)<script>',s,re.S).group(1)
js=re.search(r'<script>(.*?)</script>',s,re.S).group(1)
U='/wp-content/uploads/2026/12/sasite-'
G='/wp-content/uploads/2024/'
IMG={'logo':U+'logo.webp','t1':U+'toilet1.webp','t2':U+'toilet2.webp','f1':U+'fence1.webp','f2':U+'fence2.webp',
 'truck':U+'work-truck.webp','fsite':U+'work-fence-site.webp'}
W=U+'work-'
GAL=[(W+'courtyard.webp','Portable toilet delivered to a home courtyard'),
 (W+'fence-site.webp','Temporary fencing with SA Site signage around a building site'),
 (W+'carport.webp','Blue portable toilet set up under a carport'),
 (W+'truck.webp','SA Site truck loaded with fence panels and feet'),
 (W+'shed.webp','Grey portable toilet on site beside a shed'),
 (W+'warehouse.webp','Row of blue portable toilets in the warehouse'),
 (W+'backyard.webp','Portable toilet delivered to a backyard'),
 (W+'inside.webp','Inside a portable toilet unit'),
 (W+'pavers.webp','Portable toilet placed on pavers at a rural property')]
TEL='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg>'
TICK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>'
ARR='<span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>'
PAGES=[('home','/','Home'),('services','/services/','Services'),('about','/about/','About'),('portfolio','/portfolio/','Our work'),('contact','/contact/','Contact')]

def nav(cur):
    q='#quote' if cur in('home','contact') else '/contact/#quote'
    lis=''.join(f'<li><a href="{u}"{" class=\"cur\" aria-current=\"page\"" if k==cur else ""}>{t}</a></li>' for k,u,t in PAGES)
    sub='<div class="sub"><div><a href="/portable-toilet-hire/">Portable toilet hire</a><a href="/temporary-fence-hire/">Temporary fence hire</a><a href="/event-hire/">Event hire</a><a href="/how-many-portable-toilets/">How many toilets do I need?</a></div></div>'
    dlis=lis.replace('>Services</a></li>','>Services<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></a>'+sub+'</li>').replace('<li><a href="/services/"','<li class="has-sub"><a href="/services/"')
    assert 'has-sub' in dlis and 'class="sub"' in dlis
    return f'''<nav class="nav">
      <a href="/"><img src="{IMG['logo']}" alt="SA Site Toilet &amp; Fence Hire" width="480" height="300"></a>
      <ul>{dlis}</ul>
      <div class="nav-r"><a class="nav-tel" href="tel:0423160330">{TEL}0423 160 330</a><a class="btn navy" href="{q}">Get a free quote</a></div>
      <a class="nav-call" href="tel:0423160330" aria-label="Call 0423 160 330">{TEL}<span>Call</span></a>
      <button class="burger" type="button" aria-label="Open menu" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 8h16M4 16h16"/></svg></button>
    </nav>
    <div class="mnav" aria-hidden="true">
      <div class="mnav-top"><img src="{IMG['logo']}" alt="" width="480" height="300"><button class="burger x" type="button" aria-label="Close menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
      <ul>{lis}</ul>
      <div class="mnav-s"><a href="/portable-toilet-hire/">Toilet hire</a><a href="/temporary-fence-hire/">Fence hire</a><a href="/event-hire/">Event hire</a><a href="/how-many-portable-toilets/">Toilet guide</a></div>
      <div class="mnav-b"><a class="btn light" href="tel:0423160330">Call 0423 160 330</a><a class="btn wa" href="{WA}" target="_blank" rel="noopener">{WAI}WhatsApp us</a><a class="btn" href="{q}">Get a free quote</a></div>
    </div>'''

def footer(cur):
    q='#quote' if cur in('home','contact') else '/contact/#quote'
    links=' · '.join(f'<a href="{u}">{t}</a>' for k,u,t in PAGES[1:]+[('t','/portable-toilet-hire/','Toilet hire'),('f','/temporary-fence-hire/','Fence hire'),('e','/event-hire/','Event hire'),('g','/how-many-portable-toilets/','Toilet guide'),('p','/privacy-policy/','Privacy')])
    return f'''<footer>
  <div class="wrap">
    <div class="foot">
      <div class="brand"><img src="{IMG['logo']}" alt="SA Site Toilet &amp; Fence Hire" width="480" height="300" loading="lazy"><p>Reliable portable toilets and fencing for construction sites and events across South Australia.</p></div>
      <div class="col"><h5>Office</h5><p>Unit 7<br>19/27 Fisher St<br>Salisbury SA 5108</p></div>
      <div class="col"><h5>Contact</h5><a href="tel:0423160330">0423 160 330</a><a href="tel:0481340030">0481 340 030</a><a href="https://www.facebook.com/people/SA-SITE-Toilet-hire/61555615370715/">Facebook</a><a href="https://www.instagram.com/sa.site.toilet.fence.hire/">Instagram</a><a href="{RURL}" target="_blank" rel="noopener">Review us on Google</a></div>
      <div class="col wide"><h5>Opening hours</h5><span class="open-s" data-open></span><dl><dt>Monday – Friday</dt><dd>7 am – 5 pm</dd><dt>Saturday</dt><dd>9 am – 2 pm</dd><dt class="off">Sunday</dt><dd class="off">Closed</dd><dt class="off">Public holidays</dt><dd class="off">Closed</dd></dl></div>
    </div>
    <div class="legal"><span>© 2026 SA Site Toilet &amp; Fence Hire · Design by <a class="credit" href="https://afgweb.com.au/" target="_blank" rel="noopener">Afgweb.com.au</a></span><span class="flinks">{links}</span></div>
  </div>
</footer>
<div class="bar"><a class="btn light" href="tel:0423160330">Call us</a><a class="btn" href="{q}">Get free quote</a></div>
<a class="wa-fab" href="{WA}" target="_blank" rel="noopener" aria-label="Message us on WhatsApp">{WAI}</a>'''

def cta():
    return f'''<section class="about cta">
  <div class="wrap">
    <div class="about-l"><span class="kicker">Contact us today</span>
      <h2 class="rv">Let SA Site be your partner in site hygiene and <i>security.</i></h2>
      <p class="rv">Contact us today for a free quote and to discuss how we can help with your next project.</p></div>
    <div class="cta-r rv"><a class="btn" href="/contact/#quote">Get a free quote</a><a class="btn ghost" href="tel:0423160330">{TEL}0423 160 330</a></div>
  </div>
</section>'''

def gal(items): return ''.join(f'<img class="rv" src="{u}" alt="{a}" loading="lazy">' for u,a in items)
GURL='https://www.google.com/maps/place/?q=place_id:ChIJNyxyYH8gRUURUZkstyWOAAE'
RURL='https://search.google.com/local/writereview?placeid=ChIJNyxyYH8gRUURUZkstyWOAAE'
STAR='<svg viewBox="0 0 24 24" fill="currentColor"><path d="m12 2.6 2.9 6 6.6.9-4.800 4.600 1.200 6.500L12 17.500l-5.900 3.100 1.200-6.500L2.500 9.500l6.600-.9z"/></svg>'
REVS=[('Hamza Mohammadi','Feb 2024','Absolute one of the best place to hire portable toilets, I’ve recently hired few toilets for an event, and their service was excellent and maintained very well, highly recommended!'),
 ('SAM','Jul 2025','everything was on time, drop off and pick up. excellent customer service highly recommended'),
 ('Teja Ahn','May 2024','We hired toilets from Sa site for our outdoor event last weekend, and we were thoroughly impressed! The toilets were delivered and installed promptly, and the team was professional and friendly!'),
 ('Thomas Schaefer','May 2024','Great service, super fast and affordable. Will definitely be using them again for events.'),
 ('Moh KH','Nov 2024','I really want to say thank you to SA Site Toilet &amp; fence hire. they are fast, best quality and really friendly staff. you guys are amazing')]
def reviews():
    cards=''.join(f'<figure class="rev rv{" big" if i==0 else ""}"><div class="stars" role="img" aria-label="5 out of 5 stars">{STAR*5}</div><blockquote>{t}</blockquote><figcaption><strong>{n}</strong><small>Google review, {d}</small></figcaption></figure>' for i,(n,d,t) in enumerate(REVS))
    return f"""<section class="sec" id="reviews"><div class="wrap">
  <div class="head"><div><span class="kicker">Customer reviews</span><h2 class="rv">Rated 5.0 on <i>Google.</i></h2></div>
    <p class="rv">Based on 8 Google reviews. <a class="ulink" href="{GURL}" target="_blank" rel="noopener">Read them all on Google</a> · <a class="ulink" href="{RURL}" target="_blank" rel="noopener">Leave us a review</a></p></div>
  <div class="revs">{cards}</div>
</div></section>"""

def ticks(items): return '<ul class="ticks">'+''.join(f'<li>{TICK}{x}</li>' for x in items)+'</ul>'

WA='https://wa.me/61423160330?text=Hi%20SA%20Site%2C%20I%E2%80%99d%20like%20a%20quote%20for%20'
WAI='<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 1.8a8.2 8.2 0 1 1-4.2 15.2l-.3-.2-2.9.8.8-2.9-.2-.3A8.2 8.2 0 0 1 12 3.8Zm-3.5 4c-.2 0-.5.1-.7.3-.3.3-1 1-1 2.300s1 2.700 1.200 2.900c.1.200 2 3.100 4.900 4.300 2.400 1 2.900.8 3.400.7.500 0 1.700-.7 1.900-1.300.2-.7.2-1.200.2-1.300-.1-.2-.3-.2-.6-.4l-2-1c-.3-.1-.5-.1-.7.200l-.9 1.100c-.2.2-.3.2-.6.1-.3-.2-1.200-.5-2.300-1.400-.9-.800-1.400-1.700-1.600-2-.2-.3 0-.5.1-.6l.4-.5.300-.5c.1-.2 0-.4 0-.5L9.700 8.300c-.2-.5-.4-.5-.6-.5h-.6Z"/></svg>'
hp='<input type="text" name="company" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">'
steps=re.search(r'(<section class="sec" id="how">.*?</section>)',body,re.S).group(1)
contact=re.search(r'(<section class="contact" id="quote">.*?</section>)',body,re.S).group(1)
def wire(h):
    h=h.replace('<form class="quick" onsubmit="return false">','<form class="quick" data-src="quick" novalidate>'+hp)
    a=h.index('<form class="build" onsubmit="return false">'); z=h.index('</form>',a)
    f=h[a:z]
    i1=f.index('<div class="row">'); i2=f.index('<div class="two">'); i3=f.index('</div>',f.index('name="phone"',i2))+6; i4=f.index('<div class="sum">'); i5=f.index('<button class="btn" type="submit">')
    details=f[i1:i2]; fields=f[i2:i3]; extra=f[i3:i4]; summ=f[i4:i5]; tail=f[i5:]
    nf=('<form class="build" data-src="build" novalidate>'+hp+'\n      <h3>Get a free quote</h3>\n      <p>Leave your name and number and we’ll call you back with a price.</p>\n      '
        +fields+'\n      <button class="more-t" type="button" aria-expanded="false" aria-controls="more-d"><span>Add hire details <small>optional</small></span><i aria-hidden="true">+</i></button>\n      <div class="more-d" id="more-d" hidden>\n      '
        +details+extra+summ+'</div>\n      '+tail)
    nf=nf.replace('Send for a free quote','Request a call back').replace('<span class="lab">Phone</span>','<span class="lab">Phone</span>').replace('<input type="tel" name="phone" autocomplete="tel">','<input type="tel" name="phone" required autocomplete="tel">')
    h=h[:a]+nf+h[z:]
    wa=f'''<a class="c-item wa" href="{WA}" target="_blank" rel="noopener"><b>{WAI}</b><div><small>WhatsApp</small><strong>Message us</strong></div></a>'''
    i=h.index('<a class="c-item" href="mailto:'); h=h[:i]+wa+'\n        '+h[i:]
    h=h.replace('<span>or call <a href="tel:0423160330">0423 160 330</a></span>',f'<span>or call <a href="tel:0423160330">0423 160 330</a> · <a href="{WA}" target="_blank" rel="noopener">WhatsApp</a></span><span class="open-s" data-open="long"></span>')
    return h.replace('<input type="tel" placeholder="Your phone number" aria-label="Your phone number">','<input type="tel" name="phone" required autocomplete="tel" placeholder="Your phone number" aria-label="Your phone number">')

# ---------- pages ----------
def home():
    b=body
    b=re.sub(r'<nav class="nav">.*?</nav>',lambda m:nav('home'),b,count=1,flags=re.S)
    b=re.sub(r'<footer>.*?</footer>\s*<div class="bar">.*?</div>',lambda m:footer('home'),b,count=1,flags=re.S)
    for a,k in [('assets/logo.png','logo'),('assets/toilet1.png','t1'),('assets/toilet2.png','t2'),('assets/fence1.jpg','f1'),('assets/fence2.jpg','f2')]: b=b.replace(a,IMG[k])
    b=b.replace('<a class="btn rv" href="#quote">Talk to our team</a>','<a class="btn rv" href="/about/">More about us</a>')
    assert 'assets/' not in b
    assert b.count('<small>Free quote</small>')==2
    b=b.replace('<small>Free quote</small>','<a class="more" href="/portable-toilet-hire/">More about toilet hire</a>',1).replace('<small>Free quote</small>','<a class="more" href="/temporary-fence-hire/">More about fence hire</a>',1)
    a='<section class="about" id="about">'; assert a in b
    b=b.replace(a,reviews()+'\n'+a,1)
    return wire(b)

def top(cur): return f'<header class="hero inner"><div class="wrap">{nav(cur)}'

def services():
    return top('services')+f'''
    <div class="phero">
      <div class="ph-copy"><span class="kicker">Services</span>
        <h1>The trusted choice for top-quality construction <i>essentials.</i></h1></div>
      <p class="ph-side">Complete site services: portable toilets and temporary fencing for a clean, secure and well-managed construction site or event.</p>
    </div>
  </div></header>
<section class="sec tight"><div class="wrap">
  <div class="split">
    <div class="sp-vis s-vis tint rv"><img src="{IMG['t2']}" alt="Portable toilet, exterior" loading="lazy"><img src="{IMG['t1']}" alt="Portable toilet, interior" loading="lazy"></div>
    <div class="sp-txt"><span class="kicker">Portable toilet hire</span>
      <h2 class="rv">Easy, convenient <i>toilet hire.</i></h2>
      <p class="rv">Easy and convenient toilet hire to elevate your next construction site, party or event. Self-contained and clean, built for tough jobs. No hookups and hassle-free waste disposal.</p>
      {ticks(['Construction sites','Parties &amp; events','Self-contained units','No hookups needed'])}
      <a class="link" href="/portable-toilet-hire/">More about toilet hire {ARR}</a></div>
  </div>
  <div class="split flip">
    <div class="sp-vis rv"><img src="{IMG['fsite']}" alt="Temporary fencing with SA Site signage around a building site" loading="lazy"></div>
    <div class="sp-txt"><span class="kicker">Fence hire</span>
      <h2 class="rv">Sturdy, secure <i>fencing.</i></h2>
      <p class="rv">Sturdy and secure, keeping your site safe and private. Keep your event secure and private with our high-quality fence rentals. Choose from a variety of styles and materials to suit your needs.</p>
      {ticks(['Construction projects','Events','Safe &amp; private sites','Styles &amp; sizes to suit'])}
      <a class="link" href="/temporary-fence-hire/">More about fence hire {ARR}</a></div>
  </div>
</div></section>
<section class="band"><div class="wrap"><span class="kicker">Our team</span>
  <p class="big rv">We take pride in our team of dedicated professionals who are committed to exceeding your expectations. Our experienced staff is knowledgeable, reliable and efficient, ensuring your project runs <i>seamlessly.</i></p>
</div></section>
{steps}
{cta()}
'''+footer('services')

def about():
    return top('about')+f'''
    <div class="phero img">
      <div class="ph-copy"><span class="kicker">About us</span>
        <h1>Your trusted partner for site <i>amenities.</i></h1>
        <p>We go beyond simply offering excellent customer service. We take immense pride in the quality of our portable toilets and temporary fencing.</p>
        <a class="btn" href="/contact/#quote">Get a free quote</a></div>
      <div class="ph-img"><img src="{IMG['truck']}" alt="SA Site truck loaded with fence panels" width="1080" height="810"></div>
    </div>
    <div class="stats">
      <div><strong>200<i>+</i></strong><small>Portable toilets</small></div>
      <div><strong>120<i>+</i></strong><small>Happy customers</small></div>
      <div><strong>150<i>+</i></strong><small>Completed projects</small></div>
    </div>
  </div></header>
<section class="sec"><div class="wrap">
  <div class="split">
    <div class="sp-vis rv"><img src="{IMG['f1']}" alt="Fence panels and portable toilets in the SA Site yard" loading="lazy"><div class="float"><b><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.200 7-11a7 7 0 0 0-14 0c0 4.800 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg></b><div>Our yard<small>Fisher St, Salisbury SA</small></div></div></div>
    <div class="sp-txt"><span class="kicker">Construction portable toilets and temporary fencing</span>
      <h2 class="rv">Among the cleanest in the <i>industry.</i></h2>
      <p class="rv">We believe in constant investment, dedicating significant time, resources and effort to ensure our units are among the cleanest and most well-maintained in the industry. Exceeding your expectations is our top priority.</p>
      <a class="link" href="/services/">See our services {ARR}</a></div>
  </div>
</div></section>
<section class="band"><div class="wrap"><span class="kicker">Our team</span>
  <p class="big rv">Our experienced staff is knowledgeable, reliable and efficient, ensuring your project runs <i>seamlessly.</i></p>
</div></section>
{reviews()}
{cta()}
'''+footer('about')

def portfolio():
    g=gal(GAL)
    return top('portfolio')+f'''
    <div class="phero">
      <div class="ph-copy"><span class="kicker">Our work</span>
        <h1>Elevating construction sites and events across <i>Adelaide.</i></h1></div>
      <p class="ph-side">SA Site provides essential services to keep your construction sites and events clean, secure and running smoothly. Explore some of our recent projects.</p>
    </div>
  </div></header>
<section class="sec tight"><div class="wrap"><div class="gal">{g}</div></div></section>
{cta()}
'''+footer('portfolio')

def contact_page():
    c=contact.replace('<h2 class="rv">Let’s have<br>a <i>chat.</i></h2>','<h1>Let’s have<br>a <i>chat.</i></h1>')
    c=c.replace('<p>Build your hire in a few taps, or just give us a call — we’re happy to help.</p>','<p>Have questions or need a quote? Build your hire in a few taps, or just give us a call.</p>')
    assert '<h1>' in c and 'Have questions' in c
    extra=f'''<a class="c-item" href="tel:0481340030"><b>{TEL}</b><div><small>Or call</small><strong>0481 340 030</strong></div></a>'''
    i=c.index('<a class="c-item" href="mailto:'); c=c[:i]+extra+'\n        '+c[i:]
    more='''<label class="f"><span class="lab">Email (optional)</span><input type="email" name="email" autocomplete="email"></label>
      <label class="f"><span class="lab">Anything else we should know? (optional)</span><textarea name="message" rows="3"></textarea></label>
      '''
    i=c.index('<div class="sum">'); c=c[:i]+more+c[i:]
    info=f'''<section class="sec info"><div class="wrap"><div class="info-g">
  <div><span class="kicker">Find us</span><h2 class="rv">Unit 7, 19/27 Fisher St, <i>Salisbury.</i></h2>
    <a class="link" href="https://www.google.com/maps/search/?api=1&amp;query=Unit+7+19%2F27+Fisher+St+Salisbury+SA+5108" target="_blank" rel="noopener">Get directions {ARR}</a></div>
  <div class="hours"><h3>Opening hours</h3><span class="open-s" data-open></span><dl><dt>Monday – Friday</dt><dd>7 am – 5 pm</dd><dt>Saturday</dt><dd>9 am – 2 pm</dd><dt class="off">Sunday</dt><dd class="off">Closed</dd><dt class="off">Public holidays</dt><dd class="off">Closed</dd></dl>
    <p>Follow us on <a href="https://www.facebook.com/people/SA-SITE-Toilet-hire/61555615370715/">Facebook</a> and <a href="https://www.instagram.com/sa.site.toilet.fence.hire/">Instagram</a>.</p></div>
</div>
<div class="map rv"><iframe title="Map showing SA Site Toilet &amp; Fence Hire in Salisbury" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=Unit+7+19%2F27+Fisher+St+Salisbury+SA+5108&amp;output=embed"></iframe></div>
</div></section>'''
    return top('contact')+'</div></header>\n'+wire(c)+info+footer('contact')

def bens(items):
    ic='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>'
    return '<div class="benefits">'+''.join(f'<div><b>{ic}</b><span><strong>{a}</strong><small>{b}</small></span></div>' for a,b in items)+'</div>'

def toilet_hire():
    return top('services')+f"""
    <div class="phero img">
      <div class="ph-copy"><span class="kicker">Portable toilet hire</span>
        <h1>Portable toilet hire in <i>Adelaide.</i></h1>
        <p>Easy and convenient toilet hire to elevate your next construction site, party or event.</p>
        <a class="btn" href="/contact/#quote">Get a toilet quote</a></div>
      <div class="ph-img"><img src="{W}courtyard.webp" alt="SA Site portable toilet delivered to a home courtyard" width="900" height="1125"></div>
    </div>
    {bens([('Clean &amp; hygienic','Well-maintained units'),('Self-contained','No hookups needed'),('Construction sites','Built for tough jobs'),('Parties &amp; events','Easy and convenient')])}
  </div></header>
<section class="sec"><div class="wrap">
  <div class="split">
    <div class="sp-vis s-vis tint rv"><img src="{IMG['t2']}" alt="Portable toilet, exterior" loading="lazy"><img src="{IMG['t1']}" alt="Portable toilet, interior" loading="lazy"></div>
    <div class="sp-txt"><span class="kicker">The units</span>
      <h2 class="rv">Self-contained and <i>clean.</i></h2>
      <p class="rv">Built for tough jobs, with no hookups and hassle-free waste disposal. We dedicate significant time, resources and effort to ensure our units are among the cleanest and most well-maintained in the industry.</p>
      {ticks(['Self-contained units','No hookups needed','Hassle-free waste disposal','Clean &amp; well-maintained'])}
      <a class="link" href="/contact/#quote">Get a toilet quote {ARR}</a>
      <p class="rv guide-l"><a class="ulink" href="/how-many-portable-toilets/">How many toilets do I need?</a></p></div>
  </div>
</div></section>
<section class="sec tight"><div class="wrap"><div class="gal">{gal([GAL[2],GAL[4],GAL[7],GAL[6],GAL[5],GAL[8]])}</div></div></section>
{steps}
{cta()}
"""+footer('services')

def fence_hire():
    return top('services')+f"""
    <div class="phero img">
      <div class="ph-copy"><span class="kicker">Temporary fence hire</span>
        <h1>Temporary fence hire in <i>Adelaide.</i></h1>
        <p>Sturdy and secure, keeping your site safe and private.</p>
        <a class="btn" href="/contact/#quote">Get a fencing quote</a></div>
      <div class="ph-img"><img src="{IMG['fsite']}" alt="Temporary fencing with SA Site signage around a building site" width="900" height="678"></div>
    </div>
    {bens([('Sturdy &amp; secure','High-quality panels'),('Safe &amp; private','For sites and events'),('Construction projects','Secure your site'),('Styles &amp; sizes','Choose what you need')])}
  </div></header>
<section class="sec"><div class="wrap">
  <div class="split flip">
    <div class="sp-vis rv"><img src="{IMG['f2']}" alt="Temporary fence panels" loading="lazy"></div>
    <div class="sp-txt"><span class="kicker">The fencing</span>
      <h2 class="rv">High-quality fence <i>rentals.</i></h2>
      <p class="rv">Keep your event secure and private with our high-quality fence rentals. Choose from a variety of styles and materials to suit your needs.</p>
      {ticks(['Construction projects','Events','Safe &amp; private sites','Styles &amp; sizes to suit'])}
      <a class="link" href="/contact/#quote">Get a fencing quote {ARR}</a></div>
  </div>
</div></section>
<section class="sec tight"><div class="wrap"><div class="gal">{gal([GAL[3],(IMG['f1'],'Fence panels and portable toilets in the SA Site yard'),GAL[1]])}</div></div></section>
{steps}
{cta()}
"""+footer('services')

def event_hire():
    return top('services')+f"""
    <div class="phero img">
      <div class="ph-copy"><span class="kicker">Party &amp; event hire</span>
        <h1>Toilet and fence hire for <i>events.</i></h1>
        <p>Easy and convenient toilet hire to elevate your next party or event, with fencing to keep it secure and private.</p>
        <a class="btn" href="/contact/#quote">Get an event quote</a></div>
      <div class="ph-img"><img src="{W}backyard.webp" alt="{GAL[6][1]}" width="900" height="1125"></div>
    </div>
    {bens([('Parties &amp; events','Easy and convenient'),('Clean &amp; hygienic','For your guests'),('Self-contained','No hookups needed'),('Secure &amp; private','Event fencing')])}
  </div></header>
<section class="sec"><div class="wrap">
  <div class="split">
    <div class="sp-vis s-vis tint rv"><img src="{IMG['t2']}" alt="Portable toilet, exterior" loading="lazy"><img src="{IMG['t1']}" alt="Portable toilet, interior" loading="lazy"></div>
    <div class="sp-txt"><span class="kicker">Toilets for guests</span>
      <h2 class="rv">Clean units for your <i>guests.</i></h2>
      <p class="rv">Self-contained units with no hookups and hassle-free waste disposal. We dedicate significant time, resources and effort to ensure our units are among the cleanest and most well-maintained in the industry.</p>
      {ticks(['Parties &amp; events','Self-contained units','No hookups needed','Hassle-free waste disposal'])}
      <a class="link" href="/portable-toilet-hire/">More about toilet hire {ARR}</a></div>
  </div>
  <div class="split flip">
    <div class="sp-vis rv"><img src="{IMG['f2']}" alt="Temporary fence panels" loading="lazy"></div>
    <div class="sp-txt"><span class="kicker">Event fencing</span>
      <h2 class="rv">Secure and <i>private.</i></h2>
      <p class="rv">Keep your event secure and private with our high-quality fence rentals. Choose from a variety of styles and materials to suit your needs.</p>
      {ticks(['Events &amp; crowd areas','Secure perimeter','Styles &amp; sizes to suit'])}
      <a class="link" href="/temporary-fence-hire/">More about fence hire {ARR}</a></div>
  </div>
</div></section>
{reviews()}
{steps}
{cta()}
"""+footer('services')

def privacy():
    return top('')+f"""
    <div class="phero">
      <div class="ph-copy"><span class="kicker">Privacy</span><h1>Privacy <i>policy.</i></h1></div>
      <p class="ph-side">How SA Site Toilet &amp; Fence Hire handles the information you give us through this website.</p>
    </div>
  </div></header>
<section class="sec tight"><div class="wrap"><div class="prose">
  <h2>What we collect</h2>
  <p>When you send a quote request we collect what you enter in the form: your phone number and, if you provide them, your name, email address, message and the details of the hire you are asking about.</p>
  <h2>How we use it</h2>
  <p>We use this information only to respond to your enquiry and to provide a quote or service. We do not sell your information or pass it to others for marketing.</p>
  <h2>Where it is kept</h2>
  <p>Your enquiry is emailed to our team and a copy is stored on this website so that it is not lost. If you give an email address, we send you an automatic confirmation.</p>
  <h2>Other services on this site</h2>
  <p>This website uses Google Analytics to understand how visitors use it, Google Fonts to display text, and a Google Map on the Contact page. These services may collect technical information such as your IP address and set cookies, under Google's own privacy policy.</p>
  <h2>Your choices</h2>
  <p>You can ask us what information we hold about you, or ask us to correct or delete it, at any time. Call <a href="tel:0423160330">0423 160 330</a> or email <a href="mailto:Sa.siteservices@gmail.com">Sa.siteservices@gmail.com</a>.</p>
  <p class="muted">SA Site Toilet &amp; Fence Hire, Unit 7, 19/27 Fisher St, Salisbury SA 5108.</p>
</div></div></section>
"""+footer('')

def guide():
    return top('services')+f"""
    <div class="phero">
      <div class="ph-copy"><span class="kicker">Hire guide</span><h1>How many portable toilets do I <i>need?</i></h1></div>
      <p class="ph-side">A quick guide for work sites and events. Not sure? Call us on <a href="tel:0423160330">0423 160 330</a> and we will work it out with you.</p>
    </div>
  </div></header>
<section class="sec tight"><div class="wrap"><div class="prose">
  <h2>Construction sites</h2>
  <p>Safe Work Australia’s model Code of Practice for construction work gives a general ratio of one toilet for every 15 male workers, counting any part group as a full group. So 16 workers means two toilets, not one.</p>
  <table class="gt"><thead><tr><th>Workers on site</th><th>Toilets (general guide)</th></tr></thead><tbody>
    <tr><td>1 – 15</td><td>1</td></tr><tr><td>16 – 30</td><td>2</td></tr><tr><td>31 – 45</td><td>3</td></tr><tr><td>46 – 60</td><td>4</td></tr></tbody></table>
  <h2>Other workplaces</h2>
  <p>For workplaces in general, the model Code of Practice on managing the work environment and facilities gives a ratio of one toilet for every 20 male workers and one for every 15 female workers, again counting part groups as a full group. Workers need access to toilets that are clean, private and in good working order.</p>
  <h2>Parties and events</h2>
  <p>There is no single rule for events, because the right number depends on the day. Tell us these four things and we will recommend a number:</p>
  <ul>
    <li>How many guests you expect</li>
    <li>How many hours the event runs</li>
    <li>Whether food or alcohol is being served</li>
    <li>Whether there are other toilets guests can use</li>
  </ul>
  <h2>Before you book</h2>
  <ul>
    <li>Pick a flat spot the delivery vehicle can reach</li>
    <li>Know how long you need the units for</li>
    <li>Tell us if you also need fencing, so it arrives together</li>
  </ul>
  <p><a href="/contact/#quote">Get a free quote</a> or read more about <a href="/portable-toilet-hire/">portable toilet hire</a>.</p>
  <p class="muted">This page is a general guide only, not legal advice. The ratios come from Safe Work Australia’s model Codes of Practice (Construction work; Managing the work environment and facilities). Rules can change and your site may have extra requirements, so check the current codes at <a href="https://www.safeworkaustralia.gov.au/" target="_blank" rel="noopener">Safe Work Australia</a> or with <a href="https://www.safework.sa.gov.au/" target="_blank" rel="noopener">SafeWork SA</a>.</p>
</div></div></section>
{cta()}
"""+footer('services')

def thanks():
    return top('')+f"""
    <div class="phero nf">
      <div class="ph-copy"><span class="kicker">Request received</span>
        <h1>Thanks, we’ve got your <i>request.</i></h1>
        <p class="nf-p">We will call you back with a price. If it is urgent, call us now.</p>
        <span class="open-s" data-open></span>
        <div class="nf-b"><a class="btn" href="tel:0423160330">Call 0423 160 330</a><a class="btn light" href="/">Back to homepage</a></div></div>
    </div>
  </div></header>
"""+footer('')

def notfound():
    return top('')+f"""
    <div class="phero nf">
      <div class="ph-copy"><span class="kicker">Page not found</span>
        <h1>We can’t find that <i>page.</i></h1>
        <p class="nf-p">The page may have moved. Head back to the homepage, or give us a call and we will help.</p>
        <div class="nf-b"><a class="btn" href="/">Back to homepage</a><a class="btn light" href="tel:0423160330">Call 0423 160 330</a></div></div>
    </div>
  </div></header>
"""+footer('')

css+='''
/* SITE-WIDE ADDITIONS */
.nav ul a.cur{color:var(--navy);font-weight:600}
.nav>a img,.foot .brand img{width:auto}
.mnav{display:none}
.btn.ghost{background:transparent;color:#fff;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.35)}
.btn.ghost:hover{box-shadow:inset 0 0 0 1.5px #fff}
.flinks a:hover{color:var(--orange)}
.phero{display:grid;grid-template-columns:repeat(12,1fr);gap:24px;align-items:end;padding:70px 0 90px}
.phero .ph-copy{grid-column:1/9}
.phero h1{font-size:clamp(42px,5.6vw,84px);margin:24px 0 0}
.phero h1 i{color:var(--orange)}
.phero .ph-side{grid-column:9/-1;color:var(--muted);font-size:19px;line-height:1.55;padding-bottom:10px}
.phero.img{align-items:center;padding-top:50px}
.phero.img .ph-copy{grid-column:1/7}
.phero.img .ph-copy p{color:var(--muted);font-size:20px;line-height:1.5;max-width:40ch;margin:26px 0 34px}
.phero.img .ph-img{grid-column:7/-1}
.phero.img .ph-img img{width:100%;height:auto;aspect-ratio:1/.86;object-fit:cover;border-radius:var(--r)}
.stats{display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.stats div{padding:38px 30px;border-left:1px solid var(--line)}
.stats div:first-child{border:0;padding-left:0}
.stats strong{display:block;font-weight:600;font-size:clamp(46px,6vw,88px);letter-spacing:-.045em;line-height:1}
.stats strong i{font-family:var(--serif);font-weight:400;color:var(--orange)}
.stats small{color:var(--muted);font-size:16.5px}
.sec.tight{padding-top:20px}
.split{display:grid;grid-template-columns:repeat(12,1fr);gap:24px;align-items:center}
.split+.split{margin-top:120px}
.sp-vis{grid-column:1/7;position:relative;height:580px;border-radius:var(--r);overflow:hidden}
.sp-vis>img{width:100%;height:100%;object-fit:cover}
.sp-vis.tint>img{width:auto;height:470px;object-fit:contain}
.sp-vis.tint>img:first-child{height:420px}
.sp-vis .float{left:24px;bottom:24px}
.sp-txt{grid-column:8/-1}
.split.flip .sp-vis{grid-column:7/-1;order:2}
.split.flip .sp-txt{grid-column:1/6}
.sp-txt h2{font-size:clamp(36px,4.2vw,60px);margin:20px 0 22px}
.sp-txt h2 i{color:var(--orange)}
.sp-txt>p{color:var(--muted);font-size:18.5px;line-height:1.6;max-width:46ch}
.sp-txt .ticks{margin:28px 0 36px}
.sp-txt .link{margin-top:34px}.sp-txt .ticks+.link{margin-top:0}
.band{padding:110px 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.band .big{font-size:clamp(26px,3.3vw,48px);font-weight:500;letter-spacing:-.03em;line-height:1.2;max-width:26em;margin-top:26px}
.band .big i{font-family:var(--serif);font-weight:400;color:var(--orange)}
.gap{height:130px}
.cta{margin-bottom:0}
.cta .about-l{grid-column:1/9}
.cta-r{grid-column:9/-1;display:flex;flex-direction:column;gap:12px;align-items:stretch}
.cta-r .btn svg{width:18px;height:18px}
.gal{columns:3;column-gap:20px}
.gal img{width:100%;border-radius:var(--r-md);margin-bottom:20px;break-inside:avoid;background:var(--sand)}
.hero.inner+.contact{margin-top:20px}
.c-l h1{font-size:clamp(46px,6.2vw,92px);margin:20px 0 24px;font-weight:600;letter-spacing:-.04em;line-height:1.02}
.c-l h1 i{color:var(--orange)}
.info-g{display:grid;grid-template-columns:repeat(12,1fr);gap:24px;align-items:start}
.info-g>div:first-child{grid-column:1/7}
.info-g h2{font-size:clamp(34px,4vw,58px);margin:20px 0 34px}
.info-g h2 i{color:var(--orange)}
.hours{grid-column:8/-1;background:var(--white);border-radius:var(--r);padding:38px 40px;box-shadow:var(--shadow)}
.hours h3{font-size:26px;margin-bottom:20px}
.hours dl{display:grid;grid-template-columns:1fr auto;row-gap:10px;font-weight:500}
.hours .off{color:#A3A1B5}
.hours p{margin-top:24px;padding-top:20px;border-top:1px solid var(--line);color:var(--muted);font-size:16px}

.map{margin-top:60px;border-radius:var(--r);overflow:hidden;height:440px;background:var(--sand);box-shadow:var(--shadow)}
.map iframe{width:100%;height:100%;border:0;display:block}
.hours p a{color:var(--navy);font-weight:600;border-bottom:1.5px solid var(--orange)}
.ulink{color:var(--navy);font-weight:600;border-bottom:1.5px solid var(--orange);white-space:nowrap}
.revs{display:grid;grid-template-columns:1.25fr 1fr 1fr;gap:20px}
.rev{background:var(--white);border-radius:var(--r-md);padding:30px 30px 28px;box-shadow:var(--shadow);display:flex;flex-direction:column;gap:18px}
.rev.big{grid-row:span 2;background:var(--navy);color:#fff;border-radius:var(--r);padding:44px 42px 40px}
.stars{display:flex;gap:3px;color:var(--orange)}
.stars svg{width:19px;height:19px}
.rev blockquote{font-size:17.5px;line-height:1.5;font-weight:500;letter-spacing:-.01em}
.rev.big blockquote{font-size:clamp(24px,2.3vw,33px);line-height:1.25;letter-spacing:-.03em}
.rev figcaption{margin-top:auto;padding-top:6px}
.rev figcaption strong{display:block;font-weight:600;font-size:16px}
.rev figcaption small{color:var(--muted);font-size:14px}
.rev.big figcaption small{color:rgba(255,255,255,.6)}
#reviews+.about,#reviews+.cta{margin-top:0}
.prose{max-width:720px}
.prose h2{font-size:28px;letter-spacing:-.03em;margin:44px 0 12px}
.prose h2:first-child{margin-top:0}
.prose p{color:var(--muted);font-size:18px;line-height:1.65;margin-bottom:14px}
.prose a{color:var(--navy);font-weight:600;border-bottom:1.5px solid var(--orange)}
.prose .muted{margin-top:44px;padding-top:22px;border-top:1px solid var(--line);font-size:16px}
.phero.nf{padding:110px 0 150px}
.nf-p{color:var(--muted);font-size:20px;max-width:38ch;margin:26px 0 34px}
.nf-b{display:flex;gap:12px;flex-wrap:wrap}
.benefits span{display:block}
.fmsg{margin-top:12px;font-size:15px;font-weight:500;line-height:1.4;display:none}
.fmsg.ok{display:block;color:var(--green)}.fmsg.err{display:block;color:#C4321A}
form.sent .btn{opacity:.55;pointer-events:none}
.elementor-location-popup,[data-elementor-type="popup"],.elementor-popup-modal{display:none!important}
@media (max-width:920px){
  .mnav{position:fixed;inset:0;z-index:80;background:var(--bg);padding:14px var(--pad) 24px;flex-direction:column}
  .mnav.open{display:flex}
  .mnav-top{display:flex;align-items:center;justify-content:space-between}
  .mnav-top img{height:46px;width:auto}
  .mnav ul{list-style:none;margin-top:34px;display:block}
  .mnav ul a{display:block;padding:14px 0;font-size:34px;font-weight:600;letter-spacing:-.035em;border-bottom:1px solid var(--line);color:var(--navy)}
  .mnav ul a.cur{color:var(--orange)}
  .mnav-b{margin-top:auto;display:grid;gap:10px}
  .phero{padding:30px 0 50px;gap:18px}
  .phero .ph-copy,.phero .ph-side,.phero.img .ph-copy,.phero.img .ph-img{grid-column:1/-1}
  .phero h1{font-size:10.6vw;margin-top:18px}
  .phero .ph-side{font-size:17.5px;padding:0}
  .phero.img .ph-copy p{font-size:18px;margin:20px 0 26px}
  .phero.img .ph-img{margin-top:18px}
  .stats div{padding:22px 6px 22px 12px}
  .stats strong{font-size:10.5vw}
  .stats small{font-size:13.5px;line-height:1.3;display:block;margin-top:4px}
  .sec.tight{padding-top:0}
  .split+.split{margin-top:64px}
  .sp-vis,.sp-txt,.split.flip .sp-vis,.split.flip .sp-txt{grid-column:1/-1;order:0}
  .sp-vis{height:340px}
  .sp-vis.tint>img{height:280px}.sp-vis.tint>img:first-child{height:250px}
  .sp-txt{margin-top:14px}
  .band{padding:64px 0}
  .gap{height:76px}
  .cta .about-l,.cta-r{grid-column:1/-1}
  .cta-r{margin-top:30px}
  .gal{columns:2;column-gap:10px}
  .gal img{margin-bottom:10px;border-radius:16px}
  .info-g>div:first-child,.hours{grid-column:1/-1}
  .hours{padding:28px 24px;margin-top:20px}
  .hero.inner+.contact{margin-top:8px}
  .revs{grid-template-columns:1fr;gap:12px}
  .rev{padding:24px 22px}
  .rev.big{padding:30px 26px}
  .phero.nf{padding:50px 0 80px}
  .legal .flinks{line-height:2}
  .map{margin-top:28px;height:320px}
}
'''
js+='''
(()=>{const m=document.querySelector('.mnav');if(!m)return;const t=o=>{m.classList.toggle('open',o);m.setAttribute('aria-hidden',!o);document.documentElement.style.overflow=o?'hidden':''};
document.querySelector('.nav .burger').onclick=()=>t(true);m.querySelector('.burger').onclick=()=>t(false);m.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>t(false)))})();
document.querySelectorAll('a[href^="tel:"]').forEach(a=>a.addEventListener('click',()=>{if(window.gtag)gtag('event','phone_call_click',{phone_number:a.getAttribute('href').slice(4)})}));
document.querySelectorAll('form[data-src]').forEach(f=>{
  const msg=document.createElement('div');msg.className='fmsg';msg.setAttribute('role','status');
  (f.classList.contains('quick')?f.parentNode.insertBefore(msg,f.nextSibling):f.appendChild(msg));
  const btn=f.querySelector('button[type=submit]');
  f.addEventListener('submit',async e=>{
    e.preventDefault();
    if(f.classList.contains('sent'))return;
    const v=n=>{const el=f.querySelector('[name='+n+']');return el?(el.value||'').trim():''};
    const phone=v('phone');
    if(phone.replace(/\\D/g,'').length<8){msg.className='fmsg err';msg.textContent='Please enter your phone number so we can call you back.';f.querySelector('[name=phone]').focus();return}
    const d={source:f.dataset.src,phone:phone,company:v('company')};
    if(f.dataset.src==='quick'){d.need=(f.querySelector('.seg .on')||{}).textContent||''}
    else{const o=[...f.querySelectorAll('.step-c output')].map(x=>parseInt(x.textContent)||0);d.toilets=o[0];d.fencing=o[1];d.duration=(f.querySelector('.choose.four .on')||{}).textContent||'';d.name=v('name');d.email=v('email');d.message=v('message');if(f.querySelector('.more-d').hidden){d.nodetails=1;d.toilets=0;d.fencing=0;d.duration='Not given'}}
    const t=btn.textContent;btn.disabled=true;btn.textContent='Sending…';
    try{
      const r=await fetch('/wp-json/sasite/v1/quote',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)});
      if(!r.ok)throw 0;
      f.classList.add('sent');btn.textContent='Sent';if(window.gtag)gtag('event','generate_lead',{form_name:f.dataset.src});msg.className='fmsg ok';msg.textContent='Thanks! Your request is with us and we will be in touch soon.';setTimeout(()=>{location.href='/thank-you/'},700);
    }catch(x){btn.disabled=false;btn.textContent=t;msg.className='fmsg err';msg.textContent='Sorry, that did not send. Please call us on 0423 160 330.'}
  });
});
'''
css+='''
.hero h1 i,.head h2 i,.c-l h2 i,.phero h1 i,.sp-txt h2 i,.c-l h1 i,.info-g h2 i,.stats strong i,.nf h1 i{color:#F04E12}
.about h2 i,.cta h2 i{color:var(--orange)}
.band .big i{color:#F04E12}
.choose label.on{color:#C63D09}
.s-foot .more{color:var(--muted);font-size:15px;text-decoration:underline;text-underline-offset:4px}
.s-foot .more:hover{color:var(--navy)}
.s-foot{gap:14px;flex-wrap:wrap}
.foot .off,.hours .off{color:#6B6983}
.foot .fh{font-size:14px;font-weight:500;color:var(--muted);margin-bottom:14px;letter-spacing:0;line-height:1.6}
a:focus-visible,button:focus-visible,label:focus-visible{outline:3px solid var(--navy);outline-offset:3px;border-radius:8px}
'''
css+='''
.nav-call{display:none}
.legal .credit{color:var(--navy);font-weight:600;text-decoration:underline;text-underline-offset:3px}
.legal .credit:hover{color:#C63D09}
.open-s{display:inline-flex;align-items:center;gap:8px;font-size:14px;font-weight:600;line-height:1.3}
.open-s:empty{display:none}
.open-s::before{content:"";width:8px;height:8px;border-radius:50%;background:#1E9E5A;flex:none;box-shadow:0 0 0 4px rgba(30,158,90,.16)}
.open-s.is-open{color:#157A45}
.open-s.is-closed{color:var(--muted)}
.open-s.is-closed::before{background:#C63D09;box-shadow:0 0 0 4px rgba(198,61,9,.14)}
.foot .open-s,.hours .open-s{margin:-4px 0 12px}
.nf .open-s{margin:4px 0 22px}
.guide-l{margin-top:18px}
.prose ul{margin:0 0 18px 20px;color:var(--muted);font-size:18px;line-height:1.65}
.prose li{margin-bottom:6px}
.gt{width:100%;border-collapse:collapse;margin:18px 0 8px;background:var(--white);border-radius:18px;overflow:hidden;box-shadow:var(--shadow);font-size:17px}
.gt th,.gt td{text-align:left;padding:14px 20px;border-bottom:1px solid var(--line)}
.gt th{font-weight:600;color:var(--navy);background:var(--sand);font-size:15px}
.gt tr:last-child td{border-bottom:0}
.ph-side a{color:var(--navy);font-weight:600}
@media(min-width:921px){
  .nav{position:fixed;top:14px;left:0;right:0;margin:0 auto;width:calc(100% - 2*var(--pad));max-width:calc(1440px - 2*var(--pad));z-index:60;padding:9px 10px 9px 24px;border-radius:99px;background:rgba(255,255,255,.88);-webkit-backdrop-filter:blur(16px);backdrop-filter:blur(16px);box-shadow:0 1px 0 rgba(27,24,72,.04),0 14px 40px -18px rgba(27,24,72,.25)}
  .nav>a img{height:46px}
  .hero>.wrap{padding-top:104px}
  html{scroll-padding-top:100px}
  .nav ul{align-items:center}
  .has-sub{position:relative}
  .has-sub>a{display:inline-flex;align-items:center;gap:6px}
  .has-sub>a svg{width:14px;height:14px;transition:transform .25s}
  .has-sub:hover>a svg,.has-sub:focus-within>a svg{transform:rotate(180deg)}
  .sub{position:absolute;top:100%;left:-22px;padding-top:22px;opacity:0;visibility:hidden;transform:translateY(-6px);transition:.22s}
  .has-sub:hover .sub,.has-sub:focus-within .sub{opacity:1;visibility:visible;transform:none}
  .sub>div{background:var(--white);border-radius:20px;padding:8px;box-shadow:0 24px 60px -20px rgba(27,24,72,.35),0 0 0 1px rgba(27,24,72,.05);min-width:268px;display:grid}
  .nav .sub a{padding:11px 16px;border-radius:13px;color:var(--navy);font-weight:500;font-size:15.5px;white-space:nowrap}
  .nav .sub a:hover{background:var(--sand)}
}
@media(max-width:920px){.sub{display:none}.has-sub>a svg{display:none}.under .open-s{flex-basis:100%}}
.wa-fab{position:fixed;right:24px;bottom:24px;z-index:55;width:60px;height:60px;border-radius:50%;background:#1FAF5F;color:#fff;display:grid;place-items:center;box-shadow:0 10px 28px -8px rgba(18,140,74,.55),0 2px 6px rgba(27,24,72,.12);transition:transform .25s}
.wa-fab:hover{transform:scale(1.07)}
.wa-fab svg{width:32px;height:32px}
.static .wa-fab{display:none}
.btn.wa{background:#1FAF5F;color:#fff;gap:10px}.btn.wa svg{width:20px;height:20px}
.c-item.wa b{background:#E7F8EE;color:#128C4A}
.more-t{display:flex;align-items:center;justify-content:space-between;width:100%;margin:16px 0 4px;padding:14px 18px;border-radius:16px;border:1.5px dashed var(--line);background:transparent;font:inherit;font-weight:600;font-size:15.5px;color:var(--navy);cursor:pointer;transition:.25s}
.more-t:hover{border-color:var(--navy)}
.more-t small{font-weight:400;color:var(--muted);font-size:14px;margin-left:6px}
.more-t i{font-style:normal;font-size:22px;line-height:1;width:30px;height:30px;border-radius:50%;background:var(--sand);display:grid;place-items:center;transition:transform .3s}
.more-t[aria-expanded=true] i{transform:rotate(45deg)}
.more-d{padding-top:16px}
.more-d[hidden]{display:none}
.build>.btn{margin-top:14px;width:100%}
.build .two{margin-top:18px}
@media(max-width:920px){
  .nav{position:fixed;top:10px;left:10px;right:10px;z-index:60;padding:7px 7px 7px 16px;border-radius:99px;background:rgba(255,255,255,.88);-webkit-backdrop-filter:blur(16px);backdrop-filter:blur(16px);box-shadow:0 1px 0 rgba(27,24,72,.04),0 10px 30px -12px rgba(27,24,72,.22);gap:8px}
  .nav>a:first-child{margin-right:auto;display:flex}
  .nav>a img{height:40px}
  .nav-call{display:inline-flex;align-items:center;gap:8px;height:44px;padding:0 18px;border-radius:99px;background:var(--navy);color:#fff;font-weight:600;font-size:15px}
  .nav-call svg{width:16px;height:16px}
  .burger{width:44px;height:44px;box-shadow:none;background:var(--sand)}
  .mnav .burger{background:var(--white);box-shadow:var(--shadow)}
  .hero>.wrap{padding-top:78px}
  .kicker{font-size:12.5px;align-items:flex-start;line-height:1.45}
  .kicker::before{margin-top:6px;flex:none}
  .bar{grid-template-columns:1fr;transition:transform .35s ease,opacity .35s ease}
  .bar .btn.light{display:none}
  .bar.hide{transform:translateY(150%);opacity:0;pointer-events:none}
  html{scroll-padding-top:84px}
  .wa-fab{right:12px;bottom:14px;width:58px;height:58px}
  .wa-fab svg{width:30px;height:30px}
  .bar{right:80px}
  .mnav{overflow-y:auto}
  .mnav ul{margin-top:22px}
  .mnav ul a{font-size:30px;padding:12px 0}
  .mnav-s{display:flex;flex-wrap:wrap;gap:8px;margin:20px 0 24px}
  .mnav-s a{padding:10px 16px;border-radius:99px;background:var(--sand);font-weight:500;font-size:15px;color:var(--navy)}
}
'''
js+='''
document.querySelectorAll('.more-t').forEach(t=>t.addEventListener('click',()=>{const d=document.getElementById('more-d'),o=d.hidden;d.hidden=!o;t.setAttribute('aria-expanded',o)}));
document.querySelectorAll('a[href*="wa.me"]').forEach(a=>a.addEventListener('click',()=>{if(window.gtag)gtag('event','whatsapp_click')}));
'''
js+='''
(()=>{const els=document.querySelectorAll('[data-open]');if(!els.length)return;try{
const H={1:[7,17],2:[7,17],3:[7,17],4:[7,17],5:[7,17],6:[9,14]},N=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
const p=new Intl.DateTimeFormat('en-AU',{timeZone:'Australia/Adelaide',weekday:'short',hour:'numeric',minute:'numeric',hour12:false}).formatToParts(new Date());
const g=t=>p.find(x=>x.type===t).value,d=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].indexOf(g('weekday')),t=(+g('hour')%24)+(+g('minute'))/60;
const f=h=>h>12?(h-12)+' pm':h+(h===12?' pm':' am');
const open=!!H[d]&&t>=H[d][0]&&t<H[d][1];let txt;
if(open)txt='Open now · until '+f(H[d][1]);
else{let n=d,k=0;if(!(H[d]&&t<H[d][0])){do{n=(n+1)%7;k++}while(!H[n])}txt='Closed now · opens '+f(H[n][0])+(k===0?' today':k===1?' tomorrow':' '+N[n])}
els.forEach(e=>{e.textContent=txt+(!open&&e.dataset.open==='long'?' · leave your number and we’ll call you back':'');e.classList.add(open?'is-open':'is-closed')})}catch(x){}})();
'''
js+='''
(()=>{const bar=document.querySelector('.bar');if(!bar||!('IntersectionObserver' in window))return;const seen=new Set();
const upd=()=>bar.classList.toggle('hide',seen.size>0||scrollY<500);
const o=new IntersectionObserver(es=>{es.forEach(e=>e.isIntersecting?seen.add(e.target):seen.delete(e.target));upd()},{threshold:.15});
document.querySelectorAll('form').forEach(f=>o.observe(f));addEventListener('scroll',upd,{passive:true});upd()})();
'''
os.makedirs('pages',exist_ok=True); os.makedirs('preview',exist_ok=True)
for name,fn in [('home',home),('services',services),('about',about),('portfolio',portfolio),('contact',contact_page),('portable-toilet-hire',toilet_hire),('temporary-fence-hire',fence_hire),('privacy-policy',privacy),('event-hire',event_hire),('how-many-portable-toilets',guide),('thank-you',thanks),('page-not-found',notfound)]:
    b=fn().strip().replace('<h5>','<h2 class="fh">').replace('</h5>','</h2>')
    assert b.count('<footer>')==1,name
    b='<main>'+b.replace('<footer>','</main>\n<footer>')
    assert 'onsubmit' not in b and 'assets/' not in b,name
    out='<!-- wp:html -->\n<style>'+css+'</style>\n'+b+'\n<script>'+js+'</script>\n<!-- /wp:html -->'
    open(f'pages/{name}.html','w',encoding='utf-8').write(out)
    open(f'preview/{name}.html','w',encoding='utf-8').write('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><base href="https://sasitetoilet.com/"><link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet"></head><body>'+out+'</body></html>')
    print(name,len(out))
