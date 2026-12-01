// Live shipment search: sends the typed text to the JSON endpoint with fetch()
// and shows the results without reloading the page. Vanilla JavaScript only.
(function () {
  'use strict';

  var box = document.querySelector('[data-live-search]');
  if (!box) { return; }                                  // this page has no search box

  var input    = box.querySelector('input');
  var list     = box.querySelector('.search-results');
  var status   = box.querySelector('.search-status');
  var endpoint = box.getAttribute('data-endpoint');
  var timer = null;                                      // for the typing delay (debounce)
  var controller = null;                                 // lets us cancel an old request

  function setStatus(message) { status.textContent = message; }

  function clearResults() {
    while (list.firstChild) { list.removeChild(list.firstChild); }
  }

  // Build one result row. textContent is used everywhere (never innerHTML),
  // so text coming from the database can never run as HTML or script.
  function buildItem(item) {
    var li = document.createElement('li');
    var a = document.createElement('a');

    // Only follow links that point back into this application
    a.href = (typeof item.url === 'string' && item.url.indexOf('index.php?') === 0) ? item.url : '#';

    var tracking = document.createElement('strong');
    tracking.className = 'mono';
    tracking.textContent = item.tracking_no;

    var route = document.createElement('span');
    route.textContent = item.origin + ' \u2192 ' + item.destination +
      (item.company ? ' (' + item.company + ')' : '');

    var badge = document.createElement('span');
    var cls = /^status-[a-z-]+$/.test(item.status_class) ? item.status_class : '';
    badge.className = 'badge ' + cls;
    badge.textContent = item.status;

    var date = document.createElement('small');
    date.className = 'hint';
    date.textContent = item.created_at;

    a.appendChild(tracking);
    a.appendChild(route);
    a.appendChild(badge);
    a.appendChild(date);
    li.appendChild(a);
    return li;
  }

  function showResults(data) {
    clearResults();
    if (data.count === 0) {
      setStatus('No shipments found. Try another word.');
      return;
    }
    setStatus(data.count + (data.count === 1 ? ' shipment found.' : ' shipments found.'));
    data.results.forEach(function (item) { list.appendChild(buildItem(item)); });
  }

  function search(text) {
    if (controller) { controller.abort(); }              // ignore the answer to an older search
    controller = new AbortController();

    setStatus('Searching...');

    fetch(endpoint + '?q=' + encodeURIComponent(text), {
      method: 'GET',
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin',                        // send the session cookie
      signal: controller.signal
    })
      .then(function (response) {
        // Read the JSON even for error codes: the server explains what went wrong
        return response.json().then(function (data) {
          return { ok: response.ok, status: response.status, data: data };
        });
      })
      .then(function (result) {
        if (result.ok && result.data.success) {
          showResults(result.data);
        } else if (result.status === 401) {
          clearResults();
          setStatus('Your session has ended. Please log in again.');
        } else {
          clearResults();
          setStatus(result.data.message || 'The search could not be completed.');
        }
      })
      .catch(function (error) {
        if (error.name === 'AbortError') { return; }     // not a real error
        clearResults();
        setStatus('The search could not be completed. Check your connection and try again.');
      });
  }

  input.addEventListener('input', function () {
    clearTimeout(timer);
    var text = input.value.trim();

    if (text === '') {                                   // empty box: reset
      if (controller) { controller.abort(); }
      clearResults();
      setStatus('');
      return;
    }
    // Wait 300 ms after the last key press so we do not call the server on every letter
    timer = setTimeout(function () { search(text); }, 300);
  });
})();