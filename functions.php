<?php
/**
 * Milan Child Theme - functions.php
 * Custom WooCommerce Dashboard with Admin Approval Workflow
 */

defined('ABSPATH') || exit;

/* =========================================
   0a. REGISTER PAGE TEMPLATES FROM inc/ DIRECTORY
   (WordPress only scans the theme root by default)
   ========================================= */
add_filter('theme_page_templates', 'milan_register_inc_templates', 10, 3);
function milan_register_inc_templates( $templates, $theme, $post ) {
    $inc_templates = [
        'inc/page-milan-login.php'           => 'Milan Login',
        'inc/page-milan-forgot-password.php' => 'Milan Forgot Password',
        'inc/page-milan-otp.php'             => 'Milan OTP Verify',
        'inc/page-milan-reset-password.php'  => 'Milan Reset Password',
        'inc/page-milan-register.php'        => 'Milan Register',
        'inc/page-milan-pending.php'         => 'Milan Pending Approval',
    ];
    return array_merge( $templates, $inc_templates );
}

add_filter('template_include', 'milan_load_inc_template');
function milan_load_inc_template( $template ) {
    global $post;
    if ( ! $post ) return $template;

    $page_template = get_post_meta( $post->ID, '_wp_page_template', true );
    if ( ! $page_template ) return $template;

    // Only handle our inc/ templates
    if ( strpos( $page_template, 'inc/' ) !== 0 ) return $template;

    $inc_file = get_stylesheet_directory() . '/' . $page_template;
    if ( file_exists( $inc_file ) ) {
        return $inc_file;
    }
    return $template;
}

/* =========================================
   0b. AUTO-CREATE REQUIRED AUTH PAGES
   ========================================= */
add_action('init', 'milan_ensure_auth_pages_exist');
function milan_ensure_auth_pages_exist() {
    // Re-run whenever the option is missing to handle new pages
    $pages = [
        [ 'title' => 'Forgot Password',   'slug' => 'forgot-password',  'template' => 'inc/page-milan-forgot-password.php' ],
        [ 'title' => 'Verify OTP',         'slug' => 'verify-otp',        'template' => 'inc/page-milan-otp.php' ],
        [ 'title' => 'Reset Password',     'slug' => 'reset-password',    'template' => 'inc/page-milan-reset-password.php' ],
        [ 'title' => 'Pending Approval',   'slug' => 'pending',           'template' => 'inc/page-milan-pending.php' ],
        [ 'title' => 'Login',              'slug' => 'login',             'template' => 'inc/page-milan-login.php' ],
        [ 'title' => 'Register',           'slug' => 'register',          'template' => 'inc/page-milan-register.php' ],
    ];

    foreach ( $pages as $page ) {
        $existing = get_page_by_path( $page['slug'] );
        if ( $existing ) {
            // Ensure the template is set correctly even for existing pages
            $current_tpl = get_post_meta( $existing->ID, '_wp_page_template', true );
            if ( $current_tpl !== $page['template'] ) {
                update_post_meta( $existing->ID, '_wp_page_template', $page['template'] );
            }
            continue;
        }

        $page_id = wp_insert_post([
            'post_title'   => $page['title'],
            'post_name'    => $page['slug'],
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_content' => '',
        ]);

        if ( $page_id && ! is_wp_error($page_id) ) {
            update_post_meta( $page_id, '_wp_page_template', $page['template'] );
        }
    }
}

/* =========================================
   0c. OTP GENERATION + EMAIL
   ========================================= */
add_action('admin_post_nopriv_milan_send_otp', 'milan_handle_send_otp');
add_action('admin_post_milan_send_otp',        'milan_handle_send_otp');
function milan_handle_send_otp() {
    if ( ! isset($_POST['milan_otp_nonce']) || ! wp_verify_nonce($_POST['milan_otp_nonce'], 'milan_send_otp') ) {
        wp_redirect( home_url('/forgot-password/?error=security') );
        exit;
    }

    $email = sanitize_email( $_POST['user_email'] ?? '' );
    if ( ! is_email($email) ) {
        wp_redirect( home_url('/forgot-password/?error=invalid_email') );
        exit;
    }

    // Check user exists
    $user = get_user_by('email', $email);
    if ( ! $user ) {
        // Don't reveal if email exists â€” show success anyway (security best practice)
        wp_redirect( home_url('/verify-otp/?email=' . rawurlencode($email) . '&sent=1') );
        exit;
    }

    // Generate 6-digit OTP
    $otp = str_pad( rand(0, 999999), 6, '0', STR_PAD_LEFT );

    // Store OTP as a transient (expires in 10 minutes)
    $transient_key = 'milan_otp_' . md5($email);
    set_transient( $transient_key, $otp, 10 * MINUTE_IN_SECONDS );

    // Send OTP email
    $site_name = get_bloginfo('name');
    $subject   = 'Your Password Reset Code â€” ' . $site_name;
    $message   = milan_otp_email_html( $otp, $user->display_name, $site_name );
    $headers   = [ 'Content-Type: text/html; charset=UTF-8' ];
    wp_mail( $email, $subject, $message, $headers );

    wp_redirect( home_url('/verify-otp/?email=' . rawurlencode($email) . '&sent=1') );
    exit;
}

function milan_otp_email_html( $otp, $name, $site_name ) {
    return '
    <div style="font-family:Jost,Helvetica Neue,sans-serif;max-width:520px;margin:0 auto;background:#fff;border:1px solid #e0ddd8;border-radius:8px;padding:40px;">
      <p style="font-family:Cormorant Garamond,Georgia,serif;font-size:22px;text-align:center;letter-spacing:6px;color:#1a4745;margin:0 0 24px;">MILAN</p>
      <h2 style="font-family:Cormorant Garamond,Georgia,serif;font-weight:400;font-size:26px;color:#222;text-align:center;margin:0 0 12px;">Password Reset Code</h2>
      <p style="color:#555;font-size:14px;line-height:1.6;text-align:center;margin:0 0 28px;">Hi ' . esc_html($name) . ',<br>Use the code below to reset your password. It expires in <strong>10 minutes</strong>.</p>
      <div style="text-align:center;margin:0 0 28px;">
        <span style="display:inline-block;font-size:36px;font-weight:700;letter-spacing:12px;color:#1a4745;background:#f0f7f7;border-radius:8px;padding:16px 32px;">' . esc_html($otp) . '</span>
      </div>
      <p style="color:#888;font-size:12px;text-align:center;">If you did not request a password reset, please ignore this email.</p>
      <p style="color:#888;font-size:12px;text-align:center;margin-top:4px;">&mdash; The ' . esc_html($site_name) . ' Team</p>
    </div>';
}

/* =========================================
   0d. OTP VERIFICATION + RESET TOKEN ISSUE
   ========================================= */
add_action('admin_post_nopriv_milan_verify_otp', 'milan_handle_verify_otp');
add_action('admin_post_milan_verify_otp',        'milan_handle_verify_otp');
function milan_handle_verify_otp() {
    if ( ! isset($_POST['milan_otp_verify_nonce']) || ! wp_verify_nonce($_POST['milan_otp_verify_nonce'], 'milan_verify_otp') ) {
        wp_redirect( home_url('/verify-otp/?error=security') );
        exit;
    }

    $email         = sanitize_email( $_POST['user_email'] ?? '' );
    $submitted_otp = sanitize_text_field( $_POST['otp_code'] ?? '' );

    if ( ! $email || ! $submitted_otp ) {
        wp_redirect( home_url('/verify-otp/?email=' . rawurlencode($email) . '&error=empty') );
        exit;
    }

    $transient_key = 'milan_otp_' . md5($email);
    $stored_otp    = get_transient( $transient_key );

    if ( $stored_otp === false ) {
        wp_redirect( home_url('/verify-otp/?email=' . rawurlencode($email) . '&error=expired') );
        exit;
    }

    if ( $submitted_otp !== $stored_otp ) {
        wp_redirect( home_url('/verify-otp/?email=' . rawurlencode($email) . '&error=invalid') );
        exit;
    }

    // OTP correct â€” delete it so it can't be reused
    delete_transient( $transient_key );

    // Generate a one-time reset token (valid 15 min)
    $reset_token     = wp_generate_password(32, false);
    $reset_token_key = 'milan_reset_token_' . md5($email);
    set_transient( $reset_token_key, $reset_token, 15 * MINUTE_IN_SECONDS );

    // Redirect to reset-password with token + email
    wp_redirect( add_query_arg(
        [ 'token' => rawurlencode($reset_token), 'email' => rawurlencode($email) ],
        home_url('/reset-password/')
    ));
    exit;
}

/* =========================================
   1. CHILD THEME SETUP
   ========================================= */
add_action('wp_enqueue_scripts', 'milan_child_enqueue_assets');
function milan_child_enqueue_assets() {
    wp_enqueue_style(
        'milan-parent-style',
        get_template_directory_uri() . '/style.css',
        [],
        wp_get_theme('astra')->get('Version')
    );
    wp_enqueue_style(
        'milan-child-style',
        get_stylesheet_uri(),
        ['milan-parent-style'],
        wp_get_theme()->get('Version')
    );
    wp_enqueue_style(
        'milan-google-fonts',
        'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600;700&family=Jost:wght@300;400;500;600&display=swap',
        [],
        null
    );
    wp_enqueue_script(
        'milan-dashboard',
        get_stylesheet_directory_uri() . '/assets/js/dashboard.js',
        ['jquery'],
        '1.0.0',
        true
    );
    wp_localize_script('milan-dashboard', 'milanAjax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('milan_nonce'),
    ]);
}

/* =========================================
   2. ASTRA THEME CONFLICT FIXES
   Force full-width, no sidebar, no Astra
   content padding on Milan auth pages
   ========================================= */

/**
 * Detect if current page is a Milan auth/dashboard page.
 */
function milan_is_milan_page() {
    if (is_page(['login', 'register', 'forgot-password', 'pending-approval'])) return true;
    if (is_account_page()) return true;
    $template = get_page_template_slug();
    if (in_array($template, [
        'page-milan-login.php',
        'page-milan-register.php',
        'page-milan-forgot-password.php',
        'page-milan-pending.php',
    ])) return true;
    return false;
}

// 2a. Force Astra full-width layout (no sidebar, no title)
add_filter('astra_page_layout', 'milan_force_fullwidth_layout');
function milan_force_fullwidth_layout($layout) {
    if (milan_is_milan_page()) return 'no-sidebar';
    return $layout;
}

add_filter('astra_content_layout', 'milan_force_content_layout');
function milan_force_content_layout($layout) {
    if (milan_is_milan_page()) return 'plain-container'; // no padding wrapper
    return $layout;
}

// 2b. Disable Astra page title / breadcrumbs on Milan pages
add_filter('astra_the_title_enabled', 'milan_disable_astra_title');
function milan_disable_astra_title($enabled) {
    if (milan_is_milan_page()) return false;
    return $enabled;
}

add_filter('astra_breadcrumb_enabled', 'milan_disable_breadcrumb');
function milan_disable_breadcrumb($enabled) {
    if (milan_is_milan_page()) return false;
    return $enabled;
}

// 2c. Remove Astra page header banner on Milan pages
add_action('wp', 'milan_remove_astra_page_header');
function milan_remove_astra_page_header() {
    if (!milan_is_milan_page()) return;
    remove_action('astra_masthead_content', 'astra_masthead_top_bar_markup', 10);
    add_filter('astra_banner_visibility', '__return_false');
    add_filter('astra_page_header_enabled', '__return_false');
    add_filter('astra_title_enabled', '__return_false');
}

// 2d. Output aggressive Astra-override CSS for Milan pages
add_action('wp_head', 'milan_astra_override_styles', 99);
function milan_astra_override_styles() {
    if (!milan_is_milan_page()) return;
    ?>
    <style id="milan-astra-overrides">
    /* â”€â”€ Strip ALL Astra layout chrome â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
    .milan-auth-page .site-content,
    .milan-auth-page #content,
    .milan-auth-page .ast-container,
    .milan-auth-page .entry-content,
    .milan-auth-page .post-content,
    .milan-auth-page .ast-article-single,
    .milan-auth-page .ast-flex,
    .milan-auth-page .site-main,
    .milan-register-page .site-content,
    .milan-register-page #content,
    .milan-register-page .ast-container,
    .milan-register-page .entry-content,
    .milan-register-page .post-content,
    .milan-register-page .ast-article-single,
    .milan-register-page .site-main {
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        float: none !important;
    }

    /* Remove Astra article wrapper padding */
    .milan-auth-page .ast-article-single,
    .milan-register-page .ast-article-single {
        padding: 0 !important;
    }

    /* Remove entry-header (page title) */
    .milan-auth-page .entry-header,
    .milan-register-page .entry-header,
    .milan-auth-page .ast-page-title-wrap,
    .milan-register-page .ast-page-title-wrap {
        display: none !important;
    }

    /* â”€â”€ Full-width page layout â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
    .milan-auth-page,
    .milan-register-page {
        background: var(--milan-teal) !important;
    }

    .milan-auth-page #primary,
    .milan-register-page #primary {
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        float: none !important;
    }

    /* Strip Astra's site-content inner padding */
    .milan-auth-page #content.site-content,
    .milan-register-page #content.site-content {
        padding-top: 0 !important;
    }

    /* â”€â”€ Auth hero fills viewport â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
    .milan-auth-hero {
        min-height: calc(100vh - 64px) !important;
        width: 100vw !important;
        margin-left: calc(50% - 50vw) !important;
        display: flex !important;
        align-items: stretch !important;
        position: relative !important;
        overflow: hidden !important;
    }

    /* â”€â”€ Register hero fills too â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
    .milan-register-hero {
        min-height: calc(100vh - 64px) !important;
        width: 100vw !important;
        margin-left: calc(50% - 50vw) !important;
    }

    /* â”€â”€ Remove default WP content padding â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
    .page-template-page-milan-login .entry-content,
    .page-template-page-milan-register .entry-content,
    .page-template-page-milan-forgot-password .entry-content,
    .page-template-page-milan-pending .entry-content {
        padding: 0 !important;
        margin: 0 !important;
    }

    /* â”€â”€ Astra header stays, body background â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
    .milan-auth-page .site,
    .milan-register-page .site {
        background: var(--milan-teal) !important;
    }

    /* â”€â”€ Dashboard: make main content area use flex â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
    .woocommerce-account #primary,
    .woocommerce-account #content,
    .woocommerce-account .site-main,
    .woocommerce-account .entry-content {
        max-width: 100% !important;
        width: 100% !important;
        padding: 0 !important;
        float: none !important;
        background: var(--milan-off-white) !important;
    }

    .woocommerce-account #content.site-content {
        padding-top: 0 !important;
    }

    .woocommerce-account .ast-container {
        max-width: 100% !important;
        padding: 0 !important;
    }

    /* â”€â”€ Dashboard sidebar + main fill screen â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
    .milan-dashboard {
        min-height: calc(100vh - 64px) !important;
    }

    /* Sidebar sticks to top of screen below header */
    .milan-sidebar {
        position: sticky !important;
        top: 0 !important;
        align-self: flex-start !important;
        height: 100vh !important;
        overflow-y: auto !important;
    }
    </style>
    <?php
}

// 2e. Body class helper so CSS selectors above can target correctly
add_filter('body_class', 'milan_body_classes');
function milan_body_classes($classes) {
    if (is_page('login') || get_page_template_slug() === 'page-milan-login.php') {
        $classes[] = 'milan-auth-page';
    }
    if (is_page('register') || get_page_template_slug() === 'page-milan-register.php') {
        $classes[] = 'milan-register-page';
    }
    if (is_page('forgot-password') || get_page_template_slug() === 'page-milan-forgot-password.php') {
        $classes[] = 'milan-auth-page';
    }
    if (is_page('pending-approval') || get_page_template_slug() === 'page-milan-pending.php') {
        $classes[] = 'milan-auth-page';
    }
    return $classes;
}

// 2f. Remove Astra's default page title from inside the loop on Milan pages
add_filter('the_title', 'milan_hide_page_title_in_loop', 10, 2);
function milan_hide_page_title_in_loop($title, $id = null) {
    if (!is_singular()) return $title;
    if (!milan_is_milan_page()) return $title;
    if (is_admin()) return $title;
    // Inside the_content / entry-header call â€” suppress
    return $title;
}

// Hide Astra's generated page title heading
add_action('wp_head', 'milan_hide_entry_title_css', 100);
function milan_hide_entry_title_css() {
    if (!milan_is_milan_page()) return;
    echo '<style>.milan-auth-page .entry-title,.milan-register-page .entry-title,.milan-auth-page .ast-archive-title{display:none!important}</style>';
}

/* =========================================
   3. CUSTOM USER ROLE: pending_customer
   ========================================= */
add_action('init', 'milan_register_roles');
function milan_register_roles() {
    if (!get_role('pending_customer')) {
        add_role('pending_customer', 'Pending Customer', [
            'read' => true,
        ]);
    }
}

/* =========================================
   3. CUSTOM REGISTRATION FIELDS & LOGIC
   ========================================= */
// Store extra registration fields in user meta
add_action('user_register', 'milan_save_registration_fields');
function milan_save_registration_fields($user_id) {
    $fields = [
        'company_name', 'billing_first_name', 'billing_last_name',
        'billing_phone', 'billing_address_1', 'billing_city',
        'billing_state', 'billing_postcode', 'billing_country'
    ];
    foreach ($fields as $field) {
        if (!empty($_POST[$field])) {
            update_user_meta($user_id, $field, sanitize_text_field($_POST[$field]));
        }
    }
    // Set as pending
    update_user_meta($user_id, 'milan_approval_status', 'pending');
    update_user_meta($user_id, 'milan_registered_date', current_time('mysql'));

    // Change role to pending_customer
    $user = new WP_User($user_id);
    $user->set_role('pending_customer');

    // Notify admin
    milan_notify_admin_new_registration($user_id);
}

// Block pending customers from logging in â€” redirect immediately on error
add_filter('wp_authenticate_user', 'milan_check_approval_on_login', 10, 2);
function milan_check_approval_on_login($user, $password) {
    if (is_wp_error($user)) return $user;
    $status = get_user_meta($user->ID, 'milan_approval_status', true);
    if ($status === 'pending') {
        // Redirect immediately â€” WP won't call wp_login_failed for custom WP_Errors
        wp_redirect( add_query_arg('login', 'pending', home_url('/login/')) );
        exit;
    }
    if ($status === 'rejected') {
        wp_redirect( add_query_arg('login', 'rejected', home_url('/login/')) );
        exit;
    }
    return $user;
}

// Redirect failed credentials (wrong email/password) back to custom login page
add_action('wp_login_failed', 'milan_redirect_login_failed');
function milan_redirect_login_failed( $username ) {
    wp_redirect( add_query_arg('login', 'failed', home_url('/login/')) );
    exit;
}

// Intercept WP's native reset-password page (wp-login.php?action=rp)
// and send the user to our custom branded /reset-password/ page instead.
add_action('login_form_rp',        'milan_redirect_to_custom_reset_page');
add_action('login_form_resetpass', 'milan_redirect_to_custom_reset_page');
function milan_redirect_to_custom_reset_page() {
    $key   = isset($_GET['key'])   ? sanitize_text_field($_GET['key'])   : '';
    $login = isset($_GET['login']) ? sanitize_text_field($_GET['login']) : '';

    if ( empty($key) || empty($login) ) {
        wp_redirect( home_url('/forgot-password/') );
        exit;
    }

    wp_redirect( add_query_arg(
        [ 'key' => rawurlencode($key), 'login' => rawurlencode($login) ],
        home_url('/reset-password/')
    ));
    exit;
}

// Also redirect the lostpassword "check email" screen back to our custom page
add_filter('lostpassword_redirect', 'milan_lostpassword_redirect');
function milan_lostpassword_redirect( $redirect ) {
    return home_url('/forgot-password/?reset=true');
}

/* =========================================
   4. CUSTOM REGISTRATION FORM HANDLER
   ========================================= */
add_action('wp_ajax_nopriv_milan_register_customer', 'milan_handle_registration');
function milan_handle_registration() {
    check_ajax_referer('milan_nonce', 'nonce');

    $required = ['company_name', 'first_name', 'last_name', 'email', 'password', 'confirm_password', 'phone'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            wp_send_json_error(['message' => 'Please fill in all required fields.']);
        }
    }

    if ($_POST['password'] !== $_POST['confirm_password']) {
        wp_send_json_error(['message' => 'Passwords do not match.']);
    }

    if (strlen($_POST['password']) < 8) {
        wp_send_json_error(['message' => 'Password must be at least 8 characters.']);
    }

    if (email_exists($_POST['email'])) {
        wp_send_json_error(['message' => 'An account with this email already exists.']);
    }

    $user_id = wp_create_user(
        sanitize_email($_POST['email']),
        $_POST['password'],
        sanitize_email($_POST['email'])
    );

    if (is_wp_error($user_id)) {
        wp_send_json_error(['message' => $user_id->get_error_message()]);
    }

    wp_update_user(['ID' => $user_id, 'first_name' => sanitize_text_field($_POST['first_name']), 'last_name' => sanitize_text_field($_POST['last_name'])]);

    // Save all meta
    update_user_meta($user_id, 'company_name', sanitize_text_field($_POST['company_name']));
    update_user_meta($user_id, 'billing_phone', sanitize_text_field($_POST['phone']));
    update_user_meta($user_id, 'billing_first_name', sanitize_text_field($_POST['billing_first_name'] ?? $_POST['first_name']));
    update_user_meta($user_id, 'billing_last_name', sanitize_text_field($_POST['billing_last_name'] ?? $_POST['last_name']));
    update_user_meta($user_id, 'billing_address_1', sanitize_text_field($_POST['billing_address_1'] ?? $_POST['billing_address'] ?? ''));
    update_user_meta($user_id, 'billing_city', sanitize_text_field($_POST['billing_city'] ?? ''));
    update_user_meta($user_id, 'billing_state', sanitize_text_field($_POST['billing_state'] ?? ''));
    update_user_meta($user_id, 'billing_postcode', sanitize_text_field($_POST['billing_zip'] ?? ''));
    update_user_meta($user_id, 'billing_country', sanitize_text_field($_POST['billing_country'] ?? ''));
    update_user_meta($user_id, 'milan_approval_status', 'pending');
    update_user_meta($user_id, 'milan_registered_date', current_time('mysql'));

    $user = new WP_User($user_id);
    $user->set_role('pending_customer');

    milan_notify_admin_new_registration($user_id);

    wp_send_json_success(['message' => 'Registration submitted! You will be notified once your account is approved.']);
}

/* =========================================
   5. ADMIN: APPROVE / REJECT CUSTOMERS
   ========================================= */
add_action('wp_ajax_milan_update_customer_status', 'milan_update_customer_status');
function milan_update_customer_status() {
    check_ajax_referer('milan_nonce', 'nonce');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized']);
    }

    $user_id = intval($_POST['user_id']);
    $status  = sanitize_text_field($_POST['status']); // approved / rejected

    if (!in_array($status, ['approved', 'rejected'])) {
        wp_send_json_error(['message' => 'Invalid status']);
    }

    update_user_meta($user_id, 'milan_approval_status', $status);

    if ($status === 'approved') {
        $user = new WP_User($user_id);
        $user->set_role('customer');
        milan_notify_customer_approved($user_id);
    }

    wp_send_json_success(['message' => 'Status updated to ' . $status]);
}

/* =========================================
   6. EMAIL NOTIFICATIONS
   ========================================= */
function milan_notify_admin_new_registration($user_id) {
    $user      = get_userdata($user_id);
    $company   = get_user_meta($user_id, 'company_name', true);
    $admin_url = admin_url('admin.php?page=milan-customer-requests');

    $subject = '[Milan] New Retailer Registration Request: ' . $user->display_name;
    $message = "
Hello Admin,

A new retailer has submitted a registration request on Milan Online Shop.

Name:    {$user->first_name} {$user->last_name}
Company: {$company}
Email:   {$user->user_email}
Date:    " . current_time('Y-m-d H:i:s') . "

Please review and approve or reject this request:
{$admin_url}

â€” Milan System
    ";

    wp_mail(get_option('admin_email'), $subject, $message);
}

function milan_notify_customer_approved($user_id) {
    $user       = get_userdata($user_id);
    $login_url  = get_permalink(get_option('woocommerce_myaccount_page_id'));
    $first_name = $user->first_name ?: $user->display_name;
    $site_name  = get_bloginfo('name');

    $subject = 'Your ' . $site_name . ' Account Has Been Approved!';
    $message = "
Dear {$first_name},

We're delighted to inform you that your retailer account on {$site_name} has been approved!

You can now log in using your registered email and password:

Login Here: {$login_url}

If you have any questions, please don't hesitate to contact us.

Warm regards,
The {$site_name} Team
    ";

    $headers = ['Content-Type: text/plain; charset=UTF-8'];
    wp_mail($user->user_email, $subject, $message, $headers);
}

/* =========================================
   7. ADMIN MENU PAGE
   ========================================= */
add_action('admin_menu', 'milan_admin_menu');
function milan_admin_menu() {
    add_menu_page(
        'Customer Requests',
        'Customer Requests',
        'manage_options',
        'milan-customer-requests',
        'milan_render_customer_requests_page',
        'dashicons-groups',
        56
    );
}

function milan_render_customer_requests_page() {
    $pending  = get_users(['meta_key' => 'milan_approval_status', 'meta_value' => 'pending', 'role' => 'pending_customer']);
    $approved = get_users(['meta_key' => 'milan_approval_status', 'meta_value' => 'approved', 'role__in' => ['customer', 'pending_customer']]);
    $rejected = get_users(['meta_key' => 'milan_approval_status', 'meta_value' => 'rejected']);

    $tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';
    $users_map = ['pending' => $pending, 'approved' => $approved, 'rejected' => $rejected];
    $users = $users_map[$tab] ?? $pending;
    ?>
    <div class="wrap milan-admin-wrap">
        <h1 class="wp-heading-inline">Milan â€” Customer Registration Requests</h1>
        <hr class="wp-header-end">

        <nav class="nav-tab-wrapper" style="margin-bottom:20px;">
            <a href="?page=milan-customer-requests&tab=pending"
               class="nav-tab <?= $tab === 'pending' ? 'nav-tab-active' : '' ?>">
                Pending <span class="count">(<?= count($pending) ?>)</span>
            </a>
            <a href="?page=milan-customer-requests&tab=approved"
               class="nav-tab <?= $tab === 'approved' ? 'nav-tab-active' : '' ?>">
                Approved <span class="count">(<?= count($approved) ?>)</span>
            </a>
            <a href="?page=milan-customer-requests&tab=rejected"
               class="nav-tab <?= $tab === 'rejected' ? 'nav-tab-active' : '' ?>">
                Rejected <span class="count">(<?= count($rejected) ?>)</span>
            </a>
        </nav>

        <?php if (empty($users)): ?>
            <p style="color:#666; font-style:italic;">No <?= esc_html($tab) ?> requests found.</p>
        <?php else: ?>
        <table class="milan-admin-table widefat">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Company</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Registered</th>
                    <th>Status</th>
                    <?php if ($tab === 'pending'): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user):
                $company  = get_user_meta($user->ID, 'company_name', true);
                $phone    = get_user_meta($user->ID, 'billing_phone', true);
                $reg_date = get_user_meta($user->ID, 'milan_registered_date', true) ?: $user->user_registered;
                $status   = get_user_meta($user->ID, 'milan_approval_status', true) ?: 'pending';
            ?>
                <tr id="user-row-<?= $user->ID ?>">
                    <td><strong><?= esc_html($user->first_name . ' ' . $user->last_name) ?></strong></td>
                    <td><?= esc_html($company) ?></td>
                    <td><?= esc_html($user->user_email) ?></td>
                    <td><?= esc_html($phone) ?></td>
                    <td><?= esc_html(date('M d, Y', strtotime($reg_date))) ?></td>
                    <td>
                        <span class="milan-status-dot milan-status-dot--<?= esc_attr($status) ?>"></span>
                        <?= ucfirst(esc_html($status)) ?>
                    </td>
                    <?php if ($tab === 'pending'): ?>
                    <td>
                        <button class="button button-primary milan-approve-btn"
                                data-user="<?= $user->ID ?>" data-status="approved"
                                style="background:#1a4745;border-color:#1a4745;margin-right:6px;">
                            âœ“ Approve
                        </button>
                        <button class="button milan-approve-btn"
                                data-user="<?= $user->ID ?>" data-status="rejected"
                                style="color:#c0392b;border-color:#c0392b;">
                            âœ— Reject
                        </button>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <style>
    .milan-admin-wrap .milan-admin-table { border-radius: 8px; overflow: hidden; }
    .milan-admin-wrap .milan-admin-table th { background: #1a4745; color: #fff; padding: 12px 16px; font-size: 12px; letter-spacing: 0.8px; text-transform: uppercase; }
    .milan-admin-wrap .milan-admin-table td { padding: 13px 16px; font-size: 13.5px; border-bottom: 1px solid #f0f0f0; }
    .milan-status-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; }
    .milan-status-dot--pending { background: #e6a817; }
    .milan-status-dot--approved { background: #27ae60; }
    .milan-status-dot--rejected { background: #c0392b; }
    </style>

    <script>
    jQuery(function($){
        var nonce = '<?= wp_create_nonce('milan_nonce') ?>';
        $('.milan-approve-btn').on('click', function(){
            var $btn    = $(this);
            var userId  = $btn.data('user');
            var status  = $btn.data('status');
            var label   = status === 'approved' ? 'approve' : 'reject';
            if (!confirm('Are you sure you want to ' + label + ' this customer?')) return;
            $btn.prop('disabled', true).text('Saving...');
            $.post(ajaxurl, {
                action: 'milan_update_customer_status',
                user_id: userId,
                status: status,
                nonce: nonce
            }, function(res){
                if (res.success) {
                    $('#user-row-' + userId).fadeOut(400, function(){ $(this).remove(); });
                } else {
                    alert(res.data.message);
                    $btn.prop('disabled', false).text(label === 'approve' ? 'âœ“ Approve' : 'âœ— Reject');
                }
            });
        });
    });
    </script>
    <?php
}

/* =========================================
   8. WOOCOMMERCE MY ACCOUNT ENDPOINTS
   ========================================= */

/* â”€â”€ Standalone dashboard renderer â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
 * Fires at priority 1 (before Astra's template_redirect at 10).
 * Outputs a full HTML page and exits, bypassing everything.
 * â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
add_action('template_redirect', 'milan_render_standalone_dashboard', 1);
function milan_render_standalone_dashboard() {
    if ( ! function_exists('is_account_page') || ! is_account_page() ) return;
    if ( ! is_user_logged_in() ) return;

    $u          = wp_get_current_user();
    $first      = $u->first_name ?: $u->display_name;
    $last       = $u->last_name;
    $avatar     = strtoupper( substr($first, 0, 1) );
    $company    = get_user_meta($u->ID, 'company_name', true);
    $ep         = WC()->query->get_current_endpoint();
    $ep_titles  = [
        ''             => 'Dashboard',
        'orders'       => 'My Orders',
        'view-order'   => 'Order Details',
        'downloads'    => 'Downloads',
        'edit-address' => 'Addresses',
        'edit-account' => 'Account Details',
    ];
    $page_title = $ep_titles[$ep] ?? ucwords(str_replace('-', ' ', $ep));

    $nav = [
        ''             => ['label'=>'Dashboard',       'icon'=>'grid'],
        'orders'       => ['label'=>'My Orders',       'icon'=>'package'],
        'downloads'    => ['label'=>'Downloads',       'icon'=>'download'],
        'edit-account' => ['label'=>'Account Details', 'icon'=>'user'],
        'edit-address' => ['label'=>'Addresses',       'icon'=>'map-pin'],
    ];
    $icons = [
        'grid'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
        'package'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
        'download' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
        'user'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'map-pin'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
        'logout'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
        'home'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
        'menu'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
        'x'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    ];

    ob_start();
    ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html($page_title); ?> &lsaquo; MILAN</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
<?php wp_head(); ?>
<style>
/* â”€â”€ RESET â”€â”€ */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{height:100%;overflow:hidden;background:#f6f5f0}
body{height:100%;overflow:hidden;background:#f6f5f0;font-family:'Jost',sans-serif;color:#1a1a1a;-webkit-font-smoothing:antialiased}
/* Admin bar offset on desktop */
body.admin-bar .ds-wrap{height:calc(100vh - 32px);margin-top:32px}
@media (max-width:782px){body.admin-bar .ds-wrap{margin-top:46px;height:calc(100vh - 46px)}}

/* â”€â”€ Hide Astra/Elementor chrome â”€â”€ */
#masthead,.ast-above-header-bar,.ast-below-header-bar,#colophon,.site-footer,
.elementor-location-header,.elementor-location-footer,.ast-hfb-header,.footer-widget-area
{display:none!important}

/* â”€â”€ CSS Vars â”€â”€ */
:root{
  --teal:#1a4745; --teal-dk:#133533; --teal-lt:#e8f0ef;
  --gold:#c9a96e; --gold-lt:#faf5ec;
  --surface:#ffffff; --bg:#f6f5f0;
  --border:#e8e4de; --border-lt:#f0ede8;
  --text:#1a1a1a; --text-2:#555; --text-3:#888;
  --sidebar-w:240px;
  --radius:10px; --radius-sm:7px;
  --shadow:0 1px 4px rgba(0,0,0,.06),0 4px 16px rgba(0,0,0,.04);
  --shadow-md:0 4px 20px rgba(0,0,0,.1);
}

/* â”€â”€ LAYOUT â”€â”€ */
.ds-wrap{display:flex;height:100vh;width:100vw;overflow:hidden;position:relative}

/* â”€â”€ SIDEBAR â”€â”€ */
.ds-sidebar{
  width:var(--sidebar-w);min-width:var(--sidebar-w);
  background:var(--surface);
  border-right:1px solid var(--border);
  display:flex;flex-direction:column;
  overflow-y:auto;overflow-x:hidden;
  flex-shrink:0;
  z-index:200;
  transition:transform .3s cubic-bezier(.4,0,.2,1);
}
.ds-sidebar__brand{
  padding:24px 20px 20px;
  border-bottom:1px solid var(--border-lt);
}
.ds-sidebar__logo{
  display:block;
  font-family:'Cormorant Garamond',serif;
  font-size:20px;font-weight:600;
  letter-spacing:7px;color:var(--teal);
  text-decoration:none;margin-bottom:18px;
}
.ds-sidebar__user{display:flex;align-items:center;gap:11px}
.ds-sidebar__avatar{
  width:38px;height:38px;border-radius:50%;flex-shrink:0;
  background:var(--teal-lt);
  border:1.5px solid rgba(26,71,69,.15);
  color:var(--teal);font-size:16px;font-weight:600;
  display:flex;align-items:center;justify-content:center;
  font-family:'Cormorant Garamond',serif;
}
.ds-sidebar__meta{}
.ds-sidebar__name{font-size:13px;font-weight:500;color:var(--text);line-height:1.2}
.ds-sidebar__sub{font-size:11.5px;color:var(--text-3);margin-top:2px}

/* â”€â”€ NAV â”€â”€ */
.ds-nav{flex:1;padding:12px 0}
.ds-nav-section{padding:0 14px;margin-top:16px;margin-bottom:4px}
.ds-nav-section-label{font-size:10.5px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text-3)}
.ds-nav ul{list-style:none}
.ds-nav a{
  display:flex;align-items:center;gap:10px;
  padding:10px 20px;margin:1px 8px;border-radius:var(--radius-sm);
  font-size:13.5px;color:var(--text-2);
  text-decoration:none;
  transition:all .18s;
}
.ds-nav a:hover{background:var(--teal-lt);color:var(--teal)}
.ds-nav li.active a{background:var(--teal-lt);color:var(--teal);font-weight:500}
.ds-nav li.active a .ds-icon{opacity:1}
.ds-icon{display:inline-flex;width:16px;height:16px;flex-shrink:0;opacity:.6}
.ds-icon svg{width:16px;height:16px}
.ds-nav li.active .ds-icon{opacity:1}

.ds-logout{border-top:1px solid var(--border-lt);padding:10px 0}
.ds-logout a{
  display:flex;align-items:center;gap:10px;
  padding:10px 20px;margin:1px 8px;border-radius:var(--radius-sm);
  font-size:13px;color:var(--text-3);text-decoration:none;transition:all .18s;
}
.ds-logout a:hover{color:#c0392b;background:#fff5f5}
.ds-logout a:hover .ds-icon{opacity:1}

/* â”€â”€ MOBILE OVERLAY BACKDROP â”€â”€ */
.ds-overlay{
  position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:150;
  opacity:0;pointer-events:none;
  transition:opacity .3s ease;
}
.ds-overlay.open{opacity:1;pointer-events:auto}

/* â”€â”€ MAIN â”€â”€ */
.ds-main{flex:1;display:flex;flex-direction:column;overflow:hidden;min-width:0}

/* â”€â”€ TOPBAR â”€â”€ */
.ds-topbar{
  background:var(--surface);
  border-bottom:1px solid var(--border);
  height:60px;padding:0 28px;
  display:flex;align-items:center;justify-content:space-between;
  flex-shrink:0;gap:12px;
}
.ds-topbar__left{display:flex;align-items:center;gap:12px}
.ds-hamburger{
  display:none;
  width:36px;height:36px;border:none;background:transparent;
  border-radius:var(--radius-sm);cursor:pointer;
  align-items:center;justify-content:center;
  color:var(--text-2);transition:background .18s;
}
.ds-hamburger:hover{background:var(--bg)}
.ds-hamburger svg{width:20px;height:20px}
.ds-topbar__title{
  font-family:'Cormorant Garamond',serif;
  font-size:22px;font-weight:400;color:var(--teal);letter-spacing:.3px;
}
.ds-topbar__right{display:flex;align-items:center;gap:10px}
.ds-btn-back{
  display:flex;align-items:center;gap:6px;
  font-size:12.5px;color:var(--text-3);text-decoration:none;
  padding:7px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);
  background:var(--surface);transition:all .18s;white-space:nowrap;
}
.ds-btn-back:hover{border-color:var(--teal);color:var(--teal)}
.ds-btn-back svg{width:13px;height:13px}

.ds-body{flex:1;overflow-y:auto;overflow-x:hidden;padding:28px;background:var(--bg);min-height:0}
/* Custom scrollbar */
.ds-body::-webkit-scrollbar{width:5px}
.ds-body::-webkit-scrollbar-track{background:transparent}
.ds-body::-webkit-scrollbar-thumb{background:var(--border);border-radius:99px}
.ds-body::-webkit-scrollbar-thumb:hover{background:#c5c0ba}



/* Stat cards */
.milan-stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px}
.milan-stat-card{
  background:var(--surface);border:1px solid var(--border);
  border-radius:var(--radius);padding:22px 22px 20px;
  display:flex;flex-direction:column;gap:6px;
  transition:box-shadow .2s;
}
.milan-stat-card:hover{box-shadow:var(--shadow)}
.milan-stat-card__icon{
  width:40px;height:40px;border-radius:var(--radius-sm);
  background:var(--teal-lt);color:var(--teal);
  display:flex;align-items:center;justify-content:center;
  margin-bottom:4px;
}
.milan-stat-card__icon svg{width:18px;height:18px}
.milan-stat-card__value{
  font-family:'Cormorant Garamond',serif;
  font-size:28px;font-weight:600;color:var(--text);line-height:1;
}
.milan-stat-card__label{font-size:11px;color:var(--text-3);text-transform:uppercase;letter-spacing:.9px;font-weight:500}
.milan-stat-card__trend{
  font-size:12px;color:var(--text-3);margin-top:2px;
  display:flex;align-items:center;gap:4px;
}

/* Welcome banner */
.milan-main__header{
  display:flex;align-items:flex-start;justify-content:space-between;
  margin-bottom:22px;gap:12px;flex-wrap:wrap;
}
.milan-main__title{font-family:'Cormorant Garamond',serif;font-size:27px;font-weight:400;color:var(--text)}
.milan-main__subtitle{font-size:13px;color:var(--text-3);margin-top:4px}
.milan-main__content{}

/* Sections */
.milan-section{
  background:var(--surface);border:1px solid var(--border);
  border-radius:var(--radius);margin-bottom:20px;overflow:hidden;
}
.milan-section__header{
  padding:16px 22px;border-bottom:1px solid var(--border-lt);
  display:flex;align-items:center;justify-content:space-between;gap:12px;
}
.milan-section__title{
  font-family:'Cormorant Garamond',serif;
  font-size:18px;font-weight:400;color:var(--teal);
}
.milan-section__body{padding:22px}

/* Table */
.milan-table{width:100%;border-collapse:collapse;font-size:13.5px}
.milan-table th{padding:10px 14px;text-align:left;font-size:11px;letter-spacing:.7px;text-transform:uppercase;color:var(--text-3);border-bottom:1px solid var(--border);font-weight:500}
.milan-table td{padding:13px 14px;color:var(--text);border-bottom:1px solid var(--border-lt)}
.milan-table tr:last-child td{border-bottom:none}
.milan-table tr:hover td{background:#fafaf7}

/* Badges */
.milan-badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11.5px;font-weight:500}
.milan-badge--processing{background:rgba(41,128,185,.09);color:#2980b9}
.milan-badge--completed {background:rgba(39,174,96,.09);color:#27ae60}
.milan-badge--pending   {background:rgba(241,196,15,.09);color:#c9a800}
.milan-badge--cancelled {background:rgba(192,57,43,.09);color:#c0392b}

/* Buttons */
.milan-dashboard-page .milan-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:40px;padding:0 18px;border-radius:var(--radius-sm);border:none;cursor:pointer;font-family:'Jost',sans-serif;font-size:12px;font-weight:500;letter-spacing:1.4px;text-transform:uppercase;text-decoration:none;transition:all .22s}
.milan-dashboard-page .milan-btn--primary{background:var(--teal);color:#fff!important;border:none}
.milan-dashboard-page .milan-btn--primary:hover{background:var(--teal-dk);box-shadow:0 4px 14px rgba(26,71,69,.25);transform:translateY(-1px);color:#fff!important}
.milan-dashboard-page .milan-btn--ghost{background:transparent;color:var(--teal)!important;border:1.5px solid var(--border)}
.milan-dashboard-page .milan-btn--ghost:hover{border-color:var(--teal);color:var(--teal-dk)!important}

/* Empty state */
.milan-empty{text-align:center;padding:52px 24px;color:var(--text-3)}
.milan-empty__icon{margin:0 auto 16px;opacity:.25}
.milan-empty__text{font-size:14px;margin-bottom:20px}

/* WooCommerce normalise */
.woocommerce-MyAccount-content,
.woocommerce-MyAccount-content>*{max-width:100%!important}
.woocommerce-MyAccount-content .woocommerce-info{
  border-color:var(--teal)!important;background:var(--teal-lt)!important;color:var(--teal)!important;
  border-radius:var(--radius-sm);font-size:13.5px;
}
/* Tables */
.woocommerce-MyAccount-content table.shop_table{width:100%;border-collapse:collapse;font-size:13.5px;background:var(--surface);border-radius:var(--radius)}
.woocommerce-MyAccount-content table.shop_table th{
  padding:10px 14px;text-align:left;font-size:11px;letter-spacing:.7px;
  text-transform:uppercase;color:var(--text-3);border-bottom:1px solid var(--border);font-weight:500;
  background:transparent;
}
.woocommerce-MyAccount-content table.shop_table td{
  padding:13px 14px;color:var(--text);border-bottom:1px solid var(--border-lt);vertical-align:middle;
}
.woocommerce-MyAccount-content table.shop_table a{color:var(--teal)}
/* Form fields */
.milan-dashboard-page .woocommerce form .form-row{margin-bottom:18px}
.milan-dashboard-page .woocommerce form .form-row label,
.milan-dashboard-page .woocommerce-EditAccountForm .form-row label,
.milan-dashboard-page .woocommerce-address-fields .form-row label{
  display:block;font-family:'Jost',sans-serif;font-size:12.5px;font-weight:500;
  color:var(--text-2);margin-bottom:7px;letter-spacing:.3px;
}
.milan-dashboard-page .woocommerce form .form-row input.input-text,
.milan-dashboard-page .woocommerce form .form-row input[type=text],
.milan-dashboard-page .woocommerce form .form-row input[type=email],
.milan-dashboard-page .woocommerce form .form-row input[type=password],
.milan-dashboard-page .woocommerce form .form-row textarea,
.milan-dashboard-page .woocommerce form input.input-text{
  width:100%!important;height:50px!important;
  padding:0 16px!important;background:#faf9f6!important;
  border:1.5px solid var(--border)!important;
  border-radius:var(--radius-sm)!important;
  font-family:'Jost',sans-serif!important;font-size:14px!important;
  color:var(--text)!important;outline:none!important;
  transition:border-color .2s,box-shadow .2s!important;
  box-shadow:none!important;
}
.milan-dashboard-page .woocommerce form .form-row input.input-text:focus,
.milan-dashboard-page .woocommerce form .form-row input[type=text]:focus,
.milan-dashboard-page .woocommerce form .form-row input[type=email]:focus,
.milan-dashboard-page .woocommerce form .form-row input[type=password]:focus{
  border-color:var(--teal)!important;background:#fff!important;
  box-shadow:0 0 0 3px rgba(26,71,69,.07)!important;
}
.milan-dashboard-page .woocommerce form .form-row textarea{
  height:auto!important;padding:12px 16px!important;
}
.milan-dashboard-page .woocommerce-address-fields fieldset{
  border:1px solid var(--border)!important;border-radius:var(--radius)!important;
  padding:16px 20px!important;margin-bottom:20px!important;
}
.milan-dashboard-page .woocommerce-address-fields fieldset legend,
.milan-dashboard-page .woocommerce-account .woocommerce-MyAccount-content fieldset legend{
  font-family:'Cormorant Garamond',serif;font-size:16px;color:var(--teal);padding:0 8px;
}
/* Headings */
.milan-dashboard-page .woocommerce-address-fields h3,
.milan-dashboard-page .woocommerce-EditAccountForm h3,
.milan-dashboard-page .woocommerce-MyAccount-content h2,
.milan-dashboard-page .woocommerce-MyAccount-content h3{
  font-family:'Cormorant Garamond',serif!important;font-size:20px!important;
  font-weight:400!important;color:var(--teal)!important;
  margin:0 0 20px!important;letter-spacing:.3px;
}
/* Submit/Buttons */
.milan-dashboard-page .woocommerce-MyAccount-content .button,
.milan-dashboard-page .woocommerce-MyAccount-content input[type=submit],
.milan-dashboard-page .woocommerce form input[type=submit]{
  background:var(--teal)!important;color:#fff!important;border:none!important;
  height:48px!important;padding:0 28px!important;
  border-radius:var(--radius-sm)!important;
  font-family:'Jost',sans-serif!important;font-size:12px!important;
  font-weight:500!important;letter-spacing:1.5px!important;text-transform:uppercase!important;
  cursor:pointer;transition:background .2s,box-shadow .2s;
}
.milan-dashboard-page .woocommerce-MyAccount-content .button:hover,
.milan-dashboard-page .woocommerce form input[type=submit]:hover{
  background:var(--teal-dk)!important;box-shadow:0 4px 14px rgba(26,71,69,.25)!important;
}
.woocommerce-MyAccount-content a{color:var(--teal)}
.woocommerce-MyAccount-content a:hover{color:var(--gold)}
.woocommerce-form__label-for-checkbox{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-2)}

/* â”€â”€ RESPONSIVE â”€â”€ */
@media (max-width:900px){
  /* On mobile: body/html can scroll, ds-wrap is a stacking flex column */
  html,body{height:auto;overflow-y:auto;overflow-x:hidden}
  .ds-wrap{
    flex-direction:column;
    height:auto;min-height:100vh;
    overflow:visible;
  }
  .ds-main{height:auto;overflow:visible}
  .ds-body{overflow:visible;padding:18px;min-height:unset;flex:none}
  /* Sidebar becomes fixed drawer from left */
  .ds-hamburger{display:flex}
  .ds-sidebar{
    position:fixed;top:0;left:0;height:100%;z-index:300;
    transform:translateX(-100%);
    box-shadow:var(--shadow-md);
  }
  .ds-sidebar.open{transform:translateX(0)}
  /* Admin bar on mobile */
  body.admin-bar .ds-sidebar{top:46px;height:calc(100% - 46px)}
  body.admin-bar .ds-wrap{margin-top:0;height:auto}
  .milan-stats-grid{grid-template-columns:1fr 1fr}
  /* Scroll lock when sidebar is open */
  body.sidebar-open{overflow:hidden}
}
@media (max-width:782px){
  body.admin-bar .ds-sidebar{top:46px}
}
@media (max-width:600px){
  .milan-stats-grid{grid-template-columns:1fr}
  .ds-topbar{padding:0 16px;height:54px}
  .ds-body{padding:14px}
  .milan-section__body{padding:16px}
  .milan-table th,.milan-table td{padding:10px 12px;font-size:12.5px}
  .milan-main__title{font-size:22px}
  .ds-topbar__title{font-size:18px}
  .ds-btn-back span{display:none}
  .ds-btn-back{padding:7px 10px}
}
</style>
</head>
<body class="milan-dashboard-page woocommerce-account">

<!-- Mobile sidebar backdrop -->
<div class="ds-overlay" id="ds-overlay"></div>

<div class="ds-wrap">

  <!-- â•â•â•â•â•â• SIDEBAR â•â•â•â•â•â• -->
  <aside class="ds-sidebar" id="ds-sidebar">

    <div class="ds-sidebar__brand">
      <a href="<?php echo esc_url(home_url('/')); ?>" class="ds-sidebar__logo">MILAN</a>
      <div class="ds-sidebar__user">
        <div class="ds-sidebar__avatar"><?php echo esc_html($avatar); ?></div>
        <div class="ds-sidebar__meta">
          <div class="ds-sidebar__name"><?php echo esc_html(trim("$first $last")); ?></div>
          <div class="ds-sidebar__sub"><?php echo $company ? esc_html($company) : 'My Account'; ?></div>
        </div>
      </div>
    </div>

    <nav class="ds-nav">
      <div class="ds-nav-section"><span class="ds-nav-section-label">Menu</span></div>
      <ul>
        <?php foreach ($nav as $endpoint => $item):
          $url    = ($endpoint==='') ? wc_get_account_endpoint_url('dashboard') : wc_get_account_endpoint_url($endpoint);
          $isActive = ($ep === $endpoint);
        ?>
        <li class="<?php echo $isActive ? 'active' : ''; ?>">
          <a href="<?php echo esc_url($url); ?>" class="ds-nav-link">
            <span class="ds-icon"><?php echo $icons[$item['icon']]; ?></span>
            <?php echo esc_html($item['label']); ?>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="ds-logout">
      <a href="<?php echo esc_url(wp_logout_url(home_url('/login/'))); ?>">
        <span class="ds-icon"><?php echo $icons['logout']; ?></span> Logout
      </a>
    </div>

  </aside><!-- /.ds-sidebar -->

  <!-- â•â•â•â•â•â• MAIN â•â•â•â•â•â• -->
  <div class="ds-main">

    <header class="ds-topbar">
      <div class="ds-topbar__left">
        <button class="ds-hamburger" id="ds-hamburger" aria-label="Toggle menu">
          <?php echo $icons['menu']; ?>
        </button>
        <div class="ds-topbar__title"><?php echo esc_html($page_title); ?></div>
      </div>
      <div class="ds-topbar__right">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="ds-btn-back">
          <?php echo $icons['home']; ?>
          <span>Back to Site</span>
        </a>
      </div>
    </header>

    <div class="ds-body">
      <div class="woocommerce-MyAccount-content">
        <?php do_action('woocommerce_account_content'); ?>
      </div>
    </div>

  </div><!-- /.ds-main -->
</div><!-- /.ds-wrap -->

<script>
(function(){
  var sidebar  = document.getElementById('ds-sidebar');
  var overlay  = document.getElementById('ds-overlay');
  var hamburger= document.getElementById('ds-hamburger');

  function openSidebar(){
    sidebar.classList.add('open');
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar(){
    sidebar.classList.remove('open');
    overlay.classList.remove('open');
    document.body.style.overflow = '';
  }

  hamburger.addEventListener('click', function(){
    sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
  });
  overlay.addEventListener('click', closeSidebar);

  // Auto-close sidebar when a nav link is clicked (mobile)
  document.querySelectorAll('.ds-nav-link, .ds-logout a').forEach(function(link){
    link.addEventListener('click', function(){
      if (window.innerWidth <= 900) closeSidebar();
    });
  });

  // Resize: if switching to desktop, clear mobile state
  window.addEventListener('resize', function(){
    if (window.innerWidth > 900){
      sidebar.classList.remove('open');
      overlay.classList.remove('open');
      document.body.style.overflow = '';
    }
  });
})();
</script>

<?php wp_footer(); ?>
</body>
</html>
<?php
    $html = ob_get_clean();
    echo $html;
    exit;
}

// Redirect pending customers away from dashboard
add_action('template_redirect', 'milan_redirect_pending_users');
function milan_redirect_pending_users() {
    if (!is_user_logged_in()) return;
    $user   = wp_get_current_user();
    $status = get_user_meta($user->ID, 'milan_approval_status', true);
    $page   = get_option('woocommerce_myaccount_page_id');

    if ($status === 'pending' && is_page($page)) {
        wp_redirect(home_url('/pending-approval/'));
        exit;
    }
}

// Custom dashboard content
remove_action('woocommerce_account_dashboard', 'woocommerce_account_dashboard');
add_action('woocommerce_account_dashboard', 'milan_custom_dashboard_content');
function milan_custom_dashboard_content() {
    $user       = wp_get_current_user();
    $first_name = $user->first_name ?: $user->display_name;
    $orders     = wc_get_orders(['customer' => $user->ID, 'limit' => 3, 'status' => ['processing', 'completed', 'pending']]);
    $order_count= wc_get_customer_order_count($user->ID);
    $total_spent= wc_get_customer_total_spent($user->ID);

    include get_stylesheet_directory() . '/templates/dashboard-overview.php';
}

/* =========================================
   9. OVERRIDE WOOCOMMERCE MY ACCOUNT MENU
   ========================================= */
add_filter('woocommerce_account_menu_items', 'milan_account_menu_items');
function milan_account_menu_items($items) {
    return [
        'dashboard'       => '<span class="milan-menu-icon">' . milan_icon('grid') . '</span> Dashboard',
        'orders'          => '<span class="milan-menu-icon">' . milan_icon('package') . '</span> My Orders',
        'downloads'       => '<span class="milan-menu-icon">' . milan_icon('download') . '</span> Downloads',
        'edit-account'    => '<span class="milan-menu-icon">' . milan_icon('user') . '</span> Account Details',
        'edit-address'    => '<span class="milan-menu-icon">' . milan_icon('map-pin') . '</span> Addresses',
        'customer-logout' => '<span class="milan-menu-icon">' . milan_icon('log-out') . '</span> Logout',
    ];
}

// SVG icon helper
function milan_icon($name) {
    $icons = [
        'grid'     => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
        'package'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
        'download' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
        'user'     => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'map-pin'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
        'log-out'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
        'clock'    => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        'dollar'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>',
        'heart'    => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
    ];
    return $icons[$name] ?? '';
}

/* =========================================
   10. MY ACCOUNT PAGE TEMPLATE OVERRIDE
   ========================================= */
add_filter('wc_get_template', 'milan_override_myaccount_templates', 10, 5);
function milan_override_myaccount_templates($template, $template_name, $args, $template_path, $default_path) {
    $child_template = get_stylesheet_directory() . '/woocommerce/' . $template_name;
    if (file_exists($child_template)) {
        return $child_template;
    }
    return $template;
}

/* =========================================
   11. SHORTCODES
   ========================================= */
add_shortcode('milan_login_form', 'milan_login_form_shortcode');
function milan_login_form_shortcode() {
    if (is_user_logged_in()) {
        wp_redirect(wc_get_account_endpoint_url('dashboard'));
        exit;
    }
    ob_start();
    include get_stylesheet_directory() . '/templates/login-page.php';
    return ob_get_clean();
}

add_shortcode('milan_register_form', 'milan_register_form_shortcode');
function milan_register_form_shortcode() {
    if (is_user_logged_in()) {
        wp_redirect(wc_get_account_endpoint_url('dashboard'));
        exit;
    }
    ob_start();
    include get_stylesheet_directory() . '/templates/register-page.php';
    return ob_get_clean();
}

add_shortcode('milan_forgot_password', 'milan_forgot_password_shortcode');
function milan_forgot_password_shortcode() {
    ob_start();
    include get_stylesheet_directory() . '/templates/forgot-password-page.php';
    return ob_get_clean();
}

add_shortcode('milan_pending_approval', 'milan_pending_approval_shortcode');
function milan_pending_approval_shortcode() {
    ob_start();
    include get_stylesheet_directory() . '/templates/pending-approval.php';
    return ob_get_clean();
}

/* =========================================
   12. DASHBOARD WRAPPER OVERRIDE
   NOTE: The full standalone layout is now handled in
   woocommerce/myaccount/my-account.php which renders its own
   HTML shell with sidebar + main â€” these hooks are no longer needed.
   ========================================= */

/* =========================================
   13. SUPPRESS ASTRA HEADER/FOOTER ON DASHBOARD
   (Safety net in case any WC template still calls get_header/footer)
   ========================================= */
add_action('wp_head', 'milan_dashboard_inline_styles');
function milan_dashboard_inline_styles() {
    if (!is_account_page()) return;
    ?>
    <style>
    /* Hide Astra site header & footer on account pages */
    .woocommerce-account #masthead,
    .woocommerce-account .ast-above-header-bar,
    .woocommerce-account .ast-below-header-bar,
    .woocommerce-account #colophon,
    .woocommerce-account .site-footer,
    .woocommerce-account .footer-widget-area { display: none !important; }

    /* Remove Astra padding/max-width restrictions */
    .woocommerce-account #primary,
    .woocommerce-account #content,
    .woocommerce-account .ast-container,
    .woocommerce-account .site-content,
    .woocommerce-account .entry-content,
    .woocommerce-account .woocommerce-MyAccount-content {
        padding: 0 !important;
        max-width: 100% !important;
        margin: 0 !important;
        float: none !important;
    }

    /* Ensure the standalone template fills the full viewport */
    .woocommerce-account body,
    .milan-dashboard-page {
        overflow: hidden !important;
        height: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    </style>
    <?php
}
