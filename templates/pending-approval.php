<?php
/**
 * Template: Pending Approval
 * Shortcode: [milan_pending_approval]
 */
defined('ABSPATH') || exit;

if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}
$user = wp_get_current_user();
?>

<div style="min-height:70vh; display:flex; align-items:center; justify-content:center; padding:40px 20px; background:var(--milan-off-white);">

    <div class="milan-pending-card">
        <div class="milan-pending-card__icon">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12 6 12 12 16 14"/>
            </svg>
        </div>
        <h2 class="milan-pending-card__title">Account Under Review</h2>
        <p class="milan-pending-card__text">
            Thank you for registering with Milan, <strong><?= esc_html($user->first_name ?: $user->display_name) ?></strong>!<br><br>
            Your account is currently being reviewed by our team. Once approved, you will receive a confirmation email with your login link.<br><br>
            If you have any questions, please contact us at <a href="mailto:<?= esc_attr(get_option('admin_email')) ?>" style="color:var(--milan-teal);"><?= esc_html(get_option('admin_email')) ?></a>.
        </p>
        <div style="margin-top:28px; display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
            <a href="<?= home_url('/') ?>" class="milan-btn milan-btn--primary" style="min-width:140px;">Back to Home</a>
            <a href="<?= wp_logout_url(home_url('/')) ?>" class="milan-btn milan-btn--secondary" style="min-width:140px;">Log out</a>
        </div>
    </div>

</div>
