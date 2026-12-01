// Show / hide password. Works for every button marked with data-toggle-password.
// One listener on the whole page, so it also works for fields added later.
document.addEventListener('click', function (event) {
  var button = event.target.closest('[data-toggle-password]');
  if (!button) { return; }

  var input = document.getElementById(button.getAttribute('aria-controls'));
  if (!input) { return; }

  var show = input.type === 'password';               // true = we are about to reveal it
  input.type = show ? 'text' : 'password';
  button.setAttribute('aria-pressed', show ? 'true' : 'false');
  button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  input.focus();                                      // keep typing without clicking back into the box
});