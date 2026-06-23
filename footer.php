<footer class="w-full py-12 bg-surface-container-lowest border-t border-outline-variant">
<div class="grid grid-cols-1 md:grid-cols-4 gap-gutter px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto">
<div class="space-y-4">
<a href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(pct_opt('logo', 'https://palcomtech.ac.id/wp-content/uploads/2022/08/LOGO-PCT-BARU-lagi-2-1-2048x683.png')); ?>" alt="<?php bloginfo('name'); ?>" class="h-10 w-auto"/></a>
<p class="text-on-surface-variant font-body-md text-body-md">Institut Teknologi dan Bisnis PalComTech — membentuk masa depan melalui pendidikan berkualitas dan inovasi tanpa batas.</p>
<p class="flex items-start gap-2 text-on-surface-variant font-body-md text-body-md"><span class="material-symbols-outlined text-[18px]">location_on</span> Jl. Jend. Basuki Rahmat No. 05, Talang Aman, Kec. Kemuning, Kota Palembang, Sumatera Selatan</p>
</div>
<div class="flex flex-col gap-3">
<h5 class="font-bold text-primary font-body-md">Kontak</h5>
<a class="flex items-center gap-2 text-on-surface-variant hover:underline font-body-md" href="tel:081271788080"><span class="material-symbols-outlined text-[18px]">call</span> 0812-7178-8080</a>
<a class="flex items-center gap-2 text-on-surface-variant hover:underline font-body-md" href="mailto:info@palcomtech.ac.id"><span class="material-symbols-outlined text-[18px]">mail</span> info@palcomtech.ac.id</a>
</div>
<div class="flex flex-col gap-3">
<h5 class="font-bold text-primary font-body-md">Jam Operasional</h5>
<p class="text-on-surface-variant font-body-md text-body-md">Senin – Jumat: 08.00 – 21.00</p>
<p class="text-on-surface-variant font-body-md text-body-md">Sabtu: 08.00 – 12.00</p>
</div>
<div class="flex flex-col gap-3">
<?php if (has_nav_menu('footer')) wp_nav_menu(['theme_location' => 'footer', 'container' => false]); ?>
</div>
</div>
<div class="mt-12 pt-8 border-t border-outline-variant/30 text-center text-on-surface-variant font-body-md px-margin-mobile">
  © <?php echo date('Y'); ?> Institut Teknologi dan Bisnis PalComTech. Seluruh hak cipta dilindungi.
</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
