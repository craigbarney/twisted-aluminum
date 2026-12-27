/* Twisted Aluminum – quote form: take over a design from the designer, show the chosen file. */
(function () {
  'use strict';
  var code = document.getElementById('ta-design-code');
  try {
    var held = sessionStorage.getItem('ta_design_code');
    if (held && code && !code.value) { code.value = held; sessionStorage.removeItem('ta_design_code'); }
  } catch (e) {}
  var pick = document.getElementById('ta-design-pick');
  var attach = document.getElementById('ta-attach');
  function sync() { if (pick && attach) attach.style.display = pick.value !== '0' ? 'none' : ''; }
  if (pick) { pick.addEventListener('change', sync); sync(); }
  var file = document.querySelector('.ta-drop input[type=file]');
  if (file) file.addEventListener('change', function () {
    var span = file.parentNode.querySelector('span');
    if (span && file.files[0]) span.textContent = 'Attached: ' + file.files[0].name;
  });
})();
