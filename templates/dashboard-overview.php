<?php
/**
 * Template: Dashboard Overview
 * Loaded by woocommerce_account_dashboard action
 */
defined('ABSPATH') || exit;

$user        = wp_get_current_user();
$first_name  = $user->first_name ?: $user->display_name;
$order_count = wc_get_customer_order_count($user->ID);
$total_spent = wc_price(wc_get_customer_total_spent($user->ID));
$recent      = wc_get_orders(['customer' => $user->ID, 'limit' => 5]);
$company     = get_user_meta($user->ID, 'company_name', true);

function milan_order_status_badge($status) {
    $map = [
        'processing' => ['label' => 'Processing', 'class' => 'processing'],
        'completed'  => ['label' => 'Completed',  'class' => 'completed'],
        'pending'    => ['label' => 'Pending',     'class' => 'pending'],
        'cancelled'  => ['label' => 'Cancelled',   'class' => 'cancelled'],
        'refunded'   => ['label' => 'Refunded',    'class' => 'cancelled'],
        'on-hold'    => ['label' => 'On Hold',     'class' => 'pending'],
    ];
    $info = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'pending'];
    return '<span class="milan-badge milan-badge--' . $info['class'] . '">' . $info['label'] . '</span>';
}
?>

<!-- Page Header -->
<div class="milan-main__header">
    <div>
        <div class="milan-main__title">Welcome back, <?= esc_html($first_name) ?>!</div>
        <div class="milan-main__subtitle">
            <?= $company ? esc_html($company) . ' &mdash; ' : '' ?>
            <?= date('l, F j, Y') ?>
        </div>
    </div>
    <a href="<?= wc_get_account_endpoint_url('edit-account') ?>" class="milan-btn milan-btn--primary" style="height:40px; font-size:12px; gap:6px;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        Edit Profile
    </a>
</div>

<div class="milan-main__content">

    <!-- STATS -->
    <div class="milan-stats-grid">
        <div class="milan-stat-card">
            <div class="milan-stat-card__icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
            </div>
            <div class="milan-stat-card__value"><?= $order_count ?></div>
            <div class="milan-stat-card__label">Total Orders</div>
        </div>
        <div class="milan-stat-card">
            <div class="milan-stat-card__icon" style="background:rgba(201,169,110,0.1); color:var(--milan-gold);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <div class="milan-stat-card__value" style="font-size:22px; padding-top:8px;"><?= $total_spent ?></div>
            <div class="milan-stat-card__label">Total Spent</div>
        </div>
        <div class="milan-stat-card">
            <div class="milan-stat-card__icon" style="background:rgba(52,152,219,0.1); color:#2980b9;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <div class="milan-stat-card__value">Active</div>
            <div class="milan-stat-card__label">Account Status</div>
        </div>
        <div class="milan-stat-card">
            <div class="milan-stat-card__icon" style="background:rgba(39,174,96,0.1); color:#27ae60;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <div class="milan-stat-card__value"><?= date('M Y', strtotime($user->user_registered)) ?></div>
            <div class="milan-stat-card__label">Member Since</div>
        </div>
    </div>

    <!-- RECENT ORDERS -->
    <div class="milan-section">
        <div class="milan-section__header">
            <div class="milan-section__title">Recent Orders</div>
            <a href="<?= wc_get_account_endpoint_url('orders') ?>" class="milan-btn milan-btn--ghost" style="font-size:12.5px; letter-spacing:1px;">
                View All →
            </a>
        </div>
        <?php if (empty($recent)): ?>
            <div class="milan-empty">
                <div class="milan-empty__icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="64" height="64"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
                <div class="milan-empty__text">No orders found yet.</div>
                <a href="<?= home_url('/shop') ?>" class="milan-btn milan-btn--primary">Browse Catalogue</a>
            </div>
        <?php else: ?>
            <table class="milan-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $order): ?>
                    <tr>
                        <td><strong>#<?= $order->get_order_number() ?></strong></td>
                        <td><?= $order->get_date_created()->date('M d, Y') ?></td>
                        <td><?= milan_order_status_badge($order->get_status()) ?></td>
                        <td><?= $order->get_formatted_order_total() ?></td>
                        <td>
                            <a href="<?= $order->get_view_order_url() ?>" class="milan-btn milan-btn--primary" style="height:32px; font-size:11px; padding:0 14px;">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- QUICK LINKS -->
    <div class="milan-section">
        <div class="milan-section__header">
            <div class="milan-section__title">Quick Actions</div>
        </div>
        <div class="milan-section__body" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:16px;">
            <?php
            $quick_links = [
                ['url' => wc_get_account_endpoint_url('orders'),       'icon' => 'package',  'label' => 'My Orders',       'color' => 'var(--milan-teal)'],
                ['url' => wc_get_account_endpoint_url('downloads'),    'icon' => 'download', 'label' => 'Downloads',       'color' => '#2980b9'],
                ['url' => wc_get_account_endpoint_url('edit-address'), 'icon' => 'map-pin',  'label' => 'My Addresses',    'color' => '#8e44ad'],
                ['url' => wc_get_account_endpoint_url('edit-account'), 'icon' => 'user',     'label' => 'Account Details', 'color' => 'var(--milan-gold)'],
            ];
            foreach ($quick_links as $link): ?>
                <a href="<?= esc_url($link['url']) ?>" style="display:flex; flex-direction:column; align-items:center; gap:10px; padding:20px; background:var(--milan-off-white); border-radius:var(--radius-md); border:1.5px solid var(--milan-gray-200); text-decoration:none; color:var(--milan-text); transition:all 0.25s; text-align:center;"
                   onmouseover="this.style.borderColor='<?= $link['color'] ?>'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 16px rgba(0,0,0,0.1)';"
                   onmouseout="this.style.borderColor='var(--milan-gray-200)'; this.style.transform='none'; this.style.boxShadow='none';">
                    <span style="width:44px; height:44px; background:<?= $link['color'] ?>18; color:<?= $link['color'] ?>; border-radius:var(--radius-sm); display:flex; align-items:center; justify-content:center;">
                        <?= milan_icon($link['icon']) ?>
                    </span>
                    <span style="font-size:13px; font-weight:500;"><?= $link['label'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

</div>
