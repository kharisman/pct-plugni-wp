<?php
// Fallback minimal. Tampilan sebenarnya dibangun lewat Elementor (Theme Builder
// untuk header/footer/single, dan template per-halaman). Theme ini sengaja tipis.
get_header();
?>
<main class="w-full max-w-container-max mx-auto px-margin-mobile md:px-margin-desktop py-12">
<?php
if (have_posts()) {
    while (have_posts()) { the_post(); ?>
        <article <?php post_class('mb-10'); ?>>
            <h1 class="font-display-lg text-headline-md text-primary mb-4"><?php the_title(); ?></h1>
            <div class="prose max-w-none"><?php the_content(); ?></div>
        </article>
    <?php }
} else {
    echo '<p class="text-on-surface-variant">Belum ada konten.</p>';
}
?>
</main>
<?php get_footer();
