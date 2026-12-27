/* Twisted Aluminum – small site behaviour: close the phone menu after a tap. */
(function () {
  'use strict';
  var m = document.querySelector('.ta-menu');
  if (!m) return;
  m.addEventListener('click', function (e) { if (e.target.tagName === 'A') m.removeAttribute('open'); });
  var mq = window.matchMedia('(min-width: 1101px)');
  function wide() { if (mq.matches) m.setAttribute('open', ''); }
  wide(); if (mq.addEventListener) mq.addEventListener('change', wide);
})();
/* Before/after slider for feature articles */
document.addEventListener('input',function(e){var t=e.target;if(!t.matches||!t.matches('.ts-ba input'))return;var b=t.closest('.ts-ba'),v=t.value;b.querySelector('.ts-ba-after').style.clipPath='inset(0 0 0 '+v+'%)';b.querySelector('.ts-ba-line').style.left=v+'%';});
