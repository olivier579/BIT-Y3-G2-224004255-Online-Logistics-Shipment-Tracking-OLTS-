// Asks "Are you sure?" before a form marked with data-confirm is sent.
// The server still checks everything, so this is only a safety net against misclicks.
document.addEventListener('submit', function (event) {
  var form = event.target;
  if (form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    event.preventDefault();
  }
});