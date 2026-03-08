<?php
/**
 * Template: Register Page
 * Shortcode: [milan_register_form]
 */
defined('ABSPATH') || exit;

$login_url = get_permalink(get_page_by_path('login')) ?: wp_login_url();
?>

        <div id="milan-reg-notice"></div>

        <h2 class="milan-register-card__title">Many thanks for your interest in Milan</h2>

        <form id="milan-register-form" novalidate>
            <?php wp_nonce_field('milan_nonce', 'nonce'); ?>

            <!-- Company Name -->
            <div class="milan-form-section">
                <div class="milan-field">
                    <label>Name of Company <span style="color:#c0392b">*</span></label>
                    <input type="text" name="company_name" class="milan-input" required>
                </div>
            </div>

            <!-- Contact Person -->
            <div class="milan-form-section">
                <div class="milan-form-row milan-form-row--2">
                    <div class="milan-field">
                        <label>Contact person name <span style="color:#c0392b">*</span></label>
                        <input type="text" name="first_name" class="milan-input" required>
                    </div>
                    <div class="milan-field">
                        <label>Contact person surname <span style="color:#c0392b">*</span></label>
                        <input type="text" name="last_name" class="milan-input" required>
                    </div>
                </div>
            </div>

            <!-- Email -->
            <div class="milan-form-section">
                <div class="milan-field">
                    <label>E-mail address <span style="color:#c0392b">*</span></label>
                    <input type="email" name="email" class="milan-input" required>
                </div>
            </div>

            <!-- Password -->
            <div class="milan-form-section">
                <div class="milan-form-row milan-form-row--2">
                    <div class="milan-field">
                        <label>Password <span style="color:#c0392b">*</span></label>
                        <input type="password" name="password" class="milan-input" placeholder="Minimum 8+ characters" minlength="8" required>
                    </div>
                    <div class="milan-field">
                        <label>Confirm Password <span style="color:#c0392b">*</span></label>
                        <input type="password" name="confirm_password" class="milan-input" placeholder="Minimum 8+ characters" required>
                    </div>
                </div>
            </div>

            <!-- Phone & Address Name -->
            <div class="milan-form-section">
                <div class="milan-form-row milan-form-row--3">
                    <div class="milan-field">
                        <label>Phone <span style="color:#c0392b">*</span></label>
                        <input type="tel" name="phone" class="milan-input" required>
                    </div>
                    <div class="milan-field">
                        <label>Address First Name <span style="color:#c0392b">*</span></label>
                        <input type="text" name="billing_first_name" class="milan-input" required>
                    </div>
                    <div class="milan-field">
                        <label>Address Last Name <span style="color:#c0392b">*</span></label>
                        <input type="text" name="billing_last_name" class="milan-input" required>
                    </div>
                </div>
            </div>

            <!-- City / Country / State / Zip -->
            <div class="milan-form-section">
                <div class="milan-form-row milan-form-row--4">
                    <div class="milan-field">
                        <label>City <span style="color:#c0392b">*</span></label>
                        <input type="text" name="billing_city" class="milan-input" required>
                    </div>
                    <div class="milan-field">
                        <label>Country <span style="color:#c0392b">*</span></label>
                        <input type="text" name="billing_country" class="milan-input" required>
                    </div>
                    <div class="milan-field">
                        <label>State <span style="color:#c0392b">*</span></label>
                        <input type="text" name="billing_state" class="milan-input" required>
                    </div>
                    <div class="milan-field">
                        <label>Zip Code <span style="color:#c0392b">*</span></label>
                        <input type="text" name="billing_zip" class="milan-input" required>
                    </div>
                </div>
            </div>

            <!-- Consent Checkbox -->
            <label class="milan-checkbox">
                <input type="checkbox" name="privacy_consent" required>
                <span class="milan-checkbox__text">
                    I agree to the processing of personal data<br>
                    <small style="color:#999; font-size:11.5px; line-height:1.6;">
                        I consent to the processing of my personal data for the purpose of sending information and marketing correspondence by post and e-mail regarding the Milan offer and related entities. The consent also includes the possibility of making telephone calls in the above-mentioned scope.
                    </small>
                </span>
            </label>

            <!-- Submit -->
            <div style="text-align:center;">
                <button type="submit" id="milan-reg-submit" class="milan-btn milan-btn--primary" style="min-width:180px; letter-spacing:2px;">
                    SUBMIT
                </button>
            </div>

            <div class="milan-auth-footer" style="margin-top:16px;">
                Already have an account? <a href="<?= esc_url($login_url) ?>">Sign in here</a>
            </div>

        </form>

<script>
document.getElementById('milan-register-form').addEventListener('submit', function(e) {
    e.preventDefault();
    var form   = this;
    var btn    = document.getElementById('milan-reg-submit');
    var notice = document.getElementById('milan-reg-notice');

    // Basic validation
    var password = form.querySelector('[name=password]').value;
    var confirm  = form.querySelector('[name=confirm_password]').value;
    if (password !== confirm) {
        notice.innerHTML = '<div class="milan-notice milan-notice--error">Passwords do not match.</div>';
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Submitting...';

    var data = new FormData(form);
    data.append('action', 'milan_register_customer');

    fetch('<?= admin_url('admin-ajax.php') ?>', {
        method: 'POST',
        body: data
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            notice.innerHTML = '<div class="milan-notice milan-notice--success">' + res.data.message + '</div>';
            form.reset();
            setTimeout(function(){
                window.location.href = '<?= esc_url($login_url) ?>?registered=1';
            }, 2000);
        } else {
            notice.innerHTML = '<div class="milan-notice milan-notice--error">' + res.data.message + '</div>';
            btn.disabled = false;
            btn.textContent = 'SUBMIT';
        }
    })
    .catch(function(){
        notice.innerHTML = '<div class="milan-notice milan-notice--error">An error occurred. Please try again.</div>';
        btn.disabled = false;
        btn.textContent = 'SUBMIT';
    });
});
</script>
