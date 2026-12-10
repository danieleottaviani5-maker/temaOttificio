(function(){
  /* Hero ottotipo */
  var fine=window.matchMedia&&matchMedia('(hover:hover) and (pointer:fine)').matches;
  document.querySelectorAll('.iride-hero').forEach(function(hero){
    var px,py,pending=false;
    function lens(x,y){
      var s=innerWidth<720?.607:1;
      var g=function(cx){return 'radial-gradient(ellipse '+100*s+'px '+82*s+'px at '+cx+'px '+y+'px,#000 98%,transparent 100%)';};
      hero.style.setProperty('--x',x+'px');hero.style.setProperty('--y',y+'px');
      hero.style.setProperty('--m',g(x-150*s)+','+g(x+150*s));
    }
    requestAnimationFrame(function(){lens(innerWidth*.62,hero.offsetHeight*.42);hero.classList.add('ready');});
    /* la lente segue il mouse solo su desktop: su touch resta ferma (niente repaint) */
    if(!fine)return;
    hero.addEventListener('pointermove',function(e){
      var r=hero.getBoundingClientRect();px=e.clientX-r.left;py=e.clientY-r.top;
      if(pending)return;pending=true;
      requestAnimationFrame(function(){pending=false;lens(px,py);});
    },{passive:true});
  });
  /* Filtri: applica automaticamente su desktop */
  var ff=document.querySelector('.iride-filters form');
  if(ff&&fine)ff.addEventListener('change',function(){ff.submit();});
  /* Menu mobile */
  var t=document.querySelector('.menu-toggle'),n=document.querySelector('.main-nav');
  if(t&&n){
    var shut=function(){n.classList.remove('open');t.setAttribute('aria-expanded','false');};
    t.addEventListener('click',function(e){
      e.stopPropagation();
      if(!n.classList.contains('open')){
        var h=t.closest('header')||t,b=Math.max(0,Math.round(h.getBoundingClientRect().bottom));
        n.style.top=b+'px';n.style.maxHeight='calc(100vh - '+b+'px)';
      }
      var o=n.classList.toggle('open');t.setAttribute('aria-expanded',o);
    });
    n.addEventListener('click',function(e){if(e.target.closest('a'))shut();});
    document.addEventListener('click',function(e){if(!n.contains(e.target))shut();});
    var w=innerWidth;addEventListener('resize',function(){if(innerWidth!==w){w=innerWidth;shut();}});
  }
  /* Carrello laterale */
  var cart=document.querySelector('.side-cart'),ov=document.querySelector('.cart-overlay');
  function open(){if(cart){cart.classList.add('open');ov.classList.add('open');}}
  function close(){if(cart){cart.classList.remove('open');ov.classList.remove('open');}}
  document.addEventListener('click',function(e){
    if(e.target.closest('.js-open-cart')){e.preventDefault();open();}
    if(e.target.closest('.side-cart-close')||e.target===ov)close();
  });
  document.addEventListener('keydown',function(e){if(e.key==='Escape')close();});
  /* Barra acquisto mobile: compare quando il pulsante originale esce dallo schermo */
  var bar=document.querySelector('.iride-buybar'),form=document.querySelector('form.cart');
  if(bar&&form&&'IntersectionObserver' in window){
    var orig=form.querySelector('.single_add_to_cart_button')||form;
    new IntersectionObserver(function(en){bar.classList.toggle('show',!en[0].isIntersecting&&en[0].boundingClientRect.top<0);}).observe(orig);
    bar.querySelector('.js-buybar').addEventListener('click',function(){
      var b=form.querySelector('.single_add_to_cart_button');
      if(b&&!b.disabled&&!b.classList.contains('disabled'))b.click();else form.scrollIntoView({behavior:'smooth',block:'center'});
    });
  }
  if(window.jQuery)jQuery(document.body).on('added_to_cart',open);
})();
