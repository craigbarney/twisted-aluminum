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
/* Span checker (technical guide) */
(function(){document.querySelectorAll('[data-ta-span]').forEach(function(box){var D;try{D=JSON.parse(box.getAttribute('data-ta-span'));}catch(e){return;}
var q=function(k){return box.querySelector('[data-k="'+k+'"]');},out=box.querySelector('.ts-span-out'),E=69600,SIG=104,lastU='kpa';
function run(){var u=q('u').value,p=parseFloat(q('p').value)||0,f=parseFloat(q('f').value)||0;
if(u!==lastU){if(u==='psf'){p=p*20.885;f=f*3.2808;}else{p=p/20.885;f=f/3.2808;}q('p').value=(u==='psf'?Math.round(p):Math.round(p*100)/100);q('f').value=Math.round(f*10)/10;lastU=u;}
q('fu').textContent=u==='psf'?'ft':'m';var pk=u==='psf'?p/20.885:p,fm=u==='psf'?f/3.2808:f,k=parseFloat(q('d').value);if(pk<=0||fm<=0){out.innerHTML='';return;}
var rows=D.map(function(d){var w=pk/1000*d.w,Ls=Math.sqrt(8*SIG*d.S/w),Ld=Math.cbrt(384*E*d.I/(5*w*k)),L=Math.min(Ls,Ld);return{d:d,L:L/1000,gov:Ld<Ls?'deflection':'stress'};});
var mx=Math.max(2.2*fm,Math.max.apply(null,rows.map(function(r){return r.L;})))*1.05;
var fmt=function(m){return u==='psf'?(m*3.2808).toFixed(1)+' ft ('+m.toFixed(1)+' m)':m.toFixed(1)+' m ('+(m*3.2808).toFixed(1)+' ft)';};
var h='<div class="ts-span-row ts-span-h"><span>Profile</span><span>Indicative max span</span><span></span><span>Covers</span></div>';
rows.forEach(function(r){var c=r.L>=2*fm?['Double height','ok2']:(r.L>=fm?['Floor to floor','ok1']:['Needs mid support','no']);
h+='<div class="ts-span-row"><span><b>'+r.d.n+'</b></span><span class="ts-span-bar"><i style="width:'+(r.L/mx*100).toFixed(1)+'%"></i><em style="left:'+(fm/mx*100).toFixed(1)+'%"></em><em style="left:'+(2*fm/mx*100).toFixed(1)+'%"></em></span><span>'+fmt(r.L)+'<small>'+r.gov+' governs</small></span><span class="ts-span-c '+c[1]+'">'+c[0]+'</span></div>';});
h+='<div class="ts-span-key"><em></em> one floor &nbsp; <em></em> two floors</div>';out.innerHTML=h;}
box.addEventListener('input',run);box.addEventListener('change',run);run();});})();
