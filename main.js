/*
 * main.js
 * Small helpers for the whole website:
 * 1. Show / hide the navbar links on small screens.
 * 2. Ask "Are you sure?" before sending forms with the class "confirm-form".
 * 3. Show a preview of the chosen photo.
 */

// ---- 1. Menu button (small screens) ----
const menuButton = document.getElementById('menu-button');
const navLinks = document.getElementById('nav-links');

if (menuButton && navLinks) {
    menuButton.addEventListener('click', function () {
        // Add or remove the "open" class; the CSS shows the links when it is there
        navLinks.classList.toggle('open');
    });
}

// ---- 2. "Are you sure?" before delete, reject, block ... ----
const confirmForms = document.querySelectorAll('.confirm-form');

confirmForms.forEach(function (form) {
    form.addEventListener('submit', function (event) {
        // The user clicked "Cancel": stop the form from being sent
        // A form can give its own question with data-confirm="..."
        if (!confirm(form.dataset.confirm || 'Are you sure?')) {
            event.preventDefault();
        }
    });
});

// ---- 3. Photo preview ----
const photoInput = document.getElementById('photo');
const photoPreview = document.getElementById('photo-preview');

if (photoInput && photoPreview) {
    photoInput.addEventListener('change', function () {
        const file = photoInput.files[0];

        // Make a temporary link to the chosen file and show it in the <img>
        if (file) {
            photoPreview.src = URL.createObjectURL(file);
            photoPreview.hidden = false;
        }
    });
}
