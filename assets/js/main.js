// assets/js/main.js
$(document).ready(function() {

    // --- Helper function for form validation ---
    function validateField(field) {
        let value = field.val().trim();
        let valid = true;
        let errorText = '';
        let formGroup = field.closest('.form-group');

        // Check for required fields
        if (field.prop('required') && value === '') {
            valid = false;
            errorText = 'This field is required.';
        } 
        // Specific validation rules
        else if (field.attr('type') === 'email' && !/^\S+@\S+\.\S+$/.test(value)) {
            valid = false;
            errorText = 'Please enter a valid email address.';
        } else if (field.attr('id') === 'password' && value.length < 6) {
            valid = false;
            errorText = 'Password must be at least 6 characters.';
        } else if (field.attr('id') === 're_password' && value !== $('#password').val()) {
            valid = false;
            errorText = 'Passwords do not match.';
        }

        if (!valid) {
            formGroup.addClass('error');
            formGroup.find('.error-text').text(errorText);
        } else {
            formGroup.removeClass('error');
            formGroup.find('.error-text').text('');
        }
        return valid;
    }

    // --- Signup Form Client-Side Validation ---
    $('#signup-form').on('submit', function(e) {
        let isFormValid = true;
        // Find all required inputs within this form
        $(this).find('input[required]').each(function() {
            if (!validateField($(this))) {
                isFormValid = false;
            }
        });

        if (!isFormValid) {
            e.preventDefault(); // Stop form submission if validation fails
        }
    });

    // --- Login Form Client-Side Validation ---
    $('#login-form').on('submit', function(e) {
        let isFormValid = true;
        $(this).find('input[required]').each(function() {
            if (!validateField($(this))) {
                isFormValid = false;
            }
        });
        if (!isFormValid) {
            e.preventDefault();
        }
    });

    // --- Real-time validation on input change ---
    $('.form-group input').on('input', function() {
        validateField($(this));
    });
    
    // --- Preview Profile Picture on Signup ---
    $('#profile-pic-input').on('change', function() {
        if (this.files && this.files[0]) {
            let reader = new FileReader();
            reader.onload = function(e) {
                $('#profile-pic-preview').attr('src', e.target.result);
            }
            reader.readAsDataURL(this.files[0]);
        }
    });

    // --- Profile Page: Editable Fields ---
    $('.profile-info').on('click', '.editable', function() {
        let element = $(this);
        let field = element.data('field');
        let originalValue = element.data('value');
        let originalHTML = element.html();

        // Prevent making multiple fields editable at once
        if (element.find('input').length) return;

        let inputType = (field === 'dob') ? 'date' : 'text';
        let input = $(`<input type="${inputType}" class="edit-field" value="${originalValue}">`);
        element.html(input);
        input.focus();

        input.on('blur keypress', function(e) {
            if (e.type === 'blur' || (e.type === 'keypress' && e.which === 13)) {
                let newValue = $(this).val();
                
                // If value hasn't changed, just revert without AJAX call
                if (newValue === originalValue) {
                    element.html(originalHTML);
                    return;
                }
                
                // AJAX call to update the profile
                $.ajax({
                    url: 'ajax/handle_profile.php?action=update_field',
                    type: 'POST',
                    data: { field: field, value: newValue },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            if (field === 'dob') {
                                // Calculate age from the new date of birth
                                let age = new Date(new Date() - new Date(newValue)).getFullYear() - 1970;
                                element.html(`Age: ${age}`);
                                element.data('value', newValue); // Update data attribute
                            } else {
                                element.html(newValue);
                                element.data('value', newValue); // Update data attribute
                            }
                        } else {
                            alert(response.message);
                            element.html(originalHTML); // Revert on failure
                        }
                    },
                    error: function() {
                        alert('An error occurred. Please try again.');
                        element.html(originalHTML);
                    }
                });
            }
        });
    });

    // --- Profile Page: Change Profile Picture ---
    $('#change-pic-btn').on('click', function() {
        $('#new-profile-pic').click(); // Trigger hidden file input
    });

    $('#new-profile-pic').on('change', function() {
        if (!this.files || !this.files[0]) return;
        let formData = new FormData();
        formData.append('new_profile_pic', this.files[0]);

        $.ajax({
            url: 'ajax/handle_profile.php?action=update_picture',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Append a timestamp to the URL to bypass browser cache
                    $('#profile-img').attr('src', response.new_pic_url + '?t=' + new Date().getTime());
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                alert('An error occurred while uploading the picture.');
            }
        });
    });
    
     // --- Preview Post Image ---
    $('#post-image-input').on('change', function() {
        if (this.files && this.files[0]) {
            let reader = new FileReader();
            reader.onload = function(e) {
                $('#post-image-preview').attr('src', e.target.result).show();
            }
            reader.readAsDataURL(this.files[0]);
        }
    });

    // --- Add Post via AJAX ---
    $('#add-post-form').on('submit', function(e) {
        e.preventDefault();
        let formData = new FormData(this);

        $.ajax({
            url: 'ajax/handle_post.php?action=create',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            // The expected response is HTML, not JSON
            success: function(response) {
                // Prepend the new post HTML to the feed
                $('#post-feed').prepend(response);
                $('#add-post-form')[0].reset();
                $('#post-image-preview').hide().attr('src', '');
                $('.no-posts').hide(); // Hide the "no posts yet" message
            },
            error: function() {
                alert('An error occurred while creating the post.');
            }
        });
    });
    
    // --- Delete Post via AJAX (Event Delegation) ---
    $('#post-feed').on('click', '.delete-post-btn', function() {
        let postCard = $(this).closest('.post-card');
        let postId = postCard.data('post-id');

        if (confirm('Are you sure you want to delete this post?')) {
            $.ajax({
                url: 'ajax/handle_post.php?action=delete',
                type: 'POST',
                data: { post_id: postId },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        postCard.fadeOut(500, function() {
                            $(this).remove();
                        });
                    } else {
                        alert(response.message);
                    }
                }
            });
        }
    });

    // --- Like/Dislike Post via AJAX (Event Delegation) ---
    $('#post-feed').on('click', '.like-btn, .dislike-btn', function() {
        let button = $(this);
        let postCard = button.closest('.post-card');
        let postId = postCard.data('post-id');
        let type = button.hasClass('like-btn') ? 'like' : 'dislike';

        $.ajax({
            url: 'ajax/handle_post.php?action=interact',
            type: 'POST',
            data: { post_id: postId, type: type },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    postCard.find('.like-count').text(response.likes);
                    postCard.find('.dislike-count').text(response.dislikes);
                }
            }
        });
    });

});
