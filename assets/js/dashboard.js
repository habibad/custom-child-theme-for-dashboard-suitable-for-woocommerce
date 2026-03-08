/**
 * Milan Dashboard - Frontend JS
 */
(function($) {
    'use strict';

    // Sidebar active state
    function setActiveNav() {
        var path = window.location.pathname;
        $('.milan-sidebar__nav-item, .woocommerce-MyAccount-navigation a').each(function() {
            var href = $(this).attr('href');
            if (href && path.indexOf(href.replace(window.location.origin, '')) !== -1) {
                $(this).addClass('active');
            }
        });
    }

    // Mobile sidebar toggle
    function initMobileSidebar() {
        if (window.innerWidth <= 900) {
            var $sidebar = $('.milan-sidebar');
            var $toggle  = $('<button class="milan-mobile-toggle" aria-label="Toggle Menu">'
                + '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>'
                + '</button>');

            $toggle.css({
                position: 'fixed', bottom: '24px', right: '24px',
                width: '52px', height: '52px', borderRadius: '50%',
                background: 'var(--milan-teal)', color: '#fff', border: 'none',
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                cursor: 'pointer', zIndex: 999, boxShadow: '0 4px 16px rgba(0,0,0,0.2)'
            });

            $('body').append($toggle);

            $toggle.on('click', function() {
                $sidebar.toggleClass('sidebar-open');
                if ($sidebar.hasClass('sidebar-open')) {
                    $sidebar.css({ transform: 'translateX(0)', transition: 'transform 0.3s ease' });
                } else {
                    $sidebar.css({ transform: 'translateX(-100%)' });
                }
            });
        }
    }

    // Admin approval buttons (inline in admin page)
    $(document).on('click', '.milan-approve-btn', function() {
        var $btn   = $(this);
        var userId = $btn.data('user');
        var status = $btn.data('status');

        if (!confirm('Are you sure you want to ' + (status === 'approved' ? 'approve' : 'reject') + ' this customer?')) return;

        $btn.prop('disabled', true).text('Saving...');

        $.post(milanAjax.ajax_url, {
            action: 'milan_update_customer_status',
            user_id: userId,
            status:  status,
            nonce:   milanAjax.nonce
        }, function(res) {
            if (res.success) {
                var $row = $btn.closest('tr');
                $row.find('.milan-status-dot').attr('class', 'milan-status-dot milan-status-dot--' + status);
                $row.find('.milan-status-dot').next('text').remove();
                $row.find('td:nth-child(6)').html(
                    '<span class="milan-status-dot milan-status-dot--' + status + '"></span> '
                    + status.charAt(0).toUpperCase() + status.slice(1)
                );
                $row.find('td:last-child').html('<span style="color:#999;font-size:12px;">Updated</span>');
                $row.css({ opacity: 0.6 });
            } else {
                alert(res.data ? res.data.message : 'Error updating status.');
                $btn.prop('disabled', false).text($btn.data('status') === 'approved' ? '✓ Approve' : '✗ Reject');
            }
        });
    });

    // Form input focus effects
    $('.milan-input, .milan-input--inline-label, .milan-input--dark').each(function() {
        $(this).on('focus', function() {
            $(this).closest('.milan-field').addClass('focused');
        }).on('blur', function() {
            $(this).closest('.milan-field').removeClass('focused');
        });
    });

    // Init
    $(document).ready(function() {
        setActiveNav();
        initMobileSidebar();
    });

})(jQuery);
