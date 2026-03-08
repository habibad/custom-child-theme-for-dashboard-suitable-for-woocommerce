<?php
/**
 * Override: woocommerce/myaccount/navigation.php
 * Custom Milan sidebar navigation
 */
defined('ABSPATH') || exit;

$user     = wp_get_current_user();
$initials = strtoupper(substr($user->first_name ?: $user->display_name, 0, 1));
$company  = get_user_meta($user->ID, 'company_name', true);
?>

<nav class="woocommerce-MyAccount-navigation milan-sidebar">

    <div class="milan-sidebar__brand">
        <a href="<?= home_url('/') ?>" class="milan-sidebar__logo">MILAN</a>
        <div class="milan-sidebar__avatar"><?= esc_html($initials) ?></div>
        <div class="milan-sidebar__username"><?= esc_html(trim($user->first_name . ' ' . $user->last_name) ?: $user->display_name) ?></div>
        <?php if ($company): ?>
            <div class="milan-sidebar__welcome"><?= esc_html($company) ?></div>
        <?php endif; ?>
    </div>

    <div class="milan-sidebar__nav">
        <?php
        $current_endpoint = WC()->query->get_current_endpoint();
        $menu_items = [
            'dashboard'    => ['icon' => 'grid',     'label' => 'Dashboard'],
            'orders'       => ['icon' => 'package',  'label' => 'My Orders'],
            'downloads'    => ['icon' => 'download', 'label' => 'Downloads'],
            'edit-account' => ['icon' => 'user',     'label' => 'Account Details'],
            'edit-address' => ['icon' => 'map-pin',  'label' => 'Addresses'],
        ];

        foreach ($menu_items as $endpoint => $item):
            $url    = wc_get_account_endpoint_url($endpoint);
            $active = ($current_endpoint === $endpoint || (empty($current_endpoint) && $endpoint === 'dashboard'));
        ?>
            <a href="<?= esc_url($url) ?>" class="milan-sidebar__nav-item <?= $active ? 'active' : '' ?>">
                <?= milan_icon($item['icon']) ?>
                <?= esc_html($item['label']) ?>
            </a>
        <?php endforeach; ?>

        <div class="milan-sidebar__divider"></div>

        <a href="<?= esc_url(wc_logout_url()) ?>" class="milan-sidebar__nav-item" style="color:rgba(255,100,100,0.75);" onclick="return confirm('Are you sure you want to log out?');">
            <?= milan_icon('log-out') ?>
            Logout
        </a>
    </div>

</nav>
