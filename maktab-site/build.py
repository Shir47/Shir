#!/usr/bin/env python3
"""Builds the Maktab Alzahra SA website (English and Dari) into ./public.

Run:  python3 build.py
Every piece of text is written once as L("English", "Dari"), so the two languages stay in step.
"""
import os, shutil

ROOT = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(ROOT, "public")
LANG = "en"
LEGAL = "Australian Youths Alliance"
import datetime as _dt
TODAY = _dt.date.today().isoformat()
BASE = "https://maktabalzahra.org.au"
MAPSVG = '<svg viewBox="0 0 700 330" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="700" height="330" fill="#e3ece9"/><g fill="none" stroke="#fff" stroke-width="14" stroke-linecap="round"><path d="M-20 90 L720 140"/><path d="M180 -20 L250 350"/><path d="M460 -20 Q420 160 520 350"/><path d="M-20 250 Q300 200 720 270"/></g><g fill="none" stroke="#f6f9f8" stroke-width="7"><path d="M60 -20 L90 350"/><path d="M-20 180 L720 200"/><path d="M600 -20 L640 350"/><path d="M330 -20 L340 350"/></g><rect x="380" y="20" width="120" height="70" rx="10" fill="#cfe5d6"/><rect x="40" y="210" width="110" height="80" rx="10" fill="#cfe5d6"/><circle cx="350" cy="152" r="34" fill="#0f5a33" opacity=".12"/></svg>'
TEL = "tel:0414012964"
MAP = "https://maps.app.goo.gl/azmZSxwagbFN4vS77"
MAPEMBED = "https://www.google.com/maps?q=20%20Kylie%20Cres%2C%20Ingle%20Farm%20SA%205098&z=16&output=embed"
IG = "https://www.instagram.com/maktab.alzahra.sa/"
YT = "https://www.youtube.com/@MaktabAlzahraSA"
WA = "https://whatsapp.com/channel/0029Vb8WEWSCMY0P63lpM80x"
IG1 = "https://www.instagram.com/maktab.alzahra.sa/p/DdiNljVFKVu/"
IG2 = "https://www.instagram.com/maktab.alzahra.sa/p/DdiRM4GFIWL/"
IG3 = "https://www.instagram.com/maktab.alzahra.sa/reel/DdigeWDB7_8/"


def L(en, fa):
    return fa if LANG == "fa" else en


def ltr(text):
    return f'<bdi dir="ltr">{text}</bdi>'


def phone():
    return L("0414 012 964", ltr("۰۴۱۴ ۰۱۲ ۹۶۴"))


def url(slug=""):
    return f"/{LANG}/{slug}"


def notice(title, text):
    return f'<div class="notice"><div><b>{title}</b><p>{text}</p></div></div>'


NOT_PREMISES = lambda: L("Madinah al-Munawwarah", "مدینه منوره")
DECOR = lambda: ""


HERO_BG = {"About us": "hero-about.webp", "درباره ما": "hero-about.webp", "Quran class registration": "hero-quran.webp", "ثبت نام کلاس قرآن": "hero-quran.webp",
           "Prayer times": "kaaba.webp", "اوقات نماز": "kaaba.webp", "Shia Islamic calendar": "hero-calendar.webp", "تقویم اسلامی شیعی": "hero-calendar.webp",
           "Contact us": "hero-contact.webp", "تماس با ما": "hero-contact.webp", "Islamic religious questions": "sanctuary-courtyard.webp", "پرسش‌های دینی اسلامی": "sanctuary-courtyard.webp",
           "The Fourteen Masoomeen": "shrine-1200.webp", "چهارده معصوم": "shrine-1200.webp"}


def phead(pill, h1, lead, img, cap, extra="", bg=None):
    bg = bg or HERO_BG.get(h1)
    return f'''<header class="phead img"><div class="hero-bg"><img src="{{A}}/{bg or img}" alt=""{' class="mk"' if bg == "hero-makkah.webp" else ''} fetchpriority="high"></div><div class="wrap"><div class="phead-g">
  <div><span class="pill">{pill}</span><h1>{h1}</h1><p class="lead">{lead}</p>{extra}</div>
  <div><div class="ph"><img src="{{A}}/{img}" alt=""{' style="object-position:88% 50%"' if img == "premium-volunteer.webp" else (' style="object-position:50% 100%"' if img == "hero-makkah.webp" else '')}></div>{f'<p class="small" style="text-align:center;margin-top:10px">{cap}</p>' if cap else ''}</div>
</div></div></header>'''


def moments():
    return f'''<div class="moments">
    <a class="mo" href="{IG1}"><div class="im"><img src="{{A}}/quran-photo-report-1.webp" alt=""></div><div class="c"><h4>{L("Quran classes photo report", "گزارش تصویری کلاس‌های قرآن")}</h4><span>{L("View post", "دیدن پست")}</span></div></a>
    <a class="mo" href="{IG2}"><div class="im"><img src="{{A}}/quran-photo-report-2.webp" alt=""></div><div class="c"><h4>{L("Photo report, part 2", "گزارش تصویری، بخش دوم")}</h4><span>{L("View post", "دیدن پست")}</span></div></a>
    <a class="mo reel" href="{IG3}"><div class="im"><img src="{{A}}/quran-reel-cover.webp" alt=""></div><div class="c"><h4>{L("Video report", "گزارش ویدیویی")}</h4><span>{L("Watch", "تماشا")}</span></div></a>
  </div>'''


SKY = {"imsak": "linear-gradient(180deg,#040f2a,#1d3f8a)", "fajr": "linear-gradient(180deg,#2a3f7a,#c98ba0 60%,#f6c79b)",
       "sunrise": "linear-gradient(180deg,#8cc3ea,#ffe2a8)", "dhuhr": "linear-gradient(180deg,#4fa7e0,#cfeefa)",
       "sunset": "linear-gradient(180deg,#5a7fc0,#f39c55)", "maghrib": "linear-gradient(180deg,#22306b,#b0497a 60%,#f39c55)"}


def _ic(body):
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + body + '</svg>'


PICON = {
    "imsak": _ic('<path d="M19 14.5A7.5 7.5 0 0 1 9.5 5a7.5 7.5 0 1 0 9.5 9.5z" fill="currentColor" fill-opacity=".25"/><path d="M17 3.5v3M15.5 5h3"/>'),
    "fajr": _ic('<path d="M2.5 18h19"/><path d="M7.5 18a4.5 4.5 0 0 1 9 0" stroke-dasharray="1.6 2.6"/><path d="M12 9.5v-2M5.6 12.6 4.2 11.2M18.4 12.6l1.4-1.4" opacity=".7"/><path d="M5.5 21h13" opacity=".5"/>'),
    "sunrise": _ic('<path d="M2.5 18h19"/><path d="M7.5 18a4.5 4.5 0 0 1 9 0" fill="currentColor" fill-opacity=".3"/><path d="M12 10V3.5M9.3 6.2 12 3.5l2.7 2.7"/><path d="M4.5 13.5 3 12M19.5 13.5 21 12"/>'),
    "dhuhr": _ic('<circle cx="12" cy="12" r="4.2" fill="currentColor" fill-opacity=".3"/><path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M5.3 5.3 7 7M17 17l1.7 1.7M18.7 5.3 17 7M7 17l-1.7 1.7"/>'),
    "sunset": _ic('<path d="M2.5 18h19"/><path d="M7.5 18a4.5 4.5 0 0 1 9 0" fill="currentColor" fill-opacity=".3"/><path d="M12 3.5V10M9.3 7.3 12 10l2.7-2.7"/><path d="M4.5 13.5 3 12M19.5 13.5 21 12"/>'),
    "maghrib": _ic('<path d="M2.5 18.5h19"/><path d="M8.5 21.5h7" opacity=".5"/><path d="M16.2 11.6A5.2 5.2 0 0 1 10 5a5.2 5.2 0 1 0 6.2 6.6z" fill="currentColor" fill-opacity=".25"/><path d="M17.5 4.5v2.4M16.3 5.7h2.4"/>'),
}


def picon(k):
    return f'<i class="pi" style="background:{SKY[k]}">{PICON[k]}</i>'


def pnames():
    return {"imsak": L("Imsak", "امساک"), "fajr": L("Fajr", "صبح"), "sunrise": L("Sunrise", "طلوع آفتاب"),
            "dhuhr": L("Dhuhr", "ظهر"), "sunset": L("Sunset", "غروب آفتاب"), "maghrib": L("Maghrib", "مغرب")}


def prayer_strip():
    names = pnames()
    cells = "".join(f'<div class="pt">{picon(k)}<div><span>{names[k]}</span><b data-pray="{k}">--:--</b></div></div>' for k in SKY)
    return f'''<div class="wrap"><div class="card pray">
  <div class="t0"><b>{L("Prayer times <br>in Adelaide", "اوقات نماز <br>در ادلاید")}</b><span data-today></span></div>
  {cells}
  <div class="hij"><div class="ar" data-hijri-ar></div><span data-hijri></span></div>
</div></div>'''


def steps_card():
    return f'''<div class="card steps"><h3>{L("Your path to Quran classes", "مسیر شما به کلاس‌های قرآن")}</h3>
      <div class="step" style="margin-top:8px"><i>{L("1", "۱")}</i><div><h4>{L("Read the class information", "معلومات کلاس را بخوانید")}</h4><p>{L("Check the class notice and the materials list before you plan your visit.", "پیش از آمدن، اطلاعیه کلاس و فهرست لوازم را ببینید.")}</p></div></div>
      <div class="step"><i>{L("2", "۲")}</i><div><h4>{L("Register online", "آنلاین ثبت نام کنید")}</h4><p>{L("Fill in the short form for each student. It takes a few minutes.", "برای هر شاگرد فورم کوتاه را پر کنید. چند دقیقه وقت می‌گیرد.")} <a class="textlink" href="/portal/?p=register&amp;lang={LANG}">{L("Open the form", "باز کردن فورم")}</a></p></div></div>
      <div class="step"><i>{L("3", "۳")}</i><div><h4>{L("Wait for approval", "منتظر تأیید بمانید")}</h4><p>{L("Maktab staff check every registration. Once it is approved, you can sign in to the student portal.", "کارمندان مکتب هر ثبت نام را بررسی می‌کنند. بعد از تأیید، می‌توانید وارد پورتال شاگردان شوید.")}</p></div></div>
    </div>'''


def bring_card():
    items = [L("Whiteboard", "تخته سفید"), L("Markers", "مارکر"), L("Notebooks and pencils", "کتابچه و پنسل"), L("Bag", "بکس"), L("Completed homework sheets", "برگه‌های کار خانگی تکمیل‌شده")]
    return f'''<div class="bring"><h3>{L("What to bring", "چه چیزهایی با خود بیاورید")}</h3>
      <ul>{"".join(f"<li>{i}</li>" for i in items)}</ul>
      <p>{L("Students must bring the required materials to attend class. Students without them will not be permitted to attend.", "شاگردان باید لوازم لازم را با خود بیاورند. شاگردانی که لوازم نداشته باشند اجازه شرکت در کلاس را ندارند.")}</p></div>'''


def facts():
    return f'''<div class="facts">
        <div class="fact"><span>{L("Arrive by", "زمان حضور")}</span><b>{L("9:40 am", "۹:۴۰ صبح")}</b></div>
        <div class="fact"><span>{L("Doors close", "بسته شدن دروازه")}</span><b>{L("10:00 am", "۱۰:۰۰ صبح")}</b></div>
        <div class="fact"><span>{L("Cost", "هزینه")}</span><b>{L("With Maktab ONE, or $100 a month", "با مکتب وان، یا ماهانه ۱۰۰ دالر")}</b></div>
        <div class="fact"><span>{L("Ages", "سن")}</span><b>{L("All ages", "همه سنین")}</b></div>
        <div class="fact w"><div><span>{L("Venue", "مکان")}</span><b>{ltr("20 Kylie Crescent, Ingle Farm")}</b></div><a href="{MAP}">{L("View on map", "دیدن روی نقشه")}</a></div>
      </div>'''


def contact_panel():
    def sv(b):
        return f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{b}</svg>'
    wa = sv('<path d="M12 3a9 9 0 0 0-7.7 13.6L3 21l4.5-1.2A9 9 0 1 0 12 3z"/><path d="M9 8.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 1c-1-.5-2-1.5-2.5-2.5l1-1-1-2z"/>')
    ig = sv('<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.6"/><circle cx="16.6" cy="7.4" r=".8" fill="currentColor"/>')
    yt = sv('<rect x="3" y="6" width="18" height="12" rx="4"/><path d="m10.5 9.5 4 2.5-4 2.5z" fill="currentColor"/>')
    def c(href, icon, name, text, act):
        return f'<a class="jn-c" href="{href}" target="_blank" rel="noopener"><i>{icon}</i><b>{name}</b><small>{text}</small><em>{act}</em></a>'
    return f'''<div class="wrap"><div class="jn">
  <div class="jn-bg" style="background-image:url({{A}}/sanctuary-courtyard.webp)"></div>
  <div class="jn-t"><span class="jn-k">{L("Stay connected", "در ارتباط باشید")}</span>
    <h2>{L("Be part of the Maktab family.", "عضو خانواده مکتب باشید")}</h2>
    <p>{L("Class news, programs for special days, photos and videos. Follow us where you like.", "خبرهای کلاس، برنامه‌های روزهای خاص، عکس‌ها و ویدیوها. هر جا که دوست دارید ما را دنبال کنید.")}</p></div>
  <div class="jn-g">
    {c(WA, wa, L("WhatsApp channel", "کانال واتساپ"), L("Class updates and announcements first", "تازه‌ترین خبرها و اعلان‌های کلاس"), L("Join", "پیوستن"))}
    {c(IG, ig, L("Instagram", "اینستاگرام"), L("Photos from classes and programs", "عکس‌های کلاس‌ها و برنامه‌ها"), L("Follow", "دنبال کنید"))}
    {c(YT, yt, L("YouTube", "یوتیوب"), L("Videos, recitations and reports", "ویدیوها، تلاوت‌ها و گزارش‌ها"), L("Subscribe", "اشتراک"))}
  </div>
</div></div>'''


DRAFT = bool(os.environ.get("MAKTAB_DRAFT"))  # things still waiting for approval


def one_section():
    ck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>'
    cls = [
        L("Weekend Qur'an classes <small>every Saturday and Sunday</small>", "کلاس‌های قرآن آخر هفته <small>هر شنبه و یکشنبه</small>"),
        L("Happy Tuesdays, fun nights", "سه‌شنبه‌های شاد مکتب الزهرا <small>فان نایت</small>"),
        L("Maddahi, eulogy recitation", "آموزش مداحی"),
        L("Qur'an reading <small>beginners (ages 6 to 12) and advanced</small>", "آموزش قرائت قرآن <small>روخوانی (۶ تا ۱۲ سال) و روانخوانی پیشرفته</small>"),
        L("Tajweed <small>recitation skills</small>", "آموزش تجوید <small>فنون تلاوت قرآن</small>"),
        L("Qur'an memorisation (Hifz)", "آموزش حفظ قرآن"),
    ]
    fam = [
        L("Swimming or go-kart tickets <small>twice a year</small>", "بلیط استخر یا کارتینگ <small>دو بار در سال</small>"),
        L("Annual camp", "اردوی سالانه <small>کمپ تفریحی</small>"),
        L("Jashn-e-Taklif <small>once a year</small>", "جشن تکلیف <small>یک‌بار در سال</small>"),
        L("Religious and Qur'anic talent discovery", "کشف استعدادهای دینی و قرآنی"),
        L("Family guidance for raising children", "رهنمایی خانواده برای تربیت فرزندان"),
    ]
    par = [
        L("Positive parenting <small>building confidence and kindness</small>", "فرزندپروری مثبت <small>تقویت اعتمادبه‌نفس و مهربانی</small>"),
        L("Children in the digital world <small>smart and safe use of technology</small>", "فرزندان در دنیای دیجیتال <small>استفاده هوشمند و امن از فناوری</small>"),
        L("Faith and Islamic identity <small>Islamic values in a Western society</small>", "ایمان و هویت اسلامی <small>پرورش ارزش‌های اسلامی در جامعه غربی</small>"),
        L("Understanding teenagers <small>better communication with your children</small>", "شناخت و همراهی با نوجوانان <small>ارتباط بهتر و مؤثرتر با فرزندان</small>"),
    ]
    ul = lambda xs: "<ul>" + "".join(f"<li><i>{ck}</i><span>{x}</span></li>" for x in xs) + "</ul>"
    return f"""<section class="one" id="one"><div class="wrap">
  <div class="one-top">
    <div>
      <span class="pill gr">{L("Maktab ONE membership", "عضویت مکتب وان")}</span>
      <h2>{L("Everything your family needs, in one membership.", "هر آنچه خانواده شما نیاز دارد، در یک عضویت")}</h2>
      <p class="lead">{L("All classes are included. There are no extra tuition fees.", "تمام کلاس‌ها شامل است. هیچ فیس اضافی ندارد.")}</p>
    </div>
    <div class="one-ph"><img src="{{A}}/one-family.webp" alt="" loading="lazy" width="800" height="383"></div>
  </div>
  <div class="one-g">
    <div class="one-c"><b class="one-n">01</b><h3>{L("Classes for children", "کلاس‌های کودکان")}</h3>{ul(cls)}</div>
    <div class="one-c"><b class="one-n">02</b><h3>{L("Family benefits", "امتیازهای خانواده")}</h3>{ul(fam)}</div>
    <div class="one-c"><b class="one-n">03</b><h3>{L("Workshops for parents", "کارگاه‌های اختصاصی برای والدین")}</h3>{ul(par)}</div>
  </div>
  <div class="one-bar">
    <div class="one-bp"><span>{L("From", "از")}</span><b>{L("$30", ltr("$30"))}</b><em>{L("a week<br>per family", "در هفته<br>برای هر خانواده")}</em></div>
    <div class="one-bx"><div><b>{L("2 children", "دو فرزند")}</b>{L("$40 a week", "۴۰ دالر در هفته")}</div><div><b>{L("3 children", "سه فرزند")}</b>{L("$50 a week", "۵۰ دالر در هفته")}</div><div><b>{L("Online classes", "کلاس‌های آنلاین")}</b>{L("optional, 2 sessions a week, +$30 a month", "اختیاری، ۲ جلسه در هفته، ۳۰ دالر بیشتر در ماه")}</div></div>
    <a class="btn one-b" href="{url("membership/")}">{L("Join Maktab ONE", "به مکتب وان بپیوندید")}</a>
  </div>
  <p class="one-q">{L("An investment in your child's faith, character, confidence and future.", "سرمایه‌گذاری برای ایمان، شخصیت، اعتمادبه‌نفس و آینده فرزند شما")}</p>
  <p class="one-sh">{share_btn("btn b2")}</p>
</div></section>"""


def one_incl():
    def sv(b):
        return f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{b}</svg>'
    rows = [
        ('<path d="M4 5.5C6.5 4 9.5 4 12 6c2.5-2 5.5-2 8-.5V19c-2.5-1.5-5.5-1.5-8 .5-2.5-2-5.5-2-8-.5z"/><path d="M12 6v13.5"/>', L("All classes included", "تمام کلاس‌ها شامل است"), L("Weekend Qur'an classes, Happy Tuesdays, Maddahi, Qur'an reading, Tajweed and Hifz", "کلاس‌های قرآن آخر هفته، سه‌شنبه‌های شاد، مداحی، قرائت قرآن، تجوید و حفظ")),
        ('<circle cx="9" cy="8" r="3.2"/><path d="M3 19.5c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.8M17.5 14.3c2.1.7 3.5 2.6 3.5 5.2"/>', L("Workshops for parents", "کارگاه‌های اختصاصی برای والدین"), L("Specialist seminars and parenting guidance", "سمینارها و مشاوره‌های تخصصی تربیتی")),
        ('<path d="M3 20 12 5l9 15z"/><path d="M12 20v-5"/>', L("Annual camp", "اردوی سالانه"), L("Once a year", "سالی یک‌بار")),
        ('<path d="M3 16c2 0 2-1.5 4.5-1.5S10 16 12 16s2-1.5 4.5-1.5S19 16 21 16M3 20c2 0 2-1.5 4.5-1.5S10 20 12 20s2-1.5 4.5-1.5S19 20 21 20"/><circle cx="15.5" cy="7" r="2"/><path d="m6 12 4-3.5 3 2.5"/>', L("Swimming or go-kart tickets", "بلیط استخر یا کارتینگ"), L("Twice a year", "سالی دو بار")),
        ('<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M4 14h16M12 10v10M12 10c-3 0-4.5-1.2-4.5-2.8S9.5 4.500 12 10c2.500-5.500 4.500-4.400 4.500-2.800S15 10 12 10z"/>', L("Jashn-e-Taklif", "جشن تکلیف"), L("Once a year", "سالی یک‌بار")),
        ('<path d="m12 4 2.300 4.900 5.200.700-3.800 3.700.900 5.300L12 16.100l-4.600 2.500.900-5.300L4.500 9.600l5.200-.700z"/>', L("Talent discovery", "استعدادیابی قرآنی و دینی"), L("Qur'anic and religious, free for your children", "رایگان برای فرزندان شما")),
    ]
    return "".join(f'<div class="ck-r"><i>{sv(b)}</i><span><b>{t}</b><small>{d}</small></span></div>' for b, t, d in rows)


def one_steps(on):
    names = [L("Choose", "انتخاب"), L("Your details", "معلومات شما"), L("Pay", "پرداخت")]
    num = lambda n: L(str(n), "۱۲۳"[n - 1])
    return '<ol class="stp">' + "".join(f'<li class="{"on" if i + 1 == on else "ok" if i + 1 < on else ""}"><i>{num(i + 1)}</i>{t}</li>' for i, t in enumerate(names)) + '</ol>'


def share_url():
    import urllib.parse
    t = L("Maktab Alzahra SA has a new website. Quran classes, prayer times, programs and Maktab ONE membership:", "مکتب الزهرا وب‌سایت جدید دارد. کلاس‌های قرآن، اوقات نماز، برنامه‌ها و عضویت مکتب وان:") + " " + BASE + "/" + LANG + "/"
    return "https://wa.me/?text=" + urllib.parse.quote(t)


def share_btn(cls="btn b2"):
    wa = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1.300-4.200A8 8 0 1 1 8.400 19z"/><path d="M9 9.500c0 3 2.500 5.500 5.500 5.500l1.200-1.500-2-1-.800.800c-.900-.400-1.700-1.200-2.100-2.100l.800-.800-1-2z"/></svg>'
    return f'<a class="{cls} shr" href="{share_url()}" target="_blank" rel="noopener">{wa}{L("Share", "شریک کنید") if "wlc-s" in cls else L("Share with family", "با خانواده شریک کنید")}</a>'


def welcome():
    bits = "".join(f'<i style="--x:{(i * 37) % 100}%;--d:{(i * 53) % 30 / 10:.1f}s;--r:{(i * 71) % 360}deg;--s:{6 + (i * 13) % 8}px"></i>' for i in range(34))
    stars = "".join(f'<i style="left:{(i * 61) % 100}%;top:{(i * 37 + i * i * 3) % 55}%;--d:{(i * 7) % 30 / 10:.1f}s"></i>' for i in range(26))
    return f'''<div class="wlc" data-wlc hidden role="dialog" aria-modal="true" aria-label="{L("Welcome", "خوش آمدید")}">
  <div class="wlc-bg" aria-hidden="true"><div class="wlc-st">{stars}</div><img class="wlc-top" src="{{A}}/jawad-top.webp" alt=""></div>
  <div class="wlc-c" aria-hidden="true">{bits}</div>
  <img class="wlc-po" src="{{A}}/jawad.webp" alt="{L("Birth of Imam al-Jawad (AS)", "ولادت امام جواد (ع)")}" width="488" height="650">
  <div class="wlc-b"><img src="{{A}}/logo-288.png" alt="" width="72" height="72">
    <span class="wlc-k">{L("Birth of Imam al-Jawad (AS)", "ولادت امام جواد (ع)")}</span>
    <h2>{L("Welcome to the new Maktab Alzahra website", "به وب‌سایت جدید مکتب الزهرا خوش آمدید")}</h2>
    <p class="wlc-sd"><b>{L("Happy Son’s Day", "روز پسر مبارک")}</b><span>{L("to all our sons and families", "به همه پسران و خانواده‌ها")}</span></p>
    <div class="wlc-a"><button type="button" class="btn wlc-go" data-wlc-x>{L("Explore", "دیدن وب‌سایت")}</button>{share_btn("btn wlc-s")}</div>
  </div>
  <button type="button" class="wlc-x" data-wlc-x aria-label="{L("Close", "بستن")}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
</div>'''


def member_band():
    ck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>'
    pts = [L("Free for everyone", "برای همه رایگان"), L("One form for the whole family", "یک فورم برای تمام خانواده"), L("Hear about programs first", "اول شما از برنامه‌ها باخبر شوید")]
    return f'''<section class="mbb"><div class="mbb-bg"><img src="{{A}}/shrine-1200.webp" alt="" loading="lazy"></div><div class="wrap mbb-in">
  <span class="jn-k">{L("Membership", "عضویت")}</span>
  <h2>{L("Become a member of<br>Maktab Alzahra.", "عضو مکتب الزهرا شوید")}</h2>
  <p>{L("Join the families who make the Maktab their community. It is free and takes two minutes.", "به خانواده‌هایی بپیوندید که مکتب را جامعه خود ساخته‌اند. رایگان است و دو دقیقه وقت می‌گیرد.")}</p>
  <ul>{"".join(f"<li><i>{ck}</i>{t}</li>" for t in pts)}</ul>
  <a class="btn mbb-b" href="{url("membership/")}">{L("Become a member", "عضو شوید")}</a>
  <small>{L("Every membership is confirmed by the Maktab.", "هر عضویت توسط مکتب تأیید می‌شود.")}</small>
</div></section>'''


# ---------------------------------------------------------------- pages

def home():
    return welcome() + f'''
<header class="hero full"><div class="hero-bg"><img src="{{A}}/cinematic-shrine.webp" alt="" fetchpriority="high"></div><div class="wrap"><div class="hero-g">
  <div>
    <span class="pill">{L("Membership", "عضویت")}</span>
    <h1 class="one-h">{L("Maktab <em>ONE</em>", "مکتب <em>وان</em>")}</h1>
    <p class="one-t">{L("One choice, a world of opportunities.", "یک انتخاب، یک دنیا فرصت")}</p>
    <p class="lead">{L("With one membership, all classes and family benefits are included.", "با یک عضویت، تمام کلاس‌ها و امتیازهای خانواده شامل است.")}</p>
    <div class="cta"><a class="btn b1" href="{url("membership/")}">{L("Join Maktab ONE", "به مکتب وان بپیوندید")}</a><a class="btn b2 b-only" href="{url("registration/")}#join">{L("Without Maktab ONE", "بدون مکتب وان")}</a></div>
    <div class="trust"><div><b>{L("All classes", "تمام کلاس‌ها")}</b>{L("included", "شامل است")}</div><div><b>{L("No extra", "بدون")}</b>{L("tuition fees", "فیس اضافی")}</div><div><b>{L("Sat and Sun", "شنبه و یکشنبه")}</b>{L("every weekend", "هر آخر هفته")}</div></div>
  </div>
  <div class="hside">
    <div class="card nx"><i class="pi"></i><div><span data-next-name>{L("Next prayer", "نماز بعدی")}</span><b data-next-time>--:--</b></div></div>
    <div class="card fl one-p"><span class="one-pk">{L("Maktab ONE, per family", "مکتب وان، برای هر خانواده")}</span>
      <h4 class="one-ph4">{L("Choose your plan", "پلان خود را انتخاب کنید")}</h4>
      {"".join(f'<a class="one-pl" href="{url("membership/")}?plan={a}"><span>{t}</span><b>{pr}</b><i aria-hidden="true"></i></a>' for a, t, pr in [(30, L("1 child", "یک فرزند"), L("$30 a week", "۳۰ دالر در هفته")), (40, L("2 children", "دو فرزند"), L("$40 a week", "۴۰ دالر در هفته")), (50, L("3 children", "سه فرزند"), L("$50 a week", "۵۰ دالر در هفته"))])}
      <p class="one-pn">{L("All classes included. No extra tuition fees.", "تمام کلاس‌ها شامل است. بدون فیس اضافی.")}</p></div>
  </div>
</div></div></header>

{prayer_strip()}

{one_section()}

<section class="sec"><div class="wrap">
  <div class="cls">
    <div class="ph"><img src="{{A}}/premium-quran.webp" alt=""></div>
    <div>
      <span class="pill gr">{L("Weekend Quran classes", "کلاس‌های قرآن آخر هفته")}</span>
      <h2 style="margin-top:18px">{L("Every Saturday and Sunday morning.", "هر شنبه و یکشنبه صبح")}</h2>
      <p class="lead">{L("Children, young people and adults learn the Quran together at our venue in Ingle Farm.", "کودکان، نوجوانان و بزرگسالان در مکان ما در اینگل فارم با هم قرآن می‌آموزند.")}</p>
      <div class="cta"><a class="btn b1" href="{url("registration/")}">{L("Registration information", "معلومات ثبت نام")}</a></div>
      <p class="small" style="margin-top:16px">{L("Register online in a few minutes. Every place is confirmed by Maktab staff.", "در چند دقیقه آنلاین ثبت نام کنید. هر ثبت نام توسط کارمندان مکتب تأیید می‌شود.")}</p>
    </div>
  </div>
  <div class="two">{steps_card()}{bring_card()}</div>
</div></section>

<div class="wrap"><div class="had">
  <div class="q ar">إِنِّي تَارِكٌ فِيكُمُ الثَّقَلَيْنِ<br>كِتَابَ اللَّهِ وَعِتْرَتِي أَهْلَ بَيْتِي</div>
  <div class="en">{L("“I leave among you two weighty things: the Book of Allah and my family, my Ahl al-Bayt.”", "«من در میان شما دو چیز گران‌بها می‌گذارم: کتاب خدا و عترتم، اهل بیتم.»")}</div>
  <div class="src">{L("Hadith al-Thaqalayn, Prophet Muhammad (S)", "حدیث ثقلین، پیامبر اکرم (ص)")}</div>
</div></div>

<section class="sec"><div class="wrap about">
  <div><div class="ph"><img src="{{A}}/madinah-arch-736.webp" alt=""></div><p class="small" style="text-align:center;margin-top:10px">{NOT_PREMISES()}</p></div>
  <div>
    <span class="pill">{L("Our Maktab in Adelaide", "مکتب ما در ادلاید")}</span>
    <h2 style="margin-top:18px">{L("Islamic education and community connection.", "آموزش اسلامی و پیوند با جامعه")}</h2>
    <p class="lead">{L("Maktab Alzahra SA is an Islamic educational and community organisation in Adelaide, South Australia.", "مکتب الزهرا یک نهاد آموزشی و اجتماعی اسلامی در ادلاید، آسترالیای جنوبی است.")}</p>
    <ul>
      <li><span>{L("<b>Quran education.</b> Classes for children, young people and adults.", "<b>آموزش قرآن.</b> کلاس‌ها برای کودکان، نوجوانان و بزرگسالان.")}</span></li>
      <li><span>{L("<b>Our Adelaide community.</b> A place to remember Shia Islamic occasions together.", "<b>جامعه ما در ادلاید.</b> جایی برای گرامی‌داشت مناسبت‌های اسلامی شیعی در کنار هم.")}</span></li>
      <li><span>{L("<b>Ways to get involved.</b> Give your time, share your skills or donate.", "<b>راه‌های همکاری.</b> وقت بگذارید، مهارت‌تان را شریک کنید یا کمک مالی کنید.")}</span></li>
    </ul>
    <a class="btn b1" style="margin-top:30px" href="{url("about/")}">{L("About the Maktab", "درباره مکتب")}</a>
  </div>
</div></section>
{events_home()}
<section class="sec"><div class="wrap">
  <span class="pill g">{L("Shia Islamic calendar", "تقویم اسلامی شیعی")}</span>
  <h2 style="margin-top:18px">{L("Days of remembrance.", "روزهای یادبود")}</h2>
  <p class="lead">{L("Today is", "امروز")} <span data-hijri></span>.</p>
  <div class="days">
    <div class="card occs">
      <div data-upcoming="2"></div>
      <div class="occ" style="display:block"><p class="small">{L("Calculated Hijri dates are provisional and may vary with moon sightings.", "تاریخ‌های هجری محاسبه‌شده موقتی‌اند و ممکن است با رؤیت هلال تغییر کنند.")} <a class="textlink" href="{url("calendar/")}">{L("View the full calendar", "دیدن تقویم کامل")}</a></p></div>
    </div>
    <div class="ayah" data-ayah>
      <span class="pill" style="background:#fff">{L("Ayah of the day", "آیه روز")}</span>
      <div class="ar"></div><div class="en"></div><div class="fa{L("", " lat")}"></div>
      <p class="small src" style="margin-top:10px"></p>
    </div>
  </div>
</div></section>

<section class="sec" style="padding-top:0"><div class="wrap">
  <div class="head"><div><span class="pill gr">{L("From the Maktab’s Instagram", "از اینستاگرام مکتب")}</span><h2 style="margin-top:18px">{L("Moments from our Maktab.", "لحظه‌هایی از مکتب ما")}</h2></div><a class="btn b2" href="{IG}">{L("Follow", "دنبال کنید")}&nbsp;{ltr("@maktab.alzahra.sa")}</a></div>
  {moments()}
</div></section>

<section class="sec" style="padding-top:0"><div class="wrap">
  <span class="pill">{L("Support our work", "از کار ما حمایت کنید")}</span>
  <h2 style="margin-top:18px;max-width:800px">{L("Help us keep providing Islamic education to our community.", "به ما کمک کنید آموزش اسلامی را برای جامعه‌مان ادامه دهیم")}</h2>
  <div class="sup-g">
    <div class="card sup"><div class="im"><img src="{{A}}/premium-giving.webp" alt=""></div><div class="in"><h3>{L("Donate", "کمک مالی")}</h3><p>{L("Support the Maktab by bank transfer.", "از طریق انتقال بانکی از مکتب حمایت کنید.")}</p>
      <div class="bank"><div><span>{L("Account name", "نام حساب")}</span><b dir="ltr">{LEGAL}</b></div><div><span dir="ltr">BSB</span><b dir="ltr">065-167</b></div><div><span>{L("Account number", "شماره حساب")}</span><b dir="ltr">10581185</b></div></div>
      <div class="sp"></div><a class="btn b1" href="{url("donations/")}">{L("Donation information", "معلومات کمک مالی")}</a><p class="small">{L("Any amount, by bank transfer.", "هر مبلغ، از طریق انتقال بانکی.")}</p></div></div>
    <div class="card sup"><div class="im"><img src="{{A}}/premium-volunteer.webp" alt=""></div><div class="in"><h3>{L("Volunteer", "داوطلب شوید")}</h3><p>{L("Dedicate a day of your time, or contribute useful skills to the Maktab: community activities, practical support, or creative and digital skills.", "یک روز از وقت خود را بدهید یا مهارت‌های مفیدتان را در اختیار مکتب بگذارید: فعالیت‌های اجتماعی، کمک‌های عملی، یا مهارت‌های هنری و دیجیتال.")}</p>
      <div class="sp"></div><a class="btn b2" href="{url("volunteer/")}">{L("Ways to help", "راه‌های کمک")}</a><p class="small">{L("Give a day, or share a skill.", "یک روز وقت بدهید یا مهارتی شریک کنید.")}</p></div></div>
    <div class="card sup"><div class="im"><img src="{{A}}/courtyard-800.webp" alt=""></div><div class="in"><h3>{L("Islamic questions", "پرسش‌های دینی")}</h3><p>{L("A space for Islamic religious enquiries, reviewed by an authorised religious representative. This website does not generate religious rulings.", "جایی برای پرسش‌های دینی اسلامی که نماینده مجاز دینی آن‌ها را بررسی می‌کند. این وب‌سایت حکم دینی صادر نمی‌کند.")}</p>
      <div class="sp"></div><a class="btn b2" href="{url("questions/")}">{L("How enquiries work", "روند پرسش‌ها")}</a><p class="small">{L("Answered by an authorised representative.", "پاسخ توسط نماینده مجاز دینی.")}</p></div></div>
  </div>
</div></section>

{contact_panel()}
'''


def about():
    return phead(L("Faith, learning, community", "ایمان، دانش، جامعه"), L("About us", "درباره ما"),
                 L("Maktab Alzahra SA is an Islamic educational and community organisation in Adelaide, South Australia. We offer Quran classes for all ages, with registration subject to Maktab staff approval.",
                   "مکتب الزهرا یک نهاد آموزشی و اجتماعی اسلامی در ادلاید، آسترالیای جنوبی است. ما کلاس‌های قرآن برای همه سنین داریم و ثبت نام نیاز به تأیید کارمندان مکتب دارد."),
                 "madinah-arch-736.webp", NOT_PREMISES()) + f'''
<section class="secs"><div class="wrap">
  <div class="grid3">
    <div class="card pad ab-c"><i class="ab-i"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5.5C6.5 4 9.5 4 12 6c2.5-2 5.5-2 8-.5V19c-2.5-1.5-5.5-1.5-8 .5-2.5-2-5.5-2-8-.5z"/><path d="M12 6v13.5"/></svg></i><h3>{L("Quran education", "آموزش قرآن")}</h3><p>{L("Quran classes are for all ages. All registrations require approval by Maktab staff. Classes are on Saturday and Sunday; students should arrive by 9:40 am and classroom doors close at 10:00 am.", "کلاس‌های قرآن برای همه سنین است. همه ثبت نام‌ها نیاز به تأیید کارمندان مکتب دارد. کلاس‌ها شنبه و یکشنبه برگزار می‌شود؛ شاگردان باید تا ۹:۴۰ صبح حاضر باشند و دروازه صنف ساعت ۱۰:۰۰ صبح بسته می‌شود.")}</p></div>
    <div class="card pad ab-c"><i class="ab-i"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3 19c0-3.3 2.700-5.5 6-5.5s6 2.2 6 5.5"/><circle cx="17" cy="9" r="2.4"/><path d="M16.5 13.6c2.6.2 4.5 2 4.5 4.900"/></svg></i><h3>{L("Our Adelaide community", "جامعه ما در ادلاید")}</h3><p>{L("Maktab Alzahra SA is based in Adelaide, South Australia. This website brings together information about Quran education and ways to support the Maktab.", "مکتب الزهرا در ادلاید، آسترالیای جنوبی فعالیت می‌کند. این وب‌سایت معلومات درباره آموزش قرآن و راه‌های حمایت از مکتب را یکجا فراهم می‌کند.")}</p></div>
    <div class="card pad ab-c"><i class="ab-i"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.3-7-9.5A4 4 0 0 1 12 8a4 4 0 0 1 7 2.5C19 15.700 12 20 12 20z"/></svg></i><h3>{L("Ways to get involved", "راه‌های همکاری")}</h3><p>{L("You can read about volunteering and financial support on this website. Volunteer applications are not currently open; donations are accepted by bank transfer.", "در این وب‌سایت می‌توانید درباره داوطلبی و حمایت مالی بخوانید. درخواست داوطلبی فعلاً باز نیست؛ کمک مالی از طریق انتقال بانکی پذیرفته می‌شود.")}</p></div>
  </div>
  <p class="ab-legal">{L("Our legal name, which you will see on bank transfers and official documents, is", "نام قانونی ما که در انتقال‌های بانکی و اسناد رسمی می‌بینید این است:")} <b>{ltr(LEGAL)}</b>.</p>
  
  <div class="cta ab-cta"><a class="btn b1" href="{url("registration/")}">{L("Quran class registration", "ثبت نام کلاس قرآن")}</a><a class="btn b2" href="{url("volunteer/")}">{L("Explore volunteering", "درباره داوطلبی")}</a></div>
</div></section>
{contact_panel()}'''


def join_choice():
    ck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>'
    no = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17"/></svg>'
    yes = [L("All classes for your children", "تمام کلاس‌ها برای فرزندان شما"), L("Annual camp", "اردوی سالانه"), L("Swimming or go-kart tickets, twice a year", "بلیط استخر یا کارتینگ، دو بار در سال"),
           L("Jashn-e-Taklif and family programs", "جشن تکلیف و برنامه‌های خانوادگی"), L("Workshops for parents", "کارگاه‌ها برای والدین")]
    only = [(1, L("Weekend Quran classes", "کلاس‌های قرآن آخر هفته")), (0, L("No camp", "بدون اردو")), (0, L("No swimming or go-kart tickets", "بدون بلیط استخر یا کارتینگ")),
            (0, L("No family programs", "بدون برنامه‌های خانوادگی")), (0, L("No workshops for parents", "بدون کارگاه برای والدین"))]
    return f"""<div class="jc" id="join">
  <h2 class="stitle">{L("Two ways to join", "دو راه برای پیوستن")}</h2>
  <p class="jc-l">{L("Pick the one that suits your family. You can ask us anything first.", "هر کدام را که برای خانواده شما مناسب است انتخاب کنید. اول هر سؤالی دارید بپرسید.")}</p>
  <div class="jc-g">
    <div class="jc-c one"><span class="jc-tag">{L("Most families choose this", "بیشتر خانواده‌ها این را انتخاب می‌کنند")}</span>
      <h3>{L("Maktab ONE", "مکتب وان")}</h3><p class="jc-p"><b>{L("$30", ltr("$30"))}</b><span>{L("a week per family, to start", "در هفته برای هر خانواده، برای شروع")}</span></p>
      <p class="jc-s">{L("Everything in one membership.", "همه چیز در یک عضویت.")}</p>
      <ul>{"".join(f"<li><i>{ck}</i><span>{x}</span></li>" for x in yes)}</ul>
      <a class="btn b1" href="{url("membership/")}">{L("Join Maktab ONE", "به مکتب وان بپیوندید")}</a></div>
    <div class="jc-c only"><span class="jc-tag">{L("Classes only", "فقط کلاس‌ها")}</span>
      <h3>{L("Without Maktab ONE", "بدون مکتب وان")}</h3><p class="jc-p"><b>{L("$100", ltr("$100"))}</b><span>{L("a month, for each student", "در ماه، برای هر شاگرد")}</span></p>
      <p class="jc-s">{L("Just the classes. Nothing else is included.", "فقط کلاس‌ها. چیز دیگری شامل نیست.")}</p>
      <ul>{"".join(f'<li class="{"" if y else "x"}"><i>{ck if y else no}</i><span>{x}</span></li>' for y, x in only)}</ul>
      <a class="btn jc-b" href="/portal/?p=register&amp;lang={LANG}">{L("Register for classes only", "ثبت نام فقط برای کلاس‌ها")}</a></div>
  </div>
  <p class="jc-n"><b>{L("Two or more children?", "دو فرزند یا بیشتر دارید؟")}</b> {L("Maktab ONE costs less. Two children are $40 a week (about $173 a month) with everything included. Classes only would be $200 a month.", "مکتب وان ارزان‌تر است. دو فرزند ۴۰ دالر در هفته (حدود ۱۷۳ دالر در ماه) با همه چیز شامل. فقط کلاس‌ها ۲۰۰ دالر در ماه می‌شود.")}</p>
</div>"""


def registration():
    prev = [L("Student’s full name", "نام کامل شاگرد"), L("Date of birth", "تاریخ تولد"),
            L("Quran level: beginner, can read, or memorising", "سطح قرآن: مبتدی، روخوانی یا حفظ"), L("Suburb", "منطقه سکونت"),
            L("Parent or guardian’s name and phone number (for children)", "نام و شماره تماس والدین یا سرپرست (برای کودکان)"), L("An emergency contact", "یک شماره تماس اضطراری"),
            L("Any health note our staff should know", "هر نکته صحی که کارمندان باید بدانند")]
    return phead(L("Weekend Quran classes", "کلاس‌های قرآن آخر هفته"), L("Quran class registration", "ثبت نام کلاس قرآن"),
                 L("Maktab Alzahra SA offers Quran classes for all ages, every Saturday and Sunday, insha’Allah.", "مکتب الزهرا هر شنبه و یکشنبه، ان‌شاءالله، کلاس‌های قرآن برای همه سنین برگزار می‌کند."),
                 "premium-quran.webp", DECOR(),
                 f'<div class="cta"><a class="btn b1" href="#join">{L("Register online", "ثبت نام آنلاین")}</a><a class="btn b2" href="{MAP}">{L("View venue on map", "دیدن مکان روی نقشه")}</a></div>') + f'''
<section class="secs"><div class="wrap">
  {join_choice()}
  <h2 class="stitle">{L("Before you visit", "پیش از آمدن")}</h2>
  {facts()}
  <div class="two" style="margin-top:26px">{steps_card()}{bring_card()}</div>
  <h2 class="stitle">{L("What the form asks", "فورم چه می‌پرسد")}</h2>
  <div class="card pad"><p>{L("Have these ready before you start. A family can register all of its children in one go.", "پیش از شروع این معلومات را آماده داشته باشید. یک خانواده می‌تواند همه فرزندانش را یکجا ثبت نام کند.")}</p>
    <ul class="ticks">{"".join(f"<li>{i}</li>" for i in prev)}</ul></div>
  <h2 class="stitle">{L("Moments from our Maktab", "لحظه‌هایی از مکتب ما")}</h2>
  {moments()}
</div></section>
{contact_panel()}'''


def prayer_times():
    names = pnames()
    rows = "".join(f'<tr><th>{picon(k)}{names[k]}</th><td><b data-pray="{k}">--:--</b></td><td data-pray-tom="{k}">--:--</td></tr>' for k in SKY)
    return phead(L("Adelaide, Shia Ja‘fari method", "ادلاید، روش شیعه جعفری"), L("Prayer times", "اوقات نماز"),
                 L("A moment to pause. A day guided by prayer.", "لحظه‌ای برای درنگ. روزی در پرتو نماز."),
                 "hero-makkah.webp", "") + f'''
<section class="secs"><div class="wrap">
  <div class="head" style="align-items:center"><h2 class="stitle" style="margin:0"><span data-today></span></h2><span class="pill g" data-hijri></span></div>
  <div class="card ptwrap"><table class="pt2">
    <thead><tr><th></th><th>{L("Today", "امروز")}</th><th>{L("Tomorrow", "فردا")}</th></tr></thead>
    <tbody>{rows}</tbody></table></div>
  <h2 class="stitle">{L("Monthly timetable", "جدول ماهانه")}</h2>
  <div class="card ttwrap" data-timetable></div>
  {notice(L("How these times are calculated", "این اوقات چگونه محاسبه شده‌اند"), L("Shia Ja‘fari (Ithna-Ashari) method, Leva Institute, Qum: Fajr at 16°, Maghrib at 4° after sunset. Imsak is shown 10 minutes before Fajr as a precaution. Asr follows Dhuhr and Isha follows Maghrib; follow your marja‘s guidance on combining prayers. All times are Adelaide local time, including daylight saving.", "روش شیعه جعفری (اثنی‌عشری)، مؤسسه لواء، قم: صبح ۱۶ درجه، مغرب ۴ درجه پس از غروب. امساک برای احتیاط ۱۰ دقیقه پیش از اذان صبح نشان داده شده است. نماز عصر پس از ظهر و نماز عشا پس از مغرب خوانده می‌شود؛ درباره جمع خواندن نمازها از مرجع خود پیروی کنید. همه اوقات به وقت محلی ادلاید است."))}
</div></section>'''


def calendar():
    return phead(L("A rhythm of remembrance", "آهنگ یادآوری"), L("Shia Islamic calendar", "تقویم اسلامی شیعی"),
                 L("Explore selected Shia Islamic observances and calculated Hijri dates.", "مناسبت‌های منتخب اسلامی شیعی و تاریخ‌های هجری محاسبه‌شده را ببینید."),
                 "courtyard-800.webp", DECOR(),
                 f'<p class="lead" style="margin-top:10px"><b>{L("Today:", "امروز:")}</b> <span data-today></span>, <span data-hijri></span></p>') + f'''
<section class="secs"><div class="wrap">
  <h2 class="stitle" style="margin-top:0">{L("Coming up", "مناسبت‌های پیش رو")}</h2>
  <div class="card occs"><div data-upcoming="4"></div></div>
  <p class="small"><a class="textlink" href="{url("masoomeen/")}">{L("See all Fourteen Masoomeen and their days", "دیدن چهارده معصوم و روزهای ایشان")}</a></p>
  <h2 class="stitle">{L("Month by month", "ماه به ماه")}</h2>
  <div class="card" data-calendar></div>
  {notice(L("About these dates", "درباره این تاریخ‌ها"), L("Calculated Hijri dates are provisional. Confirm religious observances with your local Shia authority; dates may vary with moon sightings. Dates refer to the daytime; Islamic nights begin at the preceding sunset.", "تاریخ‌های هجری محاسبه‌شده موقتی‌اند. مناسبت‌های دینی را با مرجع شیعی محلی خود تأیید کنید؛ تاریخ‌ها ممکن است با رؤیت هلال تغییر کنند. تاریخ‌ها به روز اشاره دارند؛ شب‌های اسلامی از غروب روز قبل آغاز می‌شوند."))}
</div></section>'''


def donations():
    def row(label, value, lab_ltr=False):
        lab = f'<span dir="ltr">{label}</span>' if lab_ltr else f"<span>{label}</span>"
        return f'<div>{lab}<span class="v"><b dir="ltr">{value}</b><button class="copy" data-copy="{value}">{L("Copy", "کپی")}</button></span></div>'
    num = lambda n: L(str(n), str(n).translate(str.maketrans("0123456789", "۰۱۲۳۴۵۶۷۸۹")))
    step = lambda n, h, inner, extra="": f'<div class="gv-s"{extra}><i>{num(n)}</i><div><h3>{h}</h3>{inner}</div></div>'
    chips = "".join(f'<button type="button" data-gamt="{a}" ' + ('class="on" aria-pressed="true"' if a == 20 else 'aria-pressed="false"') + f'>{ltr("$" + str(a))}</button>' for a in (10, 20, 50, 100))
    sum_m = L("{a} every month is {y} a year.", "{a} در هر ماه، {y} در یک سال می‌شود.")
    sum_o = L("A single gift of {a}.", "یک کمک یک‌باره {a}.")
    s1 = f'''<div class="gv-am">{chips}<label class="gv-o"><span dir="ltr">$</span><input type="text" inputmode="numeric" maxlength="6" dir="ltr" placeholder="{L("Other", "دیگر")}" aria-label="{L("Other amount in dollars", "مبلغ دیگر به دالر")}" data-gother></label></div>
      <p class="gv-sum" data-gsum data-m="{sum_m}" data-o="{sum_o}">{sum_m.replace("{a}", ltr("$20")).replace("{y}", ltr("$240"))}</p>'''
    s2 = f'''<p>{L("Open your banking app, choose to pay someone new, and paste each line.", "اپ بانکی خود را باز کنید، پرداخت به شخص جدید را انتخاب کنید و هر خط را جای‌گذاری کنید.")}</p>
      <div class="bank big">{row(L("Account name", "نام حساب"), LEGAL)}{row("BSB", "065-167", True)}{row(L("Account number", "شماره حساب"), "10581185")}<div><span>{L("Amount", "مبلغ")}</span><span class="v"><b dir="ltr" data-gshow>$20</b><button class="copy" data-copy="20" data-gcopy>{L("Copy", "کپی")}</button></span></div><div><span>{L("Description", "توضیح")}</span><span class="v"><b dir="ltr" data-gref>Monthly donation</b><button class="copy" data-copy="Monthly donation" data-grefc>{L("Copy", "کپی")}</button></span></div></div>
      <p class="small">{L("The account is in the Maktab’s legal name,", "حساب به نام قانونی مکتب است:")} <b>{ltr(LEGAL)}</b>{L(". Your bank will show this name as the recipient.", ". بانک شما این نام را به عنوان گیرنده نشان می‌دهد.")}</p>'''
    en = lambda w: L(f"<b>{w}</b>", f'<b dir="ltr">{w}</b>')
    s3m = '<ul class="gv-l"><li>' + "</li><li>".join([
        L("Before you confirm, look for an option called ", "پیش از تأیید، گزینه‌ای به یکی از این نام‌ها را پیدا کنید: ") + L(", ", "، ").join(en(w) for w in ("Repeat", "Recurring", "Schedule", "Frequency")) + ".",
        L("Set it to ", "آن را روی ") + en("Monthly") + L(" and pick the day that suits you, for example your pay day.", " (ماهانه) بگذارید و روزی را که برایتان مناسب است انتخاب کنید، مثلاً روز معاش."),
        L("Choose <b>no end date</b>. You can change or stop it in your banking app at any time.", "گزینه <b>بدون تاریخ ختم</b> را انتخاب کنید. هر وقت بخواهید می‌توانید آن را در اپ بانکی خود تغییر دهید یا متوقف کنید."),
        L("Check the recipient and the amount, then confirm.", "گیرنده و مبلغ را بررسی کنید و سپس تأیید کنید."),
    ]) + "</li></ul>"
    s3o = f'<p>{L("Check the recipient and the amount, then confirm. That is all.", "گیرنده و مبلغ را بررسی کنید و سپس تأیید کنید. همین.")}</p>'
    return phead(L("Support our work", "از کار ما حمایت کنید"), L("Financial donations", "کمک‌های مالی"),
                 L("Donate monthly or once by bank transfer. It takes about two minutes, and there are no fees.", "ماهانه یا یک‌بار، از طریق انتقال بانکی کمک کنید. حدود دو دقیقه وقت می‌گیرد و هیچ فیسی ندارد."),
                 "premium-giving.webp", DECOR()) + f'''
<section class="secs"><div class="wrap">
  <div class="give card" data-give>
    <div class="gv-h"><h2>{L("Give in three steps", "کمک در سه قدم")}</h2>
      <div class="gv-seg" role="group" aria-label="{L("How often", "چند وقت یک‌بار")}"><button type="button" class="on" aria-pressed="true" data-gmode="m">{L("Monthly", "ماهانه")}</button><button type="button" aria-pressed="false" data-gmode="o">{L("One-off", "یک‌باره")}</button></div></div>
    {step(1, L("Choose an amount", "مبلغ را انتخاب کنید"), s1)}
    {step(2, L("Copy the details into your banking app", "معلومات را در اپ بانکی خود کپی کنید"), s2)}
    {step(3, L("Make it repeat every month", "آن را ماهانه تکرار کنید"), s3m, " data-gm")}
    {step(3, L("Check and send", "بررسی و ارسال"), s3o, " data-go hidden")}
  </div>
  {notice(L("Questions about donating?", "سؤالی درباره کمک مالی دارید؟"), L("Contact the Maktab if you have a question about your transfer:", "اگر درباره انتقال خود سؤالی دارید با مکتب تماس بگیرید:") + f' <a class="textlink" href="{TEL}">{phone()}</a>')}
  <div class="cta"><a class="btn b2" href="{url("volunteer/")}">{L("Give your time or skills", "وقت یا مهارت خود را بدهید")}</a></div>
</div></section>'''


def volunteer():
    asks = [L("Your name and preferred contact method", "نام شما و روش تماس دلخواه"), L("Whether you would like to offer a day of your time or share skills", "اینکه می‌خواهید یک روز وقت بگذارید یا مهارت‌تان را شریک کنید"),
            L("Activities that interest you and skills you would like to contribute", "فعالیت‌هایی که به آن علاقه دارید و مهارت‌هایی که می‌خواهید ارائه کنید"), L("Your general availability", "زمان‌هایی که معمولاً وقت دارید")]
    return phead(L("Give time, share skills", "وقت بگذارید، مهارت شریک کنید"), L("Volunteer opportunities", "فرصت‌های داوطلبی"),
                 L("Dedicate a day of your time or contribute useful skills to the Maktab.", "یک روز از وقت خود را بدهید یا مهارت‌های مفیدتان را در اختیار مکتب بگذارید."),
                 "premium-volunteer.webp", DECOR()) + f'''
<section class="secs"><div class="wrap">
  {notice(L("Want to help?", "می‌خواهید کمک کنید؟"), L("Call the Maktab every day, 8 am to 8 pm, and tell us how you would like to help.", "هر روز از ۸ صبح تا ۸ شب با مکتب تماس بگیرید و بگویید چگونه می‌خواهید کمک کنید."))}
  <div class="grid2">
    <div class="card pad"><h3>{L("Dedicate a day", "یک روز وقت بگذارید")}</h3><p>{L("Offer a day of your time to help with an agreed activity. We agree the date and the task with you.", "یک روز از وقت خود را برای کمک در یک فعالیت توافق‌شده بدهید. تاریخ و کار با شما هماهنگ می‌شود.")}</p></div>
    <div class="card pad"><h3>{L("Contribute your skills", "مهارت خود را ارائه کنید")}</h3><p>{L("Share useful practical, organisational or creative skills. We match you with what the Maktab needs.", "مهارت‌های عملی، سازماندهی یا هنری خود را شریک کنید. ما شما را با نیازهای مکتب هماهنگ می‌کنیم.")}</p></div>
  </div>
  <h2 class="stitle">{L("Ways you could help", "راه‌هایی که می‌توانید کمک کنید")}</h2>
  
  <div class="grid3">
    <div class="card pad"><h3>{L("Community activities", "فعالیت‌های اجتماعی")}</h3><p>{L("For example, helping prepare a space or organise materials for an activity.", "مثلاً کمک در آماده کردن مکان یا منظم کردن لوازم یک برنامه.")}</p></div>
    <div class="card pad"><h3>{L("Practical support", "کمک‌های عملی")}</h3><p>{L("For example, helping organise resources or contributing useful practical skills.", "مثلاً کمک در منظم کردن منابع یا ارائه مهارت‌های عملی مفید.")}</p></div>
    <div class="card pad"><h3>{L("Creative and digital skills", "مهارت‌های هنری و دیجیتال")}</h3><p>{L("For example, contributing design, translation or technology skills.", "مثلاً مهارت در دیزاین، ترجمه یا تکنالوژی.")}</p></div>
  </div>
  <h2 class="stitle">{L("When you call, we may ask about", "وقتی تماس می‌گیرید، ممکن است بپرسیم")}</h2>
  <div class="card pad"><ul class="ticks">{"".join(f"<li>{i}</li>" for i in asks)}</ul></div>
  <div class="cta"><a class="btn b1" href="{url("donations/")}">{L("Learn about donations", "درباره کمک مالی")}</a><a class="btn b2" href="{url("contact/")}">{L("Contact us", "تماس با ما")}</a></div>
</div></section>'''


def questions():
    def st(n, title, text):
        return f'<div class="card pad"><div class="num">{n}</div><h3>{title}</h3><p>{text}</p></div>'
    return phead(L("Faith, learning, community", "ایمان، دانش، جامعه"), L("Islamic religious questions", "پرسش‌های دینی اسلامی"),
                 L("A space for Islamic religious enquiries, reviewed by an authorised religious representative.", "جایی برای پرسش‌های دینی اسلامی که نماینده مجاز دینی آن‌ها را بررسی می‌کند."),
                 "courtyard-800.webp", DECOR()) + f'''
<section class="secs"><div class="wrap">
  {notice(L("Coming soon", "به‌زودی"), L("A way to send your questions is being prepared. Until then, please contact the Maktab.", "راهی برای فرستادن پرسش‌ها در حال آماده شدن است. تا آن زمان لطفاً با مکتب تماس بگیرید."))}
  <h2 class="stitle">{L("How it will work", "روند کار")}</h2>
  
  <div class="grid3">
    {st(L("1", "۱"), L("Read the service information", "معلومات خدمت را بخوانید"), L("Review the service scope, privacy information and instructions before sending an enquiry.", "پیش از ارسال پرسش، محدوده خدمت، معلومات حریم خصوصی و رهنمودها را بخوانید."))}
    {st(L("2", "۲"), L("Prepare your question", "پرسش خود را آماده کنید"), L("Write your question clearly and include a way for us to reply.", "پرسش خود را روشن بنویسید و راهی برای پاسخ دادن بگذارید."))}
    {st(L("3", "۳"), L("Review by an authorised representative", "بررسی توسط نماینده مجاز"), L("The authorised religious representative would review the enquiry and determine an appropriate response.", "نماینده مجاز دینی پرسش را بررسی کرده و پاسخ مناسب را تعیین می‌کند."))}
  </div>
  <div class="card pad"><h3>{L("Human guidance", "رهنمایی انسانی")}</h3><p>{L("This website does not generate religious rulings or automatically answer religious questions.", "این وب‌سایت حکم دینی صادر نمی‌کند و به پرسش‌های دینی به‌طور خودکار پاسخ نمی‌دهد.")}</p></div>
</div></section>'''


def contact():
    def sv(b):
        return f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{b}</svg>'
    ph = sv('<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>')
    ml = sv('<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/>')
    pin = sv('<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>')
    ck = sv('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>')
    return phead(L("Get in touch", "تماس با ما"), L("Contact us", "تماس با ما"),
                 L("Questions about Quran classes, registration or anything else. We are happy to help.", "پرسش درباره کلاس‌های قرآن، ثبت نام یا هر موضوع دیگر. خوشحال می‌شویم کمک کنیم."),
                 "madinah-green-dome-736.webp", "").replace('class="phead img"', 'class="phead img slim"') + f'''
<section class="secs"><div class="wrap">
  <div class="ck card">
    <div class="ck-l"><h2>{L("Reach us", "راه‌های تماس")}</h2><p class="ck-s">{L("Call, email, or visit us at class on the weekend.", "زنگ بزنید، ایمیل بفرستید، یا آخر هفته در کلاس به دیدن ما بیایید.")}</p>
      <a class="ck-r" href="{TEL}"><i>{ph}</i><span><small>{L("Phone · every day, 8 am to 8 pm", "تلفن · هر روز، ۸ صبح تا ۸ شب")}</small><b>{phone()}</b></span></a>
      <a class="ck-r" href="mailto:info@maktabalzahra.org.au"><i>{ml}</i><span><small>{L("Email", "ایمیل")}</small><b dir="ltr">info@maktabalzahra.org.au</b></span></a>
      <a class="ck-r" href="{MAP}" target="_blank" rel="noopener"><i>{pin}</i><span><small>{L("Class venue", "مکان کلاس")}</small><b>{ltr("20 Kylie Crescent, Ingle Farm SA")}</b></span><em>{L("Directions", "مسیر")}</em></a>
      <div class="ck-r"><i>{ck}</i><span><small>{L("Classes", "کلاس‌ها")}</small><b>{L("Saturday and Sunday, arrive by 9:40 am", "شنبه و یکشنبه، حضور تا ۹:۴۰ صبح")}</b></span></div>
      <div class="ck-soc"><a href="{IG}">{L("Instagram", "اینستاگرام")}</a><a href="{YT}">{L("YouTube", "یوتیوب")}</a><a href="{WA}">{L("WhatsApp channel", "کانال واتساپ")}</a></div>
    </div>
    <div class="ck-f"><h2>{L("Send a message", "پیام بفرستید")}</h2><p class="ck-s">{L("We reply as soon as we can.", "در اولین فرصت پاسخ می‌دهیم.")}</p>
    <form class="cform" method="post" action="/portal/send.php" data-cform data-wait="{L("Sending…", "در حال فرستادن…")}" data-fail="{L("Sorry, the message could not be sent. Please email us at info@maktabalzahra.org.au.", "متأسفیم، پیام فرستاده نشد. لطفاً به info@maktabalzahra.org.au ایمیل بفرستید.")}">
      <input type="hidden" name="lang" value="{LANG}">
      <div class="cf-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <label>{L("Your name", "نام شما")}<input name="name" required maxlength="80" autocomplete="name"></label>
      <label>{L("Your email or phone number", "ایمیل یا شماره تلفن شما")}<input name="reach" required maxlength="120" dir="ltr" autocomplete="email"></label>
      <label>{L("Your message", "پیام شما")}<textarea name="message" required minlength="5" maxlength="3000" rows="5"></textarea></label>
      <div class="cf-b"><button class="btn b1">{L("Send message", "فرستادن پیام")}</button><p class="cf-msg" role="status" aria-live="polite"></p></div>
    </form></div>
  </div>
  <div class="ck-map card"><iframe src="{MAPEMBED}&amp;hl={LANG}" title="{L("Map: 20 Kylie Crescent, Ingle Farm", "نقشه: 20 Kylie Crescent, Ingle Farm")}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
</div></section>'''


def membership():
    def sv(b):
        return f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{b}</svg>'
    bell = sv('<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>')
    cal = sv('<rect x="4" y="5" width="16" height="15" rx="3"/><path d="M4 10h16M9 3v4M15 3v4"/>')
    hand = sv('<circle cx="9" cy="8" r="3.2"/><path d="M3 19.5c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.8M17.5 14.3c2.1.7 3.5 2.6 3.5 5.2"/>')
    lock = sv('<rect x="5" y="11" width="14" height="9" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>')
    def chips(name, opts, on=0):
        return '<div class="mb-ch">' + "".join(f'<label><input type="radio" name="{name}" value="{v}"{" checked" if i == on else ""}><span>{t}</span></label>' for i, (v, t) in enumerate(opts)) + '</div>'
    def step(n, t):
        return f'<h3 class="mb-h"><i>{n}</i>{t}</h3>'
    return phead(L("Maktab ONE", "مکتب وان"), L("Join Maktab ONE", "به مکتب وان بپیوندید"),
                 L("Fill in one short form for your family and get your invoice straight away. Pay weekly, or save by paying 6 months or a year at once. From $30 a week per family.", "یک فورم کوتاه برای خانواده خود پر کنید و فوراً صورت‌حساب بگیرید. هفته‌وار پرداخت کنید، یا با پرداخت شش‌ماهه یا سالانه صرفه‌جویی کنید. از ۳۰ دالر در هفته برای هر خانواده."),
                 "madinah-green-dome-736.webp", "").replace('class="phead img"', 'class="phead img slim"') + f'''
<section class="secs"><div class="wrap">
  {one_steps(2)}
  <div class="ck mb card">
    <div class="ck-l"><h2>{L("What is included", "چه شامل است")}</h2><p class="ck-s">{L("One membership. All classes are included for your children.", "یک عضویت. تمام کلاس‌ها برای فرزندان شما شامل است.")}</p>
      <div class="mb-pr"><b>{L("$30 a week per family", "۳۰ دالر در هفته برای هر خانواده")}</b><span>{L("2 children $40 a week, 3 children $50 a week.", "دو فرزند ۴۰ دالر، سه فرزند ۵۰ دالر در هفته.")}</span><a class="textlink" data-paylink href="{url("membership/pay/")}">{L("How to pay", "طریقه پرداخت")}</a></div>
      {one_incl()}
      <div class="mb-pv"><i>{lock}</i><p>{L("Your details stay private. Only Maktab admins can see them, and we never share them.", "معلومات شما محفوظ می‌ماند. تنها مدیران مکتب آن را می‌بینند و هرگز با کسی شریک نمی‌شود.")}</p></div>
    </div>
    <div class="ck-f"><h2>{L("Membership form", "فورم عضویت")}</h2><p class="ck-s">{L("It takes about two minutes. The Maktab confirms every membership.", "حدود دو دقیقه وقت می‌گیرد. هر عضویت توسط مکتب تأیید می‌شود.")}</p>
    <form class="cform" method="post" action="/portal/join.php" data-cform data-wait="{L("Saving…", "در حال ذخیره…")}" data-fail="{L("Sorry, the form could not be sent. Please email us at info@maktabalzahra.org.au.", "متأسفیم، فورم فرستاده نشد. لطفاً به info@maktabalzahra.org.au ایمیل بفرستید.")}">
      <input type="hidden" name="lang" value="{LANG}">
      <div class="cf-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      {step(1, L("About you", "درباره شما"))}
      <label>{L("Full name", "نام کامل")}<input name="name" required maxlength="80" autocomplete="name"></label>
      <div class="cf-2"><label>{L("Mobile number", "شماره موبایل")}<input name="mobile" required dir="ltr" inputmode="tel" autocomplete="tel" maxlength="24" pattern="\\+?[0-9 ()\\-]{{8,24}}"></label>
      <label>{L("Email", "ایمیل")}<input name="email" type="email" required dir="ltr" autocomplete="email" maxlength="120"></label></div>
      <div class="cf-2"><label>{L("Home address", "آدرس خانه")}<input name="address" required maxlength="120" autocomplete="street-address" placeholder="{L("Number and street", "شماره و نام سرک")}"></label>
      <label>{L("Suburb", "منطقه سکونت")}<input name="suburb" required maxlength="60" autocomplete="address-level2" placeholder="{L("For example, Ingle Farm", "مثلاً اینگل فارم")}"></label></div>
      {step(2, L("Your membership", "عضویت شما"))}
      {chips("kind", [("single", L("Just me", "تنها خودم")), ("family", L("My family", "خانواده‌ام"))], 1)}
      <div class="mb-kids" data-kids><p class="mb-q">{L("Children (first name and age). This helps us plan Quran classes.", "فرزندان (نام و سن). این به برنامه‌ریزی کلاس‌های قرآن کمک می‌کند.")}</p>
        <div class="mb-kid"><input name="kid[]" placeholder="{L("First name", "نام")}" maxlength="40"><input name="age[]" placeholder="{L("Age", "سن")}" inputmode="numeric" maxlength="2"></div>
        <div class="mb-kid"><input name="kid[]" placeholder="{L("First name", "نام")}" maxlength="40"><input name="age[]" placeholder="{L("Age", "سن")}" inputmode="numeric" maxlength="2"></div>
        <button type="button" class="mb-add" data-addkid hidden>+ {L("Add another child", "افزودن فرزند دیگر")}</button></div>
      {step(3, L("Your plan", "پلان شما"))}
      <p class="mb-q">{L("How many children come to classes?", "چند فرزند به کلاس‌ها می‌آیند؟")}</p>
      {chips("plan", [("30", L("1 child", "یک فرزند")), ("40", L("2 children", "دو فرزند")), ("50", L("3 children", "سه فرزند"))])}
      <p class="mb-q">{L("How would you like to pay?", "چگونه می‌خواهید پرداخت کنید؟")}</p>
      {chips("freq", [("w", L("Weekly", "هفته‌وار")), ("h", L("6 months", "شش‌ماهه")), ("y", L("Yearly", "سالانه"))])}
      <p class="mb-price" data-price data-w="{L("a week", "در هفته")}" data-h="{L("for 6 months", "برای شش ماه")}" data-y="{L("for a year", "برای یک سال")}"><b dir="ltr">$30</b> <span>{L("a week", "در هفته")}</span><em data-was hidden><s dir="ltr"></s> {L("You save", "صرفه‌جویی شما")} <i dir="ltr"></i></em><small>{L("You get your invoice as soon as you send this form.", "به محض فرستادن این فورم، صورت‌حساب خود را می‌گیرید.")}</small></p>
      {step(4, L("Staying in touch", "در ارتباط ماندن"))}
      <p class="mb-q">{L("Preferred language", "زبان دلخواه")}</p>
      {chips("plang", [("en", "English"), ("fa", "دری")], 0 if LANG == "en" else 1)}
      <p class="mb-q">{L("How should we contact you?", "چگونه با شما تماس بگیریم؟")}</p>
      {chips("via", [("wa", L("WhatsApp", "واتساپ")), ("sms", L("SMS", "پیامک")), ("email", L("Email", "ایمیل"))])}
      <label class="mb-ck"><input type="checkbox" name="vol" value="1"><span>{L("I would like to volunteer sometimes (optional)", "می‌خواهم گاهی داوطلب شوم (اختیاری)")}</span></label>
      <label class="mb-ck"><input type="checkbox" name="ok" value="1" required><span>{L("I agree that Maktab Alzahra SA may contact me, and keeps my details private.", "موافقم که مکتب الزهرا با من تماس بگیرد و معلوماتم را محفوظ نگه دارد.")} <a class="textlink" href="{url("privacy/")}" target="_blank">{L("Privacy", "حریم خصوصی")}</a></span></label>
      <div class="cf-b"><button class="btn b1">{L("Send my request", "فرستادن درخواست")}</button><p class="cf-msg" role="status" aria-live="polite"></p></div>
    </form>
    <div class="mb-done" data-done hidden tabindex="-1"><i>{sv('<circle cx="12" cy="12" r="9"/><path d="m8 12.5 3 3 5-6"/>')}</i><h3>{L("Thank you. Your request is with the Maktab.", "تشکر. درخواست شما به مکتب رسید")}</h3><p class="mb-ref" data-mref hidden>{L("Your payment reference", "شماره مرجع پرداخت شما")} <b dir="ltr"></b><small>{L("Write it in the description of every bank transfer, so the Maktab knows the payment is yours.", "آن را در توضیح هر انتقال بانکی بنویسید تا مکتب بداند پرداخت از شماست.")}</small></p><p>{L("Your invoice is ready. It shows your plan, the amount and how to pay.", "صورت‌حساب شما آماده است. پلان، مبلغ و طریقه پرداخت در آن است.")}</p><a class="btn b1" data-bill href="{url("membership/pay/")}">{L("View my invoice", "دیدن صورت‌حساب")}</a> <a class="btn b2" href="{WA}" target="_blank" rel="noopener">{L("Join the WhatsApp channel", "پیوستن به کانال واتساپ")}</a></div></div>
  </div>
</div></section>'''


def masoomeen():
    return phead(L("The Ahl al-Bayt (AS)", "اهل بیت (ع)"), L("The Fourteen Masoomeen", "چهارده معصوم"),
                 L("The Prophet (S), his daughter and the twelve Imams (AS). This website celebrates each of their births and mourns each of their martyrdoms, following the Shia calendar.", "پیامبر اکرم (ص)، دختر گرامی‌اش و دوازده امام (ع). این وب‌سایت طبق تقویم شیعی، ولادت هر یک را جشن می‌گیرد و در شهادت هر یک عزادار می‌شود."),
                 "madinah-green-dome-736.webp", NOT_PREMISES()) + f'''
<section class="secs"><div class="wrap">
  <div class="mzgrid" data-masoomeen></div>
  {notice(L("About these dates", "درباره این تاریخ‌ها"), L("These are commonly cited Shia dates, and some differ between narrations. The Gregorian dates are calculated and may vary by a day with the moon sighting.", "این‌ها تاریخ‌های مشهور شیعی‌اند و برخی در روایات مختلف فرق دارند. تاریخ‌های میلادی محاسبه‌شده‌اند و ممکن است با رؤیت هلال یک روز تفاوت کنند."))}
  <div class="cta"><a class="btn b1" href="{url("calendar/")}">{L("View the calendar", "دیدن تقویم")}</a></div>
</div></section>'''


PAGES = [  # slug, builder, (title en, title fa)
    ("", home, ("Quran classes in Adelaide", "کلاس‌های قرآن در ادلاید")),
    ("about/", about, ("About us", "درباره ما")),
    ("registration/", registration, ("Quran class registration", "ثبت نام کلاس قرآن")),
    ("prayer-times/", prayer_times, ("Prayer times in Adelaide", "اوقات نماز در ادلاید")),
    ("calendar/", calendar, ("Shia Islamic calendar", "تقویم اسلامی شیعی")),
    ("donations/", donations, ("Financial donations", "کمک‌های مالی")),
    ("volunteer/", volunteer, ("Volunteer opportunities", "فرصت‌های داوطلبی")),
    ("questions/", questions, ("Islamic religious questions", "پرسش‌های دینی اسلامی")),
    ("contact/", contact, ("Contact us", "تماس با ما")),
    ("masoomeen/", masoomeen, ("The Fourteen Masoomeen", "چهارده معصوم")),
]
PAGES.append(("membership/", membership, ("Join Maktab ONE", "به مکتب وان بپیوندید")))

def pay():
    def row(label, value, lab_ltr=False, attr=""):
        lab = f'<span dir="ltr">{label}</span>' if lab_ltr else f"<span>{label}</span>"
        return f'<div>{lab}<span class="v"><b dir="ltr"{attr}>{value}</b><button class="copy" data-copy="{value}"{attr.replace("data-pshow", "data-pcopy")}>{L("Copy", "کپی")}</button></span></div>'
    num = lambda n: L(str(n), str(n).translate(str.maketrans("0123456789", "۰۱۲۳۴۵۶۷۸۹")))
    step = lambda n, h, inner: f'<div class="gv-s"><i>{num(n)}</i><div><h3>{h}</h3>{inner}</div></div>'
    plans = [(30, L("1 child", "یک فرزند")), (40, L("2 children", "دو فرزند")), (50, L("3 children", "سه فرزند"))]
    chips = "".join(f'<button type="button" data-pamt="{a}" ' + ('class="on" aria-pressed="true"' if a == 30 else 'aria-pressed="false"') + f'><small>{t}</small>{ltr("$" + str(a))}<em>{L("a week", "در هفته")}</em></button>' for a, t in plans)
    s1 = f'''<div class="gv-am py-am">{chips}</div>
      <p class="small">{L("All classes and family benefits are included. Optional online classes are $30 a month extra. Tell the Maktab if you would like them.", "تمام کلاس‌ها و امتیازهای خانواده شامل است. کلاس‌های آنلاین اختیاری است و ۳۰ دالر در ماه بیشتر می‌شود. اگر می‌خواهید به مکتب بگویید.")}</p>'''
    s2 = f'''<p>{L("Open your banking app, choose to pay someone new, and paste each line.", "اپ بانکی خود را باز کنید، پرداخت به شخص جدید را انتخاب کنید و هر خط را جای‌گذاری کنید.")}</p>
      <div class="bank big">{row(L("Account name", "نام حساب"), LEGAL)}{row("BSB", "065-167", True)}{row(L("Account number", "شماره حساب"), "10581185")}<div><span>{L("Amount", "مبلغ")}</span><span class="v"><b dir="ltr" data-pshow>$30</b><button class="copy" data-copy="30" data-pcopy>{L("Copy", "کپی")}</button></span></div><div><span>{L("Description", "توضیح")}</span><span class="v"><b dir="ltr" data-pref>Maktab ONE</b><button class="copy" data-copy="Maktab ONE" data-prefc>{L("Copy", "کپی")}</button></span></div></div>
      <p class="small"><span data-prefn>{L("After “Maktab ONE”, please add your member number (for example M-1024) or your family name, so the Maktab knows the payment is yours.", "بعد از «Maktab ONE» لطفاً شماره عضویت خود (مثلاً M-1024) یا نام فامیلی خود را بنویسید تا مکتب بداند پرداخت از شماست.")}</span><span data-prefy hidden>{L("Your member number is in the description, so the Maktab knows the payment is yours.", "شماره عضویت شما در توضیح است تا مکتب بداند پرداخت از شماست.")}</span> {L("The account is in the Maktab’s legal name,", "حساب به نام قانونی مکتب است:")} <b>{ltr(LEGAL)}</b>.</p>'''
    en = lambda w: L(f"<b>{w}</b>", f'<b dir="ltr">{w}</b>')
    s3 = '<ul class="gv-l"><li>' + "</li><li>".join([
        L("Before you confirm, look for an option called ", "پیش از تأیید، گزینه‌ای به یکی از این نام‌ها را پیدا کنید: ") + L(", ", "، ").join(en(w) for w in ("Repeat", "Recurring", "Schedule", "Frequency")) + ".",
        L("Set it to ", "آن را روی ") + en("Weekly") + L(" and pick the day that suits you.", " (هفته‌وار) بگذارید و روزی را که برایتان مناسب است انتخاب کنید."),
        L("Choose <b>no end date</b>. You can change or stop it in your banking app at any time.", "گزینه <b>بدون تاریخ ختم</b> را انتخاب کنید. هر وقت بخواهید می‌توانید آن را در اپ بانکی خود تغییر دهید یا متوقف کنید."),
        L("Check the recipient and the amount, then confirm.", "گیرنده و مبلغ را بررسی کنید و سپس تأیید کنید."),
    ]) + "</li></ul>"
    return phead(L("Maktab ONE", "مکتب وان"), L("Pay your membership", "پرداخت عضویت"),
                 L("Set up one weekly bank transfer. It takes about two minutes, and there are no fees.", "یک انتقال بانکی هفته‌وار تنظیم کنید. حدود دو دقیقه وقت می‌گیرد و هیچ فیسی ندارد."),
                 "premium-giving.webp", "").replace('class="phead img"', 'class="phead img slim"') + f'''
<section class="secs"><div class="wrap">
  {one_steps(3)}
  <div class="give card" data-pay>
    <div class="gv-h"><h2>{L("Pay in three steps", "پرداخت در سه قدم")}</h2><a class="textlink" href="{url("membership/")}">{L("Not a member yet? Fill in the form first", "هنوز عضو نیستید؟ اول فورم را پر کنید")}</a></div>
    {step(1, L("Choose your family", "خانواده خود را انتخاب کنید"), s1)}
    {step(2, L("Copy the details into your banking app", "معلومات را در اپ بانکی خود کپی کنید"), s2)}
    {step(3, L("Make it repeat every week", "آن را هر هفته تکرار کنید"), s3)}
  </div>
  <div class="card py-in"><h2>{L("Included in Maktab ONE", "در مکتب وان شامل است")}</h2><div class="py-ing">{one_incl()}</div></div>
  {notice(L("Questions about your payment?", "سؤالی درباره پرداخت دارید؟"), L("Contact the Maktab:", "با مکتب تماس بگیرید:") + f' <a class="textlink" href="{TEL}">{phone()}</a>')}
</div></section>'''


PAGES.append(("membership/pay/", pay, ("Pay your Maktab ONE membership", "پرداخت عضویت مکتب وان")))


def events_home():
    return f'''<section class="sec evh" data-evhome hidden><div class="wrap">
  <span class="pill gr">{L("At the Maktab", "در مکتب")}</span>
  <h2 style="margin-top:18px">{L("Upcoming programs.", "برنامه‌های پیش رو")}</h2>
  <p class="lead">{L("Everyone is welcome. Bring your family.", "همه خوش آمدید. خانواده‌تان را بیاورید.")}</p>
  <div class="card occs ev-list" data-events="3" data-lang="{LANG}"></div>
  <p style="margin-top:22px"><a class="textlink" href="{url("events/")}">{L("See all programs", "دیدن همه برنامه‌ها")}</a></p>
</div></section>'''


def events():
    return phead(L("At the Maktab", "در مکتب"), L("Programs and events", "برنامه‌ها و مراسم"),
                 L("Celebrations, commemorations and community programs at Maktab Alzahra. Everyone is welcome.", "جشن‌ها، مراسم یادبود و برنامه‌های اجتماعی در مکتب الزهرا. همه خوش آمدید."),
                 "courtyard-800.webp", "").replace('class="phead img"', 'class="phead img slim"') + f'''
<section class="secs"><div class="wrap">
  <h2 class="stitle" style="margin-top:0">{L("Coming up", "برنامه‌های پیش رو")}</h2>
  <div class="card occs ev-list" data-events="30" data-lang="{LANG}" data-empty="{L("No programs are listed right now. New programs are posted here and on our WhatsApp channel.", "فعلاً برنامه‌ای ثبت نشده است. برنامه‌های تازه اینجا و در کانال واتساپ ما اعلام می‌شود.")}">
    <noscript><p class="ev-none">{L("Please contact the Maktab to ask about upcoming programs.", "برای معلومات درباره برنامه‌های پیش رو لطفاً با مکتب تماس بگیرید.")}</p></noscript>
  </div>
  <div data-evpast hidden>
    <h2 class="stitle">{L("Recent programs", "برنامه‌های اخیر")}</h2>
    <div class="card occs ev-list past" data-events-past data-lang="{LANG}"></div>
  </div>
  <div class="card pad ev-more"><h3>{L("Never miss a program", "هیچ برنامه‌ای را از دست ندهید")}</h3><p>{L("Follow our WhatsApp channel for reminders, or become a member and we will let you know.", "برای یادآوری‌ها کانال واتساپ ما را دنبال کنید، یا عضو شوید تا شما را باخبر کنیم.")}</p>
    <p class="ev-btns"><a class="btn b1" href="{WA}" target="_blank" rel="noopener">{L("WhatsApp channel", "کانال واتساپ")}</a> <a class="btn b2" href="{url("membership/")}">{L("Become a member", "عضو شوید")}</a></p></div>
</div></section>'''


def privacy():
    M = '<a class="textlink" href="mailto:info@maktabalzahra.org.au" dir="ltr">info@maktabalzahra.org.au</a>'
    def sec(t, *ps):
        return f'<section><h2>{t}</h2>' + "".join(p if p.startswith("<ul") else f"<p>{p}</p>" for p in ps) + '</section>'
    def ul(*li):
        return "<ul>" + "".join(f"<li>{x}</li>" for x in li) + "</ul>"
    body = "".join([
        sec(L("In short", "خلاصه"),
            ul(L("We only collect what you choose to give us.", "ما تنها معلوماتی را جمع می‌کنیم که خودتان به ما می‌دهید."),
               L("We use it only to run the Maktab: classes, membership and replying to you.", "از آن تنها برای کارهای مکتب استفاده می‌کنیم: کلاس‌ها، عضویت و پاسخ دادن به شما."),
               L("We never sell it and we do not use it for advertising.", "هرگز آن را نمی‌فروشیم و برای تبلیغات استفاده نمی‌کنیم."),
               L("You can ask to see, correct or delete your details at any time.", "هر وقت بخواهید می‌توانید معلومات خود را ببینید، اصلاح کنید یا حذف کنید."))),
        sec(L("Who we are", "ما کی هستیم"),
            L(f"This website belongs to Maktab Alzahra SA ({LEGAL}), an Islamic educational and community organisation at 20 Kylie Crescent, Ingle Farm, South Australia.",
              f"این وب‌سایت مربوط به مکتب الزهرا ({ltr(LEGAL)}) است؛ یک نهاد آموزشی و اجتماعی اسلامی در <bdi dir=\"ltr\">20 Kylie Crescent, Ingle Farm</bdi>، آسترالیای جنوبی.")),
        sec(L("What we collect", "چه معلوماتی جمع می‌کنیم"),
            ul(L("<b>Class registration and the portal.</b> The parent’s name and contact details, the student’s name and age, the class, attendance, and messages and notices sent inside the portal.", "<b>ثبت‌نام کلاس و پورتال.</b> نام و راه تماس والدین، نام و سن شاگرد، کلاس، حاضری، و پیام‌ها و اعلان‌هایی که در داخل پورتال فرستاده می‌شود."),
               L("<b>Membership form.</b> Your name, mobile number, email, home address and suburb, the names and ages of children you add, and how you would like us to contact you.", "<b>فورم عضویت.</b> نام، شماره موبایل، ایمیل، آدرس خانه و محله، نام و سن فرزندانی که اضافه می‌کنید، و روشی که می‌خواهید با شما تماس بگیریم."),
               L("<b>Contact form.</b> Your name, how to reach you and your message. It is sent to the Maktab’s email. It is not kept on the website.", "<b>فورم تماس.</b> نام شما، راه تماس و پیام شما. این پیام به ایمیل مکتب فرستاده می‌شود و در وب‌سایت نگهداری نمی‌شود."),
               L("<b>Visitor count.</b> We count how many people open each page each day, which language they read and whether they use a phone or a computer. We keep only daily totals. We do not keep your internet address and we do not build a profile of you.", "<b>شمار بازدیدکنندگان.</b> ما می‌شماریم هر روز چند نفر هر صفحه را باز می‌کنند، به کدام زبان می‌خوانند و از موبایل استفاده می‌کنند یا کمپیوتر. تنها مجموع روزانه را نگه می‌داریم. آدرس انترنتی شما را نگه نمی‌داریم و از شما پروفایل نمی‌سازیم."))),
        sec(L("Cookies", "کوکی‌ها"),
            L("The public website does not use cookies. The student and staff portal uses one cookie, only to keep you signed in. There are no advertising or tracking cookies.", "وب‌سایت عمومی از کوکی استفاده نمی‌کند. پورتال شاگردان و کارمندان تنها از یک کوکی استفاده می‌کند تا شما وارد حساب‌تان بمانید. هیچ کوکی تبلیغاتی یا ردیابی وجود ندارد.")),
        sec(L("Other services on this website", "خدمات دیگر در این وب‌سایت"),
            L("The Contact page shows a Google map, and when the Maktab is live the home page can show a YouTube video. When these load, Google receives the usual technical information from your browser, under Google’s own privacy policy. Links to Instagram, YouTube and WhatsApp take you to those services.", "صفحه تماس یک نقشه گوگل را نشان می‌دهد و وقتی مکتب پخش زنده دارد، صفحه اول می‌تواند یک ویدیوی یوتیوب را نشان دهد. وقتی این‌ها باز می‌شوند، گوگل معلومات فنی معمول را از مرورگر شما دریافت می‌کند، طبق سیاست حریم خصوصی خود گوگل. لینک‌های اینستاگرام، یوتیوب و واتساپ شما را به همان خدمات می‌برد.")),
        sec(L("Who can see your details", "چه کسی معلومات شما را می‌بیند"),
            L("Only the Maktab’s authorised administrators can see registration and membership details. Teachers see only the students in their own classes. We do not sell your details, and we do not share them with anyone outside the Maktab unless the law requires it.", "تنها مدیران مجاز مکتب می‌توانند معلومات ثبت‌نام و عضویت را ببینند. معلمان تنها شاگردان کلاس خودشان را می‌بینند. ما معلومات شما را نمی‌فروشیم و با هیچ‌کس بیرون از مکتب شریک نمی‌کنیم، مگر اینکه قانون لازم بداند.")),
        sec(L("Where it is kept", "کجا نگهداری می‌شود"),
            L("Your details are kept on the secure servers of our website hosting company. These servers may be outside Australia. The portal is protected by passwords, and administrators use a second sign-in step.", "معلومات شما در سرورهای امن شرکت میزبانی وب‌سایت ما نگهداری می‌شود. این سرورها ممکن است بیرون از آسترالیا باشند. پورتال با رمز عبور محافظت می‌شود و مدیران یک مرحله دوم ورود نیز دارند.")),
        sec(L("Children", "کودکان"),
            L("Children’s details are given by a parent or guardian, and are used only for classes and safety at the Maktab. We do not publish a child’s name or photo without the parent’s permission.", "معلومات کودکان را والدین یا سرپرست می‌دهند و تنها برای کلاس‌ها و ایمنی در مکتب استفاده می‌شود. ما نام یا عکس هیچ کودکی را بدون اجازه والدین نشر نمی‌کنیم.")),
        sec(L("Your choices", "انتخاب‌های شما"),
            L(f"You can ask us to show you the details we hold about you or your child, to correct them, or to delete them. Email {M} or speak to the Maktab office, and we will help you.", f"می‌توانید از ما بخواهید معلوماتی را که از شما یا فرزندتان داریم نشان دهیم، اصلاح کنیم یا حذف کنیم. به {M} ایمیل بفرستید یا با دفتر مکتب صحبت کنید؛ ما کمک‌تان می‌کنیم."),
            L("We keep details only while they are needed for the Maktab’s work.", "ما معلومات را تنها تا زمانی نگه می‌داریم که برای کار مکتب لازم باشد.")),
        sec(L("Changes to this page", "تغییرات این صفحه"),
            L("If we change how we handle your details, we will update this page.", "اگر روش کار ما با معلومات شما تغییر کند، این صفحه را به‌روز می‌کنیم.")),
    ])
    return phead(L("Your privacy", "حریم خصوصی شما"), L("Privacy", "حریم خصوصی"),
                 L("What we collect, why we collect it, and the choices you have. In plain words.", "چه چیزی جمع می‌کنیم، چرا جمع می‌کنیم و چه انتخاب‌هایی دارید. به زبان ساده."),
                 "madinah-green-dome-736.webp", "").replace('class="phead img"', 'class="phead img slim"') + f'''
<section class="secs"><div class="wrap">
  <div class="card pv">{body}<p class="pv-d">{L("Last updated: December 2026", "آخرین به‌روزرسانی: دسمبر ۲۰۲۶")}</p></div>
</div></section>'''


PAGES.append(("events/", events, ("Programs and events", "برنامه‌ها و مراسم")))
PAGES.append(("privacy/", privacy, ("Privacy", "حریم خصوصی")))


def faq():
    import json
    import re as _re
    reg, por = url("registration/"), "/portal/"
    def a(href, t):
        return f'<a class="textlink" href="{href}">{t}</a>'
    G = [
        (L("Quran classes", "کلاس‌های قرآن"), [
            (L("How much are the Quran classes?", "فیس کلاس‌های قرآن چقدر است؟"),
             L("All classes are included in Maktab ONE membership, from $30 a week per family. Without membership, classes are $100 a month for each student.", "تمام کلاس‌ها در عضویت مکتب وان شامل است، از ۳۰ دالر در هفته برای هر خانواده. بدون عضویت، کلاس‌ها ماهانه ۱۰۰ دالر برای هر شاگرد است."), ""),
            (L("Who can join the classes?", "چه کسانی می‌توانند در کلاس‌ها شرکت کنند؟"),
             L("All ages are welcome: children, young people and adults.", "همه سنین خوش آمدید: کودکان، نوجوانان و بزرگسالان."), ""),
            (L("When are the classes?", "کلاس‌ها چه وقت است؟"),
             L("Every Saturday and Sunday morning. Please arrive by 9:40 am. The classroom doors close at 10:00 am.", "هر شنبه و یکشنبه صبح. لطفاً تا ساعت ۹:۴۰ صبح برسید. دروازه صنف ساعت ۱۰:۰۰ بسته می‌شود."), ""),
            (L("Where are the classes?", "کلاس‌ها کجا است؟"),
             L("At 20 Kylie Crescent, Ingle Farm, in Adelaide, South Australia.", "در <bdi dir=\"ltr\">20 Kylie Crescent, Ingle Farm</bdi>، ادلاید، آسترالیای جنوبی."),
             a(MAP, L("Open the map", "باز کردن نقشه"))),
            (L("What should students bring?", "شاگردان چه چیزهایی بیاورند؟"),
             L("A whiteboard, markers, notebooks and pencils, a bag, and their completed homework sheets. Students who come without these materials will not be permitted to attend.", "وایت‌بورد، مارکر، کتابچه و پنسل، بکس، و ورق‌های کار خانگی تکمیل‌شده. شاگردانی که بدون این وسایل بیایند اجازه شرکت در کلاس را ندارند."), ""),
        ]),
        (L("Registration", "ثبت‌نام"), [
            (L("How do I register for Quran classes?", "چطور در کلاس‌های قرآن ثبت‌نام کنم؟"),
             L("Register online. The form is short and takes a few minutes. A family can register all of its children in one go.", "آنلاین ثبت‌نام کنید. فورم کوتاه است و چند دقیقه وقت می‌گیرد. یک خانواده می‌تواند همه فرزندان خود را یکجا ثبت‌نام کند."),
             a(reg, L("Go to registration", "رفتن به ثبت‌نام"))),
            (L("What does the registration form ask?", "فورم ثبت‌نام چه چیزهایی می‌پرسد؟"),
             L("The student’s full name and date of birth, their Quran level, the suburb, a parent or guardian’s name and phone number for children, an emergency contact, and any health note our staff should know.", "نام کامل و تاریخ تولد شاگرد، سطح قرآن، محله، نام و شماره تلفن والدین یا سرپرست برای کودکان، یک تماس اضطراری، و هر نکته صحی که کارمندان ما باید بدانند."), ""),
            (L("What happens after I register?", "بعد از ثبت‌نام چه می‌شود؟"),
             L("Maktab staff check every registration. Once yours is approved, you can sign in to the student portal.", "کارمندان مکتب هر ثبت‌نام را بررسی می‌کنند. وقتی ثبت‌نام شما تأیید شد، می‌توانید وارد پورتال شاگردان شوید."), ""),
        ]),
        (L("The Maktab app", "برنامهٔ مکتب"), [
            (L("Is there an app for students and families?", "آیا برای شاگردان و خانواده‌ها برنامه (اپ) وجود دارد؟"),
             L("Yes, and it is free. In the app you can see attendance, homework, exam results, points and notices from the Maktab. It is not in the App Store or Google Play. You add it to your phone from our website.", "بلی، و رایگان است. در برنامه می‌توانید حاضری، کار خانگی، نتایج امتحان، امتیازها و اعلان‌های مکتب را ببینید. این برنامه در App Store یا Google Play نیست. آن را از وب‌سایت ما به مبایل خود اضافه می‌کنید."),
             a(por + "?p=app&amp;lang=" + LANG, L("Get the app", "گرفتن برنامه"))),
            (L("I forgot my password. What do I do?", "رمز خود را فراموش کرده‌ام. چه کنم؟"),
             L("On the sign-in page, choose “Forgot your password?”. Maktab staff will contact you and give you a temporary password.", "در صفحه ورود، «رمز را فراموش کرده‌اید؟» را انتخاب کنید. کارمندان مکتب با شما تماس می‌گیرند و یک رمز موقت می‌دهند."),
             a(por + "?lang=" + LANG, L("Open the sign-in page", "باز کردن صفحه ورود"))),
        ]),
        (L("Community and support", "جامعه و حمایت"), [
            (L("What is membership, and does it cost anything?", "عضویت چیست و آیا هزینه دارد؟"),
             L("Maktab ONE is one membership with all classes and family benefits included. It is from $30 a week per family (2 children $40, 3 children $50), paid by weekly bank transfer. One short form covers your whole family, and the Maktab confirms every membership.", "مکتب وان یک عضویت است که تمام کلاس‌ها و امتیازهای خانواده را شامل می‌شود. از ۳۰ دالر در هفته برای هر خانواده (دو فرزند ۴۰ دالر، سه فرزند ۵۰ دالر) و با انتقال بانکی هفته‌وار پرداخت می‌شود. یک فورم کوتاه برای تمام خانواده کافی است و مکتب هر عضویت را تأیید می‌کند."),
             a(url("membership/"), L("Become a member", "عضو شوید"))),
            (L("Are the programs open to everyone?", "آیا برنامه‌ها برای همه باز است؟"),
             L("Yes. Everyone is welcome at the Maktab’s programs. Bring your family.", "بلی. در برنامه‌های مکتب همه خوش آمدید. خانواده خود را بیاورید."),
             a(url("events/"), L("See upcoming programs", "دیدن برنامه‌های پیش رو"))),
            (L("How can I donate?", "چطور می‌توانم کمک مالی کنم؟"),
             L("By bank transfer, monthly or once. It takes about two minutes and there are no fees. The donations page shows the bank details step by step.", "از طریق انتقال بانکی، ماهانه یا یک‌بار. حدود دو دقیقه وقت می‌گیرد و هیچ فیس ندارد. صفحه کمک مالی جزئیات بانکی را قدم به قدم نشان می‌دهد."),
             a(url("donations/"), L("Go to donations", "رفتن به کمک مالی"))),
            (L("Can I volunteer?", "آیا می‌توانم داوطلب شوم؟"),
             L("You can offer a day of your time or share your skills. The volunteer page explains how.", "می‌توانید یک روز از وقت خود را بدهید یا مهارت‌های خود را شریک کنید. صفحه داوطلبی توضیح می‌دهد چطور."),
             a(url("volunteer/"), L("Go to volunteering", "رفتن به داوطلبی"))),
            (L("Can I ask an Islamic religious question?", "آیا می‌توانم پرسش دینی اسلامی بپرسم؟"),
             L("This website does not answer religious questions automatically. Enquiries are reviewed by an authorised religious representative. A way to send your questions is being prepared. Until then, please contact the Maktab.", "این وب‌سایت به پرسش‌های دینی به‌طور خودکار پاسخ نمی‌دهد. پرسش‌ها را نماینده مجاز دینی بررسی می‌کند. راهی برای فرستادن پرسش‌ها در حال آماده شدن است. تا آن زمان لطفاً با مکتب تماس بگیرید."),
             a(url("questions/"), L("How enquiries work", "روند پرسش‌ها"))),
            (L("How do I contact the Maktab?", "چطور با مکتب تماس بگیرم؟"),
             L("Email info@maktabalzahra.org.au, send a message from the contact page, or visit us at class on the weekend.", "به <bdi dir=\"ltr\">info@maktabalzahra.org.au</bdi> ایمیل بفرستید، از صفحه تماس پیام بفرستید، یا آخر هفته در کلاس به دیدن ما بیایید."),
             a(url("contact/"), L("Contact us", "تماس با ما"))),
        ]),
    ]
    plain = lambda t: _re.sub(r"<[^>]+>", "", t)
    ld = '<script type="application/ld+json">' + json.dumps({"@context": "https://schema.org", "@type": "FAQPage", "inLanguage": LANG,
        "mainEntity": [{"@type": "Question", "name": plain(q), "acceptedAnswer": {"@type": "Answer", "text": plain(an)}} for _, qs in G for q, an, _l in qs]}, ensure_ascii=False) + "</script>"
    def item(q, an, lk):
        more = f"<p>{lk}</p>" if lk else ""
        return f'<details class="fq"><summary><h3>{q}</h3><i></i></summary><div class="fq-a"><p>{an}</p>{more}</div></details>'
    body = "".join(f'<section class="fq-g"><h2>{g}</h2>' + "".join(item(*x) for x in qs) + '</section>' for g, qs in G)
    return phead(L("Good to know", "خوب است بدانید"), L("Common questions", "پرسش‌های متداول"),
                 L("Short answers about our Quran classes, registration, the app and the Maktab.", "پاسخ‌های کوتاه درباره کلاس‌های قرآن، ثبت‌نام، برنامه و مکتب."),
                 "courtyard-800.webp", "").replace('class="phead img"', 'class="phead img slim"') + f"""
<section class="secs"><div class="wrap">
  <div class="fq-w">{body}
  <div class="card pad fq-c"><div><h3>{L("Still have a question?", "هنوز پرسشی دارید؟")}</h3><p>{L("We are happy to help.", "خوشحال می‌شویم کمک کنیم.")}</p></div><a class="btn b1" href="{url("contact/")}">{L("Contact us", "تماس با ما")}</a></div></div>
</div></section>{ld}"""


PAGES.append(("faq/", faq, ("Common questions", "پرسش‌های متداول")))


def layout(slug, title, body):
    A = "../" * (1 + slug.count("/")) + "assets"
    other = "fa" if LANG == "en" else "en"
    name = L("Maktab Alzahra SA", "مکتب الزهرا")
    nav = [("", L("Home", "خانه")), ("about/", L("About", "درباره ما")), ("registration/", L("Quran classes", "کلاس‌های قرآن")),
           ("prayer-times/", L("Prayer times", "اوقات نماز")), ("calendar/", L("Calendar", "تقویم")), ("contact/", L("Contact", "تماس"))]
    more = [("events/", L("Programs", "برنامه‌ها")), ("masoomeen/", L("14 Masoomeen", "چهارده معصوم")), ("donations/", L("Donations", "کمک مالی")), ("volunteer/", L("Volunteer", "داوطلبی")), ("faq/", L("Common questions", "پرسش‌های متداول")), ("questions/", L("Religious questions", "پرسش‌های دینی"))]
    links = "".join(f'<a href="{url(s)}"{" class=on" if s == slug else ""}>{t}</a>' for s, t in nav)
    mlinks = "".join(f'<a href="{url(s)}"{" class=on" if s == slug else ""}><em>{i:02d}</em><span>{t}</span><i></i></a>' for i, (s, t) in enumerate(nav, 1))
    mico = {"events/": '<rect x="4" y="5.5" width="16" height="14.5" rx="2.5"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
            "masoomeen/": '<path d="M12 3l2.5 5.6 6 .7-4.5 4.1 1.3 6L12 16.3 6.7 19.4l1.3-6L3.5 9.3l6-.7z"/>',
            "donations/": '<path d="M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z"/>',
            "volunteer/": '<circle cx="9" cy="8" r="3.2"/><path d="M3 19.5c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.8M17.5 14.3c2.1.7 3.5 2.6 3.5 5.2"/>',
            "faq/": '<path d="M4 5.5h16v10.5H10l-4.5 3.5V16H4z"/><path d="M8 9.5h8M8 12.5h5"/>', "questions/": '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.3a2.6 2.6 0 1 1 3.7 2.5c-.8.4-1.2 1-1.2 2"/><path d="M12 17.2v.1"/>'}
    mmore = "".join(f'<a href="{url(s)}"{" class=on" if s == slug else ""}><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{mico[s]}</svg><span>{t}</span></a>' for s, t in more)
    mico.update({'': '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>', 'about/': '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.1"/>', 'registration/': '<path d="M4 5.5C6.5 4.5 9.5 4.5 12 6c2.5-1.5 5.5-1.5 8-.5v13c-2.5-1-5.5-1-8 .5-2.5-1.5-5.5-1.5-8-.5zM12 6v13"/>', 'prayer-times/': '<path d="M19 14.5A7.5 7.5 0 0 1 9.5 5a7.5 7.5 0 1 0 9.5 9.5z"/><path d="M17 3.5v3M15.5 5h3"/>', 'calendar/': '<rect x="4" y="5.5" width="16" height="14.5" rx="2.5"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>', 'contact/': '<path d="M4 6.5h16v11H4zM4 7l8 6 8-6"/>'})
    msvg = lambda k: f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{mico[k]}</svg>'
    mtiles = "".join(f'<a href="{url(s)}" class="{"g " if k >= 6 else ""}{"on" if s == slug else ""}"><u>{msvg(s)}</u><span>{t}</span></a>' for k, (s, t) in enumerate(nav + more[:3]))
    qs, qt = more[3]
    en_cls, fa_cls = ("on", "fa") if LANG == "en" else ("", "on fa")
    desc = L("Quran classes for all ages in Adelaide. Maktab Alzahra SA is a place for Islamic education and community.", "کلاس‌های قرآن برای همه سنین در ادلاید. مکتب الزهرا جایی برای آموزش اسلامی و جامعه است.")
    desc = {
        "about/": L("About Maktab Alzahra SA, an Islamic educational and community organisation in Adelaide, guided by the Quran and the Ahl al-Bayt (AS).", "درباره مکتب الزهرا، یک نهاد آموزشی و اجتماعی اسلامی در ادلاید، با رهنمایی قرآن و اهل بیت (ع)."),
        "registration/": L("Register for weekend Quran classes in Ingle Farm, Adelaide. Class times, what to bring and how to register online.", "ثبت نام در کلاس‌های قرآن آخر هفته در اینگل فارم، ادلاید. وقت کلاس‌ها، وسایل لازم و روش ثبت نام آنلاین."),
        "prayer-times/": L("Today's Shia prayer times in Adelaide: Imsak, Fajr, sunrise, Dhuhr, sunset and Maghrib, updated every day.", "اوقات نماز شیعی امروز در ادلاید: امساک، فجر، طلوع آفتاب، ظهر، غروب و مغرب، هر روز به‌روز می‌شود."),
        "calendar/": L("Shia Islamic calendar with today's Hijri date and upcoming days of remembrance for the Ahl al-Bayt (AS).", "تقویم اسلامی شیعی با تاریخ هجری امروز و مناسبت‌های پیش رو از اهل بیت (ع)."),
        "donations/": L("Support Quran classes in Adelaide. Donate to Maktab Alzahra SA by bank transfer, one-off or monthly.", "از کلاس‌های قرآن در ادلاید حمایت کنید. کمک به مکتب الزهرا از طریق انتقال بانکی، یک‌بار یا ماهانه."),
        "volunteer/": L("Volunteer with Maktab Alzahra SA in Adelaide. Give a day of your time or share your skills with the community.", "با مکتب الزهرا در ادلاید داوطلب شوید. یک روز از وقت خود را بدهید یا مهارت‌های خود را با جامعه شریک کنید."),
        "questions/": L("Send an Islamic religious question to Maktab Alzahra SA. Enquiries are reviewed by an authorised religious representative.", "پرسش دینی اسلامی خود را به مکتب الزهرا بفرستید. پرسش‌ها توسط نماینده مجاز دینی بررسی می‌شود."),
        "events/": L("Upcoming programs and events at Maktab Alzahra SA in Ingle Farm, Adelaide. Celebrations, commemorations and community programs. Everyone is welcome.", "برنامه‌ها و مراسم پیش رو در مکتب الزهرا، اینگل فارم، ادلاید. جشن‌ها، مراسم یادبود و برنامه‌های اجتماعی. همه خوش آمدید."),
        "faq/": L("Common questions about Maktab Alzahra SA in Adelaide: Quran classes and fees, days and times, the venue in Ingle Farm, registration, the student app and membership.", "پرسش‌های متداول درباره مکتب الزهرا در ادلاید: کلاس‌های قرآن و فیس، روزها و ساعت‌ها، محل کلاس در اینگل فارم، ثبت‌نام، برنامهٔ شاگردان و عضویت."),
        "privacy/": L("How Maktab Alzahra SA collects, uses and protects your details. Written in plain words.", "مکتب الزهرا چگونه معلومات شما را جمع، استفاده و محافظت می‌کند. به زبان ساده."),
        "membership/pay/": L("Pay your Maktab ONE membership by weekly bank transfer, in three steps.", "عضویت مکتب وان را با انتقال بانکی هفته‌وار در سه قدم پرداخت کنید."),
        "membership/": L("Join Maktab ONE at Maktab Alzahra SA in Adelaide. One membership with all classes and family benefits, from $30 a week per family.", "به مکتب وان در مکتب الزهرا ادلاید بپیوندید. یک عضویت با تمام کلاس‌ها و امتیازهای خانواده، از ۳۰ دالر در هفته برای هر خانواده."),
        "contact/": L("Contact Maktab Alzahra SA. Class venue at 20 Kylie Crescent, Ingle Farm, Adelaide, with phone, map and social media.", "تماس با مکتب الزهرا. محل کلاس در 20 Kylie Crescent، اینگل فارم، ادلاید، با تلفن، نقشه و شبکه‌های اجتماعی."),
        "masoomeen/": L("The Fourteen Masoomeen (AS): names, titles and the days of birth and martyrdom of the Prophet, Lady Fatimah and the Twelve Imams.", "چهارده معصوم (ع): نام‌ها، القاب و روزهای ولادت و شهادت پیامبر، حضرت فاطمه و دوازده امام."),
    }.get(slug, desc)
    ld = ""
    if not slug:
        import json
        ld = '<script type="application/ld+json">' + json.dumps({
            "@context": "https://schema.org", "@type": "EducationalOrganization", "name": "Maktab Alzahra SA", "legalName": LEGAL,
            "url": BASE + "/" + LANG + "/", "logo": BASE + "/assets/logo-288.png", "image": BASE + "/assets/share-" + LANG + ".jpg",
            "description": desc,
            "address": {"@type": "PostalAddress", "streetAddress": "20 Kylie Crescent", "addressLocality": "Ingle Farm", "addressRegion": "SA", "postalCode": "5098", "addressCountry": "AU"},
            "areaServed": "Adelaide", "isAccessibleForFree": True, "hasMap": MAP,
            "openingHoursSpecification": [{"@type": "OpeningHoursSpecification", "dayOfWeek": ["Saturday", "Sunday"], "opens": "09:40"}],
            "telephone": "+61414012964", "email": "info@maktabalzahra.org.au", "sameAs": [IG, YT, WA]}, ensure_ascii=False) + "</script>"
    html = f'''<!doctype html>
<html lang="{LANG}" dir="{L("ltr", "rtl")}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title} | {name}</title>
<meta name="description" content="{desc}">
<link rel="canonical" href="{BASE}/{LANG}/{slug}">
<link rel="alternate" hreflang="en" href="{BASE}/en/{slug}">
<link rel="alternate" hreflang="fa" href="{BASE}/fa/{slug}">
<link rel="alternate" hreflang="x-default" href="{BASE}/en/{slug}">
<meta name="theme-color" content="#0f5a33">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Maktab Alzahra SA">
<meta property="og:title" content="{title} | {name}">
<meta property="og:description" content="{desc}">
<meta property="og:url" content="{BASE}/{LANG}/{slug}">
<meta property="og:image" content="{BASE}/assets/share-{LANG}.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="{L("en_AU", "fa_AF")}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{A}}/logo-288.png">
<link rel="apple-touch-icon" href="{{A}}/logo-288.png">
{ld}
<link rel="stylesheet" href="{{A}}/style.css?v=59">
</head>
<body>
<a class="skip" href="#main">{L("Skip to content", "رفتن به محتوا")}</a>
<div class="appb" data-appb hidden><img src="/portal/icon-192.png" alt="" width="40" height="40"><span><b>{L("Get the Maktab app", "برنامه مکتب را بگیرید")}</b><small>{L("For students and families. Free.", "برای شاگردان و خانواده‌ها. رایگان.")}</small></span><a class="appb-g" href="/portal/?p=app&amp;lang={LANG}">{L("Get", "گرفتن")}</a><button type="button" data-appb-x aria-label="{L("Close", "بستن")}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
<div class="navwrap"><div class="wrap">
  <nav>
    <a class="l" href="{url()}"><img src="{{A}}/logo-160.webp" alt="Maktab Al-Zahra"><span class="bn"><b>{name}</b><small dir="ltr">{LEGAL}</small></span></a>
    <div class="m">{links}</div>
    <div class="r"><button class="sbtn" type="button" data-search aria-label="{L("Search", "جستجو")}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></svg></button><div class="lang"><a class="{en_cls}" href="/en/{slug}">EN</a><a class="{fa_cls}" href="/fa/{slug}">دری</a></div><details class="acct"><summary class="btn b2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/></svg>{L("Log in", "ورود")}<i></i></summary><div class="acct-m"><a href="/portal/?lang={LANG}"><u><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 9.5 12 5l9.5 4.5L12 14z"/><path d="M6.5 11.6v4.2c1.5 1.4 3.4 2.2 5.5 2.2s4-.8 5.5-2.2v-4.2"/></svg></u><span><b>{L("Student login", "ورود شاگردان")}</b><small>{L("Attendance, homework, timetable", "حاضری، کار خانگی، تقسیم اوقات")}</small></span></a><a href="/portal/staff/?lang={LANG}"><u><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg></u><span><b>{L("Staff login", "ورود کارمندان")}</b><small>{L("Teachers and admin", "استادان و مدیر")}</small></span></a><a class="nw" href="{url("registration/")}#join"><u><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19l1-4L16.5 4.5a2.1 2.1 0 0 1 3 3L9 18z"/><path d="M14.5 6.5l3 3"/></svg></u><span><b>{L("New student?", "شاگرد نو؟")}</b><small>{L("Register online", "ثبت نام آنلاین")}</small></span></a></div></details><a class="btn b1 reg" href="{url("registration/")}#join">{L("Register", "ثبت نام")}</a>
      <button class="burger" data-menu aria-label="{L("Menu", "منو")}"><svg width="18" height="12" viewBox="0 0 18 12" stroke="#fff" stroke-width="2" stroke-linecap="round"><path d="M1 1h16M1 6h16M1 11h16"/></svg></button></div>
  </nav>
</div></div>
<div class="mmenu v3" aria-hidden="true" role="dialog" aria-label="{L("Menu", "منو")}">
  <div class="mm-bg" data-menu></div>
  <div class="mm-sheet">
    <div class="mm-grab" data-menu></div>
    <div class="mm-top"><b>{L("Menu", "منو")}</b><div class="mm-tr"><button class="sbtn" type="button" data-search aria-label="{L("Search", "جستجو")}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></svg></button><div class="lang"><a class="{en_cls}" href="/en/{slug}">EN</a><a class="{fa_cls}" href="/fa/{slug}">دری</a></div><button class="x" data-menu aria-label="{L("Close", "بستن")}"><svg width="14" height="14" viewBox="0 0 16 16" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M2 2l12 12M14 2L2 14"/></svg></button></div></div>
    <div class="mm-grid">{mtiles}</div>
    <div class="mm-grid mm-g2"><a href="{url(qs)}" class="{"on" if qs == slug else ""}"><u>{msvg(qs)}</u><span>{qt}</span></a><a class="lgn" href="/portal/?lang={LANG}"><u><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 9.5 12 5l9.5 4.5L12 14z"/><path d="M6.5 11.6v4.2c1.5 1.4 3.4 2.2 5.5 2.2s4-.8 5.5-2.2v-4.2"/></svg></u><span>{L("Student login", "ورود شاگردان")}</span></a><a class="lgn" href="/portal/staff/?lang={LANG}"><u><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg></u><span>{L("Staff login", "ورود کارمندان")}</span></a></div>
    <div class="mm-btns"><a class="btn mm-reg" href="{url("registration/")}#join"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19l1-4L16.5 4.5a2.1 2.1 0 0 1 3 3L9 18z"/><path d="M14.5 6.5l3 3"/></svg>{L("Register online", "ثبت نام آنلاین")}</a><a class="btn mm-call" href="{TEL}" aria-label="{L("Call", "تماس")}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 3.5h3l1.5 4-2 1.5a11 11 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7a2 2 0 0 1 2-2.2z"/></svg>{L("Call", "تماس")}</a></div>
    <div class="mm-soc"><a href="{WA}">{L("WhatsApp", "واتساپ")}</a><a href="{IG}">{L("Instagram", "اینستاگرام")}</a><a href="{YT}">{L("YouTube", "یوتیوب")}</a></div>
  </div>
</div>
<div class="srch" hidden role="dialog" aria-modal="true" aria-label="{L("Search", "جستجو")}" data-src="{{A}}/search-{LANG}.json?v={TODAY}" data-none="{L("Nothing found for", "چیزی پیدا نشد برای")}" data-fail="{L("Search could not load. Please try again.", "جستجو باز نشد. لطفاً دوباره کوشش کنید.")}" data-cal="{url("calendar/")}" data-caln="{L("Calendar", "تقویم")}" data-mz="{url("masoomeen/")}" data-mzn="{L("14 Masoomeen", "چهارده معصوم")}">
  <div class="sr-bg" data-search-x></div>
  <div class="sr-box">
    <div class="sr-top"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></svg><input type="search" placeholder="{L("Search the website", "جستجو در وب‌سایت")}" aria-label="{L("Search the website", "جستجو در وب‌سایت")}" autocomplete="off" spellcheck="false" enterkeyhint="search"><button class="sr-x" type="button" data-search-x aria-label="{L("Close", "بستن")}"><svg width="13" height="13" viewBox="0 0 16 16" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M2 2l12 12M14 2L2 14"/></svg></button></div>
    <div class="sr-res" aria-live="polite"></div>
    <div class="sr-sug"><b>{L("Pages", "صفحه‌ها")}</b><div>{"".join(f'<a href="{url(s2)}">{t2}</a>' for s2, t2 in nav[1:] + more)}</div></div>
  </div>
</div>
<main id="main">{body}</main>
<footer><div class="wrap">
  <div class="foot">
    <div><div class="l"><img src="{{A}}/logo-160.webp" alt=""><span class="bn"><b>{name}</b><small dir="ltr">{LEGAL}</small></span></div><p>{L("An Islamic educational and community organisation in Adelaide.", "یک نهاد آموزشی و اجتماعی اسلامی در ادلاید.")}</p></div>
    <div><h5>{L("Learn", "آموزش")}</h5><ul>{"".join(f'<li><a href="{url(s2)}">{t}</a></li>' for s2, t in [("registration/", L("Quran classes", "کلاس‌های قرآن")), ("prayer-times/", L("Prayer times", "اوقات نماز")), ("events/", L("Programs and events", "برنامه‌ها و مراسم")), ("calendar/", L("Islamic calendar", "تقویم اسلامی")), ("masoomeen/", L("14 Masoomeen", "چهارده معصوم")), ("faq/", L("Common questions", "پرسش‌های متداول"))])}</ul></div>
    <div><h5>{L("Support", "حمایت")}</h5><ul>{"".join(f'<li><a href="{url(s2)}">{t}</a></li>' for s2, t in [("donations/", L("Donations", "کمک مالی")), ("membership/", L("Join Maktab ONE", "عضویت مکتب وان")), ("volunteer/", L("Volunteer", "داوطلبی")), ("questions/", L("Islamic questions", "پرسش‌های دینی")), ("about/", L("About us", "درباره ما"))])}<li><a href="/portal/?lang={LANG}">{L("Student login", "ورود شاگردان")}</a></li><li><a href="/portal/staff/?lang={LANG}">{L("Staff login", "ورود کارمندان")}</a></li></ul></div>
    <div class="fcon"><h5>{L("Contact", "تماس")}</h5><a class="fcall" href="{TEL}">{phone()}</a><p class="fhrs">{L("Every day, 8 am to 8 pm", "هر روز، ۸ صبح تا ۸ شب")}</p><p class="fhrs"><a href="mailto:info@maktabalzahra.org.au" dir="ltr" style="color:var(--green);text-decoration:underline">info@maktabalzahra.org.au</a></p><div class="fsoc"><a href="{IG}">{L("Instagram", "اینستاگرام")}</a><a href="{YT}">{L("YouTube", "یوتیوب")}</a><a href="{WA}">{L("WhatsApp", "واتساپ")}</a></div></div>
  </div>
  <div class="fb"><span>{L("© 2026 Maktab Alzahra SA", "© ۲۰۲۶ مکتب الزهرا")} ({ltr(LEGAL)}){L(", Adelaide, South Australia", "، ادلاید، آسترالیای جنوبی")}</span><span><a href="{url("privacy/")}">{L("Privacy", "حریم خصوصی")}</a> | <a href="/en/{slug}">English</a> | <a class="fa" href="/fa/{slug}">دری</a></span></div>
  <p class="fsh">{share_btn("fshl")}</p>
  <p class="fby">{L("Website by", "طراحی وب‌سایت:")} <a href="https://afgweb.com.au" target="_blank" rel="noopener"><bdi dir="ltr">AFG Web</bdi></a></p>
</div></footer>
<script src="{{A}}/calc.js?v=3"></script>
<script src="{{A}}/people.js?v=2"></script>
<script src="{{A}}/app.js?v=29"></script>
<script src="{{A}}/mood.js?v=13"></script>
</body>
</html>
'''
    html = html.replace(' class=on>', ' class=on aria-current="page">')
    html = html.replace(' ar"', ' ar" lang="ar"').replace('class="ar"', 'class="ar" lang="ar"')
    head, sep, rest = html.partition('<main id="main">')
    rest = rest.replace('<img src=', '<img loading="lazy" decoding="async" src=')
    rest = rest.replace('<img loading="lazy" decoding="async" src=', '<img fetchpriority="high" decoding="async" src=', 1)
    return (head + sep + rest).replace("{A}", A)


def notfound():
    return f'''<header class="phead img"><div class="hero-bg"><img src="{{A}}/hero-contact.webp" alt=""></div><div class="wrap"><div class="phead-g">
  <div><span class="pill">{L("Page not found", "صفحه پیدا نشد")}</span><h1>{L("This page isn’t here.", "این صفحه اینجا نیست")}</h1>
    <p class="lead">{L("The link may be old, or the address may have a typo. These pages can help you find what you need.", "ممکن است لینک قدیمی باشد یا آدرس اشتباه نوشته شده باشد. این صفحه‌ها می‌توانند کمک کنند.")}</p>
    <div class="cta"><a class="btn b1" href="{url()}">{L("Go to the home page", "رفتن به صفحه اصلی")}</a><a class="btn b2" href="{url("registration/")}">{L("Quran classes", "کلاس‌های قرآن")}</a><a class="btn b2" href="{url("contact/")}">{L("Contact us", "تماس با ما")}</a></div></div>
  <div><div class="ph"><img src="{{A}}/madinah-arch-736.webp" alt=""></div></div>
</div></div></header>'''


def search_rows(link, title, body):
    """Cuts a page into small pieces, one per heading, for the search bar: [link, page, heading, text]."""
    from html.parser import HTMLParser
    import re
    rows, cur = [], {"h": "", "t": [], "inh": False, "skip": 0}

    def flush():
        h = re.sub(r"\s+", " ", cur["h"]).strip()
        t = re.sub(r"\s+", " ", " ".join(cur["t"]).replace("--:--", " ")).strip()
        same = [r for r in rows if r[2] == h]
        if same and t:
            same[0][3] = (same[0][3] + " " + t).strip()
        elif not same and (h or len(t) > 15):
            rows.append([link, title, h, t])
        cur["h"], cur["t"] = "", []

    class P(HTMLParser):
        def handle_starttag(self, tag, attrs):
            if tag in ("script", "style", "svg", "select", "button", "form"):
                cur["skip"] += 1
            elif tag in ("h1", "h2", "h3") and not cur["skip"]:
                flush()
                cur["inh"] = True

        def handle_endtag(self, tag):
            if tag in ("script", "style", "svg", "select", "button", "form"):
                cur["skip"] -= 1
            elif tag in ("h1", "h2", "h3"):
                cur["inh"] = False

        def handle_data(self, data):
            if cur["skip"]:
                return
            if cur["inh"]:
                cur["h"] += " " + data
            else:
                cur["t"].append(data)

    P().feed(body)
    flush()
    return rows


def build():
    global LANG
    assets = os.path.join(OUT, "assets")
    os.makedirs(os.path.join(assets, "fonts"), exist_ok=True)
    for f in ("app.js", "calc.js", "mood.js", "people.js"):
        shutil.copy(os.path.join(ROOT, "src", f), assets)
    fonts = os.path.join(ROOT, "src", "fonts")
    for f in os.listdir(fonts):
        if f.endswith(".woff2"):
            shutil.copy(os.path.join(fonts, f), os.path.join(assets, "fonts"))
    shutil.copy(os.path.join(fonts, "fonts.css"), os.path.join(assets, "fonts.css"))  # fonts alone, for the member's invoice page
    with open(os.path.join(assets, "style.css"), "w", encoding="utf-8") as fh:  # the fonts and the design in one file
        fh.write(open(os.path.join(fonts, "fonts.css"), encoding="utf-8").read() + open(os.path.join(ROOT, "src", "style.css"), encoding="utf-8").read())
    for f in os.listdir(os.path.join(ROOT, "src", "images")):
        shutil.copy(os.path.join(ROOT, "src", "images", f), assets)
    portal = os.path.join(OUT, "portal")  # the family and staff portal (PHP)
    shutil.rmtree(portal, ignore_errors=True)
    shutil.copytree(os.path.join(ROOT, "src", "portal"), portal)
    urls = []
    sidx = {}
    for LANG in ("en", "fa"):
        for slug, fn, titles in PAGES:
            d = os.path.join(OUT, LANG, slug)
            os.makedirs(d, exist_ok=True)
            with open(os.path.join(d, "index.html"), "w", encoding="utf-8") as fh:
                body = fn()
                fh.write(layout(slug, L(*titles), body))
            sidx.setdefault(LANG, []).extend(search_rows(f"/{LANG}/{slug}", L(*titles), body))
            urls.append(f"{BASE}/{LANG}/{slug}")
    import json
    for lg, rows in sidx.items():  # what the search bar looks through, one small file per language
        with open(os.path.join(assets, f"search-{lg}.json"), "w", encoding="utf-8") as fh:
            json.dump(rows, fh, ensure_ascii=False, separators=(",", ":"))
    LANG = "en"
    page = layout("404/", "Page not found", notfound()).replace("../../assets", "/assets").replace('<link rel="canonical" href="' + BASE + '/en/404/">', '<meta name="robots" content="noindex">').replace('href="/en/404/"', 'href="/en/"').replace('href="/fa/404/"', 'href="/fa/"')
    import re as _re
    page = _re.sub(r'<link rel="alternate" hreflang="[^"]*" href="[^"]*">\n?', '', page).replace(BASE + '/en/404/', BASE + '/en/')
    with open(os.path.join(OUT, "404.html"), "w", encoding="utf-8") as fh:
        fh.write(page)
    os.makedirs(os.path.join(OUT, "screen"), exist_ok=True)
    with open(os.path.join(OUT, "screen", "index.html"), "w", encoding="utf-8") as fh:
        fh.write("""<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Scan to open | Maktab Alzahra SA</title><link rel="icon" href="/assets/logo-288.png"><link rel="stylesheet" href="/assets/style.css?v=59"></head>
<body class="bigs"><div class="bigs-bg"><img src="/assets/cinematic-shrine.webp" alt=""></div>
<main class="bigs-g">
  <div class="bigs-t"><img src="/assets/logo-288.png" alt="" width="120" height="120">
    <span class="bigs-k">Now open &nbsp;·&nbsp; <span lang="fa" dir="rtl">افتتاح شد</span></span>
    <h1>Maktab Alzahra SA</h1>
    <p class="bigs-fa" lang="fa" dir="rtl">وب‌سایت جدید مکتب الزهرا</p>
    <p class="bigs-s">Scan with your phone camera to open our new website</p>
    <p class="bigs-s fa" lang="fa" dir="rtl">با کمره موبایل خود اسکن کنید</p>
    <b class="bigs-u">maktabalzahra.org.au</b></div>
  <div class="bigs-q"><img src="/assets/qr-site.svg" alt="QR code for maktabalzahra.org.au"></div>
</main></body></html>""")
    with open(os.path.join(OUT, "index.html"), "w", encoding="utf-8") as fh:
        fh.write('<!doctype html><meta charset="utf-8"><title>Quran classes in Adelaide | Maktab Alzahra SA</title><meta name="description" content="Quran classes for all ages, every Saturday and Sunday in Ingle Farm, Adelaide."><meta property="og:type" content="website"><meta property="og:site_name" content="Maktab Alzahra SA"><meta property="og:title" content="Quran classes in Adelaide | Maktab Alzahra SA"><meta property="og:description" content="Quran classes for all ages, every Saturday and Sunday in Ingle Farm, Adelaide."><meta property="og:url" content="' + BASE + '/"><meta property="og:image" content="' + BASE + '/assets/share-en.jpg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image"><link rel="icon" href="/assets/logo-288.png"><meta http-equiv="refresh" content="0; url=/en/"><link rel="canonical" href="' + BASE + '/en/"><a href="/en/">Maktab Alzahra SA</a>\n')
    with open(os.path.join(OUT, "sitemap.xml"), "w", encoding="utf-8") as fh:
        fh.write('<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">\n' + "".join(f'  <url><loc>{u}</loc><lastmod>{TODAY}</lastmod><xhtml:link rel="alternate" hreflang="en" href="{u.replace("/fa/", "/en/")}"/><xhtml:link rel="alternate" hreflang="fa" href="{u.replace("/en/", "/fa/")}"/></url>\n' for u in urls) + "</urlset>\n")
    with open(os.path.join(OUT, "5ce85a3c6bede84ada606a7aeb15e4e2.txt"), "w", encoding="utf-8") as fh:
        fh.write("5ce85a3c6bede84ada606a7aeb15e4e2")
    with open(os.path.join(OUT, "robots.txt"), "w", encoding="utf-8") as fh:
        fh.write(f"User-agent: *\nAllow: /\nDisallow: /portal/\nSitemap: {BASE}/sitemap.xml\n")
    with open(os.path.join(OUT, ".htaccess"), "w", encoding="utf-8") as fh:
        fh.write("RedirectMatch 301 ^/$ /en/\nErrorDocument 404 /404.html\n<IfModule mod_expires.c>\nExpiresActive On\nExpiresByType font/woff2 \"access plus 1 year\"\nExpiresByType image/webp \"access plus 1 month\"\nExpiresByType image/png \"access plus 1 month\"\nExpiresByType image/jpeg \"access plus 1 month\"\nExpiresByType text/html \"access plus 0 seconds\"\n</IfModule>\n<IfModule mod_headers.c>\n<FilesMatch \"\\.html$\">\nHeader set Cache-Control \"no-cache\"\n</FilesMatch>\n</IfModule>\n")
    print("built", len(PAGES) * 2, "pages into", OUT)


if __name__ == "__main__":
    build()
