<!DOCTYPE html>
<html <?php language_attributes(); ?> class="light">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
<style>
  .pct-menu > ul{display:flex;align-items:center;gap:32px;list-style:none;margin:0;padding:0;flex-wrap:wrap}
  .pct-menu li{position:relative}
  .pct-menu a{display:inline-flex;align-items:center;gap:4px;color:#434654;text-decoration:none;font-size:16px;font-family:Inter,system-ui,sans-serif;white-space:nowrap;transition:color .15s}
  .pct-menu a:hover{color:#003d9b}
  .pct-menu > ul > li.menu-item-has-children > a::after{content:"\25BE";font-size:11px;opacity:.6}
  .pct-menu ul ul .menu-item-has-children > a{justify-content:space-between}
  .pct-menu ul ul .menu-item-has-children > a::after{content:"\25B8";font-size:11px;opacity:.6}
  .pct-menu ul ul{position:absolute;top:100%;left:0;min-width:210px;display:none;flex-direction:column;gap:0;background:#fff;border:1px solid #c3c6d6;border-radius:8px;padding:6px;box-shadow:0 8px 24px rgba(0,0,0,.08);z-index:60;list-style:none;margin:0}
  .pct-menu ul ul ul{top:-7px;left:100%}            /* sub-sub-menu & lebih dalam: fly-out ke kanan */
  .pct-menu li:hover > ul{display:flex}
  .pct-menu ul ul a{padding:8px 12px;border-radius:6px;width:100%}
  .pct-menu ul ul a:hover{background:#edeef0}
  .pct-burger{display:none;background:none;border:0;cursor:pointer;padding:8px;color:#003d9b}
  .pct-burger svg{display:block}
  .elementor-section.elementor-section-boxed > .elementor-container{max-width:1280px;margin-left:auto;margin-right:auto}
  @media(max-width:1280px){.elementor-section.elementor-section-boxed > .elementor-container{padding-left:20px;padding-right:20px}}
  @media(max-width:768px){
    .pct-burger{display:inline-flex}
    .pct-menu{position:absolute;top:100%;left:0;right:0;display:none;background:#fff;border-bottom:1px solid #c3c6d6;box-shadow:0 12px 24px rgba(0,0,0,.08);max-height:calc(100vh - 68px);overflow-y:auto}
    .pct-menu.open{display:block}
    .pct-menu > ul{flex-direction:column;align-items:stretch;gap:0;padding:8px}
    .pct-menu li{position:static}
    .pct-menu a{padding:12px 14px;border-radius:8px;font-size:17px}
    .pct-menu > ul > li.menu-item-has-children > a::after{margin-left:auto}
    /* submenu: tampil statis & ter-indent saat panel terbuka */
    .pct-menu ul ul{position:static;display:flex;border:0;box-shadow:none;padding:0 0 0 16px;min-width:0}
    .pct-menu ul ul ul{left:0}
    .pct-cta{padding:8px 14px;font-size:14px}
  }
</style>
</head>
<body <?php body_class('bg-background text-on-surface font-body-md'); ?>>
<?php wp_body_open();
$logo = pct_opt('logo', 'https://palcomtech.ac.id/wp-content/uploads/2022/08/LOGO-PCT-BARU-lagi-2-1-2048x683.png');
$cta_text = pct_opt('cta_text', 'Daftar Sekarang');
$cta_url  = pct_opt('cta_url', '#');
?>
<header style="position:sticky;top:0;z-index:50;background:rgba(248,249,251,.9);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-bottom:1px solid #c3c6d6;">
  <div style="max-width:1280px;margin:0 auto;padding:12px 20px;display:flex;align-items:center;justify-content:space-between;gap:24px;">
    <a href="<?php echo esc_url(home_url('/')); ?>" style="display:flex;align-items:center;flex:0 0 auto;">
      <img src="<?php echo esc_url($logo); ?>" alt="<?php bloginfo('name'); ?>" style="height:44px;width:auto;display:block;">
    </a>
    <nav id="pct-nav" class="pct-menu" aria-label="Menu utama">
      <?php
      wp_nav_menu([
          'theme_location' => 'primary',
          'container'      => false,
          'fallback_cb'    => function () {
              echo '<ul><li><a href="/programs">Programs</a></li><li><a href="/admission">Admission</a></li><li><a href="/campus-life">Campus Life</a></li></ul>';
          },
      ]);
      ?>
    </nav>
    <div style="display:flex;align-items:center;gap:8px;flex:0 0 auto;">
      <a class="pct-cta" href="<?php echo esc_url($cta_url); ?>" style="background:#003d9b;color:#fff;padding:10px 20px;border-radius:8px;font-weight:600;font-family:Inter,sans-serif;text-decoration:none;white-space:nowrap;">
        <?php echo esc_html($cta_text); ?>
      </a>
      <button class="pct-burger" aria-label="Buka menu" aria-controls="pct-nav" aria-expanded="false" onclick="(function(b){var n=document.getElementById('pct-nav');var o=n.classList.toggle('open');b.setAttribute('aria-expanded',o)})(this)">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </div>
</header>
