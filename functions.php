<?php
/**
 * Tema PalComTech — Elementor hybrid.
 * - Enqueue Tailwind (Play CDN) + token config + shared.css + font, supaya HTML
 *   widget Elementor yang memakai markup desain tetap ber-style benar.
 * - Register CPT "prodi" (hierarki) + meta untuk detail prodi.
 * - Importer template Elementor (JSON) di folder elementor-templates/.
 */

if (!defined('ABSPATH')) exit;

define('PCT_DIR', get_template_directory());
define('PCT_URI', get_template_directory_uri());

/* ---------------------------------------------------------------- Theme support */
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('automatic-feed-links');
    register_nav_menus([
        'primary' => 'Menu Utama',
        'footer'  => 'Menu Footer',
    ]);
});

/* ---------------------------------------------------------------- Assets (Tailwind + desain) */
add_action('wp_enqueue_scripts', function () {
    // Font Google + Material Symbols (dipakai markup desain).
    wp_enqueue_style('pct-fonts-inter', 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap', [], null);
    wp_enqueue_style('pct-fonts-symbols', 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap', [], null);
    wp_enqueue_style('pct-shared', PCT_URI . '/assets/shared.css', [], wp_get_theme()->get('Version'));

    // ponytail: Tailwind Play CDN dulu (cepat, langsung jalan). Compile ke CSS statis kalau perlu produksi.
    wp_enqueue_script('pct-tailwind', 'https://cdn.tailwindcss.com?plugins=forms,container-queries', [], null, false);
    // Token desain (warna/spacing/font) di-set setelah CDN dimuat → Tailwind re-render.
    $cfg = file_get_contents(PCT_DIR . '/assets/tw-config.js');
    wp_add_inline_script('pct-tailwind', $cfg, 'after');
});

/* ---------------------------------------------------------------- CPT: prodi */
add_action('init', function () {
    register_post_type('prodi', [
        'labels' => [
            'name'          => 'Prodi',
            'singular_name' => 'Prodi',
            'add_new_item'  => 'Tambah Prodi',
            'edit_item'     => 'Edit Prodi',
            'menu_name'     => 'Prodi',
        ],
        'public'       => true,
        'hierarchical' => true, // mendukung parent/child: Kursus → sub-kursus
        'menu_icon'    => 'dashicons-welcome-learn-more',
        'has_archive'  => false, // pakai halaman /programs (desain), bukan archive bawaan
        'rewrite'      => ['slug' => 'prodi', 'with_front' => false],
        'supports'     => ['title', 'editor', 'thumbnail', 'page-attributes', 'excerpt'],
        'show_in_rest' => true,
    ]);
});

// Field meta detail prodi (selaras kolom landing_products).
function pct_prodi_fields(): array {
    return [
        'faculty'       => ['Fakultas', 'text'],
        'level'         => ['Jenjang', 'text'],
        'degree'        => ['Gelar', 'text'],
        'duration'      => ['Durasi', 'text'],
        'accreditation' => ['Akreditasi', 'text'],
        'profile'       => ['Profil program', 'textarea'],
        'competencies'  => ['Kompetensi (satu per baris)', 'textarea'],
        'careers'       => ['Prospek karier (satu per baris)', 'textarea'],
    ];
}

add_action('add_meta_boxes', function () {
    add_meta_box('pct_prodi_detail', 'Detail Prodi', function ($post) {
        wp_nonce_field('pct_prodi_save', 'pct_prodi_nonce');
        echo '<style>.pct-f{margin:10px 0}.pct-f label{display:block;font-weight:600;margin-bottom:4px}.pct-f input,.pct-f textarea{width:100%}</style>';
        foreach (pct_prodi_fields() as $key => [$label, $type]) {
            $val = esc_attr(get_post_meta($post->ID, "pct_$key", true));
            echo '<div class="pct-f"><label for="pct_' . $key . '">' . esc_html($label) . '</label>';
            if ($type === 'textarea') {
                echo '<textarea id="pct_' . $key . '" name="pct_' . $key . '" rows="4">' . esc_textarea(get_post_meta($post->ID, "pct_$key", true)) . '</textarea>';
            } else {
                echo '<input type="text" id="pct_' . $key . '" name="pct_' . $key . '" value="' . $val . '">';
            }
            echo '</div>';
        }
    }, 'prodi', 'normal', 'high');
});

add_action('save_post_prodi', function ($post_id) {
    if (!isset($_POST['pct_prodi_nonce']) || !wp_verify_nonce($_POST['pct_prodi_nonce'], 'pct_prodi_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    foreach (array_keys(pct_prodi_fields()) as $key) {
        if (isset($_POST["pct_$key"])) {
            update_post_meta($post_id, "pct_$key", sanitize_textarea_field(wp_unslash($_POST["pct_$key"])));
        }
    }
});

/* ---------------------------------------------------------------- Importer template Elementor */
// Jalankan via WP-CLI: wp eval 'pct_import_elementor_templates();'
// atau via admin: /wp-admin/?pct_import_templates=1 (sebagai admin).
function pct_import_elementor_templates(): array {
    $dir = PCT_DIR . '/elementor-templates';
    $out = [];
    foreach (glob("$dir/*.json") ?: [] as $file) {
        $data = json_decode(file_get_contents($file), true);
        if (!$data) { $out[] = basename($file) . ': JSON invalid'; continue; }
        $title = $data['title'] ?? basename($file, '.json');
        $type  = $data['type'] ?? 'page';
        $post_id = wp_insert_post([
            'post_title'  => $title,
            'post_status' => 'publish',
            'post_type'   => 'elementor_library',
        ]);
        if (is_wp_error($post_id)) { $out[] = "$title: gagal"; continue; }
        update_post_meta($post_id, '_elementor_template_type', $type);
        update_post_meta($post_id, '_elementor_edit_mode', 'builder');
        update_post_meta($post_id, '_elementor_data', wp_slash(json_encode($data['content'] ?? [])));
        $out[] = "$title: imported (#$post_id)";
    }
    return $out;
}

add_action('admin_init', function () {
    if (!empty($_GET['pct_import_templates']) && current_user_can('manage_options')) {
        $res = pct_import_elementor_templates();
        wp_die('<pre>' . esc_html(implode("\n", $res)) . '</pre>', 'Import template Elementor');
    }
});

/* ---------------------------------------------------------------- Setup otomatis */
// Membangun landing default saat tema diaktifkan: halaman Beranda (Elementor) +
// Admission, set front page, menu, settings, dan seed data Prodi. Idempoten.
// Buat/perbarui satu halaman Elementor dari file template JSON (content array).
function pct_make_elementor_page($slug, $title, $json) {
    $p = get_page_by_path($slug);
    $id = $p ? $p->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug]);
    $file = get_theme_file_path("elementor-templates/$json");
    if (is_file($file)) {
        $d = json_decode(file_get_contents($file), true);
        if (!empty($d['content'])) {
            update_post_meta($id, '_elementor_data', wp_slash(json_encode($d['content'])));
            update_post_meta($id, '_elementor_edit_mode', 'builder');
            update_post_meta($id, '_elementor_template_type', 'wp-page');
            update_post_meta($id, '_wp_page_template', 'elementor_header_footer');
        }
    }
    return $id;
}

function pct_setup($force = false) {
    if (!$force && get_option('pct_setup_done') === '1') return;

    // 1) Halaman Beranda dari home.json → front page.
    $bid = pct_make_elementor_page('beranda', 'Beranda', 'home.json');
    update_option('show_on_front', 'page');
    update_option('page_on_front', $bid);

    // 2) Halaman Programs & Campus Life dari desain (page2/page3).
    pct_make_elementor_page('programs', 'Programs', 'programs.json');
    pct_make_elementor_page('campus-life', 'Campus Life', 'campus-life.json');

    // 3) Halaman Admission (form kerja).
    if (!get_page_by_path('admission')) {
        wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Admission', 'post_name' => 'admission', 'post_content' => '[pct_admission]']);
    }

    // 4) Import template Elementor (header/footer/single) sekali saja.
    if (get_option('pct_templates_imported') !== '1') { pct_import_elementor_templates(); update_option('pct_templates_imported', '1'); }

    // 4) Menu utama.
    if (!wp_get_nav_menu_object('Menu Utama')) {
        $mid = wp_create_nav_menu('Menu Utama');
        foreach ([['Beranda', home_url('/')], ['Programs', home_url('/programs')], ['Admission', home_url('/admission')], ['Campus Life', home_url('/campus-life')]] as $it) {
            wp_update_nav_menu_item($mid, 0, ['menu-item-title' => $it[0], 'menu-item-url' => $it[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom']);
        }
        $loc = get_theme_mod('nav_menu_locations', []); $loc['primary'] = $mid; set_theme_mod('nav_menu_locations', $loc);
    }

    // 5) Settings default.
    $o = get_option('pct_settings', []);
    $o = array_merge(['cta_text' => 'Daftar Sekarang', 'cta_url' => home_url('/admission'), 'berita_title' => 'Kabar & Agenda Kampus', 'berita_count' => 3], $o);
    update_option('pct_settings', $o);

    // 6) Seed Prodi (CPT) bila kosong.
    if (!get_posts(['post_type' => 'prodi', 'numberposts' => 1, 'post_status' => 'any'])) pct_seed_prodi();

    // 7) Tabel pendaftaran + rewrite.
    pct_create_reg_table(); update_option('pct_reg_table_ready', '1');
    flush_rewrite_rules();
    if (class_exists('\\Elementor\\Plugin')) { try { \Elementor\Plugin::$instance->files_manager->clear_cache(); } catch (\Throwable $e) {} }

    update_option('pct_setup_done', '1');
}

function pct_seed_prodi() {
    $mk = function ($title, $parent, $order, $meta = []) {
        $id = wp_insert_post([
            'post_type' => 'prodi', 'post_status' => 'publish', 'post_title' => $title,
            'post_name' => sanitize_title($title), 'post_parent' => $parent, 'menu_order' => $order,
            'post_excerpt' => $meta['excerpt'] ?? '',
        ]);
        foreach (['faculty', 'level', 'degree', 'duration', 'accreditation', 'profile', 'competencies', 'careers'] as $k) {
            if (!empty($meta[$k])) update_post_meta($id, 'pct_' . $k, $meta[$k]);
        }
        return $id;
    };
    $mk('Informatika', 0, 1, ['faculty' => 'Fakultas Ilmu Komputer', 'level' => 'Sarjana (S1)', 'degree' => 'S.Kom', 'duration' => '8 semester', 'accreditation' => 'B',
        'excerpt' => 'Rekayasa perangkat lunak, AI, dan jaringan untuk industri teknologi.',
        'profile' => 'Program studi Informatika membekali mahasiswa dengan fondasi algoritma, pengembangan perangkat lunak, data, dan AI, dipadukan praktik industri.',
        'competencies' => "Rekayasa perangkat lunak\nKecerdasan buatan\nJaringan & keamanan\nData & cloud",
        'careers' => "Software Engineer\nData Scientist\nAI Engineer\nNetwork Specialist"]);
    $mk('Bisnis Digital', 0, 2, ['faculty' => 'Fakultas Ekonomi & Bisnis', 'level' => 'Sarjana (S1)', 'degree' => 'S.M', 'duration' => '8 semester', 'accreditation' => 'B',
        'excerpt' => 'Strategi bisnis berbasis teknologi digital.',
        'profile' => 'Bisnis Digital memadukan strategi bisnis, kewirausahaan, dan teknologi digital.',
        'competencies' => "Strategi bisnis digital\nE-commerce\nDigital marketing\nAnalitika bisnis",
        'careers' => "Digital Entrepreneur\nProduct Manager\nBusiness Analyst\nDigital Marketer"]);
    $mk('Sistem Informasi', 0, 3, ['faculty' => 'Fakultas Ilmu Komputer', 'level' => 'Sarjana (S1)', 'degree' => 'S.Kom', 'duration' => '8 semester', 'accreditation' => 'B',
        'excerpt' => 'Memadukan teknologi informasi dengan proses bisnis.',
        'profile' => 'Sistem Informasi menjembatani teknologi informasi dengan proses bisnis organisasi.',
        'competencies' => "Analisis sistem\nManajemen basis data\nTata kelola TI\nPengembangan aplikasi bisnis",
        'careers' => "System Analyst\nIT Consultant\nDatabase Administrator\nERP Specialist"]);
    $kursus = $mk('Kursus dan Pelatihan', 0, 4, ['faculty' => 'LKP PalComTech', 'level' => 'Non-gelar', 'duration' => 'Fleksibel',
        'excerpt' => 'Program singkat berbasis kompetensi dipadukan AI.',
        'profile' => 'Program kursus dan pelatihan singkat berbasis kompetensi yang dipadukan dengan AI, terbuka untuk semua kalangan.']);
    $i = 1;
    foreach (['Produktivitas + AI', 'Research + AI', 'Kids + AI', 'Desain + AI', 'Coding + AI'] as $c) $mk($c, $kursus, $i++);
}

add_action('after_switch_theme', 'pct_setup');
add_action('admin_init', function () {
    if (get_option('pct_setup_done') !== '1' && current_user_can('manage_options')) pct_setup();
    // Paksa ulang via tombol (URL: /wp-admin/admin.php?page=pct-settings&pct_setup=1&_wpnonce=…)
    if (($_GET['pct_setup'] ?? '') === '1' && current_user_can('manage_options')) {
        check_admin_referer('pct_run_setup');
        pct_setup(true);
        wp_safe_redirect(add_query_arg(['page' => 'pct-settings', 'pct_setup' => 'done'], admin_url('admin.php')));
        exit;
    }
});

/* ---------------------------------------------------------------- Pengaturan tema */
function pct_opt($key, $default = '') {
    $o = get_option('pct_settings', []);
    return (is_array($o) && isset($o[$key]) && $o[$key] !== '') ? $o[$key] : $default;
}

add_action('admin_menu', function () {
    add_menu_page('PalComTech', 'PalComTech', 'manage_options', 'pct-settings', 'pct_settings_page', 'dashicons-admin-customizer', 59);
    add_submenu_page('pct-settings', 'Pendaftaran', 'Pendaftaran', 'manage_options', 'pct-pendaftaran', 'pct_pendaftaran_page');
});

function pct_pendaftaran_page() {
    global $wpdb; $t = pct_reg_table();
    $rows = $wpdb->get_results("SELECT * FROM $t ORDER BY id DESC LIMIT 200", ARRAY_A);
    echo '<div class="wrap"><h1>Pendaftaran (' . count($rows) . ' terbaru)</h1>';
    if (!$rows) { echo '<p>Belum ada pendaftar.</p></div>'; return; }
    echo '<table class="wp-list-table widefat fixed striped"><thead><tr>'
       . '<th>ID</th><th>Tanggal</th><th>Nama</th><th>Telepon</th><th>Email</th><th>Asal Sekolah</th><th>Lulus</th><th>Program</th><th>Status</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>'
           . '<td>' . (int)$r['id'] . '</td>'
           . '<td>' . esc_html($r['created_at']) . '</td>'
           . '<td>' . esc_html($r['nama']) . '</td>'
           . '<td>' . esc_html($r['telepon']) . '</td>'
           . '<td>' . esc_html($r['email']) . '</td>'
           . '<td>' . esc_html($r['asal_sekolah']) . '</td>'
           . '<td>' . esc_html($r['tahun_lulus']) . '</td>'
           . '<td>' . esc_html($r['program_studi']) . '</td>'
           . '<td>' . esc_html($r['status']) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

add_action('admin_init', function () {
    register_setting('pct_settings_group', 'pct_settings', function ($in) {
        return [
            'logo'            => esc_url_raw($in['logo'] ?? ''),
            'cta_text'        => sanitize_text_field($in['cta_text'] ?? ''),
            'cta_url'         => esc_url_raw($in['cta_url'] ?? ''),
            'berita_title'    => sanitize_text_field($in['berita_title'] ?? ''),
            'berita_category' => (int)($in['berita_category'] ?? 0),
            'berita_count'    => max(1, min(12, (int)($in['berita_count'] ?? 3))),
        ];
    });
});

function pct_settings_page() {
    $run_url = wp_nonce_url(add_query_arg(['page' => 'pct-settings', 'pct_setup' => '1'], admin_url('admin.php')), 'pct_run_setup');
    ?>
    <div class="wrap"><h1>Pengaturan PalComTech</h1>

    <?php if (($_GET['pct_setup'] ?? '') === 'done'): ?>
      <div class="notice notice-success is-dismissible"><p>Setup selesai: halaman Beranda, Programs, Campus Life, Admission, menu, dan data Prodi sudah dibuat/diperbarui.</p></div>
    <?php endif; ?>

    <div class="card" style="max-width:640px;padding:12px 16px;margin:12px 0;">
      <h2 style="margin-top:0;">Setup awal / perbaiki landing</h2>
      <p>Membuat ulang halaman Beranda (front page), Programs, Campus Life, Admission, menu utama, pengaturan default, dan seed Prodi (bila kosong). Aman dijalankan berulang.</p>
      <a href="<?php echo esc_url($run_url); ?>" class="button button-primary">Jalankan Setup</a>
      <?php if (!class_exists('\\Elementor\\Plugin')): ?>
        <p style="color:#b32d2e;margin-bottom:0;"><strong>Elementor belum aktif.</strong> Install &amp; aktifkan Elementor agar isi halaman tampil.</p>
      <?php endif; ?>
    </div>

    <form method="post" action="options.php"><?php settings_fields('pct_settings_group'); ?>
    <table class="form-table">
      <tr><th><label for="pct_logo">Logo (URL)</label></th>
        <td><input type="url" id="pct_logo" name="pct_settings[logo]" class="regular-text" value="<?php echo esc_attr(pct_opt('logo')); ?>" placeholder="https://…/logo.png"></td></tr>
      <tr><th><label>Tombol CTA</label></th>
        <td><input type="text" name="pct_settings[cta_text]" value="<?php echo esc_attr(pct_opt('cta_text', 'Daftar Sekarang')); ?>" placeholder="Teks tombol">
            <input type="url" name="pct_settings[cta_url]" class="regular-text" value="<?php echo esc_attr(pct_opt('cta_url')); ?>" placeholder="https://… link tombol"></td></tr>
      <tr><th><label>Judul section berita</label></th>
        <td><input type="text" name="pct_settings[berita_title]" class="regular-text" value="<?php echo esc_attr(pct_opt('berita_title', 'Kabar & Agenda Kampus')); ?>"></td></tr>
      <tr><th><label for="pct_cat">Kategori berita</label></th>
        <td><?php wp_dropdown_categories(['show_option_all' => 'Semua kategori', 'name' => 'pct_settings[berita_category]', 'id' => 'pct_cat', 'selected' => (int)pct_opt('berita_category', 0), 'hide_empty' => false]); ?></td></tr>
      <tr><th><label for="pct_count">Jumlah berita tampil</label></th>
        <td><input type="number" id="pct_count" name="pct_settings[berita_count]" min="1" max="12" value="<?php echo esc_attr(pct_opt('berita_count', 3)); ?>"></td></tr>
    </table><?php submit_button(); ?></form></div>
    <?php
}

/* ---------------------------------------------------------------- Shortcode berita */
add_shortcode('pct_berita', function ($atts) {
    $atts = shortcode_atts([
        'count'    => (int)pct_opt('berita_count', 3),
        'category' => (int)pct_opt('berita_category', 0),
        'title'    => pct_opt('berita_title', 'Kabar & Agenda Kampus'),
    ], $atts, 'pct_berita');

    $args = ['post_type' => 'post', 'posts_per_page' => (int)$atts['count'], 'ignore_sticky_posts' => true, 'post_status' => 'publish'];
    if ((int)$atts['category']) $args['cat'] = (int)$atts['category'];
    $q = new WP_Query($args);

    ob_start(); ?>
    <section class="py-24 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto">
      <div class="flex flex-col md:flex-row justify-between items-baseline mb-12 gap-4">
        <h2 class="font-display-lg text-display-lg-mobile md:text-headline-md text-primary"><?php echo esc_html($atts['title']); ?></h2>
        <a href="<?php echo esc_url(get_permalink(get_option('page_for_posts')) ?: home_url('/?post_type=post')); ?>" class="text-primary font-bold hover:underline">Lihat Semua →</a>
      </div>
      <?php if (!$q->have_posts()): ?>
        <p class="text-on-surface-variant">Belum ada berita.</p>
      <?php else: ?>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter">
        <?php while ($q->have_posts()): $q->the_post();
          $img = get_the_post_thumbnail_url(get_the_ID(), 'large');
          if (!$img) { $tid = get_post_meta(get_the_ID(), '_thumbnail_id', true); if ($tid) $img = get_post_field('guid', $tid); }
          if (!$img && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', get_the_content(), $m)) $img = $m[1]; // fallback: gambar pertama di isi
          $cats = get_the_category(); ?>
          <a href="<?php the_permalink(); ?>" class="flex flex-col gap-4 group" style="text-decoration:none;color:inherit;">
            <div class="rounded-2xl overflow-hidden aspect-video shadow-sm bg-surface-container-high"<?php echo $img ? ' style="background-image:url(\'' . esc_url($img) . '\');background-size:cover;background-position:center;"' : ''; ?>></div>
            <div class="space-y-2">
              <div class="text-secondary font-label-sm text-label-sm uppercase tracking-tighter"><?php echo $cats ? esc_html($cats[0]->name) : 'Berita'; ?> • <?php echo esc_html(get_the_date('d M Y')); ?></div>
              <h4 class="font-headline-md text-body-lg group-hover:text-primary transition-colors"><?php the_title(); ?></h4>
              <p class="text-on-surface-variant text-body-md line-clamp-2"><?php echo esc_html(wp_trim_words(get_the_excerpt(), 22)); ?></p>
            </div>
          </a>
        <?php endwhile; ?>
      </div>
      <?php endif; wp_reset_postdata(); ?>
    </section>
    <?php
    return ob_get_clean();
});

/* ---------------------------------------------------------------- Shortcode detail prodi */
// Struktur mengikuti halaman detail React: breadcrumb, badge fakultas, judul,
// deskripsi, metric cards, profil, kompetensi, prospek karier, sub-program, CTA.
// Data diambil dari prodi yang sedang dibuka (meta box di wp-admin).
add_shortcode('pct_prodi_detail', function () {
    $post = get_queried_object();
    if (!($post instanceof WP_Post) || $post->post_type !== 'prodi') return '';
    $id = $post->ID;
    $lines = fn($k) => array_values(array_filter(array_map('trim', explode("\n", (string)get_post_meta($id, $k, true)))));

    $faculty = get_post_meta($id, 'pct_faculty', true);
    $profile = get_post_meta($id, 'pct_profile', true) ?: $post->post_content;
    $desc    = $post->post_excerpt;
    $img     = get_the_post_thumbnail_url($id, 'large');
    $comp    = $lines('pct_competencies');
    $career  = $lines('pct_careers');
    $facts = array_filter([
        'Jenjang'    => get_post_meta($id, 'pct_level', true),
        'Durasi'     => get_post_meta($id, 'pct_duration', true),
        'Gelar'      => get_post_meta($id, 'pct_degree', true),
        'Akreditasi' => get_post_meta($id, 'pct_accreditation', true),
    ]);
    $children = get_posts(['post_type' => 'prodi', 'post_parent' => $id, 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC']);
    // Breadcrumb naik ke akar.
    $crumbs = []; $cur = $post;
    while ($cur->post_parent) { $cur = get_post($cur->post_parent); array_unshift($crumbs, $cur); }

    ob_start(); ?>
    <article class="max-w-4xl mx-auto px-margin-mobile md:px-margin-desktop py-12">
      <nav class="flex flex-wrap items-center gap-2 text-on-surface-variant text-body-md mb-6">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="hover:text-primary">Beranda</a><span>/</span>
        <?php foreach ($crumbs as $c): ?>
          <a href="<?php echo esc_url(get_permalink($c)); ?>" class="hover:text-primary"><?php echo esc_html($c->post_title); ?></a><span>/</span>
        <?php endforeach; ?>
        <span class="text-on-surface"><?php echo esc_html($post->post_title); ?></span>
      </nav>

      <?php if ($faculty): ?><span class="px-3 py-1 bg-primary text-on-primary text-label-sm font-label-sm rounded-full mb-4 inline-block uppercase tracking-wider"><?php echo esc_html($faculty); ?></span><?php endif; ?>
      <h1 class="font-display-lg text-display-lg-mobile md:text-headline-md text-primary leading-tight mb-3"><?php echo esc_html($post->post_title); ?></h1>
      <?php if ($desc): ?><p class="text-body-lg text-on-surface-variant max-w-3xl mb-8"><?php echo esc_html($desc); ?></p><?php endif; ?>

      <?php if ($facts): ?>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-8">
        <?php foreach ($facts as $label => $val): ?>
          <div class="bg-surface-container rounded-xl px-4 py-3"><div class="text-on-surface-variant text-label-sm font-label-sm"><?php echo esc_html($label); ?></div><div class="text-on-surface font-headline-md text-body-lg"><?php echo esc_html($val); ?></div></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($img): ?><img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($post->post_title); ?>" class="w-full aspect-video object-cover rounded-2xl shadow-sm mb-10"><?php endif; ?>

      <?php if ($profile): ?>
      <section class="mb-10"><h2 class="font-headline-md text-headline-md text-on-surface mb-3">Profil program</h2>
        <div class="text-body-lg text-on-surface-variant leading-relaxed"><?php echo wp_kses_post(wpautop($profile)); ?></div></section>
      <?php endif; ?>

      <?php if ($comp): ?>
      <section class="mb-10"><h2 class="font-headline-md text-headline-md text-on-surface mb-4">Kompetensi unggulan</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3"><?php foreach ($comp as $c): ?>
          <div class="flex items-center gap-3 px-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-xl"><span class="material-symbols-outlined text-secondary">check_circle</span><span class="text-body-md"><?php echo esc_html($c); ?></span></div>
        <?php endforeach; ?></div></section>
      <?php endif; ?>

      <?php if ($career): ?>
      <section class="mb-10"><h2 class="font-headline-md text-headline-md text-on-surface mb-4">Prospek karier</h2>
        <div class="flex flex-wrap gap-2"><?php foreach ($career as $c): ?><span class="px-3 py-1.5 bg-secondary-container text-on-secondary-container rounded-full text-body-md"><?php echo esc_html($c); ?></span><?php endforeach; ?></div></section>
      <?php endif; ?>

      <?php if ($children): ?>
      <section class="mb-10"><h2 class="font-headline-md text-headline-md text-on-surface mb-4">Program</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4"><?php foreach ($children as $ch): ?>
          <a href="<?php echo esc_url(get_permalink($ch)); ?>" class="flex items-center justify-between gap-4 px-6 py-5 rounded-2xl bg-surface-container-lowest border border-outline-variant hover:bg-surface-container-high hover:shadow-md transition-all group" style="text-decoration:none;color:inherit;">
            <div><div class="font-headline-md text-body-lg text-on-surface"><?php echo esc_html($ch->post_title); ?></div><?php if ($ch->post_excerpt): ?><p class="text-on-surface-variant text-body-md line-clamp-1"><?php echo esc_html($ch->post_excerpt); ?></p><?php endif; ?></div>
            <span class="material-symbols-outlined text-primary group-hover:translate-x-1 transition-transform">east</span>
          </a>
        <?php endforeach; ?></div></section>
      <?php endif; ?>

      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-6 bg-primary-container rounded-2xl">
        <div><div class="font-headline-md text-body-lg text-on-primary-container">Tertarik dengan program ini?</div><p class="text-on-primary-container/80 text-body-md">Pendaftaran mahasiswa baru telah dibuka.</p></div>
        <a href="<?php echo esc_url(pct_opt('cta_url', '#')); ?>" class="inline-flex items-center justify-center gap-2 px-8 py-3.5 bg-primary text-on-primary rounded-xl font-bold hover:brightness-110 transition-all whitespace-nowrap">Daftar Sekarang <span class="material-symbols-outlined">arrow_forward</span></a>
      </div>
    </article>
    <?php
    return ob_get_clean();
});

/* ---------------------------------------------------------------- Pendaftaran (DB WordPress) */
function pct_reg_table() { global $wpdb; return $wpdb->prefix . 'landing_registrations'; }

// Buat tabel di DB WP (dipanggil saat tema aktif & saat init bila belum ada).
function pct_create_reg_table() {
    global $wpdb;
    $table = pct_reg_table();
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta("CREATE TABLE $table (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        nama VARCHAR(150) NOT NULL,
        telepon VARCHAR(30) NOT NULL,
        email VARCHAR(150) NOT NULL,
        asal_sekolah VARCHAR(200) NULL,
        tahun_lulus VARCHAR(10) NULL,
        program_studi VARCHAR(150) NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'baru',
        ip VARCHAR(45) NULL,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY idx_email (email)
    ) $charset;");
}
add_action('after_switch_theme', 'pct_create_reg_table');
add_action('admin_init', function () {
    if (get_option('pct_reg_table_ready') !== '1') { pct_create_reg_table(); update_option('pct_reg_table_ready', '1'); }
});

// Proses submit form → simpan ke DB WP → redirect balik dengan status.
function pct_handle_daftar() {
    $redirect = !empty($_POST['redirect']) ? esc_url_raw($_POST['redirect']) : home_url('/');
    if (!isset($_POST['pct_daftar_nonce']) || !wp_verify_nonce($_POST['pct_daftar_nonce'], 'pct_daftar')) {
        wp_safe_redirect(add_query_arg('daftar', 'error', $redirect)); exit;
    }
    $nama  = sanitize_text_field($_POST['nama'] ?? '');
    $telp  = sanitize_text_field($_POST['telepon'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    if ($nama === '' || $telp === '' || !is_email($email)) {
        wp_safe_redirect(add_query_arg('daftar', 'invalid', $redirect)); exit;
    }
    global $wpdb;
    $wpdb->insert(pct_reg_table(), [
        'nama'          => $nama,
        'telepon'       => $telp,
        'email'         => $email,
        'asal_sekolah'  => sanitize_text_field($_POST['asal_sekolah'] ?? ''),
        'tahun_lulus'   => sanitize_text_field($_POST['tahun_lulus'] ?? ''),
        'program_studi' => sanitize_text_field($_POST['program_studi'] ?? ''),
        'status'        => 'baru',
        'ip'            => $_SERVER['REMOTE_ADDR'] ?? '',
        'created_at'    => current_time('mysql'),
    ]);
    wp_safe_redirect(add_query_arg('daftar', $wpdb->insert_id ? 'ok' : 'error', $redirect)); exit;
}
add_action('admin_post_pct_daftar', 'pct_handle_daftar');
add_action('admin_post_nopriv_pct_daftar', 'pct_handle_daftar');

// Halaman Admission: layout page4 (parts/admission.html) + form kerja di {{FORM}}.
add_shortcode('pct_admission', function () {
    $tpl = PCT_DIR . '/parts/admission.html';
    if (!is_file($tpl)) return do_shortcode('[pct_daftar_form]');
    $html = file_get_contents($tpl);
    return str_replace('{{FORM}}', do_shortcode('[pct_daftar_form]'), $html);
});

// Shortcode form pendaftaran (style desain). Opsi prodi diambil dari CPT prodi.
add_shortcode('pct_daftar_form', function () {
    $status = $_GET['daftar'] ?? '';
    $progs = get_posts(['post_type' => 'prodi', 'post_parent' => 0, 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC']);
    $years = range((int)date('Y'), (int)date('Y') - 6);
    $inp = 'w-full bg-surface px-4 py-3 rounded-lg border border-outline-variant focus:ring-2 focus:ring-secondary transition-all leading-normal';
    $lbl = 'font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider';
    ob_start(); ?>
    <section class="bg-surface-container-lowest p-8 md:p-12 rounded-xl border border-outline-variant shadow-sm">
      <h2 class="font-headline-md text-headline-md text-primary mb-2">Formulir Pendaftaran</h2>
      <p class="text-on-surface-variant text-body-md mb-8">Isi data dirimu, tim kami akan menghubungi via WhatsApp.</p>

      <?php if ($status === 'ok'): ?>
        <div class="mb-6 p-4 rounded-lg bg-secondary-container text-on-secondary-container flex items-center gap-2"><span class="material-symbols-outlined">check_circle</span> Pendaftaran terkirim! Kami akan menghubungimu segera.</div>
      <?php elseif ($status === 'invalid'): ?>
        <div class="mb-6 p-4 rounded-lg bg-error-container text-on-error-container">Data belum lengkap/benar. Periksa nama, telepon, dan email.</div>
      <?php elseif ($status === 'error'): ?>
        <div class="mb-6 p-4 rounded-lg bg-error-container text-on-error-container">Terjadi kesalahan. Coba lagi.</div>
      <?php endif; ?>

      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <input type="hidden" name="action" value="pct_daftar">
        <input type="hidden" name="redirect" value="<?php echo esc_url(get_permalink() ?: home_url('/admission')); ?>">
        <?php wp_nonce_field('pct_daftar', 'pct_daftar_nonce'); ?>

        <div class="flex flex-col gap-2 md:col-span-2"><label class="<?php echo $lbl; ?>">Nama Lengkap</label>
          <input name="nama" required class="<?php echo $inp; ?>" placeholder="Masukkan nama lengkap" type="text"></div>
        <div class="flex flex-col gap-2"><label class="<?php echo $lbl; ?>">Nomor Telepon (WhatsApp)</label>
          <input name="telepon" required class="<?php echo $inp; ?>" placeholder="0812xxxx" type="tel"></div>
        <div class="flex flex-col gap-2"><label class="<?php echo $lbl; ?>">Alamat Email</label>
          <input name="email" required class="<?php echo $inp; ?>" placeholder="contoh@email.com" type="email"></div>
        <div class="flex flex-col gap-2"><label class="<?php echo $lbl; ?>">Asal Sekolah (SMA/SMK/MA)</label>
          <input name="asal_sekolah" class="<?php echo $inp; ?>" placeholder="Nama sekolah" type="text"></div>
        <div class="flex flex-col gap-2"><label class="<?php echo $lbl; ?>">Tahun Lulus</label>
          <select name="tahun_lulus" class="<?php echo $inp; ?>"><?php foreach ($years as $y) echo '<option>' . $y . '</option>'; ?></select></div>
        <div class="flex flex-col gap-2 md:col-span-2"><label class="<?php echo $lbl; ?>">Program Studi Minat</label>
          <select name="program_studi" class="<?php echo $inp; ?>">
            <option value="">Pilih Program Studi</option>
            <?php foreach ($progs as $p) echo '<option>' . esc_html($p->post_title) . '</option>'; ?>
          </select></div>
        <div class="md:col-span-2 pt-2">
          <button type="submit" class="bg-primary text-on-primary px-10 py-4 rounded-xl font-bold hover:shadow-lg active:scale-95 transition-all">Kirim Pendaftaran</button>
        </div>
      </form>
    </section>
    <?php
    return ob_get_clean();
});
