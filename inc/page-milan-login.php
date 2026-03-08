<?php
/**
 * Template Name: Milan Login Page
 * Template Post Type: page
 */
defined('ABSPATH') || exit;

// Redirect logged-in users straight to dashboard
if (is_user_logged_in()) {
    wp_redirect(wc_get_account_endpoint_url('dashboard'));
    exit;
}

// Tell Astra: no sidebar, no title, no breadcrumbs BEFORE headers sent
add_filter('astra_page_layout',         '__return_empty_string');
add_filter('astra_content_layout',      function(){ return 'plain-container'; });
add_filter('astra_the_title_enabled',   '__return_false');
add_filter('astra_breadcrumb_enabled',  '__return_false');
add_filter('astra_banner_visibility',   '__return_false');

get_header();
?>

<style id="milan-login-styles">

  /* ── Force page shell to WHITE ── */
  body.page-template-page-milan-login,
  body.page-template-page-milan-login #page,
  body.page-template-page-milan-login .site,
  body.page-template-page-milan-login #content,
  body.page-template-page-milan-login .site-content,
  body.page-template-page-milan-login .ast-container,
  body.page-template-page-milan-login #primary,
  body.page-template-page-milan-login .site-main,
  body.page-template-page-milan-login .ast-article-single,
  body.page-template-page-milan-login article,
  body.page-template-page-milan-login .entry-content,
  body.page-template-page-milan-login .post-content {
    background: #ffffff !important;
    padding: 0 !important;
    margin: 0 !important;
    max-width: 100% !important;
    width: 100% !important;
    float: none !important;
    border: none !important;
    box-shadow: none !important;
  }

  /* ── Hide Astra injected page title / breadcrumbs ── */
  body.page-template-page-milan-login .entry-header,
  body.page-template-page-milan-login .entry-title,
  body.page-template-page-milan-login .ast-page-title-wrap,
  body.page-template-page-milan-login .ast-breadcrumbs-wrap,
  body.page-template-page-milan-login .page-title-bar,
  body.page-template-page-milan-login #ast-breadcrumbs-wrapper {
    display: none !important;
  }

  /* ── Remove content top padding ── */
  body.page-template-page-milan-login #content.site-content {
    padding-top: 0 !important;
  }

  /* ── Force Astra's inner wrappers to be full height flex containers
       so our .mlp-page / .mlp-hero min-height can propagate correctly ── */
  body.page-template-page-milan-login #primary,
  body.page-template-page-milan-login .site-main,
  body.page-template-page-milan-login .ast-article-single,
  body.page-template-page-milan-login article,
  body.page-template-page-milan-login .entry-content {
    display: block !important;
  }

  /* ── Full-viewport white wrapper ── */
  .mlp-page {
    background: #ffffff;
    /* Push content below the sticky Astra/Milan header (64 px) */
    padding-top: 64px;
    box-sizing: border-box;
    width: 100%;
  }

  /* ── Hero wrapper (single column — right col commented out) ── */
  .mlp-hero {
    display: flex;
    min-height: calc(100vh - 64px);
    width: 100%;
  }

  /* ── Full-width centred column ── */
  .mlp-left {
    background: #ffffff;
    display: flex;
    flex-direction: column;
    align-items: center;       /* horizontal centre */
    justify-content: center;   /* vertical centre */
    width: 100%;
    padding: 60px 24px;
    min-height: calc(100vh - 64px);
  }

  /* ── Right hero photo column ── */
  /* .mlp-right {
    background-size: cover;
    background-position: center 15%;
    background-repeat: no-repeat;
    position: relative;
  } */

  /* ── Decorative teal gradient strip on the right edge of photo col ── */
  /* .mlp-right::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(to right, rgba(26,71,69,0.18) 0%, transparent 50%);
    pointer-events: none;
  } */

  /* ── Card ── */
  .mlp-card {
    width: 100%;
    max-width: 550px;
    border: 1px solid #e0ddd8;
    border-radius: 6px;
    padding: 38px;
    font-family: 'Jost', 'Helvetica Neue', sans-serif;
  }

  /* ── Logo mark above the title ── */
  .mlp-logo {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 22px;
    font-weight: 600;
    color: #1a4745;
    letter-spacing: 8px;
    text-transform: uppercase;
    text-align: center;
    text-decoration: none;
    display: block;
    margin-bottom: 8px;
  }

  .mlp-title {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 36px;
    font-weight: 400;
    color: #222222;
    text-align: center;
    letter-spacing: 4px;
    text-transform: uppercase;
    margin: 0 0 32px;
  }

  /* ── Input fields (dark on white) ── */
  .mlp-input {
    display: block;
    width: 100%;
    height: 52px;
    padding: 0 16px;
    margin-bottom: 14px;
    background: #f9f7f4;
    border: 1.5px solid #e0ddd8;
    border-radius: 6px;
    color: #222222;
    font-family: 'Jost', sans-serif;
    font-size: 14px;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
  }
  .mlp-input::placeholder { color: #aaaaaa; }
  .mlp-input:focus {
    border-color: #1a4745;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(26,71,69,0.08);
  }

  /* ── Forgot link ── */
  .mlp-forgot {
    text-align: right;
    margin: -6px 0 20px;
  }
  .mlp-forgot a {
    font-size: 12.5px;
    color: #c9a96e;
    text-decoration: none;
    font-family: 'Jost', sans-serif;
    transition: color 0.2s;
  }
  .mlp-forgot a:hover { color: #a88448; }

  /* ── Primary CTA button (LOG IN) ── */
  .mlp-btn-primary {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 52px;
    background: #1a4745;
    border: none;
    border-radius: 6px;
    color: #ffffff;
    font-family: 'Jost', sans-serif;
    font-size: 13px;
    font-weight: 500;
    letter-spacing: 2px;
    text-transform: uppercase;
    cursor: pointer;
    transition: background 0.25s, box-shadow 0.25s, transform 0.15s;
    text-decoration: none;
    box-sizing: border-box;
  }
  .mlp-btn-primary:hover {
    background: #133533;
    box-shadow: 0 4px 16px rgba(26,71,69,0.3);
    color: #ffffff;
    transform: translateY(-1px);
  }

  /* ── Ghost / outline button for secondary action (CREATE AN ACCOUNT) ── */
  .mlp-btn-ghost {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 52px;
    background: transparent;
    border: 1.5px solid #1a4745;
    border-radius: 6px;
    color: #1a4745;
    font-family: 'Jost', sans-serif;
    font-size: 13px;
    font-weight: 500;
    letter-spacing: 2px;
    text-transform: uppercase;
    cursor: pointer;
    transition: background 0.25s, color 0.25s, border-color 0.25s, box-shadow 0.25s, transform 0.15s;
    text-decoration: none;
    box-sizing: border-box;
  }
  .mlp-btn-ghost:hover {
    background: #c9a96e;          /* gold fill — always readable */
    border-color: #c9a96e;
    color: #ffffff;
    box-shadow: 0 4px 16px rgba(201,169,110,0.35);
    transform: translateY(-1px);
  }

  /* ── Divider ── */
  .mlp-divider {
    border: none;
    border-top: 1px solid #e8e8e8;
    margin: 32px 0;
  }

  /* ── New customer section ── */
  .mlp-new-title {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 26px;
    font-weight: 400;
    color: #222222;
    text-align: center;
    margin: 0 0 4px;
  }
  .mlp-new-sub {
    font-family: 'Jost', sans-serif;
    font-size: 12px;
    color: #999999;
    text-align: center;
    margin: 0 0 18px;
  }

  /* ── Notice boxes ── */
  .mlp-notice {
    padding: 12px 16px;
    border-radius: 5px;
    font-family: 'Jost', sans-serif;
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.5;
  }
  .mlp-notice--error   { background: #fff0f0; color: #9b2626; border-left: 3px solid #e74c3c; }
  .mlp-notice--warning { background: #fffbf0; color: #8a6000; border-left: 3px solid #c9a96e; }
  .mlp-notice--success { background: #f0fff6; color: #1a6b42; border-left: 3px solid #27ae60; }

  /* ── Responsive ── */

  /* Tablet: ≤ 768px */
  @media (max-width: 768px) {
    .mlp-hero  { min-height: calc(100vh - 56px); }
    .mlp-left  { padding: 40px 24px; min-height: calc(100vh - 56px); }
    .mlp-card  {
      max-width: 100%;
      padding: 32px 28px;
    }
    .mlp-title { font-size: 30px; letter-spacing: 3px; }
    .mlp-logo  { font-size: 18px; letter-spacing: 6px; }
  }

  /* Mobile: ≤ 480px */
  @media (max-width: 480px) {
    .mlp-left  { padding: 32px 16px; }
    .mlp-card  {
      max-width: 100%;
      padding: 28px 20px;
      border-radius: 8px;
    }
    .mlp-title  { font-size: 26px; margin-bottom: 24px; }
    .mlp-logo   { font-size: 16px; letter-spacing: 5px; }
    .mlp-input  { height: 48px; font-size: 15px; }
    .mlp-btn-primary,
    .mlp-btn-ghost { height: 48px; font-size: 12px; letter-spacing: 1.5px; }
    .mlp-divider { margin: 24px 0; }
    .mlp-new-title { font-size: 22px; }
  }

  /* Small phone: ≤ 360px */
  @media (max-width: 360px) {
    .mlp-left  { padding: 24px 12px; }
    .mlp-card  {
      padding: 22px 16px;
      border: none;           /* feels more native on tiny screens */
      border-radius: 0;
      box-shadow: none;
    }
    .mlp-title { font-size: 22px; }
  }

</style>

<div class="mlp-page">
  <div class="mlp-hero">

    <!-- LEFT: white login card, centred -->
    <div class="mlp-left">
      <div class="mlp-card">

        <a class="mlp-logo" href="<?php echo esc_url(home_url('/')); ?>">MILAN</a>
        <h1 class="mlp-title">Login</h1>

        <?php if (!empty($_GET['login']) && $_GET['login'] === 'failed'): ?>
          <div class="mlp-notice mlp-notice--error">Invalid email or password. Please try again.</div>
        <?php endif; ?>
        <?php if (!empty($_GET['login']) && $_GET['login'] === 'pending'): ?>
          <div class="mlp-notice mlp-notice--warning">Your account is awaiting admin approval. You will be notified by email once approved.</div>
        <?php endif; ?>
        <?php if (!empty($_GET['login']) && $_GET['login'] === 'rejected'): ?>
          <div class="mlp-notice mlp-notice--error">Your account application was not approved. Please <a href="mailto:<?php echo esc_attr(get_option('admin_email')); ?>" style="color:inherit;text-decoration:underline;">contact us</a> for more information.</div>
        <?php endif; ?>
        <?php if (isset($_GET['registered'])): ?>
          <div class="mlp-notice mlp-notice--success">Registration submitted! You'll receive an email once approved.</div>
        <?php endif; ?>
        <?php if (!empty($_GET['reset']) && $_GET['reset'] === 'success'): ?>
          <div class="mlp-notice mlp-notice--success">Your password has been reset successfully. You can now log in with your new password.</div>
        <?php endif; ?>

        <!--
          WordPress core login form:
          - action must point to wp-login.php with login_post scheme
          - field names: 'log' (username/email) and 'pwd' (password)
          - 'redirect_to' controls where to go after success
        -->
        <form method="post" action="<?php echo esc_url(site_url('wp-login.php', 'login_post')); ?>">
          <input type="hidden" name="redirect_to" value="<?php echo esc_url(wc_get_account_endpoint_url('dashboard')); ?>">
          <input type="hidden" name="testcookie" value="1">

          <input
            type="text"
            name="log"
            id="mlp-email"
            class="mlp-input"
            placeholder="E-mail address"
            required
            autocomplete="username"
          >

          <input
            type="password"
            name="pwd"
            id="mlp-password"
            class="mlp-input"
            placeholder="Password"
            required
            autocomplete="current-password"
          >

          <div class="mlp-forgot">
            <a href="<?php echo esc_url(home_url('/forgot-password/')); ?>">Forgot Password?</a>
          </div>

          <button type="submit" name="wp-submit" value="Log In" class="mlp-btn-primary">LOG IN</button>
        </form>

        <hr class="mlp-divider">

        <p class="mlp-new-title">New Customers</p>
        <p class="mlp-new-sub">(Retailers only)</p>
        <a href="<?php echo esc_url(home_url('/register/')); ?>" class="mlp-btn-ghost">CREATE AN ACCOUNT</a>

      </div>
    </div>

  
    <!-- <div class="mlp-right"
         style="background-image:url('<?php echo get_stylesheet_directory_uri(); ?>/assets/hero-bg.jpg');">
    </div> -->

  </div>
</div>

<?php get_footer(); ?>
