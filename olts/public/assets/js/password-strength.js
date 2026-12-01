// Live password checklist. Any <ul data-strength-for="fieldId"> shows which rules the
// typed password already meets. The server checks the same rules again.
(function () {
  'use strict';

  var rules = [
    { label: 'At least 8 characters',        test: function (v) { return v.length >= 8; } },
    { label: 'A letter (a-z or A-Z)',        test: function (v) { return /[A-Za-z]/.test(v); } },
    { label: 'A number (0-9)',               test: function (v) { return /[0-9]/.test(v); } },
    { label: 'A symbol, such as ! @ # $ %',  test: function (v) { return /[^A-Za-z0-9\s]/.test(v); } }
  ];

  document.querySelectorAll('[data-strength-for]').forEach(function (list) {
    var input = document.getElementById(list.getAttribute('data-strength-for'));
    if (!input) { return; }

    var items = rules.map(function (rule) {
      var li = document.createElement('li');
      var mark = document.createElement('span');
      mark.className = 'strength-mark';
      mark.setAttribute('aria-hidden', 'true');
      var text = document.createElement('span');
      text.textContent = rule.label;
      var state = document.createElement('span');       // read by screen readers
      state.className = 'visually-hidden';
      li.appendChild(mark);
      li.appendChild(text);
      li.appendChild(state);
      list.appendChild(li);
      return { li: li, state: state, rule: rule };
    });

    function update() {
      items.forEach(function (item) {
        var ok = item.rule.test(input.value);
        item.li.classList.toggle('met', ok);
        item.state.textContent = ok ? ' (done)' : ' (not yet)';
      });
    }

    input.addEventListener('input', update);
    update();
  });
})();