(function($) {
    'use strict';

    $(document).ready(function() {
        $(document).on('submit', '.me-subscribe-form', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $form.find('.me-submit-btn');
            var $msg = $form.find('.me-message');
            var email = $form.find('input[name="me_email"]').val().trim();
            var firstName = $form.find('input[name="me_first_name"]').val().trim();
            var lastName = $form.find('input[name="me_last_name"]').val().trim();
            var listId = $form.find('input[name="me_list_id"]').val().trim();

            // Basic email validation
            if (!email) {
                showMessage($msg, 'Please enter your email address.', 'error');
                return;
            }

            // Disable button, show loading
            $btn.prop('disabled', true);
            var originalText = $btn.text();
            $btn.text('Subscribing...');
            $msg.hide();

            $.ajax({
                url: meSubscribe.ajax_url,
                type: 'POST',
                data: {
                    action: 'me_subscribe',
                    nonce: meSubscribe.nonce,
                    email: email,
                    first_name: firstName,
                    last_name: lastName,
                    list_id: listId
                },
                success: function(response) {
                    if (response.success) {
                        showMessage($msg, response.data.message, 'success');
                        $form[0].reset();
                    } else {
                        showMessage($msg, response.data.message, 'error');
                    }
                },
                error: function() {
                    showMessage($msg, 'Network error. Please try again.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false);
                    $btn.text(originalText);
                }
            });
        });

        function showMessage($el, text, type) {
            $el.removeClass('me-success me-error')
               .addClass(type === 'success' ? 'me-success' : 'me-error')
               .text(text)
               .slideDown(200);
        }
    });
})(jQuery);
