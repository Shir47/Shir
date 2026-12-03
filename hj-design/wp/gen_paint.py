"""Generates paint.css: the luxury painter look layered over the base stylesheet."""
import random, os
HERE = os.path.dirname(os.path.abspath(__file__))

def uri(svg):
    return 'url("data:image/svg+xml,' + svg.replace('#', '%23').replace('"', "'").replace('<', '%3C').replace('>', '%3E') + '")'

def noise(r, n, lo, hi, smooth=6):
    raw = [r.uniform(lo, hi) for _ in range(n + smooth)]
    return [sum(raw[i:i + smooth]) / smooth for i in range(n)]

def stroke_mask():
    # a rolled band of paint: slightly uneven long edges, soft start, the far end sits under the roller
    r = random.Random(7); n = 170; w = 1000 / n
    top = noise(r, n, 0, 16, 5); bot = noise(r, n, 0, 16, 5); out = []
    for i in range(n):
        t = top[i] + r.uniform(0, 2.5) + (r.uniform(4, 10) if r.random() < .05 else 0) + max(0, 14 - i * 2.5)
        b = 400 - bot[i] - r.uniform(0, 2.5) - (r.uniform(4, 10) if r.random() < .05 else 0) - max(0, 14 - i * 2.5)
        out.append('M%.1f %.0fh%.1fV%.0fh-%.1fz' % (i * w - .2, t, w + .4, b, w + .4))
    return uri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 400" preserveAspectRatio="none"><path d="%s"/></svg>' % ''.join(out))

def edge_mask(seed, flip=False):
    # dry-brush edge: fine bristle marks of uneven length
    r = random.Random(seed); n = 320; w = 1200 / n; base = noise(r, n, 9, 25, 7); pts = []
    for i in range(n):
        y = base[i] + r.uniform(-1.5, 1.5) - (r.uniform(3, 7) if r.random() < .05 else 0)
        y = max(6, min(29, y))
        pts.append('V%.0fh%.2f' % (y, w))
    d = 'M0 30' + ''.join(pts) + 'V30z'
    t = ' transform="scale(1 -1) translate(0 -30)"' if flip else ''
    return uri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 30" preserveAspectRatio="none"><path%s d="%s"/></svg>' % (t, d))

V = dict(stroke=stroke_mask(), up=edge_mask(3), down=edge_mask(5, True))
CSS = r'''
/* ---- luxury painter look ---- */
@font-face{font-family:'Bodoni Moda';font-style:normal;font-weight:400 900;font-display:swap;src:url(fonts/bodoni-moda.woff2) format('woff2')}
:root{--green:#17443F;--green-d:#0F2F2B;--gold:#C9A45C;--gold-l:#E4CE9C;--ink:#10201C;--text:#55615C;--line:#E2E6E1;--soft:#F3F5F2;--blue:#17443F;--blue-soft:#E7EEEA;--bg:#fff;--r:6px;--serif:'Bodoni Moda',Didot,'Times New Roman',serif}
html{margin-top:0!important}
#wpadminbar{display:none!important}
main{overflow-x:clip}
body{color:var(--text)}
section{padding:112px 0}
h1,h2,.card h3,article h3,.step h3,.hours h3,.h3{font-family:var(--serif);font-weight:500;letter-spacing:-.015em}
h2{font-size:54px;line-height:1.08}
.btn{border-radius:4px;padding:15px 28px;font-size:15.5px;letter-spacing:.01em}
.btn-blue{background:var(--green);box-shadow:none;color:#fff}
.btn-blue:hover{background:var(--green-d)}
.btn-line{border:1px solid var(--line)}
.btn-line:hover{border-color:var(--ink)}
a:focus-visible,button:focus-visible{outline:2px solid var(--gold);outline-offset:3px}

/* brushed edges: a coloured wall meets the next one with a dry-brush line */
.wall-edge-b,.hero,.ph,.process{position:relative}
.hero::after,.ph::after,.process::after,.process::before,footer::before{content:"";position:absolute;left:0;right:0;height:22px;background:inherit;pointer-events:none;z-index:2}
.hero::after,.ph::after,.process::after{top:calc(100% - 1px);-webkit-mask:__down__ center/100% 100% no-repeat;mask:__down__ center/100% 100% no-repeat}
.process::before,footer::before{bottom:calc(100% - 1px);-webkit-mask:__up__ center/100% 100% no-repeat;mask:__up__ center/100% 100% no-repeat}

/* header */
.nav{position:sticky;top:0;z-index:50;background:#fff;border-bottom:1px solid var(--line)}
.nav .wrap{height:70px}
.brand{font-family:var(--serif);font-weight:600;font-size:23px;letter-spacing:0}
.brand img{height:44px;width:auto}
.nav ul{gap:36px;font-size:15px}
.nav li a{padding:6px 0;border-bottom:1.5px solid transparent}
.nav li a:hover{color:var(--green)}
.nav li.on a{color:var(--ink);border-color:var(--gold)}
.nav-r span a{color:var(--ink)}
.nav .btn{padding:11px 20px;font-size:14.5px}

/* hero: a deep green painted wall, the photo rolled on like a coat of paint */
.hero{background:var(--green);color:#C9D8D2;padding:56px 0 64px}
.hero .hero-top{align-items:end;margin-bottom:44px;grid-template-columns:1fr 450px;gap:56px}
.hero h1{color:#fff;font-size:76px;line-height:1;letter-spacing:-.02em}
.hero h1 .pill{background:none;color:var(--gold-l);padding:0;margin-bottom:26px;font-family:"Plus Jakarta Sans",sans-serif;font-weight:500;font-size:15px;letter-spacing:.02em}
.hero h1 .pill i{background:var(--gold);width:28px;height:1.5px;border-radius:0}
.hero p{color:#C9D8D2;font-size:18px}
.hero .btn-blue{background:#fff;color:var(--green)}
.hero .btn-blue:hover{background:var(--gold-l)}
.hero .btn-line{background:none;border-color:rgba(255,255,255,.35);color:#fff}
.hero .btn-line:hover{border-color:#fff}
.roll{position:relative;height:480px;margin-right:120px}
.roll-img{position:absolute;inset:0;-webkit-mask:__stroke__ center/100% 100% no-repeat;mask:__stroke__ center/100% 100% no-repeat}
.roll-img img{width:100%;height:100%;object-fit:cover;object-position:50% 45%}
.roll-in{position:absolute;inset:0;animation:hjroll 1.5s cubic-bezier(.65,0,.2,1) .15s both}
.roller{position:absolute;top:-14px;bottom:-14px;left:calc(100% - 18px);width:56px;border-radius:14px;background:linear-gradient(90deg,#FBFAF6,#ECE8DC 55%,#CFC9B8);box-shadow:0 18px 30px -12px rgba(0,0,0,.5);animation:hjroller 1.5s cubic-bezier(.65,0,.2,1) .15s both}
.roller::before{content:"";position:absolute;left:100%;top:50%;width:54px;height:150px;border:5px solid var(--gold);border-left:0;border-bottom:0;border-radius:0 16px 0 0}
.roller::after{content:"";position:absolute;left:calc(100% + 40px);top:calc(50% + 140px);width:22px;height:130px;border-radius:10px;background:linear-gradient(90deg,#1c2a27,#0c1614)}
@keyframes hjroll{from{clip-path:inset(0 100% 0 0)}to{clip-path:inset(0 0 0 0)}}
@keyframes hjroller{from{left:-18px}to{left:calc(100% - 18px)}}
.hero .trust{padding:56px 0 0;margin-right:120px}
.hero .trust b{color:#fff;font-family:var(--serif);font-weight:500;font-size:46px}
.hero .trust span{color:#A9C0B8}
.hero .trust div+div{border-left:1px solid rgba(255,255,255,.16)}
.hero+section{padding-top:124px}

.btn-call{gap:10px;font-size:16.5px;padding:15px 24px}
.hero .btn{white-space:nowrap}
.btn-call .ic{width:19px;height:19px}
.hero .cta{flex-wrap:wrap}
.hero .cta-note{font-size:14px;color:#A9C0B8;margin:16px 0 0}
.callbar{display:none}

/* inner page header: same wall */
.ph{background:var(--green);color:#C9D8D2;padding:64px 0 76px}
.ph h1{color:#fff;font-size:72px;letter-spacing:-.02em;line-height:1.02}
.ph p{color:#C9D8D2}
.crumb,.crumb a{color:#A9C0B8}
.crumb b{color:var(--gold-l)}
.ph+section{padding-top:112px}

/* credentials: a quiet ruled row */
.creds{padding-bottom:0}
.creds .wrap{gap:0}
.cred{background:none;border-radius:0;padding:4px 28px;border-left:1px solid var(--line)}
.cred:first-child{padding-left:0;border-left:0}
.cred span{background:none;color:var(--gold);width:auto;height:auto;margin-bottom:18px;justify-content:start}
.cred span .ic{width:30px;height:30px;stroke-width:1.4}
.cred h3{font-size:18px;margin-bottom:8px}
.cred p{font-size:15px;line-height:1.55}

/* services: cards cut like paint chips, photo as the colour, name on the label */
.sec-head{margin-bottom:60px}
.card{border:0;border-radius:6px;padding:10px 10px 30px;background:#fff;box-shadow:0 0 0 1px var(--line),0 30px 50px -36px rgba(16,32,28,.45)}
.card .im{height:330px;border-radius:3px;margin-bottom:28px}
.card h3{font-size:30px;padding:0 16px;margin-bottom:16px}
.card ul{padding:0 16px}
.card li{border-top:1px solid var(--line);padding:11px 0;margin:0}
.card li .ic{color:var(--gold)}
.card>a{display:inline-block;margin:22px 16px 0;color:var(--green);font-weight:600;border-bottom:1.5px solid var(--gold);padding-bottom:3px}

/* about */
.about{background:var(--soft)}
.duo div{border-radius:6px}
.checks li span{background:var(--green)}
.nums{border-color:var(--line)}
.nums b{font-family:var(--serif);font-weight:500;color:var(--green);font-size:46px}

/* colour consultation: a real fan deck */
.colours .chips{display:block;position:relative;height:300px;margin:44px 0 20px;max-width:400px}
.colours .chip{position:absolute;left:50%;bottom:0;width:104px;height:270px;margin-left:-52px;padding:6px;border:0;border-radius:8px;background:#fff;box-shadow:0 0 0 1px var(--line),0 16px 30px -16px rgba(16,32,28,.5);display:flex;flex-direction:column;align-items:stretch;gap:8px;font-size:12.5px;text-align:center;font-weight:600;line-height:1.25;transform-origin:50% 96%;transform:rotate(calc((var(--i) - 2.5)*17deg))!important;transition:transform .3s}
.colours .chip i{flex:1;width:auto;height:auto;border-radius:4px;margin:0;order:2}
.colours .chip:nth-child(1){--i:0}.colours .chip:nth-child(2){--i:1}.colours .chip:nth-child(3){--i:2}.colours .chip:nth-child(4){--i:3}.colours .chip:nth-child(5){--i:4}.colours .chip:nth-child(6){--i:5}
.colours .chips::after{content:"";position:absolute;left:50%;bottom:8px;width:12px;height:12px;margin-left:-6px;border-radius:50%;background:var(--gold);box-shadow:0 0 0 3px #fff,0 2px 6px rgba(0,0,0,.4);z-index:3}
.colours .chips:hover .chip{transform:rotate(calc((var(--i) - 2.5)*20deg))!important}
.room{border-radius:6px}
.roomtag{border-radius:4px}

/* what we offer: charcoal wall */
.process{background:var(--ink);color:#A8B5B0}
.process+section,.process+div+section{padding-top:136px}
.process+div{display:none}
.steps.three{gap:0}
.step{background:none;border:0;border-top:1px solid rgba(255,255,255,.18);border-radius:0;padding:30px 36px 0 0;position:relative}
.step::before{content:"";position:absolute;left:0;top:-1.5px;width:56px;height:2px;background:var(--gold)}
.step b{display:none}
.step h3{font-size:28px;margin-bottom:14px}
.step p{font-size:15.5px;max-width:320px}

/* projects */
.pim{border-radius:4px;overflow:hidden}
.pim img{transition:transform .6s}
article:hover .pim img{transform:scale(1.04)}
article h3{font-size:25px;margin-top:20px}
.filters button{border-radius:4px;border-width:1px}
.filters button.on{background:var(--green);border-color:var(--green)}
.srow .im,.banner{border-radius:6px}

/* quote */
.panel{background:var(--green);border-radius:8px;color:#C9D8D2}
.panel h2{font-size:54px}
.info span{background:rgba(255,255,255,.1);color:var(--gold-l)}
.form{border-radius:6px}
.form .h3{font-size:28px}
.form .wpforms-field input[type=text],.form .wpforms-field input[type=email],.form .wpforms-field input[type=number],.form .wpforms-field input[type=tel],.form .wpforms-field textarea{border-radius:4px!important}
.form button.wpforms-submit{background:var(--green)!important;border-radius:4px!important;box-shadow:none}
.form button.wpforms-submit:hover{background:var(--green-d)!important}
.hours,.map{border-radius:6px}
.hours{background:var(--soft)}

/* footer */
footer{background:var(--ink);color:#93A19C;border:0;padding:56px 0 22px;position:relative;font-size:14.5px;margin-top:30px}
.fg{grid-template-columns:1.5fr 1fr .8fr 1.2fr;gap:32px}
footer .fg .brand{color:#fff}
footer .brand img{background:#fff;border-radius:6px;padding:4px;height:46px}
.fg p{margin-top:12px;max-width:290px;line-height:1.55}
.fg .fh{color:var(--gold-l);margin:6px 0 10px;font-size:14px;font-weight:500}
.fg li{padding:3px 0}
.fg a{color:inherit}
.fg a:hover{color:#fff}
.legal{border-top:1px solid rgba(255,255,255,.12);margin-top:32px;padding-top:18px;font-size:13px;color:#7C8A85}

@media (max-width:1100px){
  section{padding:84px 0}
  h2,.panel h2{font-size:44px}
  .nav ul{top:100%}
  .nav-r>span{display:flex}
  .nav li a{border:0}
  .hero{padding:52px 0 48px}
  .hero .hero-top{grid-template-columns:1fr;margin-bottom:40px}
  .hero h1{font-size:64px}
  .roll{height:420px;margin-right:84px}
  .roller::before{width:38px;height:120px}
  .roller::after{left:calc(100% + 26px);top:calc(50% + 110px);height:110px}
  .hero .trust{margin-right:0}
  .hero .trust b{font-size:38px}
  .ph h1{font-size:56px}
  .creds .wrap{gap:36px 0}
  .cred:nth-child(odd){padding-left:0;border-left:0}
  .cards .card:nth-child(3):last-child{grid-column:1/-1}
  .steps.three{gap:36px}
  .fg{grid-template-columns:1fr 1fr 1fr;gap:28px}
  .fg>div:first-child{grid-column:1/-1}
}
@media (max-width:680px){
  section{padding:64px 0}
  h2,.srow h2,.panel h2{font-size:36px}
  .nav .wrap{height:60px}
  .nav-r>span{display:none}
  body{padding-bottom:62px}
  .callbar{display:grid;grid-template-columns:1fr 1fr;position:fixed;left:0;right:0;bottom:0;z-index:60;background:var(--ink);box-shadow:0 -10px 30px -12px rgba(0,0,0,.45);padding-bottom:env(safe-area-inset-bottom)}
  .callbar a{display:flex;align-items:center;justify-content:center;gap:9px;height:62px;color:#fff;font-weight:600;font-size:16px}
  .callbar a:first-child{background:var(--gold);color:var(--ink)}
  .callbar .ic{width:19px;height:19px}
  .brand{font-size:20px;gap:10px}
  .brand img{height:38px}
  .menu-btn{width:42px;height:42px;border-radius:4px}
  .hero{padding:36px 0 40px}
  .hero h1{font-size:44px}
  .hero h1 .pill{margin-bottom:18px;font-size:14px}
  .hero .hero-top{margin-bottom:32px}
  .roll{height:260px;margin-right:0}
  .roller{display:none}
  .hero .trust{padding-top:36px}
  .hero .trust b{font-size:34px}
  .hero .trust div+div{border:0}
  .hero+section,.ph+section{padding-top:76px}
  .ph{padding:36px 0 48px}
  .ph h1{font-size:42px}
  .cred,.cred:nth-child(odd){padding:0;border:0}
  .card .im{height:240px}
  .colours .chips{height:250px;margin:36px auto 16px;max-width:330px}
  .colours .chip{width:86px;height:220px;margin-left:-43px;font-size:11.5px}
  .process+section,.process+div+section{padding-top:92px}
  .step{padding-right:0}
  .panel{border-radius:6px}
  footer{padding:44px 0 20px}
  .fg{grid-template-columns:1fr 1fr;gap:22px 16px}
  .fg>div:first-child,.fg>div:last-child{grid-column:1/-1}
  .fg>div:last-child ul{display:flex;flex-wrap:wrap;gap:2px 18px}
  .legal{margin-top:22px;gap:4px}
}
@media (prefers-reduced-motion:reduce){.roll-in,.roller{animation:none}.pim img,.colours .chip{transition:none}}
'''
for k, v in V.items():
    CSS = CSS.replace('__%s__' % k, v)
open(os.path.join(HERE, 'paint.css'), 'w').write(CSS)
