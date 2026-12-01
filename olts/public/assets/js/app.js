// OLTS front-end script (vanilla JavaScript: DOM, events, validation).
// Server-side validation is still the real protection; this only helps the user sooner.
(function () {
  'use strict';

  // ---------- Mobile menu ----------
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    // Escape closes the menu (keyboard friendly)
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && nav.classList.contains('open')) {
        nav.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      }
    });
  }

  // ---------- Form validation ----------
  // Any <form data-validate novalidate> gets friendly inline messages.
  function errorBox(field) {
    var id = field.id + '-error';
    var box = document.getElementById(id);
    if (!box) {
      box = document.createElement('p');
      box.id = id;
      box.className = 'field-error';
      field.insertAdjacentElement('afterend', box);
    }
    return box;
  }

  function showError(field, message) {
    var box = errorBox(field);
    box.textContent = message;
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', box.id);
  }

  function clearError(field) {
    var box = document.getElementById(field.id + '-error');
    if (box) { box.textContent = ''; }
    field.removeAttribute('aria-invalid');
  }

  function checkField(field) {
    clearError(field);
    if (field.checkValidity()) { return true; }
    var label = field.dataset.label || 'This field';
    var v = field.validity;
    var message = field.dataset.message || field.validationMessage;
    if (v.valueMissing)    { message = label + ' is required.'; }
    else if (v.tooShort)   { message = label + ' must be at least ' + field.minLength + ' characters.'; }
    else if (v.typeMismatch && field.type === 'email') { message = 'Enter a valid email address.'; }
    else if (v.patternMismatch && field.dataset.message) { message = field.dataset.message; }
    else if (v.customError) { message = field.validationMessage; }
    showError(field, message);
    return false;
  }

  // Keep "Confirm password" in step with "Password" (runs in the browser only).
  function syncPasswordMatch(form) {
    var pw = form.elements['password'];
    var confirmBox = form.elements['password_confirm'];
    if (pw && confirmBox) {
      confirmBox.setCustomValidity(pw.value !== confirmBox.value ? 'The two passwords do not match.' : '');
    }
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      syncPasswordMatch(form);
      var firstBad = null;
      Array.prototype.forEach.call(form.elements, function (field) {
        if (!field.willValidate || field.type === 'hidden' || field.type === 'submit') { return; }
        if (!checkField(field) && !firstBad) { firstBad = field; }
      });
      if (firstBad) {
        event.preventDefault();
        firstBad.focus();
      }
    });

    // Clear the message as soon as the user fixes the field
    form.addEventListener('input', function (event) {
      syncPasswordMatch(form);
      if (event.target.getAttribute('aria-invalid') === 'true') { checkField(event.target); }
    });
  });
})();