// client-side validation for the registration form.

document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('registerForm');
    if (!form) { return; }                       // safe to load on any page

    var MAX_IMAGE_BYTES = 4 * 1024 * 1024;       // 4MB, same limit as the server
    var IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif'];

    // Each validator returns an error message, or '' when the field is fine
    var validators = {

        fname: function (field) {
            var value = field.value.trim();
            if (value === '') { return 'Full name is required.'; }
            if (Array.from(value).length > 100) { return 'Full name must be 100 characters or fewer.'; }
            return '';
        },

        email: function (field) {
            var value = field.value.trim();
            if (value === '') { return 'Email is required.'; }
            if (value.length > 150) { return 'Email must be 150 characters or fewer.'; }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) { return 'Please enter a valid email address.'; }
            return '';
        },

        password: function (field) {
            var value = field.value;
            if (value.length < 8) { return 'Password must be at least 8 characters long.'; }
            if (new TextEncoder().encode(value).length > 72) { return 'Password must be 72 characters or fewer.'; }
            return '';
        },

        profile: function (field) {
            var file = field.files[0];
            if (!file) { return ''; }            // the picture is optional
            if (IMAGE_TYPES.indexOf(file.type) === -1) { return 'Profile picture must be a JPEG, PNG or GIF image.'; }
            if (file.size > MAX_IMAGE_BYTES) { return 'Profile picture must be smaller than 4MB.'; }
            return '';
        }
    };

    // Run one field's validator and show or clear its message
    function check(field) {
        var message = validators[field.name](field);
        var box = document.getElementById(field.id + '-error');

        box.textContent = message;               // textContent, never innerHTML
        field.classList.toggle('invalid', message !== '');
        field.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');

        return message === '';
    }

    // Check each field when the user leaves it, and re-check while they fix it
    Object.keys(validators).forEach(function (name) {
        var field = form.elements[name];

        field.addEventListener('blur', function () { check(field); });
        field.addEventListener('change', function () { check(field); });
        field.addEventListener('input', function () {
            if (field.classList.contains('invalid')) { check(field); }
        });
    });

    // On submit: check everything, stop the form if anything is wrong
    form.addEventListener('submit', function (event) {
        var firstInvalid = null;

        Object.keys(validators).forEach(function (name) {
            var field = form.elements[name];
            if (!check(field) && firstInvalid === null) { firstInvalid = field; }
        });

        if (firstInvalid !== null) {
            event.preventDefault();              // do not send the form
            firstInvalid.focus();                // jump to the first problem
        }
    });
});