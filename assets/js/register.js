document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('registerForm');
    const username = document.getElementById('username');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const passwordRepeat = document.getElementById('password_repeat');

    const usernameError = document.getElementById('usernameError');
    const emailError = document.getElementById('emailError');
    const passwordError = document.getElementById('passwordError');
    const passwordRepeatError = document.getElementById('passwordRepeatError');

    form.addEventListener('submit', function (event) {
        let isValid = true;

        if (username.value.trim() === '') {
            usernameError.classList.remove('hidden');
            isValid = false;
        } else {
            usernameError.classList.add('hidden');
        }

        if (email.value.trim() === '' || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
            emailError.classList.remove('hidden');
            isValid = false;
        } else {
            emailError.classList.add('hidden');
        }

        if (password.value.trim() === '') {
            passwordError.classList.remove('hidden');
            isValid = false;
        } else {
            passwordError.classList.add('hidden');
        }

        if (passwordRepeat.value.trim() === '' || password.value !== passwordRepeat.value) {
            passwordRepeatError.classList.remove('hidden');
            isValid = false;
        } else {
            passwordRepeatError.classList.add('hidden');
        }

        if (!isValid) {
            event.preventDefault();
        }
    });
});
