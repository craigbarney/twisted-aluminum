/* Twisted Aluminum – My designs list. */
(function () {
  'use strict';
  var C = window.TA || {};
  var box = document.getElementById('ta-designs');
  if (!box) return;

  function api(path, method, body) {
    return fetch(C.rest + path, {
      method: method || 'GET', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce },
      body: body ? JSON.stringify(body) : undefined
    }).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j && j.message ? j.message : 'Something went wrong.'); return j; }); });
  }
  function el(tag, attrs, kids) {
    var e = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) { if (k === 'text') e.textContent = attrs[k]; else if (k === 'class') e.className = attrs[k]; else e.setAttribute(k, attrs[k]); });
    (kids || []).forEach(function (c) { if (c) e.appendChild(c); });
    return e;
  }
  function note(t, bad) {
    var n = box.querySelector('.ta-msg'); if (n) n.remove();
    box.insertBefore(el('div', { class: 'ta-msg ' + (bad ? 'ta-msg-err' : 'ta-msg-ok'), role: 'status', text: t }), box.firstChild);
  }
  function act(label, cls, fn) { var b = el('button', { type: 'button', class: 'ta-link' + (cls ? ' ' + cls : ''), text: label }); b.addEventListener('click', fn); return b; }

  function render(list) {
    box.innerHTML = '';
    if (!list.length) {
      box.appendChild(el('div', { class: 'ta-card ta-empty' }, [
        el('p', { text: 'No saved designs yet. Open the Wall Designer and press “Save to my account”.' }),
        el('p', {}, [el('a', { class: 'ta-btn', href: C.designer, text: 'Open the Wall Designer' })])
      ]));
      return;
    }
    var tb = el('tbody');
    list.forEach(function (d) {
      var sub = [d.profile, d.shared_by ? 'Shared by ' + d.shared_by : ''].filter(Boolean).join(' · ');
      var quote = d.quote ? el('span', { class: 'ta-chip', text: d.quote }) : el('a', { href: d.quote_url, text: 'Request a quote' });
      var actions = el('td', { class: 'ta-actions' }, [
        el('a', { href: d.open_url, class: 'ta-strong', text: 'Open' }),
        act('Share', '', function () {
          var to = window.prompt('Share a copy with a colleague – their email address:');
          if (!to) return;
          api('designs/' + d.id + '/share', 'POST', { email: to }).then(function (r) { note(r.message); }).catch(function (e) { note(e.message, true); });
        }),
        act('Copy', '', function () { api('designs/' + d.id + '/duplicate', 'POST').then(load).catch(function (e) { note(e.message, true); }); }),
        act('Rename', '', function () {
          var t = window.prompt('New name', d.title); if (!t) return;
          api('designs/' + d.id, 'PUT', { title: t }).then(load).catch(function (e) { note(e.message, true); });
        }),
        act('Delete', 'ta-danger', function () {
          if (!window.confirm('Delete “' + d.title + '”? This cannot be undone.')) return;
          api('designs/' + d.id, 'DELETE').then(load).catch(function (e) { note(e.message, true); });
        })
      ]);
      tb.appendChild(el('tr', {}, [
        el('td', {}, [el('strong', { text: d.title }), sub ? el('div', { class: 'ta-muted', text: sub }) : null]),
        el('td', { text: d.fins + ' fins · ' + d.types + ' fin type' + (d.types === 1 ? '' : 's') }),
        el('td', { text: d.updated_h }),
        el('td', {}, [quote]),
        actions
      ]));
    });
    var head = el('thead', {}, [el('tr', {}, ['Design', 'Wall', 'Last saved', 'Quote', ''].map(function (h, i) {
      return el('th', { scope: 'col', style: 'width:' + ['32%', '16%', '14%', '14%', '24%'][i], text: h });
    }))]);
    box.appendChild(el('table', { class: 'ta-table' }, [head, tb]));
  }
  function load() { return api('designs').then(render).catch(function (e) { box.innerHTML = ''; note(e.message, true); }); }
  load();
})();
