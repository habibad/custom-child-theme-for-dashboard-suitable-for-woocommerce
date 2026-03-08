<?php
/**
 * Template Name: Milan OTP Verify
 * Template Post Type: page
 *
 * User enters the 6-digit OTP from email.
 * Submits to admin-post.php action=milan_verify_otp.
 * On success → /reset-password/?token=X&email=Y
 */
defined('ABSPATH') || exit;

add_filter('astra_page_layout',        '__return_empty_string');
add_filter('astra_content_layout',     function(){ return 'plain-container'; });
add_filter('astra_the_title_enabled',  '__return_false');
add_filter('astra_breadcrumb_enabled', '__return_false');
add_filter('astra_banner_visibility',  '__return_false');

// Read query params
$email = sanitize_email( $_GET['email'] ?? '' );
$sent  = ! empty( $_GET['sent'] );
$error = sanitize_text_field( $_GET['error'] ?? '' );

get_header();
?>

<style id="milan-otp-styles">
  body.page-template-inc-page-milan-otp,
  body.page-template-inc-page-milan-otp #page,
  body.page-template-inc-page-milan-otp .site,
  body.page-template-inc-page-milan-otp #content,
  body.page-template-inc-page-milan-otp .site-content,
  body.page-template-inc-page-milan-otp .ast-container,
  body.page-template-inc-page-milan-otp #primary,
  body.page-template-inc-page-milan-otp .site-main,
  body.page-template-inc-page-milan-otp .ast-article-single,
  body.page-template-inc-page-milan-otp article,
  body.page-template-inc-page-milan-otp .entry-content,
  body.page-template-inc-page-milan-otp .post-content {
    background:#fff !important; padding:0 !important; margin:0 !important;
    max-width:100% !important; width:100% !important;
    float:none !important; border:none !important; box-shadow:none !important;
  }
  body.page-template-inc-page-milan-otp #content.site-content { padding-top:0 !important; }
  body.page-template-inc-page-milan-otp .entry-header,
  body.page-template-inc-page-milan-otp .entry-title,
  body.page-template-inc-page-milan-otp .ast-page-title-wrap,
  body.page-template-inc-page-milan-otp .ast-breadcrumbs-wrap,
  body.page-template-inc-page-milan-otp #ast-breadcrumbs-wrapper { display:none !important; }

  .motp-page  { background:#fff; padding-top:64px; width:100%; box-sizing:border-box; }
  .motp-hero  { display:flex; min-height:calc(100vh - 64px); align-items:center; justify-content:center; padding:48px 24px; box-sizing:border-box; }
  .motp-card  { width:100%; max-width:480px; background:#fff; border:1px solid #e0ddd8; border-radius:8px; padding:44px 40px; box-sizing:border-box; font-family:'Jost','Helvetica Neue',sans-serif; }
  .motp-logo  { font-family:'Cormorant Garamond',Georgia,serif; font-size:18px; font-weight:600; color:#1a4745; letter-spacing:8px; text-transform:uppercase; text-align:center; text-decoration:none; display:block; margin-bottom:6px; }
  .motp-title { font-family:'Cormorant Garamond',Georgia,serif; font-size:28px; font-weight:400; color:#222; text-align:center; letter-spacing:1px; margin:0 0 10px; }
  .motp-desc  { font-family:'Jost',sans-serif; font-size:13.5px; color:#666; line-height:1.65; text-align:center; margin:0 0 28px; }
  .motp-email { color:#1a4745; font-weight:500; word-break:break-all; }

  /* OTP digit inputs */
  .motp-inputs { display:flex; gap:10px; justify-content:center; margin-bottom:28px; }
  .motp-digit  {
    width:52px; height:62px;
    background:#f9f7f4; border:1.5px solid #e0ddd8; border-radius:8px;
    text-align:center; font-family:'Jost',sans-serif; font-size:24px; font-weight:600; color:#1a4745;
    outline:none; box-sizing:border-box;
    transition:border-color .2s, box-shadow .2s;
    -moz-appearance:textfield;
  }
  .motp-digit::-webkit-inner-spin-button,
  .motp-digit::-webkit-outer-spin-button { -webkit-appearance:none; margin:0; }
  .motp-digit:focus { border-color:#1a4745; box-shadow:0 0 0 3px rgba(26,71,69,.1); background:#fff; }

  .motp-btn { display:flex; align-items:center; justify-content:center; width:100%; height:52px; background:#1a4745; border:none; border-radius:6px; color:#fff; font-family:'Jost',sans-serif; font-size:13px; font-weight:500; letter-spacing:2px; text-transform:uppercase; cursor:pointer; transition:background .25s,box-shadow .25s,transform .15s; box-sizing:border-box; }
  .motp-btn:hover { background:#133533; box-shadow:0 4px 16px rgba(26,71,69,.3); transform:translateY(-1px); }

  .motp-resend { text-align:center; margin-top:18px; font-family:'Jost',sans-serif; font-size:13px; color:#888; }
  .motp-resend a { color:#c9a96e; text-decoration:none; transition:color .2s; }
  .motp-resend a:hover { color:#a88448; }

  .motp-notice { padding:12px 16px; border-radius:5px; font-family:'Jost',sans-serif; font-size:13px; margin-bottom:20px; line-height:1.5; }
  .motp-notice--success { background:#f0fff6; color:#1a6b42; border-left:3px solid #27ae60; }
  .motp-notice--error   { background:#fff0f0; color:#9b2626; border-left:3px solid #e74c3c; }

  @media (max-width:768px) { .motp-hero { padding:32px 20px; } .motp-card { padding:32px 24px; } }
  @media (max-width:480px) {
    .motp-hero { padding:24px 16px; min-height:calc(100vh - 56px); }
    .motp-card { padding:24px 18px; }
    .motp-digit { width:40px; height:52px; font-size:20px; }
    .motp-inputs { gap:7px; }
  }
  @media (max-width:360px) { .motp-card { border:none; border-radius:0; padding:20px 12px; } .motp-digit { width:34px; } }
</style>

<div class="motp-page">
  <div class="motp-hero">
    <div class="motp-card">

      <a class="motp-logo" href="<?php echo esc_url(home_url('/')); ?>">MILAN</a>
      <h1 class="motp-title">Enter Verification Code</h1>
      <p class="motp-desc">
        <?php if ($email): ?>
          We sent a 6-digit code to<br><span class="motp-email"><?php echo esc_html($email); ?></span>
        <?php else: ?>
          Enter the 6-digit code from your email.
        <?php endif; ?>
      </p>

      <?php if ($sent && !$error): ?>
        <div class="motp-notice motp-notice--success">Code sent! Check your inbox (and spam folder).</div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="motp-notice motp-notice--error">
          <?php
          if ($error === 'expired')  echo 'Your code has expired. Please <a href="' . esc_url(home_url('/forgot-password/')) . '" style="color:inherit;text-decoration:underline;">request a new one</a>.';
          elseif ($error === 'invalid') echo 'Incorrect code. Please try again.';
          elseif ($error === 'empty')  echo 'Please enter the 6-digit code.';
          elseif ($error === 'security') echo 'Security check failed. Please try again.';
          else echo 'Something went wrong. Please try again.';
          ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="motp-form">
        <input type="hidden" name="action"     value="milan_verify_otp">
        <input type="hidden" name="user_email" value="<?php echo esc_attr($email); ?>">
        <?php wp_nonce_field('milan_verify_otp', 'milan_otp_verify_nonce'); ?>
        <!-- Hidden field that JS will populate with the concatenated 6-digit code -->
        <input type="hidden" name="otp_code" id="otp-hidden">

        <div class="motp-inputs">
          <input type="number" class="motp-digit" maxlength="1" min="0" max="9" id="d1" inputmode="numeric" autocomplete="one-time-code">
          <input type="number" class="motp-digit" maxlength="1" min="0" max="9" id="d2" inputmode="numeric">
          <input type="number" class="motp-digit" maxlength="1" min="0" max="9" id="d3" inputmode="numeric">
          <input type="number" class="motp-digit" maxlength="1" min="0" max="9" id="d4" inputmode="numeric">
          <input type="number" class="motp-digit" maxlength="1" min="0" max="9" id="d5" inputmode="numeric">
          <input type="number" class="motp-digit" maxlength="1" min="0" max="9" id="d6" inputmode="numeric">
        </div>

        <button type="submit" class="motp-btn">Verify Code</button>
      </form>

      <p class="motp-resend">
        Didn't receive the code?
        <a href="<?php echo esc_url(home_url('/forgot-password/')); ?>">Resend</a>
      </p>

    </div>
  </div>
</div>

<script>
(function () {
  var digits = document.querySelectorAll('.motp-digit');
  var hidden = document.getElementById('otp-hidden');
  var form   = document.getElementById('motp-form');

  digits.forEach(function (input, index) {
    input.addEventListener('input', function () {
      // Keep only last digit if more typed
      var val = this.value.replace(/\D/g, '');
      this.value = val ? val.slice(-1) : '';
      if (val && index < digits.length - 1) {
        digits[index + 1].focus();
      }
    });

    input.addEventListener('keydown', function (e) {
      if (e.key === 'Backspace' && !this.value && index > 0) {
        digits[index - 1].focus();
      }
    });

    input.addEventListener('paste', function (e) {
      e.preventDefault();
      var pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
      pasted.split('').slice(0, 6).forEach(function (ch, i) {
        if (digits[i]) digits[i].value = ch;
      });
      var last = Math.min(pasted.length, digits.length - 1);
      digits[last].focus();
    });
  });

  form.addEventListener('submit', function () {
    var code = '';
    digits.forEach(function (d) { code += d.value; });
    hidden.value = code;
  });

  // Auto-focus first input
  digits[0].focus();
})();
</script>

<?php get_footer(); ?>
