/* image-preview.js - shows a preview of a chosen image before it is uploaded.
   Any <input type="file" data-preview="IMG_ID"> gets a live preview in that <img>. */
document.addEventListener('DOMContentLoaded', function () {

    var ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/gif'];
    var MAX_BYTES = 4 * 1024 * 1024;             // 4MB, same limit as the server

    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {

        var img = document.getElementById(input.dataset.preview);
        if (!img) { return; }                    // no matching <img>, nothing to do

        var currentUrl = null;                   // the temporary link we created last

        function clearPreview() {
            if (currentUrl !== null) {
                URL.revokeObjectURL(currentUrl); // free the memory held by the old link
                currentUrl = null;
            }
            img.removeAttribute('src');
            img.hidden = true;
        }

        input.addEventListener('change', function () {
            clearPreview();

            var file = input.files[0];
            if (!file) { return; }               // the user cancelled the picker

            // Only preview files that would also pass validation
            if (ALLOWED_TYPES.indexOf(file.type) === -1 || file.size > MAX_BYTES) { return; }

            currentUrl = URL.createObjectURL(file);
            img.src = currentUrl;
            img.hidden = false;
        });
    });
});