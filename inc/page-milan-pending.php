<?php
/**
 * Template Name: Milan Pending Approval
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

<style id="milan-pending-styles">
  /* ── Force page shell to WHITE ── */
  body.page-template-page-milan-pending,
  body.page-template-page-milan-pending #page,
  body.page-template-page-milan-pending .site,
  body.page-template-page-milan-pending #content,
  body.page-template-page-milan-pending .site-content,
  body.page-template-page-milan-pending .ast-container,
  body.page-template-page-milan-pending #primary,
  body.page-template-page-milan-pending .site-main,
  body.page-template-page-milan-pending .ast-article-single,
  body.page-template-page-milan-pending article,
  body.page-template-page-milan-pending .entry-content,
  body.page-template-page-milan-pending .post-content {
    background: #ffffff !important;
    padding: 0 !important;
    margin: 0 !important;
    max-width: 100% !important;
    width: 100% !important;
    float: none !important;
    border: none !important;
    box-shadow: none !important;
  }
  body.page-template-page-milan-pending #content.site-content { padding-top: 0 !important; }
  body.page-template-page-milan-pending .entry-header,
  body.page-template-page-milan-pending .entry-title,
  body.page-template-page-milan-pending .ast-page-title-wrap,
  body.page-template-page-milan-pending .ast-breadcrumbs-wrap,
  body.page-template-page-milan-pending #ast-breadcrumbs-wrapper { display: none !important; }

  /* ── Page + hero ── */
  .mpp-page {
    background: #ffffff;
    padding-top: 64px;
    width: 100%;
    box-sizing: border-box;
  }

  .mpp-hero {
    display: flex;
    min-height: calc(100vh - 64px);
    width: 100%;
    align-items: center;
    justify-content: center;
    padding: 48px 24px;
    box-sizing: border-box;
  }

  /* ── Card ── */
  .mpp-card {
    width: 100%;
    max-width: 520px;
    background: #ffffff;
    border: 1px solid #e0ddd8;
    border-radius: 8px;
    padding: 52px 44px;
    text-align: center;
    box-sizing: border-box;
    font-family: 'Jost', 'Helvetica Neue', sans-serif;
  }

  .mpp-logo {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 18px;
    font-weight: 600;
    color: #1a4745;
    letter-spacing: 8px;
    text-transform: uppercase;
    text-decoration: none;
    display: block;
    margin-bottom: 20px;
  }

  /* ── Clock icon ── */
  .mpp-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: rgba(201,169,110,0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    color: #c9a96e;
  }

  .mpp-title {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 30px;
    font-weight: 400;
    color: #222222;
    letter-spacing: 0.5px;
    margin: 0 0 14px;
  }

  .mpp-text {
    font-size: 14px;
    color: #666666;
    line-height: 1.7;
    margin: 0 0 32px;
  }

  .mpp-text a {
    color: #1a4745;
    text-decoration: none;
    border-bottom: 1px solid rgba(26,71,69,0.3);
    transition: border-color 0.2s;
  }
  .mpp-text a:hover { border-color: #1a4745; }

  /* ── Action buttons ── */
  .mpp-actions {
    display: flex;
    gap: 12px;
    justify-content: center;
    flex-wrap: wrap;
  }

  .mpp-btn-primary {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 50px;
    padding: 0 28px;
    background: #1a4745;
    border: none;
    border-radius: 6px;
    color: #ffffff;
    font-family: 'Jost', sans-serif;
    font-size: 12.5px;
    font-weight: 500;
    letter-spacing: 1.8px;
    text-transform: uppercase;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.25s, box-shadow 0.25s, transform 0.15s;
    min-width: 140px;
  }
  .mpp-btn-primary:hover {
    background: #133533;
    box-shadow: 0 4px 16px rgba(26,71,69,0.3);
    color: #ffffff;
    transform: translateY(-1px);
  }

  .mpp-btn-ghost {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 50px;
    padding: 0 28px;
    background: transparent;
    border: 1.5px solid #1a4745;
    border-radius: 6px;
    color: #1a4745;
    font-family: 'Jost', sans-serif;
    font-size: 12.5px;
    font-weight: 500;
    letter-spacing: 1.8px;
    text-transform: uppercase;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.25s, color 0.25s, border-color 0.25s, box-shadow 0.25s, transform 0.15s;
    min-width: 140px;
  }
  .mpp-btn-ghost:hover {
    background: #c9a96e;
    border-color: #c9a96e;
    color: #ffffff;
    box-shadow: 0 4px 16px rgba(201,169,110,0.35);
    transform: translateY(-1px);
  }

  /* ── Responsive ── */
  @media (max-width: 480px) {
    .mpp-hero { padding: 32px 16px; }
    .mpp-card { padding: 32px 20px; }
    .mpp-title { font-size: 24px; }
    .mpp-btn-primary,
    .mpp-btn-ghost { width: 100%; min-width: unset; }
    .mpp-actions { flex-direction: column; }
  }
  @media (max-width: 360px) {
    .mpp-card { border: none; border-radius: 0; padding: 24px 14px; }
  }
</style>

<div class="mpp-page">
  <div class="mpp-hero">
    <div class="mpp-card">

      <a class="mpp-logo" href="<?php echo esc_url(home_url('/')); ?>">MILAN</a>

      <div class="mpp-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <circle cx="12" cy="12" r="10"/>
          <polyline points="12 6 12 12 16 14"/>
        </svg>
      </div>

      <h1 class="mpp-title">Account Under Review</h1>

      <?php
        $user = is_user_logged_in() ? wp_get_current_user() : null;
        $name = $user ? esc_html($user->first_name ?: $user->display_name) : '';
      ?>
      <p class="mpp-text">
        <?php if ($name): ?>Thank you for registering, <strong><?= $name ?></strong>!<br><br><?php endif; ?>
        Your account is currently being reviewed by our team. Once approved you will receive a confirmation email with your login link.<br><br>
        Questions? Contact us at
        <a href="mailto:<?= esc_attr(get_option('admin_email')) ?>"><?= esc_html(get_option('admin_email')) ?></a>.
      </p>

      <div class="mpp-actions">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="mpp-btn-primary">Back to Home</a>
        <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" class="mpp-btn-ghost">Log Out</a>
      </div>

    </div>
  </div>
</div>

<?php get_footer(); ?>
