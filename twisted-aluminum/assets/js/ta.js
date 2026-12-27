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
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('[data-ta-copy]');if(!b)return;var el=document.getElementById(b.getAttribute('data-ta-copy'));if(!el)return;var t=el.innerText;var done=function(){var o=b.textContent;b.textContent='Copied';setTimeout(function(){b.textContent=o;},1800);};if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t).then(done,function(){});}else{var a=document.createElement('textarea');a.value=t;document.body.appendChild(a);a.select();try{document.execCommand('copy');done();}catch(x){}document.body.removeChild(a);}});
