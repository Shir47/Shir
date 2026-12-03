"""Generates paint.css: the colourful painter look (paint_base.css) plus brushed edges, tape, strokes and call buttons."""
import random, os
HERE = os.path.dirname(os.path.abspath(__file__))

def uri(svg):
    return 'url("data:image/svg+xml,' + svg.replace('#', '%23').replace('"', "'").replace('<', '%3C').replace('>', '%3E') + '")'

STROKE = "M6 24c28-10 70-14 112-12 52 2 118-8 176 1 6 5 5 12 0 18 4 5 4 11-1 16-58 8-128 2-190 6-34 2-68 5-95-1-6-5-6-12-1-17-5-3-5-8-1-11z"
def stroke(c, op=1):
    return uri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 60" preserveAspectRatio="none"><path fill="%s" fill-opacity="%s" d="%s"/></svg>' % (c, op, STROKE))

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

V = dict(up=edge_mask(3), down=edge_mask(5, True), sy=stroke('#F6C445'), so=stroke('#F28C28', .55), sb=stroke('#2F5BEA', .28),
         sg=stroke('#2E9C8F', .4), sblue=stroke('#DCE6FF'))
CSS = r"""
/* ---- more paint: painted-on highlight, strokes behind photos, masking tape, brushed edges ---- */
.brush::before{animation:hjpaint 1s cubic-bezier(.6,0,.2,1) .4s both}
@keyframes hjpaint{from{clip-path:inset(0 100% 0 0)}to{clip-path:inset(0 0 0 0)}}

/* call buttons */
.btn-call{gap:10px}
.btn-call .ic{width:19px;height:19px}
.hero .cta{flex-wrap:wrap}
.hero .btn{white-space:nowrap}
.hero .cta-note{font-size:14px;margin:14px 0 0}
.callbar{display:none}

/* numbers sit on a stroke of paint */
.hero .trust b{position:relative;display:table;z-index:0}
.hero .trust b::after{content:"";position:absolute;left:-8px;right:-14px;bottom:3px;height:16px;background:__sy__ center/100% 100% no-repeat;z-index:-1;transform:rotate(-1.5deg)}
.hero .trust div:nth-child(1) b{color:var(--ink)}
.hero .trust div:nth-child(2) b::after{background-image:__so__}
.hero .trust div:nth-child(3) b::after{background-image:__sb__}
.hero .trust div:nth-child(4) b::after{background-image:__sg__}

/* a big stroke of paint behind the photos */
.about .duo{position:relative}
.about .duo::before{content:"";position:absolute;left:-9%;right:-7%;top:24%;height:54%;background:__sy__ center/100% 100% no-repeat;transform:rotate(-8deg)}
.about .duo>div{z-index:1}
.colours .wrap>div:last-child,.colours .room{position:relative}
.colours .wrap{position:relative}
.colours .wrap::after{content:"";position:absolute;right:-70px;bottom:-34px;width:420px;height:150px;background:__sblue__ center/100% 100% no-repeat;transform:rotate(-7deg);z-index:0}
.colours .wrap>*{position:relative;z-index:1}
.srow .im{position:relative;overflow:visible}
.srow .im img{border-radius:inherit;position:relative}
.srow .im::before{content:"";position:absolute;left:-7%;right:-7%;top:30%;height:46%;background:__sy__ center/100% 100% no-repeat;transform:rotate(-7deg)}
.srow:nth-child(even) .im::before{background-image:__sblue__;transform:rotate(6deg)}

/* project photos are taped up like a job board */
.pgrid article,.sec-head+.pgrid article,article:not(.card){position:relative}
article:not(.card)::before{content:"";position:absolute;top:-13px;left:50%;width:104px;height:28px;margin-left:-52px;background:rgba(240,221,160,.92);box-shadow:0 2px 5px rgba(15,23,42,.18);transform:rotate(-3deg);z-index:3;clip-path:polygon(0 12%,4% 0,8% 14%,12% 2%,16% 12%,100% 0,97% 30%,100% 55%,96% 80%,100% 100%,84% 90%,80% 100%,76% 88%,0 100%,3% 70%,0 45%,3% 28%)}
article:not(.card):nth-child(even)::before{transform:rotate(2.5deg);left:38%}
article:not(.card):nth-child(3n)::before{transform:rotate(-1.5deg);left:60%}

/* brushed edges where a painted section starts and stops */
.about,.process{position:relative}
.about::before,.about::after,.process::before,footer::after{content:"";position:absolute;left:0;right:0;height:13px;background:inherit;pointer-events:none;z-index:2}
.about::before,.process::before,footer::after{bottom:calc(100% - 1px);-webkit-mask:__up__ center/100% 100% no-repeat;mask:__up__ center/100% 100% no-repeat}
.about::after{top:calc(100% - 1px);-webkit-mask:__down__ center/100% 100% no-repeat;mask:__down__ center/100% 100% no-repeat}
footer{margin-top:20px}
footer::before{display:none}

@media (max-width:1100px){
  .nav-r>span{display:flex}
  .colours .wrap::after{display:none}
}
@media (max-width:680px){
  .nav-r>span{display:none}
  body{padding-bottom:62px}
  .callbar{display:grid;grid-template-columns:1fr 1fr;position:fixed;left:0;right:0;bottom:0;z-index:60;background:var(--ink);box-shadow:0 -10px 30px -12px rgba(0,0,0,.45);padding-bottom:env(safe-area-inset-bottom)}
  .callbar a{display:flex;align-items:center;justify-content:center;gap:9px;height:62px;color:#fff;font-weight:600;font-size:16px}
  .callbar a:first-child{background:var(--blue)}
  .callbar .ic{width:19px;height:19px}
  .hero .trust b::after{height:12px}
  article:not(.card)::before{width:84px;margin-left:-42px}
}
@media (prefers-reduced-motion:reduce){.brush::before{animation:none}}
"""
for k, v in V.items():
    CSS = CSS.replace('__%s__' % k, v)
open(os.path.join(HERE, 'paint.css'), 'w').write(open(os.path.join(HERE, 'paint_base.css')).read() + CSS)
