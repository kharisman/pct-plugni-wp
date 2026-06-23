<?php
// Default detail prodi (struktur seperti halaman React). Dipakai bila tidak ada
// Single template Elementor yang menimpa. Layout via shortcode [pct_prodi_detail],
// data dari meta box prodi di wp-admin.
get_header();
echo do_shortcode('[pct_prodi_detail]');
get_footer();
