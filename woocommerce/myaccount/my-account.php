<?php
/**
 * Override: woocommerce/myaccount/my-account.php
 * Wraps the dashboard in milan-dashboard layout
 */
defined('ABSPATH') || exit;

do_action('woocommerce_before_account_navigation');

$current  = WC()->query->get_current_endpoint();
$titles   = [
    ''             => 'Dashboard',
    'orders'       => 'My Orders',
    'view-order'   => 'Order Details',
    'downloads'    => 'Downloads',
    'edit-address' => 'Addresses',
    'edit-account' => 'Account Details',
];
$title = $titles[$current] ?? ucwords(str_replace('-', ' ', $current));

// Close sidebar (opened by before_account_navigation hook)
?>

<?php // milan-main__content opened in functions.php after_account_navigation hook ?>
<div class="milan-main__header" style="<?= ($current === '' || $current === 'dashboard') ? 'display:none' : '' ?>">
    <div>
        <div class="milan-main__title"><?= esc_html($title) ?></div>
    </div>
</div>

<div class="milan-main__content" id="milan-account-content">

    <?php do_action('woocommerce_account_' . $current . '_endpoint'); ?>

    <div class="woocommerce-MyAccount-content">
        <?php
        do_action('woocommerce_account_content');
        ?>
    </div>

</div><!-- /.milan-main__content -->
</main><!-- /.milan-main -->
</div><!-- /.milan-dashboard -->
