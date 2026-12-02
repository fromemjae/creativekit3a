/**
 * ============================================================
 * assets/js/login.js — Dedicated JavaScript for Login Portal
 * Paired with: /admin/login.php
 * Demonstrates:
 *   - 'submit' event for client-side form validation
 *   - 'click' event for the password toggle
 *   - 'input' events for real-time error clearing
 * ============================================================
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {

  const loginForm      = document.getElementById('login-form');
  const emailInput     = document.getElementById('email');
  const passwordInput  = document.getElementById('password');
  const emailError     = document.getElementById('email-error');
  const passwordError  = document.getElementById('password-error');
  const clientErrorBox = document.getElementById('client-error-box');
  const clientErrorMsg = document.getElementById('client-error-msg');
  const submitBtn      = document.getElementById('btn-submit-login');

  const togglePwBtn    = document.getElementById('toggle-password');
  const togglePwIcon   = document.getElementById('toggle-pw-icon');
  const togglePwText   = document.getElementById('toggle-pw-text');

  // ============================================================
  // 1. Password Visibility Toggle (click event)
  // ============================================================
  if (togglePwBtn && passwordInput) {
    togglePwBtn.addEventListener('click', () => {
      const isPassword = passwordInput.type === 'password';
      passwordInput.type = isPassword ? 'text' : 'password';

      if (togglePwIcon) {
        togglePwIcon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
      }
      if (togglePwText) {
        togglePwText.textContent = isPassword ? 'Hide' : 'Show';
      }
    });
  }

  // ============================================================
  // 2. Real-time Input Clearing (input event)
  // ============================================================
  function clearErrors() {
    if (emailInput) emailInput.classList.remove('is-invalid');
    if (passwordInput) passwordInput.classList.remove('is-invalid');
    if (emailError) emailError.textContent = '';
    if (passwordError) passwordError.textContent = '';
    if (clientErrorBox) clientErrorBox.style.display = 'none';
  }

  if (emailInput) {
    emailInput.addEventListener('input', () => {
      emailInput.classList.remove('is-invalid');
      if (emailError) emailError.textContent = '';
    });
  }

  if (passwordInput) {
    passwordInput.addEventListener('input', () => {
      passwordInput.classList.remove('is-invalid');
      if (passwordError) passwordError.textContent = '';
    });
  }

  // ============================================================
  // 3. Client-Side Form Validation (submit event)
  //    REQUIRED EVENT: Validates fields before sending to PHP.
  //    Blocks submission and displays clear error feedback.
  // ============================================================
  if (loginForm) {
    loginForm.addEventListener('submit', (e) => {
      let isValid = true;
      const errors = [];

      clearErrors();

      const emailVal = emailInput.value.trim();
      const passVal  = passwordInput.value;

      // Email validation
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailVal) {
        isValid = false;
        emailInput.classList.add('is-invalid');
        emailError.textContent = 'Email address is required.';
        errors.push('Please enter your email address.');
      } else if (!emailRegex.test(emailVal)) {
        isValid = false;
        emailInput.classList.add('is-invalid');
        emailError.textContent = 'Please enter a valid email format (e.g., name@domain.com).';
        errors.push('The email address format is invalid.');
      }

      // Password validation
      if (!passVal) {
        isValid = false;
        passwordInput.classList.add('is-invalid');
        passwordError.textContent = 'Password is required.';
        errors.push('Please enter your account password.');
      } else if (passVal.length < 6) {
        isValid = false;
        passwordInput.classList.add('is-invalid');
        passwordError.textContent = 'Password must be at least 6 characters.';
        errors.push('Password must be at least 6 characters long.');
      }

      // If invalid, block form submission
      if (!isValid) {
        e.preventDefault();

        if (clientErrorBox && clientErrorMsg) {
          clientErrorMsg.innerHTML = `
            <strong><i class="fas fa-exclamation-triangle"></i> Form Validation Error:</strong>
            <ul style="margin-top:4px; padding-left:18px;">
              ${errors.map(err => `<li>${err}</li>`).join('')}
            </ul>
          `;
          clientErrorBox.style.display = 'flex';
          clientErrorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        return false;
      }

      // Valid: Show loading state on button
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';
      }
    });
  }

});
