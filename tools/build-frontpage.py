#!/usr/bin/env python3
"""Susun front page (homepage) Elementor secara HYBRID + sebagian NATIVE.

Section yang sering diedit klien ("Kenapa Memilih Kami" & "Final CTA") dibuat
dari widget Text Editor (WYSIWYG, bisa diedit tanpa koding di editor Elementor),
sambil tetap memakai class Tailwind agar tampilannya sama. Section lain (hero,
quick filter, bento prodi) tetap HTML widget; berita pakai shortcode.

Output: elementor-templates/home.json  (dipakai PHP untuk isi front page).
Jalankan dari root repo:
  python public_html/public_html/wp-content/themes/palcomtech/tools/build-frontpage.py
"""
import json, re, secrets, pathlib

ROOT = pathlib.Path(__file__).resolve().parents[6]
SRC = (ROOT / "frontend" / "src" / "screens" / "page1.html").read_text(encoding="utf-8")
OUT = pathlib.Path(__file__).resolve().parents[1] / "elementor-templates" / "home.json"

def eid(): return secrets.token_hex(4)[:7]
def w_html(html): return {"id": eid(), "elType": "widget", "widgetType": "html", "settings": {"html": html}}
def w_text(html): return {"id": eid(), "elType": "widget", "widgetType": "text-editor", "settings": {"editor": html}}
def w_short(code): return {"id": eid(), "elType": "widget", "widgetType": "shortcode", "settings": {"shortcode": code}}
def w_image(url, classes=""): return {"id": eid(), "elType": "widget", "widgetType": "image", "settings": {"image": {"url": url, "id": ""}, "_css_classes": classes}}

def grab(pat, text):
    m = re.search(pat, text, re.S)
    return m.group(0) if m else ""

def column(widgets, size=100):
    return {"id": eid(), "elType": "column", "settings": {"_column_size": size, "_inline_size": None}, "elements": widgets, "isInner": True}

def section(widgets, cols=None, inner=False):
    # Section full-width: dipakai untuk HTML widget yang sudah punya container
    # Tailwind (max-w-container-max mx-auto) sendiri.
    elements = [column(widgets)] if cols is None else cols
    return {"id": eid(), "elType": "section", "settings": {"layout": "full_width", "gap": "no", "content_width": "full"}, "elements": elements, "isInner": inner}

def boxed_section(cols):
    # Section native: di-center ke 1280px + padding samping (tidak punya container Tailwind).
    return {"id": eid(), "elType": "section", "settings": {
        "layout": "boxed", "gap": "default",
        "content_width": {"unit": "px", "size": 1280},
        "padding": {"unit": "px", "top": "48", "right": "20", "bottom": "48", "left": "20", "isLinked": False},
    }, "elements": cols, "isInner": False}

def region(start, end=None):
    i = SRC.find("<!-- " + start)
    j = SRC.find("<!-- " + end) if end else len(SRC)
    return SRC[i:j].strip()

def between(html, a, b):
    return html[html.find(a):html.find(b)] if (a in html and b in html) else ""

# ---- Hero → NATIVE (badge/headline/paragraf/tombol = text editor, gambar = image widget) ----
hero = region("Hero Section", "Quick Filter")
left = hero[hero.find('<div class="md:col-span-6 space-y-8">'):hero.find('<div class="md:col-span-6 relative">')]
right = hero[hero.find('<div class="md:col-span-6 relative">'):]
h_badge = grab(r'<div class="inline-flex.*?</div>', left)
h_title = grab(r'<h1\b.*?</h1>', left)
h_para  = grab(r'<p\b.*?</p>', left)
h_btns  = grab(r'<div class="flex flex-col sm:flex-row gap-4 pt-4">.*?</div>', left)
h_img   = (re.search(r'<img[^>]+src="([^"]+)"', right) or [None, ""])[1] if re.search(r'<img[^>]+src="([^"]+)"', right) else ""
hero_left = column([w_text(h_badge), w_text(h_title), w_text(h_para), w_text(h_btns)], size=50)
hero_right = column([w_image(h_img, "rounded-[32px] overflow-hidden shadow-2xl")], size=50)
hero_section = boxed_section([hero_left, hero_right])

quick = region("Quick Filter", "Kenapa Memilih")
# Desain asli memakai -mt-16 agar kartu cari "float" menimpa hero tinggi (921px).
# Di layout Elementor hero-nya auto-height, jadi negatif-margin ini bikin tumpang tindih.
quick = quick.replace('-mt-16', 'mt-8')
bento = region("Featured Programs", "Latest News")
cta_raw = region("Final CTA")

# ---- Kenapa Memilih Kami → NATIVE (judul + 3 kartu Text Editor terpisah) ----
kenapa = region("Kenapa Memilih", "Featured Programs")
header_block = between(kenapa, '<div class="text-center', '<div class="grid')
MARK = '<div class="p-8 bg-surface-container-lowest'
grid_block = kenapa[kenapa.find('<div class="grid'):]
parts = grid_block.split(MARK)
cards = [(MARK + p).strip() for p in parts[1:]]
if cards:  # kartu terakhir masih bawa penutup grid+section → buang
    cards[-1] = cards[-1].rsplit('</div>', 2)[0] + '</div>'
card_cols = [column([w_text(c)], size=33) for c in cards] or [column([w_text(kenapa)])]

content = [
    hero_section,
    section([w_html(quick)]),
    # Kenapa: judul (text editor) + baris 3 kartu (inner section 3 kolom)
    section([w_text('<section class="pt-24 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto">' + header_block + '</section>')]),
    boxed_section(card_cols),
    section([w_html(bento)]),
    section([w_short("[pct_berita]")]),
    # CTA: satu blok editable
    section([w_text(cta_raw)]),
]

data = {"title": "PCT Home", "type": "page", "content": content}
OUT.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")
print(f"home.json: {len(content)} sections, {len(cards)} kartu native, {OUT}")
