#!/usr/bin/env python3
"""Siapkan layout halaman Admission (page4) untuk WP.

Ambil isi utama page4 (tanpa nav/footer/chat/script desain), ganti <form> statis
dengan token {{FORM}} (nanti diisi form kerja oleh shortcode [pct_admission]),
lalu simpan ke theme: parts/admission.html.

Jalankan dari root repo:
  python public_html/public_html/wp-content/themes/palcomtech/tools/build-admission.py
"""
import re, pathlib

ROOT = pathlib.Path(__file__).resolve().parents[6]
SRC = (ROOT / "frontend" / "src" / "screens" / "page4.html").read_text(encoding="utf-8")
OUT = pathlib.Path(__file__).resolve().parents[1] / "parts" / "admission.html"
OUT.parent.mkdir(parents=True, exist_ok=True)

# Isi utama: dari "Main Content Canvas" sampai sebelum "Footer" (buang nav, footer, chat, script).
i = SRC.find("<!-- Main Content Canvas")
if i == -1:
    i = SRC.find("<main")
j = SRC.find("<!-- Footer")
main = SRC[i:j].strip()

# Buang sisa <script> bila ada.
main = re.sub(r"<script\b.*?</script>", "", main, flags=re.S)

# Ganti seluruh <form>...</form> statis dengan token.
main, n = re.subn(r"<form\b.*?</form>", "{{FORM}}", main, flags=re.S)
if n == 0:  # fallback: tidak ada <form>, sisipkan token sebelum penutup section form
    main = main.replace("</section>", "{{FORM}}</section>", 1)

OUT.write_text(main, encoding="utf-8")
print(f"admission.html: {len(main)} chars, form token diganti {n}x -> {OUT}")
