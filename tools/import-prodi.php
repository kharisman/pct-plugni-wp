<?php
/**
 * Impor data prodi dari DB "control" ke CPT "prodi".
 * Sumbernya diambil lewat API PHP yang sudah ada (service docker "api"),
 * jadi container WP tidak perlu akses langsung ke MySQL host.
 *
 * Jalankan di dalam container php:
 *   docker compose exec php php wp-content/themes/palcomtech/tools/import-prodi.php
 */

// Bootstrap WordPress.
require dirname(__DIR__, 4) . '/wp-load.php'; // .../themes/palcomtech/tools → wp root

$API = getenv('PCT_API_BASE') ?: 'http://api'; // nama service docker

function pct_fetch(string $url) {
    $res = wp_remote_get($url, ['timeout' => 20]);
    if (is_wp_error($res)) { fwrite(STDERR, $res->get_error_message() . "\n"); exit(1); }
    return json_decode(wp_remote_retrieve_body($res), true);
}

$flat = pct_fetch("$API/prodi.php?flat=1");
if (!is_array($flat)) { fwrite(STDERR, "Gagal ambil daftar prodi\n"); exit(1); }

// Cari post prodi berdasarkan slug.
function pct_find_by_slug(string $slug): ?int {
    $q = get_posts(['post_type' => 'prodi', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids']);
    return $q ? (int)$q[0] : null;
}

$srcIdToPost = []; // id di control → ID post WP
$srcParent   = []; // id di control → parent_id

// Pass 1: buat/update tiap prodi (tanpa parent dulu).
foreach ($flat as $row) {
    $slug   = $row['slug'];
    $detail = pct_fetch("$API/prodi.php?slug=" . rawurlencode($slug)) ?: $row;

    $postId = pct_find_by_slug($slug);
    $data = [
        'post_type'    => 'prodi',
        'post_status'  => 'publish',
        'post_title'   => $row['name'],
        'post_name'    => $slug,
        'post_content' => $detail['profile'] ?? '',
        'post_excerpt' => $detail['description'] ?? '',
        'menu_order'   => (int)($row['sort_order'] ?? 0),
    ];
    if ($postId) { $data['ID'] = $postId; $postId = wp_update_post($data); }
    else         { $postId = wp_insert_post($data); }
    if (is_wp_error($postId)) { fwrite(STDERR, "Gagal: $slug\n"); continue; }

    $toLines = fn($a) => is_array($a) ? implode("\n", $a) : (string)$a;
    update_post_meta($postId, 'pct_faculty',       $detail['faculty'] ?? '');
    update_post_meta($postId, 'pct_level',         $detail['level'] ?? '');
    update_post_meta($postId, 'pct_degree',        $detail['degree'] ?? '');
    update_post_meta($postId, 'pct_duration',      $detail['duration'] ?? '');
    update_post_meta($postId, 'pct_accreditation', $detail['accreditation'] ?? '');
    update_post_meta($postId, 'pct_profile',       $detail['profile'] ?? '');
    update_post_meta($postId, 'pct_competencies',  $toLines($detail['competencies'] ?? []));
    update_post_meta($postId, 'pct_careers',       $toLines($detail['careers'] ?? []));
    update_post_meta($postId, 'pct_type',          $row['type'] ?? 'program');
    update_post_meta($postId, 'pct_src_id',        (int)$row['id']);

    $srcIdToPost[(int)$row['id']] = (int)$postId;
    $srcParent[(int)$row['id']]   = $row['parent_id'] !== null ? (int)$row['parent_id'] : null;
    echo "OK: {$row['name']} (#$postId)\n";
}

// Pass 2: pasang parent (post_parent) sesuai hierarki control.
foreach ($srcParent as $srcId => $parentSrc) {
    if ($parentSrc && isset($srcIdToPost[$parentSrc])) {
        wp_update_post(['ID' => $srcIdToPost[$srcId], 'post_parent' => $srcIdToPost[$parentSrc]]);
    }
}

echo "Selesai. " . count($srcIdToPost) . " prodi diimpor ke CPT.\n";
