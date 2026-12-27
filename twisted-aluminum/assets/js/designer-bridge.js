/* Twisted Aluminum – links the Wall Designer frame to the customer's account. */
(function () {
  'use strict';
  var C = window.TA_D || {};
  C.approved = String(C.approved) === '1'; C.loggedIn = String(C.loggedIn) === '1'; C.design = parseInt(C.design, 10) || 0;
  var frame = document.getElementById('ta-frame');
  if (!frame) return;
  var msg = document.getElementById('ta-dmsg');
  var titleEl = document.getElementById('ta-dtitle');
  var current = { id: C.design || 0, title: '' };

  function say(t, bad) { msg.textContent = t || ''; msg.className = 'ta-dbar-msg' + (bad ? ' bad' : ''); }
  function win() { try { return frame.contentWindow; } catch (e) { return null; } }
  function designText() {
    var w = win();
    if (!w || typeof w.designJSON !== 'function') throw new Error('The designer is still loading.');
    return w.designJSON();
  }
  function api(path, method, body) {
    return fetch(C.rest + path, {
      method: method || 'GET',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce },
      body: body ? JSON.stringify(body) : undefined
    }).then(function (r) {
      return r.json().then(function (j) { if (!r.ok) throw new Error(j && j.message ? j.message : 'Something went wrong.'); return j; });
    });
  }
  function setCurrent(item) {
    current = { id: item.id, title: item.title };
    titleEl.textContent = item.title;
    var u = new URL(location.href); u.searchParams.set('design', item.id); history.replaceState(null, '', u);
  }

  /* Size the frame to the designer's content, so the page scrolls as one. */
  function fit() {
    var w = win(); if (!w || !w.document || !w.document.documentElement) return;
    var h = Math.max(w.document.documentElement.scrollHeight, w.document.body ? w.document.body.scrollHeight : 0);
    if (h && Math.abs(frame.offsetHeight - h) > 4) frame.style.height = h + 'px';
  }

  frame.addEventListener('load', function () {
    var w = win(); if (!w) return;
    // Inside the site, the designer's own "send by email" box is replaced by the toolbar.
    try {
      var st = w.document.createElement('style');
      st.textContent = 'body{background:transparent}';
      w.document.head.appendChild(st);
      var heads = w.document.querySelectorAll('h2');
      for (var i = 0; i < heads.length; i++) {
        if (/Send for quotation/i.test(heads[i].textContent)) {
          var note = w.document.createElement('p');
          note.style.cssText = 'background:#fff4ec;border:1px solid #f0c9ad;border-radius:8px;padding:10px 12px;margin:0 0 12px;color:#5c2d10;font-size:14px';
          note.textContent = 'On twistedaluminum.com you can also use the toolbar above the designer: save this design to your account or send it straight to us for a quote.';
          heads[i].parentNode.insertBefore(note, heads[i].nextSibling);
        }
      }
    } catch (e) {}
    fit();
    if ('ResizeObserver' in window) { try { new w.ResizeObserver(fit).observe(w.document.body); } catch (e) {} }
    setInterval(fit, 1500);

    if (current.id && C.approved) {
      say('Opening your design…');
      api('designs/' + current.id).then(function (item) {
        w.loadDesignText(item.json, 'd');
        setCurrent(item); say('');
        setTimeout(fit, 300);
      }).catch(function (e) { say(e.message, true); current.id = 0; });
    } else {
      // A design handed over in this browser tab (e.g. from the quote page) can be reopened.
      try {
        var held = sessionStorage.getItem('ta_design_open');
        if (held) { sessionStorage.removeItem('ta_design_open'); w.loadDesignText(held, 'd'); }
      } catch (e) {}
    }
  });

  function save(asNew) {
    var text;
    try { text = designText(); } catch (e) { say(e.message, true); return Promise.reject(e); }
    var proj = ''; try { proj = JSON.parse(text).project || ''; } catch (e) {}
    if (current.id && !asNew) {
      say('Saving…');
      return api('designs/' + current.id, 'PUT', { json: text }).then(function (item) { setCurrent(item); say('Saved.'); return item; })
        .catch(function (e) { say(e.message, true); throw e; });
    }
    var name = window.prompt('Name this design', asNew && current.title ? current.title + ' (copy)' : (proj || 'My twisted fin wall'));
    if (name === null) return Promise.reject(new Error('cancelled'));
    say('Saving…');
    return api('designs', 'POST', { title: name, json: text }).then(function (item) { setCurrent(item); say('Saved to My designs.'); return item; })
      .catch(function (e) { say(e.message, true); throw e; });
  }

  var bSave = document.getElementById('ta-save');
  var bSaveAs = document.getElementById('ta-saveas');
  var bQuote = document.getElementById('ta-quote');
  if (bSave) bSave.addEventListener('click', function () { save(false).catch(function () {}); });
  if (bSaveAs) bSaveAs.addEventListener('click', function () { save(true).catch(function () {}); });
  if (bQuote) bQuote.addEventListener('click', function () {
    if (C.approved) {
      save(false).then(function (item) { location.href = C.quote + (C.quote.indexOf('?') < 0 ? '?' : '&') + 'design=' + item.id; }).catch(function () {});
      return;
    }
    try { sessionStorage.setItem('ta_design_code', designText()); } catch (e) { say(e.message, true); return; }
    location.href = C.quote;
  });
})();
