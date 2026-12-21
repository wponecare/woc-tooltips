(function(){
  'use strict';
  var activeTrigger=null, box=null, closeTimer=null;
  var canHover=window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var cfg=window.WPOCTooltips||{};
  var openBehavior=cfg.openBehavior==='click'?'click':'hover';

  function ensureBox(){
    if(box) return box;
    box=document.createElement('div');
    box.className='wpoc-tooltip-box';
    box.setAttribute('role','tooltip');
    box.id='wpoc-tooltip-live';
    box.innerHTML='<strong class="wpoc-tooltip-title"></strong><div class="wpoc-tooltip-content"></div>'+(cfg.arrow?'<span class="wpoc-tooltip-arrow" aria-hidden="true"></span>':'');
    document.body.appendChild(box);
    if(openBehavior==='hover'){
      box.addEventListener('mouseenter',cancelClose);
      box.addEventListener('mouseleave',function(){ if(canHover) scheduleClose(); });
    }
    return box;
  }
  function cancelClose(){ if(closeTimer){clearTimeout(closeTimer);closeTimer=null;} }
  function scheduleClose(){ cancelClose(); closeTimer=setTimeout(close,100); }
  function close(){
    cancelClose();
    if(activeTrigger){activeTrigger.setAttribute('aria-expanded','false');activeTrigger.removeAttribute('aria-describedby');}
    if(box){box.classList.remove('is-open');}
    activeTrigger=null;
  }
  function open(trigger){
    cancelClose();
    if(activeTrigger && activeTrigger!==trigger) close();
    var b=ensureBox();
    b.querySelector('.wpoc-tooltip-title').textContent=trigger.getAttribute('data-tooltip-title')||trigger.textContent.trim();
    b.querySelector('.wpoc-tooltip-content').innerHTML=trigger.getAttribute('data-tooltip')||'';
    activeTrigger=trigger;
    trigger.setAttribute('aria-expanded','true');
    trigger.setAttribute('aria-describedby',b.id);
    b.classList.add('is-open');
    position(trigger,b);
  }
  function toggle(trigger){ if(activeTrigger===trigger) close(); else open(trigger); }
  function position(trigger,b){
    var r=trigger.getBoundingClientRect(), br=b.getBoundingClientRect(), gap=10, side=cfg.position||'top';
    // Prefer the right side only when the full tooltip fits horizontally.
    if(side==='right' && window.innerWidth-r.right<br.width+gap+10) side='auto';
    if(side==='auto') side=(r.top>=br.height+gap)?'top':'bottom';
    if(side==='top' && r.top<br.height+gap) side='bottom';
    if(side==='bottom' && window.innerHeight-r.bottom<br.height+gap && r.top>=br.height+gap) side='top';
    var top=side==='right'?r.top+r.height/2-br.height/2:(side==='top'?r.top-br.height-gap:r.bottom+gap);
    var left=side==='right'?r.right+gap:r.left+(r.width/2)-(br.width/2);
    left=Math.max(10,Math.min(left,window.innerWidth-br.width-10));
    top=Math.max(8,Math.min(top,window.innerHeight-br.height-8));
    b.style.left=Math.round(left)+'px'; b.style.top=Math.round(top)+'px'; b.setAttribute('data-side',side);
    var arrow=b.querySelector('.wpoc-tooltip-arrow');
    if(arrow){
      arrow.style.left=''; arrow.style.top='';
      var edge=parseFloat(window.getComputedStyle(arrow).borderRightWidth)||7;
      var inset=Math.max(12,edge+2);
      if(side==='right'){
        var centerY=r.top+r.height/2-top;
        arrow.style.top=Math.max(inset,Math.min(centerY,br.height-inset))+'px';
      }else{
        var center=r.left+r.width/2-left;
        arrow.style.left=Math.max(12,Math.min(center,br.width-12))+'px';
      }
    }
  }
  function triggerFrom(e){return e.target.closest && e.target.closest('.wpoc-tooltip-trigger');}

  document.addEventListener('mouseover',function(e){
    if(openBehavior!=='hover' || !canHover) return;
    var t=triggerFrom(e);
    if(t && (!e.relatedTarget || !t.contains(e.relatedTarget))) open(t);
  });
  document.addEventListener('mouseout',function(e){
    if(openBehavior!=='hover' || !canHover) return;
    var t=triggerFrom(e);
    if(t && (!e.relatedTarget || !t.contains(e.relatedTarget)) && (!box || !box.contains(e.relatedTarget))) scheduleClose();
  });
  document.addEventListener('focusin',function(e){
    if(openBehavior!=='hover') return;
    var t=triggerFrom(e); if(t) open(t);
  });
  document.addEventListener('focusout',function(e){
    if(openBehavior!=='hover') return;
    var t=triggerFrom(e); if(t && (!box || !box.contains(e.relatedTarget))) scheduleClose();
  });
  document.addEventListener('click',function(e){
    var t=triggerFrom(e);
    if(t){
      if(openBehavior==='click' || !canHover){
        e.preventDefault();
        toggle(t);
      }
      return;
    }
    if(box && box.contains(e.target)) return;
    close();
  });
  document.addEventListener('keydown',function(e){
    if(e.key==='Escape'){ close(); return; }
    if(openBehavior==='click' && (e.key==='Enter' || e.key===' ')){
      var t=triggerFrom(e);
      if(t){ e.preventDefault(); toggle(t); }
    }
  });
  window.addEventListener('scroll',function(){if(activeTrigger)position(activeTrigger,ensureBox());},{passive:true});
  window.addEventListener('resize',function(){if(activeTrigger)position(activeTrigger,ensureBox());});
})();
