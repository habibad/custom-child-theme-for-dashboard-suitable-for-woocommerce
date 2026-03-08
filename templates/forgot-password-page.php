<?php
/**
 * Template: Forgot Password Page
 * Shortcode: [milan_forgot_password]
 * Matches Image 3 - Forgot password design
 */
defined('ABSPATH') || exit;

$login_url = get_permalink(get_page_by_path('login')) ?: wp_login_url();
?>

<div class="milan-auth-hero" style="min-height: calc(100vh - 64px);">
    <div class="milan-auth-hero__bg" style="background-image:url('<?= get_stylesheet_directory_uri() ?>/assets/hero-bg.jpg'); background-position: right center;"></div>
    <div class="milan-auth-hero__overlay"></div>

    <div class="milan-forgot-card">

        <h2 class="milan-forgot-card__title">Forgot Your Password?</h2>
        <p class="milan-forgot-card__desc">
            Please enter your email address (that you use for Milan Online Shop) below and you will receive a password reset link.
        </p>

        <div id="milan-forgot-notice"></div>

        <?php
        // Handle WP native reset
        if (isset($_GET['reset']) && $_GET['reset'] === 'true'): ?>
            <div class="milan-notice milan-notice--success" style="background:rgba(39,174,96,0.2);color:#a8ffcc;border-left-color:#27ae60;">
                A password reset link has been sent to your email address.
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="milan-notice milan-notice--error" style="background:rgba(192,57,43,0.2);color:#ffb3ad;border-left-color:#e74c3c;">
                <?php
                if ($_GET['error'] === 'invalidkey') echo 'Invalid or expired reset key.';
                elseif ($_GET['error'] === 'expiredkey') echo 'Password reset link has expired. Please try again.';
                else echo 'An error occurred. Please try again.';
                ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= esc_url(network_site_url('wp-login.php?action=lostpassword', 'login')) ?>" id="milan-lost-password-form">
            <?php wp_nonce_field('retrieve_password'); ?>
            <input type="hidden" name="redirect_to" value="">

            <div class="milan-field milan-field--light">
                <label>E-mail <span style="color:#ffb3ad">*</span></label>
                <input
                    type="email"
                    name="user_login"
                    class="milan-input milan-input--dark"
                    required
                    autocomplete="email"
                    placeholder="Enter your email address"
                >
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; margin-top:24px; gap:16px;">
                <a href="<?= esc_url($login_url) ?>" class="milan-btn milan-btn--ghost" style="color:var(--milan-gold); font-size:13px; letter-spacing:0.5px; height:auto; padding:0;">
                    Go back
                </a>
                <button type="submit" class="milan-btn milan-btn--secondary" style="background:rgba(255,255,255,0.2); color:#fff; border:1.5px solid rgba(255,255,255,0.25); min-width:180px;">
                    Reset my password
                </button>
            </div>
        </form>

    </div>
</div>
