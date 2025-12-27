/**
 * Verification Form Validation
 *
 * Validates the verification form ensuring required fields are filled.
 *
 * @package Phlex_Theme
 * @since 1.0.0
 */

(function() {
    'use strict';

    const fileField = document.querySelector("#wpforms-6204-field_1"); // Required file field
    const fbField = document.querySelector("#wpforms-6204-field_2"); // Facebook field (optional)
    const igField = document.querySelector("#wpforms-6204-field_3"); // Instagram field (optional)
    const submitButton = document.querySelector("#wpforms-submit-6204"); // Submit button

    // Exit early if form elements don't exist on this page
    if (!fileField || !fbField || !igField || !submitButton) {
        return;
    }

    function validateForm() {
        const hasFile = fileField.files.length > 0; // Check if file is selected
        const hasSocial = fbField.value.trim() !== "" || igField.value.trim() !== ""; // Check if either social field is filled
        
        if (hasFile && hasSocial) {
            submitButton.removeAttribute("disabled");
        } else {
            submitButton.setAttribute("disabled", "disabled");
        }
    }

    // Add event listeners
    fileField.addEventListener("change", validateForm);
    fbField.addEventListener("input", validateForm);
    igField.addEventListener("input", validateForm);

    // Initial validation
    validateForm();
})();
