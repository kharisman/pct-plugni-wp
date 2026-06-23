<?php
// Halaman biasa (non-Elementor). Konten penuh-lebar tanpa wrapper judul, supaya
// shortcode layout (mis. [pct_admission]) mengatur containernya sendiri.
get_header();
while (have_posts()) { the_post(); the_content(); }
get_footer();
