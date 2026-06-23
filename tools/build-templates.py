#!/usr/bin/env python3
"""Generate Elementor starter templates (HTML-widget / hybrid) dari desain.

Baca frontend/src/screens/page1..4.html, pisahkan nav -> header, footer -> footer,
sisa body -> konten halaman, lalu tulis elementor-templates/*.json yang bisa
diimpor lewat importer di functions.php.

Jalankan dari root repo:  python public_html/public_html/wp-content/themes/palcomtech/tools/build-templates.py
"""
import json, re, secrets, pathlib

ROOT = pathlib.Path(__file__).resolve().parents[6]   # repo root (tools→palcomtech→themes→wp-content→public_html→public_html→wp)
SCREENS = ROOT / "frontend" / "src" / "screens"
OUT = pathlib.Path(__file__).resolve().parents[1] / "elementor-templates"
OUT.mkdir(exist_ok=True)

def eid():
    return secrets.token_hex(4)[:7]

def html_widget(html):
    return {"id": eid(), "elType": "widget", "widgetType": "html", "settings": {"html": html}}

def shortcode_widget(code):
    return {"id": eid(), "elType": "widget", "widgetType": "shortcode", "settings": {"shortcode": code}}

def section(widget):
    col = {"id": eid(), "elType": "column", "settings": {"_column_size": 100, "_inline_size": None}, "elements": [widget], "isInner": False}
    return {"id": eid(), "elType": "section", "settings": {"layout": "full_width", "gap": "no", "content_width": "full"}, "elements": [col], "isInner": False}

def write(name, title, ttype, html):
    # Pisah di marker berita → HTML section + shortcode [pct_berita] + HTML section.
    sections = []
    if "<!--NEWS_GRID-->" in html:
        before, after = html.split("<!--NEWS_GRID-->", 1)
        if before.strip(): sections.append(section(html_widget(before.strip())))
        sections.append(section(shortcode_widget("[pct_berita]")))
        if after.strip(): sections.append(section(html_widget(after.strip())))
    else:
        sections.append(section(html_widget(html)))
    data = {"title": title, "type": ttype, "content": sections}
    (OUT / f"{name}.json").write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"wrote {name}.json ({len(html)} chars html, {len(sections)} sections, type={ttype})")

def grab(pattern, text, flags=re.S):
    m = re.search(pattern, text, flags)
    return m.group(0) if m else ""

page1 = (SCREENS / "page1.html").read_text(encoding="utf-8")

# Header & footer global diambil dari page1 (markup shared).
nav = grab(r"<nav\b.*?</nav>", page1)
footer = grab(r"<footer\b.*?</footer>", page1)
write("header", "PCT Header", "header", nav)
write("footer", "PCT Footer", "footer", footer)

# Konten tiap halaman = body tanpa nav & footer (header/footer ditangani global).
pages = {
    "home": ("PCT Home", "page", "page1.html"),
    "programs": ("PCT Programs", "page", "page2.html"),
    "campus-life": ("PCT Campus Life", "page", "page3.html"),
    "admissions": ("PCT Admissions", "page", "page4.html"),
}
for name, (title, ttype, fname) in pages.items():
    html = (SCREENS / fname).read_text(encoding="utf-8")
    html = re.sub(r"<nav\b.*?</nav>", "", html, count=1, flags=re.S)
    html = re.sub(r"<footer\b.*?</footer>", "", html, count=1, flags=re.S)
    html = re.sub(r"<script\b.*?</script>", "", html, flags=re.S)  # buang script desain
    write(name, title, ttype, html.strip())

print("Selesai. Import lewat /wp-admin/?pct_import_templates=1")
