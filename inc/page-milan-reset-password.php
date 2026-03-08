<?php
/**
 * Template Name: Milan Reset Password
 * Template Post Type: page
 *
 * Accepts a one-time reset token issued by milan_handle_verify_otp (after OTP check).
 * GET  ?token=X&email=Y  → shows the new-password form.
 * POST                    → validates token, resets password, redirects to /login/?reset=success.
 */
defined('ABSPATH') || exit;

add_filter('astra_page_layout',        '__return_empty_string');
add_filter('astra_content_layout',     function(){ return 'plain-container'; });
add_filter('astra_the_title_enabled',  '__return_false');
add_filter('astra_breadcrumb_enabled', '__return_false');
add_filter('astra_banner_visibility',  '__return_false');

/* ── Process POST before any output ─────────────────────────────── */
$notice_type = '';
$notice_msg  = '';

if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {

    $token = sanitize_text_field( $_POST['rp_token'] ?? '' );
    $email = sanitize_email( $_POST['rp_email']      ?? '' );
    $pass1 = $_POST['pass1'] ?? '';
    $pass2 = $_POST['pass2'] ?? '';

    if ( empty($token) || empty($email) ) {
        $notice_type = 'error';
        $notice_msg  = 'Invalid reset link. Please <a href="' . esc_url(home_url('/forgot-password/')) . '" style="color:inherit;text-decoration:underline;">request a new one</a>.';

    } elseif ( empty($pass1) || strlen($pass1) < 8 ) {
        $notice_type = 'error';
        $notice_msg  = 'Password must be at least 8 characters.';

    } elseif ( $pass1 !== $pass2 ) {
        $notice_type = 'error';
        $notice_msg  = 'Passwords do not match.';

    } else {
        // Validate one-time token from OTP flow
        $token_key    = 'milan_reset_token_' . md5($email);
        $stored_token = get_transient($token_key);

        if ( $stored_token === false || ! hash_equals($stored_token, $token) ) {
            $notice_type = 'error';
            $notice_msg  = 'This reset link has expired or is invalid. Please <a href="' . esc_url(home_url('/forgot-password/')) . '" style="color:inherit;text-decoration:underline;">request a new one</a>.';
        } else {
            $user = get_user_by('email', $email);
            if ( ! $user ) {
                $notice_type = 'error';
                $notice_msg  = 'User not found. Please try again.';
            } else {
                // All good — reset the password and delete the token
                delete_transient($token_key);
                wp_set_password($pass1, $user->ID);
                wp_redirect( add_query_arg('reset', 'success', home_url('/login/')) );
                exit;
            }
        }
    }

    // Preserve the token/email for form re-render on error
    $rp_token = sanitize_text_field($_POST['rp_token'] ?? '');
    $rp_email = sanitize_email($_POST['rp_email'] ?? '');

} else {
    /* ── GET params from verify-otp redirect ── */
    $rp_token = sanitize_text_field($_GET['token'] ?? '');
    $rp_email = sanitize_email($_GET['email']       ?? '');
}

/* ── If no token/email → redirect to forgot-password ─────────── */
if ( empty($rp_token) || empty($rp_email) ) {
    wp_redirect( home_url('/forgot-password/') );
    exit;
}

/* ── Validate token still exists ─────────────────────────────── */
if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
    $token_key    = 'milan_reset_token_' . md5($rp_email);
    $stored_token = get_transient($token_key);
    if ( $stored_token === false || ! hash_equals($stored_token, $rp_token) ) {
        wp_redirect( add_query_arg('error', 'expired_token', home_url('/forgot-password/')) );
        exit;
    }
}

get_header();
?>

<style id="milan-rp-styles">
  body.page-template-inc-page-milan-reset-password,
  body.page-template-inc-page-milan-reset-password #page,
  body.page-template-inc-page-milan-reset-password .site,
  body.page-template-inc-page-milan-reset-password #content,
  body.page-template-inc-page-milan-reset-password .site-content,
  body.page-template-inc-page-milan-reset-password .ast-container,
  body.page-template-inc-page-milan-reset-password #primary,
  body.page-template-inc-page-milan-reset-password .site-main,
  body.page-template-inc-page-milan-reset-password .ast-article-single,
  body.page-template-inc-page-milan-reset-password article,
  body.page-template-inc-page-milan-reset-password .entry-content,
  body.page-template-inc-page-milan-reset-password .post-content {
    background:#fff !important; padding:0 !important; margin:0 !important;
    max-width:100% !important; width:100% !important;
    float:none !important; border:none !important; box-shadow:none !important;
  }
  body.page-template-inc-page-milan-reset-password #content.site-content { padding-top:0 !important; }
  body.page-template-inc-page-milan-reset-password .entry-header,
  body.page-template-inc-page-milan-reset-password .entry-title,
  body.page-template-inc-page-milan-reset-password .ast-page-title-wrap,
  body.page-template-inc-page-milan-reset-password .ast-breadcrumbs-wrap,
  body.page-template-inc-page-milan-reset-password #ast-breadcrumbs-wrapper { display:none !important; }

  .mrp-page  { background:#fff; padding-top:64px; width:100%; box-sizing:border-box; }
  .mrp-hero  { display:flex; min-height:calc(100vh - 64px); width:100%; align-items:center; justify-content:center; padding:48px 24px; box-sizing:border-box; }
  .mrp-card  { width:100%; max-width:520px; background:#fff; border:1px solid #e0ddd8; border-radius:8px; padding:44px 40px; box-sizing:border-box; font-family:'Jost','Helvetica Neue',sans-serif; }
  .mrp-logo  { font-family:'Cormorant Garamond',Georgia,serif; font-size:18px; font-weight:600; color:#1a4745; letter-spacing:8px; text-transform:uppercase; text-align:center; text-decoration:none; display:block; margin-bottom:6px; }
  .mrp-title { font-family:'Cormorant Garamond',Georgia,serif; font-size:30px; font-weight:400; color:#222; text-align:center; letter-spacing:1px; margin:0 0 10px; }
  .mrp-desc  { font-family:'Jost',sans-serif; font-size:13.5px; color:#666; line-height:1.65; text-align:center; margin:0 0 28px; }
  .mrp-label { display:block; font-family:'Jost',sans-serif; font-size:12.5px; font-weight:500; color:#444; margin-bottom:6px; letter-spacing:.3px; }
  .mrp-input { display:block; width:100%; height:52px; padding:0 16px; background:#f9f7f4; border:1.5px solid #e0ddd8; border-radius:6px; color:#222; font-family:'Jost',sans-serif; font-size:14px; outline:none; box-sizing:border-box; transition:border-color .2s,background .2s,box-shadow .2s; margin-bottom:20px; }
  .mrp-input::placeholder { color:#aaa; }
  .mrp-input:focus { border-color:#1a4745; background:#fff; box-shadow:0 0 0 3px rgba(26,71,69,.08); }
  .mrp-btn-primary { display:flex; align-items:center; justify-content:center; width:100%; height:52px; background:#1a4745; border:none; border-radius:6px; color:#fff; font-family:'Jost',sans-serif; font-size:13px; font-weight:500; letter-spacing:2px; text-transform:uppercase; cursor:pointer; transition:background .25s,box-shadow .25s,transform .15s; margin-top:8px; box-sizing:border-box; }
  .mrp-btn-primary:hover { background:#133533; box-shadow:0 4px 16px rgba(26,71,69,.3); transform:translateY(-1px); }
  .mrp-back  { display:block; text-align:center; margin-top:20px; font-family:'Jost',sans-serif; font-size:13px; color:#c9a96e; text-decoration:none; transition:color .2s; }
  .mrp-back:hover { color:#a88448; }
  .mrp-hint  { font-family:'Jost',sans-serif; font-size:11.5px; color:#999; margin:-14px 0 20px; line-height:1.4; }
  .mrp-notice { padding:12px 16px; border-radius:5px; font-family:'Jost',sans-serif; font-size:13px; margin-bottom:20px; line-height:1.5; }
  .mrp-notice--error   { background:#fff0f0; color:#9b2626; border-left:3px solid #e74c3c; }
  .mrp-notice--success { background:#f0fff6; color:#1a6b42; border-left:3px solid #27ae60; }

  @media (max-width:768px) { .mrp-hero { padding:32px 20px; } .mrp-card { padding:32px 24px; } .mrp-title { font-size:26px; } }
  @media (max-width:480px) { .mrp-hero { padding:24px 16px; min-height:calc(100vh - 56px); } .mrp-card { padding:24px 18px; border-radius:8px; } .mrp-title { font-size:22px; } .mrp-btn-primary { height:48px; font-size:12px; } }
  @media (max-width:360px) { .mrp-card { border:none; border-radius:0; padding:20px 12px; } }
</style>

<div class="mrp-page">
  <div class="mrp-hero">
    <div class="mrp-card">

      <a class="mrp-logo" href="<?php echo esc_url(home_url('/')); ?>">MILAN</a>
      <h1 class="mrp-title">Reset Password</h1>
      <p class="mrp-desc">Choose a strong new password for your account.</p>

      <?php if ($notice_type && $notice_msg): ?>
        <div class="mrp-notice mrp-notice--<?php echo esc_attr($notice_type); ?>">
          <?php echo wp_kses_post($notice_msg); ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?php echo esc_url(get_permalink()); ?>">
        <input type="hidden" name="rp_token" value="<?php echo esc_attr($rp_token); ?>">
        <input type="hidden" name="rp_email" value="<?php echo esc_attr($rp_email); ?>">
        <?php wp_nonce_field('milan_reset_password', 'mrp_nonce'); ?>

        <label class="mrp-label" for="mrp-pass1">New Password <span style="color:#e74c3c">*</span></label>
        <input type="password" id="mrp-pass1" name="pass1" class="mrp-input"
               placeholder="Minimum 8 characters" minlength="8" required autocomplete="new-password">
        <p class="mrp-hint">Use at least 8 characters — a mix of letters, numbers and symbols is best.</p>

        <label class="mrp-label" for="mrp-pass2">Confirm New Password <span style="color:#e74c3c">*</span></label>
        <input type="password" id="mrp-pass2" name="pass2" class="mrp-input"
               placeholder="Repeat your new password" minlength="8" required autocomplete="new-password">

        <button type="submit" class="mrp-btn-primary">Set New Password</button>
      </form>

      <a href="<?php echo esc_url(home_url('/login/')); ?>" class="mrp-back">← Back to Login</a>

    </div>
  </div>
</div>

<?php get_footer(); ?>
