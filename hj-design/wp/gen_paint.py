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
         sg=stroke('#2E9C8F', .4), sblue=stroke('#DCE6FF'),
         dripc="url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 360 56' width='360' height='56'%3E%3Cpath fill='%23FBF8F2' d='M0 0H360V8C346 8 349 40 336 40S324 10 306 10 292 24 278 24 264 8 242 8 228 54 214 54 202 10 182 10 162 30 148 30 136 8 112 8 100 20 86 20 74 8 52 8 40 36 28 36 16 8 0 8Z'/%3E%3C/svg%3E\")",
         roll=uri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="15" height="6" rx="2"/><path d="M18 6h3v6h-9v3"/><rect x="10.5" y="15" width="3" height="6" rx="1"/></svg>'))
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
  body{padding-bottom:92px}
  .callbar{display:grid;grid-template-columns:1fr 1fr;gap:8px;position:fixed;left:10px;right:10px;bottom:calc(10px + env(safe-area-inset-bottom));z-index:60;padding:8px;background:#fff;border-radius:24px;box-shadow:0 18px 40px -10px rgba(15,23,42,.5),0 0 0 1px rgba(15,23,42,.07)}
  .callbar a{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:17px;line-height:1.2;min-width:0}
  .callbar b{display:block;font-size:15.5px;font-weight:700;white-space:nowrap}
  .callbar small{display:block;font-size:12px;opacity:.9;white-space:nowrap}
  .cb-call{background:var(--blue);color:#fff}
  .cb-quote{background:var(--yellow);color:var(--ink)}
  .cb-ic{width:36px;height:36px;flex:none;border-radius:50%;display:grid;place-items:center;background:rgba(255,255,255,.2)}
  .cb-quote .cb-ic{background:rgba(15,23,42,.1)}
  .cb-quote .cb-ic::before{content:"";width:18px;height:18px;background:currentColor;-webkit-mask:__roll__ center/contain no-repeat;mask:__roll__ center/contain no-repeat}
  .callbar .ic{width:18px;height:18px}
  .cb-call .ic{animation:hjring 4s 2s infinite;transform-origin:50% 50%}
  .cb-open.on::before{content:"";display:inline-block;width:8px;height:8px;border-radius:50%;background:#4ADE80;margin-right:6px}
  .hero .trust b::after{height:12px}
  article:not(.card)::before{width:84px;margin-left:-42px}
}
@media (prefers-reduced-motion:reduce){.brush::before{animation:none}}
/* ---- roller paints the hero photo in ---- */
.hero-art .ba.big::after{content:"";position:absolute;inset:0;z-index:5;background:#F3EFE7;animation:hjcover 1.7s 4s cubic-bezier(.65,0,.35,1) both;pointer-events:none}
.roller{position:absolute;top:-14px;bottom:-14px;left:0;width:46px;margin-left:-46px;border-radius:23px;z-index:6;pointer-events:none;background:linear-gradient(90deg,#1E44C9,#2F5BEA 30%,#7F9BF7 58%,#2F5BEA 80%,#1E44C9);box-shadow:10px 0 26px -8px rgba(15,23,42,.45);animation:hjroller 1.7s 4s cubic-bezier(.65,0,.35,1) both}
.hero-art.rolled .ba.big::after{animation-name:hjcover2;animation-delay:.2s}
.hero-art.rolled .roller{animation-name:hjroller2;animation-delay:.2s}
@keyframes hjcover2{0%{clip-path:inset(0 0 0 0)}88%,100%{clip-path:inset(0 0 0 100%)}}
@keyframes hjroller2{0%{left:0;opacity:1}88%{left:100%;opacity:1}100%{left:100%;opacity:0;visibility:hidden}}
.roller::before{content:"";position:absolute;right:100%;top:50%;width:64px;height:8px;margin-top:-4px;background:#94A3B8;border-radius:4px 0 0 4px}
.roller::after{content:"";position:absolute;right:calc(100% + 58px);top:50%;width:120px;height:28px;margin-top:-14px;border-radius:14px;background:linear-gradient(#F7A54A,#F28C28 55%,#D97514)}
@keyframes hjcover{0%{clip-path:inset(0 0 0 0)}88%,100%{clip-path:inset(0 0 0 100%)}}
@keyframes hjroller{0%{left:0;opacity:1}88%{left:100%;opacity:1}100%{left:100%;opacity:0;visibility:hidden}}

/* ---- pick-your-colour room ---- */
.colours button.chip{font:inherit;font-weight:600;color:var(--ink);text-align:left;cursor:pointer;width:100%;-webkit-appearance:none;appearance:none}
.colours .chip i{border:1px solid rgba(15,23,42,.08)}
.colours .chip.on{border-color:var(--blue);box-shadow:0 0 0 3px var(--blue-soft),0 14px 26px -18px rgba(15,23,42,.4)}
.paint-room{background:var(--wall);box-shadow:0 30px 60px -30px rgba(15,23,42,.45)}
.paint-room svg{position:absolute;inset:0;width:100%;height:100%;display:block}
.paint-room .wall,.paint-room .can{fill:var(--wall)}
.paint-room .can{transition:fill .5s}
.paint-room .wall-new{fill:var(--wall);transform:scaleX(0);transform-origin:0 0;transform-box:fill-box}
.paint-room .wall-new.go{transform:scaleX(1);transition:transform .6s cubic-bezier(.6,0,.3,1)}
.paint-room .roomtag{box-shadow:0 12px 28px -12px rgba(15,23,42,.4)}
.paint-room .roomtag i{background:var(--wall);border:1px solid rgba(15,23,42,.1);transition:background .5s}

/* ---- drips and a paint-roller quote button ---- */
.about::after{top:calc(100% - 1px);height:56px;-webkit-mask:none;mask:none;background:__dripc__ left top/360px 56px repeat-x}
.about+section{padding-top:150px}
.btn-blue{position:relative}
.btn-blue::after{content:"";position:absolute;left:22%;top:calc(100% - 3px);width:9px;height:16px;border-radius:0 0 6px 6px;background:var(--blue);box-shadow:26px 0 0 0 var(--blue);clip-path:inset(0 -40px 0 0);transform:scaleY(0);transform-origin:50% 0;transition:transform .35s cubic-bezier(.3,1.4,.5,1);pointer-events:none}
.btn-blue:hover::after,.btn-blue:focus-visible::after{transform:scaleY(1)}
.nav .btn-blue::before,.form .btn::before{content:"";width:18px;height:18px;margin-right:9px;flex:none;background:currentColor;-webkit-mask:__roll__ center/contain no-repeat;mask:__roll__ center/contain no-repeat}
@media (max-width:1100px){
  .colours .wrap{gap:22px}
  .colours .wrap>div:first-child{display:contents}
  .colours h2{order:1;margin:0}.colours p{order:2;margin:0}.colours .wrap>.room{order:3}.colours .chips{order:4;margin:0}.colours .btn{order:5;margin:6px 0 0;justify-self:start}
}
@media (prefers-reduced-motion:reduce){.hero-art .ba.big::after,.roller{display:none}.paint-room .wall-new.go{transition:none}.btn-blue::after{transition:none}}
/* ---- hero: quick quote card, call back, open-now note, trust ticks ---- */
.hero-top{grid-template-columns:1fr 430px;gap:72px;align-items:center}
.hero-top>div:first-child>p{margin:24px 0 26px;max-width:540px}
.open-note{display:flex;align-items:center;gap:9px;font-size:14.5px;margin:16px 0 0!important;color:var(--text);max-width:none!important}
.open-note i{width:10px;height:10px;border-radius:50%;background:#94A3B8;flex:none}
.open-note.open{color:#166534;font-weight:600}
.open-note.open i{background:#16A34A;box-shadow:0 0 0 0 rgba(22,163,74,.5);animation:hjpulse 1.8s infinite}
.open-note.closed i{background:var(--orange)}
@keyframes hjring{0%,8%,100%{transform:rotate(0)}1%,5%{transform:rotate(-16deg)}3%,7%{transform:rotate(16deg)}}
@keyframes hjpulse{70%{box-shadow:0 0 0 9px rgba(22,163,74,0)}100%{box-shadow:0 0 0 0 rgba(22,163,74,0)}}
.ticks{list-style:none;display:flex;flex-wrap:wrap;gap:8px 20px;margin:18px 0 0;padding:0}
.ticks li{display:flex;align-items:center;gap:8px;font-size:14.5px;font-weight:600;color:var(--ink)}
.ticks .ic{width:20px;height:20px;padding:4px;border-radius:50%;background:#DCFCE7;color:#166534;stroke-width:3}
.qq{position:relative;padding:22px 24px 20px;border:1px solid var(--line);box-shadow:0 30px 60px -28px rgba(15,23,42,.35);scroll-margin-top:90px}
.qq::before{content:"";position:absolute;top:-13px;left:50%;width:110px;height:28px;margin-left:-55px;background:rgba(240,221,160,.95);box-shadow:0 2px 5px rgba(15,23,42,.18);transform:rotate(-2.5deg);clip-path:polygon(0 12%,4% 0,8% 14%,12% 2%,16% 12%,100% 0,97% 30%,100% 55%,96% 80%,100% 100%,84% 90%,80% 100%,76% 88%,0 100%,3% 70%,0 45%,3% 28%)}
.qq-tabs{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:4px;background:var(--soft);border-radius:999px;margin-bottom:14px}
.qq-tabs button{font:600 15px/1.4 inherit;font-family:inherit;color:var(--text);background:none;border:0;border-radius:999px;padding:10px 8px;cursor:pointer}
.qq-tabs button.on{background:#fff;color:var(--ink);box-shadow:0 4px 12px -4px rgba(15,23,42,.25)}

.qq .h3{margin:4px 0 6px}
.qq-lead{font-size:14.5px!important;margin:0 0 12px!important;max-width:none!important;color:var(--text)}
.qq-foot{font-size:12.5px!important;margin:10px 0 0!important;text-align:center;max-width:none!important}
.qq .wpforms-field{padding:0 0 10px!important}
.qq .wpforms-field input[type=text],.form .wpforms-field select{width:100%!important;max-width:100%!important;height:48px!important;border:1px solid var(--line)!important;border-radius:12px!important;padding:0 14px!important;font:inherit!important;font-size:15.5px!important;color:var(--ink)!important;background-color:#fff!important}
.form .wpforms-field select:focus{border-color:var(--blue)!important;outline:0}
.qq button.wpforms-submit{background:var(--blue)!important;box-shadow:0 10px 24px -10px rgba(47,91,234,.7)!important}
.qq .wpforms-confirmation-container-full{background:#DCFCE7!important;border:0!important;border-radius:14px!important;color:#166534!important;margin:0!important;padding:16px!important}
.qq .wpforms-confirmation-container-full p{margin:0!important;font-size:15px!important;color:inherit!important}
@media (max-width:1100px){.hero-top{grid-template-columns:1fr;gap:32px}.qq{max-width:520px}}
@media (max-width:680px){.qq{padding:20px 16px 16px}.hero-top>div:first-child>p{margin:18px 0 22px}}
@media (prefers-reduced-motion:reduce){.open-note.open i,.cb-call .ic{animation:none}}
/* ---- common questions, service pages ---- */
.faq{display:grid;gap:12px;max-width:880px}
.faq details{border:1px solid var(--line);border-radius:18px;background:#fff;padding:0 22px;transition:box-shadow .2s}
.faq details[open]{box-shadow:0 20px 40px -28px rgba(15,23,42,.4)}
.faq summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:16px;padding:20px 0;font-weight:600;font-size:17.5px;color:var(--ink)}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"+";width:32px;height:32px;flex:none;border-radius:50%;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;font-size:22px;font-weight:500;line-height:1;transition:transform .2s,background .2s}
.faq details[open] summary::after{transform:rotate(45deg);background:var(--yellow);color:var(--ink)}
.faq p{margin:0 0 22px;max-width:700px}
.faqs.first{padding-top:72px}
.cta-row{display:flex;flex-wrap:wrap;gap:12px}
.crumb a:hover{color:var(--blue)}
@media (max-width:680px){.faq summary{font-size:16px;padding:16px 0}.faq details{padding:0 16px}.cta-row .btn{width:100%}}
"""
for k, v in V.items():
    CSS = CSS.replace('__%s__' % k, v)
open(os.path.join(HERE, 'paint.css'), 'w').write(open(os.path.join(HERE, 'paint_base.css')).read() + CSS)
