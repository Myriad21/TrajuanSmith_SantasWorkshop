document.addEventListener("DOMContentLoaded", function () {
    const menuButton =
        document.getElementById("profile-menu-button");

    const menuDropdown =
        document.getElementById("profile-menu-dropdown");

    if (menuButton && menuDropdown) {
        function closeMenu() {
            menuDropdown.hidden = true;
            menuButton.setAttribute("aria-expanded", "false");
        }

        menuButton.addEventListener("click", function () {
            const shouldOpen = menuDropdown.hidden;

            menuDropdown.hidden = !shouldOpen;
            menuButton.setAttribute(
                "aria-expanded",
                String(shouldOpen)
            );
        });

        document.addEventListener("click", function (event) {
            if (!event.target.closest(".profile-menu")) {
                closeMenu();
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                closeMenu();
                menuButton.focus();
            }
        });
    }

    const registerForm =
        document.getElementById("register-form");

    if (registerForm) {
        const usernameInput = registerForm.elements.username;
        const passwordInput = registerForm.elements.password;
        const confirmPasswordInput =
            registerForm.elements.confirm_password;

        function updateRequirements() {
            const username = usernameInput.value.trim();
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            const passwordChecks = {
                username: /^[A-Za-z0-9_]{3,30}$/.test(username),
                length: password.length >= 12,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /[0-9]/.test(password),
                special: /[^A-Za-z0-9]/.test(password),
                match:
                    confirmPassword.length > 0 &&
                    password === confirmPassword
            };

            Object.entries(passwordChecks).forEach(function ([name, isMet]) {
                const item = document.querySelector(
                    '[data-requirement="' + name + '"]'
                );

                if (!item) {
                    return;
                }

                item.classList.toggle("is-met", isMet);
                item.classList.toggle("is-unmet", !isMet);
                item.querySelector(".requirement-icon").textContent =
                    isMet ? "✓" : "✕";
                item.querySelector(".requirement-status").textContent =
                    isMet ? "Met" : "Not met";
            });
        }

        [
            usernameInput,
            passwordInput,
            confirmPasswordInput
        ].forEach(function (input) {
            input.addEventListener("input", updateRequirements);
        });

        updateRequirements();

        registerForm.addEventListener("submit", function (event) {
            clearFieldErrors(registerForm);

            const username = usernameInput.value.trim();
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;

            let hasError = false;

            if (!/^[A-Za-z0-9_]{3,30}$/.test(username)) {
                showFieldError(
                    usernameInput,
                    "Use 3-30 letters, numbers, or underscores."
                );
                hasError = true;
            }

            if (!isValidPassword(password)) {
                showFieldError(
                    passwordInput,
                    "Password does not meet all requirements."
                );
                hasError = true;
            }

            if (
                confirmPassword.length === 0 ||
                password !== confirmPassword
            ) {
                showFieldError(
                    confirmPasswordInput,
                    "Passwords do not match."
                );
                hasError = true;
            }

            if (hasError) {
                event.preventDefault();

                const firstInvalid =
                    registerForm.querySelector(".field-error input");

                if (firstInvalid) {
                    firstInvalid.focus();
                }
            }
        });
    }

    const loginForm =
        document.getElementById("login-form");

    if (loginForm) {
        loginForm.addEventListener("submit", function (event) {
            clearFieldErrors(loginForm);

            const username =
                loginForm.elements.username.value.trim();

            const password =
                loginForm.elements.password.value;

            let hasError = false;

            if (!/^[A-Za-z0-9_]{3,30}$/.test(username)) {
                showFieldError(
                    loginForm.elements.username,
                    "Enter a valid username."
                );
                hasError = true;
            }

            if (password.length === 0) {
                showFieldError(
                    loginForm.elements.password,
                    "Enter your password."
                );
                hasError = true;
            }

            if (hasError) {
                event.preventDefault();
                loginForm.querySelector("input:invalid, .field-error input")
                    ?.focus();
            }
        });
    }
});

function isValidPassword(password) {
    return (
        password.length >= 12 &&
        /[A-Z]/.test(password) &&
        /[a-z]/.test(password) &&
        /[0-9]/.test(password) &&
        /[^A-Za-z0-9]/.test(password)
    );
}

function clearFieldErrors(form) {
    form.querySelectorAll(".field-error").forEach(function (element) {
        element.remove();
    });

    form.querySelectorAll(".input-error").forEach(function (input) {
        input.classList.remove("input-error");
        input.removeAttribute("aria-invalid");
    });
}

function showFieldError(input, message) {
    input.classList.add("input-error");
    input.setAttribute("aria-invalid", "true");

    const error = document.createElement("small");
    error.className = "field-error";
    error.setAttribute("role", "alert");
    error.textContent = message;

    input.closest(".form-group").appendChild(error);
}
