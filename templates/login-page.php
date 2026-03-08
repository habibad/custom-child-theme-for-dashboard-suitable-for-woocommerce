<?php
/**
 * Template: Login Page
 * Shortcode: [milan_login_form]
 * Matches Image 2 - Login page design
 */
defined('ABSPATH') || exit;

$login_url    = wp_login_url();
$register_url = get_permalink(get_page_by_path('register'));
$forgot_url   = wp_lostpassword_url();
$redirect     = wc_get_account_endpoint_url('dashboard');

// Handle login errors
$error = '';
if (isset($_GET['login']) && $_GET['login'] === 'failed') {
    $error = 'Invalid email or password. Please try again.';
}
if (isset($_GET['login']) && $_GET['login'] === 'pending') {
    $error = 'Your account is awaiting admin approval.';
}
?>

<div class="milan-auth-hero">
    <div class="milan-auth-hero__bg" style="background-image: url('<?= get_stylesheet_directory_uri() ?>/assets/hero-bg.jpg'); background-position: right center;"></div>
    <div class="milan-auth-hero__overlay"></div>

    <div class="milan-login-card">

        <h1 class="milan-login-card__title">LOGIN</h1>

        <?php if ($error): ?>
            <div class="milan-notice milan-notice--error" style="background:rgba(192,57,43,0.15);color:#ffb3ad;border-left-color:#e74c3c;">
                <?= esc_html($error) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
            <div class="milan-notice milan-notice--success" style="background:rgba(39,174,96,0.15);color:#a8ffcc;border-left-color:#27ae60;">
                Registration submitted! You will receive an email once your account is approved.
            </div>
        <?php endif; ?>

        <form method="post" action="<?= esc_url(site_url('wp-login.php', 'login_post')) ?>">
            <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
            <input type="hidden" name="redirect" value="<?= esc_url($redirect) ?>">

            <input
                type="email"
                name="username"
                class="milan-input milan-input--inline-label"
                placeholder="E-mail address"
                required
                autocomplete="email"
            >

            <input
                type="password"
                name="password"
                class="milan-input milan-input--inline-label"
                placeholder="Code"
                required
                autocomplete="current-password"
            >

            <div class="milan-forgot-link" style="text-align:right; margin-bottom:18px;">
                <a href="<?= esc_url($forgot_url) ?>">Forgot Password?</a>
            </div>

            <button type="submit" name="login" class="milan-btn milan-btn--muted milan-btn--full" style="margin-bottom:0;">
                Log in
            </button>
        </form>

        <div class="milan-new-customers" style="border-top:1px solid rgba(255,255,255,0.15); padding-top:28px; margin-top:28px;">
            <div class="milan-new-customers__title">New Customers</div>
            <div class="milan-new-customers__sub">(Retailers only)</div>
            <a href="<?= esc_url($register_url ?: home_url('/register/')) ?>" class="milan-btn milan-btn--muted milan-btn--full">
                Create an account
            </a>
        </div>

    </div>
</div>
