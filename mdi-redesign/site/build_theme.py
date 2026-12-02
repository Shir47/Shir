#!/usr/bin/env python3
"""Builds the WordPress theme (mdi-homes) from the same content as build.py, and zips it.

Run:  python3 build_theme.py   ->  theme/mdi-homes/  and  mdi-homes-theme.zip
"""
import json, shutil, zipfile
from pathlib import Path
import build as B

HERE = Path(__file__).parent
THEME = HERE / "theme" / "mdi-homes"
R = "\x00/"                                   # stand-in for "site root", swapped for placeholders below
CONTACT_OLD, CONTACT_NEW = "contact/", "contact-us/"   # the live site's contact page lives at /contact-us/

def fix(html: str) -> str:
    html = html.replace(R + "assets/", "{{THEME}}/assets/").replace(R, "{{HOME}}/")
    return html.replace("{{HOME}}/" + CONTACT_OLD, "{{HOME}}/" + CONTACT_NEW)

def main():
    B.DIST = THEME
    B.LAUNCH = True
    (THEME / "assets").mkdir(parents=True, exist_ok=True)
    (THEME / "pages").mkdir(exist_ok=True)
    (THEME / "data").mkdir(exist_ok=True)
    B.prep_images()
    (THEME / "assets" / "fonts").mkdir(exist_ok=True)
    for f in ("pjs-latin.woff2", "pjs-latin-ext.woff2"):
        shutil.copy(HERE / "fonts" / f, THEME / "assets" / "fonts" / f)
    css = B.FONT_CSS + (HERE / "_base.css").read_text() + (HERE / "extra.css").read_text() + (HERE / "wp.css").read_text()
    (THEME / "assets" / "site.css").write_text(css, encoding="utf-8")
    (THEME / "assets" / "site.js").write_text((HERE / "site.js").read_text(), encoding="utf-8")

    pages = {}
    def add(key, file, title, desc, body, nav, ld):
        (THEME / "pages" / f"{file}.html").write_text(fix(body(R)), encoding="utf-8")
        ld = json.loads(json.dumps(ld).replace(B.DOMAIN + "/" + CONTACT_OLD, B.DOMAIN + "/" + CONTACT_NEW))
        pages[key] = dict(file=file, title=title, desc=desc, nav=nav, ld=ld)

    web = {"@context": "https://schema.org", "@type": "WebSite", "name": "MDI Homes", "url": f"{B.DOMAIN}/"}
    add("", "home", "MDI Homes | Residential & Commercial Builders Across Australia",
        "MDI Homes builds custom new homes, duplexes, knockdown rebuilds, granny flats, commercial projects and renovations. Quality homes and commercial projects across Australia.",
        B.home, "", [B.ORG, web])
    add("about/", "about", "About MDI Homes | Residential & Commercial Builders",
        "MDI Homes balances quality, design and functionality in every build, with transparency, quality finishes and personalised service across Australia.",
        B.about, "about/", [B.ORG, B.crumb_ld([("about/", "About")])])
    add("services/", "services", "Building Services | New Homes, Duplexes, Rebuilds & More | MDI Homes",
        "New homes, duplex developments, knockdown rebuilds, granny flats, commercial projects and renovations, delivered to local building codes across Australia.",
        B.services, "services/", [B.ORG, B.crumb_ld([("services/", "Services")])])
    for s in B.SERVICES:
        p = f"services/{s['slug']}/"
        ld = {"@context": "https://schema.org", "@type": "Service", "name": s["name"].replace("&", "and"), "serviceType": s["title"].replace("&", "and"),
              "description": s["desc"], "url": f"{B.DOMAIN}/{p}", "provider": {"@id": f"{B.DOMAIN}/#business"}, "areaServed": {"@type": "Country", "name": "Australia"}}
        add(p, "service-" + s["slug"], f"{s['title']} | MDI Homes", s["desc"], B.service(s), "services/",
            [B.ORG, ld, B.crumb_ld([("services/", "Services"), (p, s["name"])])])
    add("projects/", "projects", "Projects & Gallery | MDI Homes Builders",
        "See homes, kitchens, living spaces and building sites from MDI Homes projects across Australia.",
        B.projects, "projects/", [B.ORG, B.crumb_ld([("projects/", "Projects")])])
    add(CONTACT_NEW, "contact", "Contact MDI Homes | Free Consultation & Quote",
        f"Contact MDI Homes for a free consultation and quote. Call {B.PHONE} or email {B.EMAIL}. Servicing all states across Australia.",
        B.contact, CONTACT_NEW, [B.ORG, B.crumb_ld([(CONTACT_NEW, "Contact")])])

    (THEME / "data" / "pages.json").write_text(json.dumps(pages, ensure_ascii=False, indent=1), encoding="utf-8")
    (THEME / "data" / "services.json").write_text(json.dumps([dict(slug=s["slug"], name=s["name"]) for s in B.SERVICES], ensure_ascii=False), encoding="utf-8")
    # shared header and footer, with a marker the theme uses to highlight the current page
    nav = fix(B.nav(R, "\x01"))
    for path, _ in B.NAV:
        p = CONTACT_NEW if path == CONTACT_OLD else path
        nav = nav.replace(f'href="{{{{HOME}}}}/{p}">', f'href="{{{{HOME}}}}/{p}" data-k="{p}">', 1)
    (THEME / "pages" / "_nav.html").write_text(nav, encoding="utf-8")
    foot = fix(B.footer(R))
    foot = foot[:foot.index('<script src=')]          # WordPress prints the script and closing tags itself
    (THEME / "pages" / "_footer.html").write_text(foot, encoding="utf-8")
    for f in ("style.css", "functions.php", "index.php"):
        shutil.copy(HERE / "wp" / f, THEME / f)
    shutil.copy(THEME / "assets" / "img" / "share.jpg", THEME / "screenshot.jpg")

    z = zipfile.ZipFile(HERE / "mdi-homes-theme.zip", "w", zipfile.ZIP_DEFLATED); n = 0
    for f in sorted(THEME.rglob("*")):
        if f.is_file(): z.write(f, "mdi-homes/" + f.relative_to(THEME).as_posix()); n += 1
    z.close()
    print(f"theme built: {len(pages)} pages, {n} files, {(HERE / 'mdi-homes-theme.zip').stat().st_size/1e6:.1f} MB")

if __name__ == "__main__":
    main()
