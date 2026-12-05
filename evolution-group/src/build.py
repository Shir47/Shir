"""Builds a single self-contained preview page (fonts embedded)."""
import base64, pathlib, sys

here = pathlib.Path(__file__).parent
fonts = pathlib.Path(sys.argv[1])

def face(family, file, extra):
    b = base64.b64encode((fonts / file).read_bytes()).decode()
    return (f"@font-face{{font-family:'{family}';src:url(data:font/woff2;base64,{b}) "
            f"format('woff2');font-display:swap;{extra}}}")

css = "\n".join([
    face("Bricolage Grotesque",
         "@fontsource-variable/bricolage-grotesque/files/bricolage-grotesque-latin-wdth-normal.woff2",
         "font-weight:200 800;font-stretch:75% 100%;"),
    face("Figtree", "@fontsource-variable/figtree/files/figtree-latin-wght-normal.woff2",
         "font-weight:300 900;"),
])

mark = ('<svg viewBox="0 0 96 96" aria-hidden="true"><rect width="96" height="96" fill="#16272B"/>'
        '<rect x="14" y="14" width="18" height="68" fill="#EEF1EC"/><rect x="37" y="14" width="45" height="18" fill="#EEF1EC"/>'
        '<rect x="37" y="39" width="31" height="18" fill="#C39A4B"/><rect x="37" y="64" width="45" height="18" fill="#3E8C84"/></svg>')

photos = """c06b1dd783264c98b579a4a0d872e131 w2 h2
e37701a65c5a46dcbff08013cd291275 w2
3e14f8153a224f3686919ba80169c003
83913896e4da45b5b6962c6a499e7e81
1f17b43b09644db9a2dbbb04c136a7c2 h2
82a7a1b5109c4a7fbd92cfa054cb9bbc
f426badbbe744913a06c3681c107dac1 w2
ab424a14814c44efad108d8247dd8375
24a28c8b58424d97a8ffff3ba60495a1
7aade32543e24f3a9b712c22026ccd1d""".splitlines()
wall = []
for line in photos:
    pid, *cls = line.split()
    f = f"fef427_{pid}~mv2.jpeg"
    wall.append(f'<figure class="{" ".join(cls)}"><img src="https://static.wixstatic.com/media/{f}/v1/fill/'
                f'w_900,h_900,al_c,q_82/{f}" alt="Evolution Group project photo" loading="lazy" onerror="this.remove()"></figure>')

html = (here / "index.src.html").read_text()
html = html.replace("/*FONTS*/", css).replace("<!--MARK-->", mark).replace("<!--WALL-->", "\n      ".join(wall))
(here.parent / "index.html").write_text(html)
print("built", len(html) // 1024, "KB")
