<?php
/**
 * Template Name: Milan Register Page
 * Template Post Type: page
 */
defined('ABSPATH') || exit;

add_filter('astra_page_layout',        '__return_empty_string');
add_filter('astra_content_layout',     function(){ return 'plain-container'; });
add_filter('astra_the_title_enabled',  '__return_false');
add_filter('astra_breadcrumb_enabled', '__return_false');
add_filter('astra_banner_visibility',  '__return_false');

get_header();
?>

<style id="milan-register-override">
  /* ── Force page shell to WHITE ── */
  body.page-template-page-milan-register,
  body.page-template-page-milan-register #page,
  body.page-template-page-milan-register .site,
  body.page-template-page-milan-register #content,
  body.page-template-page-milan-register .site-content,
  body.page-template-page-milan-register .ast-container,
  body.page-template-page-milan-register #primary,
  body.page-template-page-milan-register .site-main,
  body.page-template-page-milan-register .ast-article-single,
  body.page-template-page-milan-register article,
  body.page-template-page-milan-register .entry-content,
  body.page-template-page-milan-register .post-content {
    background: #ffffff !important;
    padding: 0 !important;
    margin: 0 !important;
    max-width: 100% !important;
    width: 100% !important;
    float: none !important;
    border: none !important;
    box-shadow: none !important;
  }
  body.page-template-page-milan-register #content.site-content { padding-top: 0 !important; }
  body.page-template-page-milan-register .entry-header,
  body.page-template-page-milan-register .entry-title,
  body.page-template-page-milan-register .ast-page-title-wrap,
  body.page-template-page-milan-register .ast-breadcrumbs-wrap,
  body.page-template-page-milan-register #ast-breadcrumbs-wrapper { display: none !important; }

  /* ── Page wrapper ── */
  .mrp-page {
    background: #ffffff;
    padding-top: 64px;
    width: 100%;
    box-sizing: border-box;
  }

  /* ── Scrollable centred hero ── */
  .mrp-hero {
    display: flex;
    width: 100%;
    align-items: flex-start;
    justify-content: center;
    padding: 52px 24px 72px;
    box-sizing: border-box;
    min-height: calc(100vh - 64px);
  }

  /* ── Register card — wider to fit the multi-column form ── */
  .mrp-card {
    width: 100%;
    max-width: 860px;
    background: #ffffff;
    border: 1px solid #e0ddd8;
    border-radius: 8px;
    padding: 48px 52px;
    box-sizing: border-box;
  }

  .mrp-logo {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 18px;
    font-weight: 600;
    color: #1a4745;
    letter-spacing: 8px;
    text-transform: uppercase;
    text-align: center;
    text-decoration: none;
    display: block;
    margin-bottom: 6px;
  }

  /* Override the register card title to match the login style */
  .mrp-card .milan-register-card__title {
    font-family: 'Cormorant Garamond', Georgia, serif !important;
    font-size: 28px !important;
    font-weight: 400 !important;
    color: #222222 !important;
    text-align: center !important;
    letter-spacing: 0.5px !important;
    margin-bottom: 36px !important;
  }

  /* Responsive */
  @media (max-width: 900px) {
    .mrp-card { padding: 36px 28px; }
    .milan-form-row--3,
    .milan-form-row--4 { grid-template-columns: 1fr 1fr !important; }
  }
  @media (max-width: 640px) {
    .mrp-hero { padding: 32px 16px 52px; }
    .mrp-card { padding: 28px 20px; border-radius: 8px; }
    .milan-form-row--2,
    .milan-form-row--3,
    .milan-form-row--4 { grid-template-columns: 1fr !important; }
  }
  @media (max-width: 480px) {
    .mrp-hero { padding: 24px 12px 40px; }
    .mrp-card { padding: 22px 16px; }
    .mrp-card .milan-register-card__title { font-size: 22px !important; }
  }
  @media (max-width: 360px) {
    .mrp-card { border: none; border-radius: 0; }
  }
</style>

<div class="mrp-page">
  <div class="mrp-hero">
    <div class="mrp-card">
      <a class="mrp-logo" href="<?php echo esc_url(home_url('/')); ?>">MILAN</a>
      <?php include get_stylesheet_directory() . '/templates/register-page.php'; ?>
    </div>
  </div>
</div>

<?php get_footer(); ?>
