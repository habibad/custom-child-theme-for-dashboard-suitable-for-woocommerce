<?php
/**
 * Template Name: Milan Forgot Password
 * Template Post Type: page
 *
 * Submits to admin-post.php action=milan_send_otp.
 * OTP is generated server-side, emailed, then user is redirected to /verify-otp/.
 */
defined('ABSPATH') || exit;

add_filter('astra_page_layout',        '__return_empty_string');
add_filter('astra_content_layout',     function(){ return 'plain-container'; });
add_filter('astra_the_title_enabled',  '__return_false');
add_filter('astra_breadcrumb_enabled', '__return_false');
add_filter('astra_banner_visibility',  '__return_false');

get_header();
?>

<style id="milan-forgot-styles">
  body.page-template-inc-page-milan-forgot-password,
  body.page-template-inc-page-milan-forgot-password #page,
  body.page-template-inc-page-milan-forgot-password .site,
  body.page-template-inc-page-milan-forgot-password #content,
  body.page-template-inc-page-milan-forgot-password .site-content,
  body.page-template-inc-page-milan-forgot-password .ast-container,
  body.page-template-inc-page-milan-forgot-password #primary,
  body.page-template-inc-page-milan-forgot-password .site-main,
  body.page-template-inc-page-milan-forgot-password .ast-article-single,
  body.page-template-inc-page-milan-forgot-password article,
  body.page-template-inc-page-milan-forgot-password .entry-content,
  body.page-template-inc-page-milan-forgot-password .post-content {
    background: #ffffff !important;
    padding: 0 !important; margin: 0 !important;
    max-width: 100% !important; width: 100% !important;
    float: none !important; border: none !important; box-shadow: none !important;
  }
  body.page-template-inc-page-milan-forgot-password #content.site-content { padding-top: 0 !important; }
  body.page-template-inc-page-milan-forgot-password .entry-header,
  body.page-template-inc-page-milan-forgot-password .entry-title,
  body.page-template-inc-page-milan-forgot-password .ast-page-title-wrap,
  body.page-template-inc-page-milan-forgot-password .ast-breadcrumbs-wrap,
  body.page-template-inc-page-milan-forgot-password #ast-breadcrumbs-wrapper { display: none !important; }

  .mfp-page  { background:#fff; padding-top:64px; width:100%; box-sizing:border-box; }
  .mfp-hero  { display:flex; min-height:calc(100vh - 64px); align-items:center; justify-content:center; padding:48px 24px; box-sizing:border-box; }
  .mfp-card  { width:100%; max-width:520px; background:#fff; border:1px solid #e0ddd8; border-radius:8px; padding:44px 40px; box-sizing:border-box; font-family:'Jost','Helvetica Neue',sans-serif; }
  .mfp-logo  { font-family:'Cormorant Garamond',Georgia,serif; font-size:18px; font-weight:600; color:#1a4745; letter-spacing:8px; text-transform:uppercase; text-align:center; text-decoration:none; display:block; margin-bottom:6px; }
  .mfp-title { font-family:'Cormorant Garamond',Georgia,serif; font-size:30px; font-weight:400; color:#222; text-align:center; letter-spacing:1px; margin:0 0 10px; }
  .mfp-desc  { font-family:'Jost',sans-serif; font-size:13.5px; color:#666; line-height:1.65; text-align:center; margin:0 0 28px; }
  .mfp-label { display:block; font-family:'Jost',sans-serif; font-size:12.5px; font-weight:500; color:#444; margin-bottom:6px; letter-spacing:0.3px; }
  .mfp-input { display:block; width:100%; height:52px; padding:0 16px; background:#f9f7f4; border:1.5px solid #e0ddd8; border-radius:6px; color:#222; font-family:'Jost',sans-serif; font-size:14px; outline:none; box-sizing:border-box; transition:border-color .2s,background .2s,box-shadow .2s; margin-bottom:24px; }
  .mfp-input::placeholder { color:#aaa; }
  .mfp-input:focus { border-color:#1a4745; background:#fff; box-shadow:0 0 0 3px rgba(26,71,69,.08); }
  .mfp-actions { display:flex; align-items:center; justify-content:space-between; gap:16px; }
  .mfp-back   { font-family:'Jost',sans-serif; font-size:13px; color:#c9a96e; text-decoration:none; letter-spacing:.3px; transition:color .2s; }
  .mfp-back:hover { color:#a88448; }
  .mfp-btn    { display:flex; align-items:center; justify-content:center; height:52px; padding:0 32px; background:#1a4745; border:none; border-radius:6px; color:#fff; font-family:'Jost',sans-serif; font-size:13px; font-weight:500; letter-spacing:1.8px; text-transform:uppercase; cursor:pointer; transition:background .25s,box-shadow .25s,transform .15s; white-space:nowrap; box-sizing:border-box; }
  .mfp-btn:hover { background:#133533; box-shadow:0 4px 16px rgba(26,71,69,.3); transform:translateY(-1px); }
  .mfp-notice { padding:12px 16px; border-radius:5px; font-family:'Jost',sans-serif; font-size:13px; margin-bottom:20px; line-height:1.5; }
  .mfp-notice--success { background:#f0fff6; color:#1a6b42; border-left:3px solid #27ae60; }
  .mfp-notice--error   { background:#fff0f0; color:#9b2626; border-left:3px solid #e74c3c; }

  @media (max-width:768px) { .mfp-hero { padding:32px 20px; } .mfp-card { padding:32px 24px; } .mfp-title { font-size:26px; } }
  @media (max-width:480px) { .mfp-hero { padding:24px 16px; min-height:calc(100vh - 56px); } .mfp-card { padding:24px 18px; } .mfp-actions { flex-direction:column-reverse; align-items:stretch; } .mfp-btn { width:100%; } }
  @media (max-width:360px) { .mfp-card { border:none; border-radius:0; padding:20px 12px; } }
</style>

<div class="mfp-page">
  <div class="mfp-hero">
    <div class="mfp-card">

      <a class="mfp-logo" href="<?php echo esc_url(home_url('/')); ?>">MILAN</a>
      <h1 class="mfp-title">Forgot Password?</h1>
      <p class="mfp-desc">Enter your registered email and we'll send you a <strong>6-digit verification code</strong>.</p>

      <?php
      $error = sanitize_text_field($_GET['error'] ?? '');
      if ($error === 'invalid_email'): ?>
        <div class="mfp-notice mfp-notice--error">Please enter a valid email address.</div>
      <?php elseif ($error === 'security'): ?>
        <div class="mfp-notice mfp-notice--error">Security check failed. Please try again.</div>
      <?php endif; ?>

      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="milan_send_otp">
        <?php wp_nonce_field('milan_send_otp', 'milan_otp_nonce'); ?>

        <label class="mfp-label" for="mfp-email">
          E-mail address <span style="color:#e74c3c">*</span>
        </label>
        <input type="email" name="user_email" id="mfp-email" class="mfp-input"
               placeholder="Enter your registered email" required autocomplete="email">

        <div class="mfp-actions">
          <a href="<?php echo esc_url(home_url('/login/')); ?>" class="mfp-back">← Back to Login</a>
          <button type="submit" class="mfp-btn">Send OTP Code</button>
        </div>
      </form>

    </div>
  </div>
</div>

<?php get_footer(); ?>
