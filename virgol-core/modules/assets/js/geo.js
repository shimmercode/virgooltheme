/* VIRGOL geo runtime: city select narrowed by province (checkout/shop). */
(function(){'use strict';
var cfg=window.VirgolGeo||{};
function boot(){
var stateField=document.querySelector('#billing_state,#shipping_state,#virgol-state');
var cityField=document.querySelector('#billing_city,#shipping_city,#virgol-city');
if(!stateField||!cityField||cityField.tagName!=='SELECT'){return;}
function sync(){
var province=stateField.value||stateField.options[stateField.selectedIndex]?.text||'';
fetch(cfg.restRoot+'/geo/cities?province='+encodeURIComponent(province))
.then(function(r){return r.ok?r.json():null;})
.then(function(data){
if(!data||!data.cities){return;}
var current=cityField.value;
cityField.innerHTML='';
var blank=document.createElement('option');blank.value='';blank.textContent='انتخاب شهر';cityField.appendChild(blank);
data.cities.forEach(function(city){var o=document.createElement('option');o.value=city;o.textContent=city;cityField.appendChild(o);});
if(data.cities.indexOf(current)>=0){cityField.value=current;}
}).catch(function(){});
}
stateField.addEventListener('change',sync);
if(stateField.value){sync();}
}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',boot);}else{boot();}
})();
