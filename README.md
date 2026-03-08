# Milan Child Theme — Setup Guide

## Overview
This Astra child theme provides:
- Custom login, register, and forgot password pages matching the Milan brand
- WooCommerce customer dashboard with sidebar navigation
- Admin approval workflow for new retailer registrations
- Email notification when a customer is approved

---

## Installation

### 1. Upload the Theme
Upload the entire `milan-child-theme` folder to:
`/wp-content/themes/milan-child-theme/`

Activate via **Appearance → Themes**.

---

### 2. Add Hero Background Image
Place your hero background image (the model/bridal photo) at:
`/wp-content/themes/milan-child-theme/assets/hero-bg.jpg`

---

### 3. Create WordPress Pages

Create these pages in **Pages → Add New**:

| Page Title         | Slug               | Page Template               | Shortcode (if no template) |
|--------------------|--------------------|-----------------------------|---------------------------|
| Login              | `login`            | Milan Login Page            | `[milan_login_form]`      |
| Register           | `register`         | Milan Register Page         | `[milan_register_form]`   |
| Forgot Password    | `forgot-password`  | Milan Forgot Password       | `[milan_forgot_password]` |
| Pending Approval   | `pending-approval` | Milan Pending Approval      | `[milan_pending_approval]`|

---

### 4. WooCommerce Settings

Go to **WooCommerce → Settings → Accounts & Privacy**:
- ✅ Enable guest checkout: OFF
- ✅ Allow customers to create an account: OFF (we handle registration manually)
- Set **My Account page** to your existing WooCommerce My Account page

---

### 5. Redirect Login Page
Go to **WooCommerce → Settings → Advanced → Page setup**:
- My account page → set to your WooCommerce My Account page

To redirect WP default login to your custom login:
Add to `functions.php` (already included) — the `milan_redirect_pending_users()` function handles this.

For complete login redirect, add this to functions.php:
```php
add_action('login_init', function() {
    if (!isset($_GET['action'])) {
        wp_redirect(home_url('/login/'));
        exit;
    }
});
```

---

### 6. Admin Panel

After setup, go to **Customer Requests** in the WordPress admin sidebar.

You will see three tabs:
- **Pending** — New registration requests awaiting review
- **Approved** — Customers who have been approved
- **Rejected** — Applications that were rejected

Click **✓ Approve** to approve a customer. This will:
1. Change their role to `customer`
2. Send them an automated email with their login link

Click **✗ Reject** to reject a customer.

---

## File Structure

```
milan-child-theme/
├── style.css                          ← Child theme header + all CSS
├── functions.php                      ← All PHP logic
├── page-milan-login.php               ← Login page template
├── page-milan-register.php            ← Register page template
├── page-milan-forgot-password.php     ← Forgot password template
├── page-milan-pending.php             ← Pending approval template
├── assets/
│   ├── js/dashboard.js                ← Dashboard interactions
│   └── hero-bg.jpg                    ← YOUR hero image goes here
├── templates/
│   ├── login-page.php                 ← Login form HTML
│   ├── register-page.php              ← Register form HTML
│   ├── forgot-password-page.php       ← Forgot password HTML
│   ├── pending-approval.php           ← Pending page HTML
│   └── dashboard-overview.php        ← Dashboard home content
└── woocommerce/
    └── myaccount/
        ├── navigation.php             ← Custom sidebar nav
        └── my-account.php             ← Dashboard wrapper
```

---

## Dashboard Menu Items

The sidebar includes these items (in order):
1. **Dashboard** — Overview with stats and recent orders
2. **My Orders** — Full order history
3. **Downloads** — Downloadable products
4. **Account Details** — Edit name, email, password
5. **Addresses** — Billing & shipping addresses
6. **Logout** — Log out with confirmation

---

## Email Configuration

Emails are sent via `wp_mail()`. For reliable delivery, install an SMTP plugin:
- **WP Mail SMTP** (recommended)
- **FluentSMTP**

Configure with your email provider (Gmail, SendGrid, Mailgun, etc.).

---

## Customization

### Change brand colors
Edit CSS variables at the top of `style.css`:
```css
:root {
  --milan-teal:  #1a4745;  /* Main brand color */
  --milan-gold:  #c9a96e;  /* Accent / logo color */
}
```

### Change approval email content
Edit `milan_notify_customer_approved()` in `functions.php`.

### Add more dashboard sections
Add to `templates/dashboard-overview.php`.

---

## Troubleshooting

**Dashboard layout broken?**
- Check that Astra is the parent theme (not another theme)
- Clear any caching plugins

**Emails not sending?**
- Install WP Mail SMTP and configure SMTP

**Users can log in before approval?**
- The `milan_check_approval_on_login` filter blocks pending users
- Make sure `milan_approval_status` meta is set to `pending` on registration

**Hero image not showing?**
- Upload `hero-bg.jpg` to `/assets/` folder in the child theme
