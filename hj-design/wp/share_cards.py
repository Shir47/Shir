"""Link preview cards (1200x630) for every HJ Painting page.

Usage: python3 share_cards.py <dir with photos and logo.png>
Writes out/share/<key>.html; render_share.js turns them into JPG files.
"""
import base64
import os
import sys

SRC = sys.argv[1]
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'out', 'share')
os.makedirs(OUT, exist_ok=True)
HERE = os.path.dirname(os.path.abspath(__file__))


def b64(path, mime):
    with open(path, 'rb') as f:
        return 'data:%s;base64,%s' % (mime, base64.b64encode(f.read()).decode())


FONT = b64(os.path.join(HERE, 'out', 'plus-jakarta-sans.woff2'), 'font/woff2')
LOGO = b64(os.path.join(SRC, 'logo.png'), 'image/png')

# key: (small label, headline with [word] marked for the paint stroke, photo, photo focus)
CARDS = {
    'home': ('Licensed painters in Adelaide', 'A fresh coat changes [everything.]', 'IMG-20240918-WA0054.jpg', '50% 40%'),
    'services': ('Painting services in Adelaide', 'Every space, [painted properly.]', 'IMG-20240918-WA0044.jpg', '50% 45%'),
    'projects': ('Recent projects in Adelaide', 'See our [latest work.]', 'IMG-20240918-WA0042.jpg', '50% 50%'),
    'about': ('About HJ Painting', '15+ years of [careful painting.]', 'wall1.jpg', '50% 50%'),
    'contact': ('Free quotes in Adelaide', 'Get your [free quote.]', 'IMG-20240918-WA0050.jpg', '50% 60%'),
    'residential': ('Residential painting in Adelaide', 'Homes that feel [brand new.]', 'IMG-20240918-WA0055.jpg', '50% 50%'),
    'commercial': ('Commercial painting in Adelaide', 'Workplaces that [look sharp.]', 'IMG-20240918-WA0012.jpg', '50% 45%'),
    'interior': ('Interior painting in Adelaide', 'Walls, ceilings and [trims.]', 'IMG-20240918-WA0050.jpg', '50% 45%'),
    'exterior': ('Exterior painting in Adelaide', 'Built to handle [the weather.]', 'IMG-20240918-WA0054.jpg', '50% 40%'),
    'faq': ('Common questions', 'Painting questions, [answered.]', 'wall1.jpg', '50% 50%'),
}

CSS = """
@font-face{font-family:J;src:url(@FONT@) format('woff2');font-weight:400 800}
*{box-sizing:border-box;margin:0;padding:0}
body{width:1200px;height:630px;overflow:hidden;font-family:J,sans-serif;background:#2F5BEA;color:#fff;position:relative}
.glow{position:absolute;inset:0;background:radial-gradient(900px 600px at 0% 0%,#4B74FF 0%,transparent 60%),radial-gradient(700px 500px at 100% 100%,#1E3FB8 0%,transparent 65%)}
.drips{position:absolute;top:0;right:54px;display:flex;gap:14px}
.drips i{display:block;width:34px;border-radius:0 0 17px 17px}
.left{position:absolute;left:64px;top:56px;width:610px;height:518px;display:flex;flex-direction:column}
.brand{display:flex;align-items:center;gap:16px;font-weight:700;font-size:27px;letter-spacing:-.02em}
.brand span{width:64px;height:64px;border-radius:18px;background:#fff;display:grid;place-items:center}
.brand img{height:50px}
.label{margin-top:54px;display:inline-flex;align-self:flex-start;align-items:center;gap:10px;background:rgba(255,255,255,.14);border:1.5px solid rgba(255,255,255,.28);padding:9px 18px;border-radius:999px;font-weight:600;font-size:20px}
.label i{width:10px;height:10px;border-radius:50%;background:#F6C445}
h1{margin-top:22px;font-weight:700;font-size:@SIZE@px;line-height:1.12;letter-spacing:-.04em}
h1 b{font-weight:700;position:relative;white-space:nowrap;color:#0F172A;z-index:0}
h1 b::before{content:"";position:absolute;z-index:-1;left:-14px;right:-16px;top:6px;bottom:-2px;background:#F6C445;border-radius:14px 22px 16px 26px/20px 14px 24px 16px;transform:rotate(-1.4deg)}
.foot{margin-top:auto;display:flex;align-items:center;gap:14px;font-weight:600;font-size:23px}
.foot .call{background:#F28C28;color:#fff;padding:13px 24px;border-radius:999px;font-weight:700;box-shadow:0 14px 30px -12px rgba(0,0,0,.5)}
.foot .url{opacity:.92}
.foot .dot{width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,.6)}
.photo{position:absolute;right:64px;top:92px;width:410px;height:446px;border-radius:34px;overflow:hidden;transform:rotate(3deg);box-shadow:0 40px 70px -30px rgba(8,20,70,.85);border:8px solid #fff;background:#fff}
.photo img{width:100%;height:100%;object-fit:cover;border-radius:24px;display:block}
.fan{position:absolute;right:392px;top:404px;display:flex;transform:rotate(-8deg)}
.fan i{width:46px;height:124px;border-radius:12px;border:4px solid #fff;margin-left:-14px;box-shadow:0 14px 24px -12px rgba(8,20,70,.7)}
.fan i:nth-child(1){transform:rotate(-14deg) translateY(8px)}
.fan i:nth-child(2){transform:rotate(-5deg)}
.fan i:nth-child(3){transform:rotate(5deg)}
.fan i:nth-child(4){transform:rotate(14deg) translateY(8px)}
.badge{position:absolute;right:40px;top:468px;background:#fff;color:#0F172A;border-radius:20px;padding:14px 20px;font-weight:700;font-size:19px;line-height:1.2;box-shadow:0 24px 40px -18px rgba(8,20,70,.8);transform:rotate(-3deg)}
.badge small{display:block;font-weight:600;font-size:15px;color:#475069}
"""

HTML = """<!doctype html><html><head><meta charset="utf-8"><style>%s</style></head><body>
<div class="glow"></div>
<div class="drips"><i style="height:74px;background:#F6C445"></i><i style="height:118px;background:#F28C28"></i><i style="height:52px;background:#fff"></i></div>
<div class="left">
<div class="brand"><span><img src="%s" alt=""></span>HJ Painting</div>
<div class="label"><i></i>%s</div>
<h1>%s</h1>
<div class="foot"><span class="call">Call 0470 531 245</span><span class="dot"></span><span class="url">hjpainting.com.au</span></div>
</div>
<div class="photo"><img src="%s" style="object-position:%s" alt=""></div>
<div class="fan"><i style="background:#F3EFE7"></i><i style="background:#F6C445"></i><i style="background:#F28C28"></i><i style="background:#17443F"></i></div>
<div class="badge">Free quotes<small>Licensed and insured</small></div>
</body></html>"""

for key, (label, head, photo, focus) in CARDS.items():
    plain = head.replace('[', '').replace(']', '')
    lines = [x.strip() for x in head.replace(']', '').split('[')]
    size = 78 if max(len(x) for x in lines) <= 15 and len(lines[0]) <= 15 else 68
    head_html = head.replace('[', '<br><b>').replace(']', '</b>')
    css = CSS.replace('@FONT@', FONT).replace('@SIZE@', str(size))
    html = HTML % (css, LOGO, label, head_html, b64(os.path.join(SRC, photo), 'image/jpeg'), focus)
    with open(os.path.join(OUT, key + '.html'), 'w', encoding='utf8') as f:
        f.write(html)
print('wrote', len(CARDS), 'cards to', OUT)
