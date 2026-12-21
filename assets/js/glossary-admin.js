(function($){
'use strict';
const form=document.getElementById('woc-glossary-settings'),preview=document.getElementById('woc-g-preview');
if(!form||!preview)return;
const fields=[...form.querySelectorAll('[data-woc-color]')], typography=[...form.querySelectorAll('[data-woc-typography]')],radius=document.getElementById('woc-g-search-radius');
const preset=document.getElementById('woc-g-preset'),saved=document.getElementById('woc-g-preset-saved');
const validColor=value=>/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(value);
function refresh(){
 fields.forEach(f=>preview.style.setProperty('--woc-g-'+f.dataset.wocColor,validColor(f.value)?f.value:f.dataset.default));
 preview.style.setProperty('--woc-g-search-radius',Math.max(0,Math.min(40,Number(radius.value)||0))+'px');
 typography.forEach(f=>{const key='--woc-g-'+f.dataset.wocTypography; if(f.value===''||!Number.isFinite(Number(f.value))){preview.style.removeProperty(key);return;} preview.style.setProperty(key,Math.max(Number(f.min),Math.min(Number(f.max),Number(f.value)))+f.dataset.unit);});
}
fields.forEach(f=>{ $(f).wpColorPicker({change:function(){setTimeout(refresh,0);},clear:function(){setTimeout(refresh,0);}}); f.addEventListener('input',refresh); f.addEventListener('change',refresh); });
function setColor(f,value){$(f).wpColorPicker('color',value); f.value=value;}
[radius,...typography].forEach(f=>{f.addEventListener('input',refresh);f.addEventListener('change',refresh);});
function setTypography(values){typography.forEach((f,i)=>f.value=values[i]);}
document.getElementById('woc-g-reset').addEventListener('click',()=>{fields.forEach(f=>setColor(f,f.dataset.default));radius.value=8;setTypography(['','','']);preset.value='default';saved.value='default';refresh();});
const palettes={light:['#ffffff','#334155','#cbd5e1','#e2e8f0','#0f172a','#2563eb','#ffffff','#f1f5f9','#64748b','#2563eb','#1d4ed8','#ffffff','#e2e8f0','#0f172a','#334155'],dark:['#1e293b','#f1f5f9','#475569','#334155','#ffffff','#2563eb','#ffffff','#334155','#94a3b8','#93c5fd','#93c5fd','#1e293b','#475569','#ffffff','#e2e8f0'],electric:['#141622','#e2e8f0','#353049','#312344','#ffffff','#7e22ce','#ffffff','#1e2030','#a1a1aa','#22d3ee','#67e8f9','#141622','#353049','#c084fc','#e2e8f0'],minimal:['#ffffff','#27272a','#d4d4d8','#f4f4f5','#18181b','#27272a','#ffffff','#f4f4f5','#71717a','#52525b','#18181b','#ffffff','#e4e4e7','#18181b','#27272a'],corporate:['#123455','#ffffff','#345675','#234b71','#ffffff','#1d4ed8','#ffffff','#e2e8f0','#475569','#2563eb','#123455','#f8fafc','#cbd5e1','#123455','#334155'],soft:['#f5f3ff','#4c1d95','#c4b5fd','#ede9fe','#4c1d95','#6d28d9','#ffffff','#f3f4f6','#64748b','#7c3aed','#6d28d9','#faf5ff','#ddd6fe','#4c1d95','#4c1d95']};
const keys=['nav-bg','nav-text','nav-border','hover-bg','hover-text','active-bg','active-text','disabled-bg','disabled-text','focus','section','card-bg','card-border','term','definition'];
const typePresets={light:[18,16,1.6],dark:[18,16,1.6],electric:[18,16,1.6],minimal:[17,15,1.5],corporate:[18,16,1.6],soft:[18,16,1.7]};
document.getElementById('woc-g-apply').addEventListener('click',()=>{const choice=preset.value;if(choice==='default'){document.getElementById('woc-g-reset').click();return;}if(!Object.prototype.hasOwnProperty.call(palettes,choice))return;saved.value=choice;const p=palettes[choice],values=Object.fromEntries(keys.map((k,i)=>[k,p[i]]));Object.assign(values,{'search-bg':p[0],'search-text':p[1],'search-placeholder':p[1],'search-border':p[2],'search-focus-border':p[9],'search-focus-outline':p[9]});fields.forEach(f=>{if(values[f.dataset.wocColor])setColor(f,values[f.dataset.wocColor]);});radius.value=choice==='soft'?18:choice==='minimal'?3:8;setTypography(typePresets[choice]);refresh();});refresh();
})(jQuery);
