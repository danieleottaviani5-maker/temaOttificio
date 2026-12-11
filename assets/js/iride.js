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
    function move(e){
      var r=hero.getBoundingClientRect();px=e.clientX-r.left;py=e.clientY-r.top;
      if(pending)return;pending=true;
      requestAnimationFrame(function(){pending=false;lens(px,py);});
    }
    hero.addEventListener('pointermove',function(e){if(e.pointerType==='touch')touched=Date.now();move(e);},{passive:true});
    /* su touch: leggero movimento automatico, che si ferma mentre l'utente trascina */
    if(fine||!('IntersectionObserver' in window)||(window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches))return;
    var visible=false,touched=0,last=0;
    function auto(t){
      if(!visible)return;
      if(t-last>33&&Date.now()-touched>2500){last=t;var w=hero.clientWidth,h=hero.clientHeight;lens(w*(.5+.28*Math.sin(t/1500)),h*(.42+.1*Math.sin(t/2100)));}
      requestAnimationFrame(auto);
    }
    new IntersectionObserver(function(en){var v=en[0].isIntersecting;if(v&&!visible){visible=true;requestAnimationFrame(auto);}else if(!v)visible=false;}).observe(hero);
  });
  /* Caricamento automatico dei prodotti scorrendo la pagina */
  function scroller(anchor,load){
    var s=document.createElement('div'),busy=false,done=false,tick=false;
    s.className='iride-sentinel';s.style.minHeight='1px';anchor.parentNode.insertBefore(s,anchor.nextSibling);
    function check(){
      tick=false;
      if(busy||done||!s.parentNode)return;
      if(s.getBoundingClientRect().top>innerHeight+700)return;
      busy=true;s.classList.add('loading');
      load().then(function(more){done=!more;}).catch(function(){done=true;}).then(function(){
        busy=false;s.classList.remove('loading');
        if(done){s.remove();}else{setTimeout(check,50);}
      });
    }
    function sched(){if(!tick){tick=true;requestAnimationFrame(check);}}
    addEventListener('scroll',sched,{passive:true});addEventListener('resize',sched);
    sched();
    return{reset:function(){done=false;if(!s.parentNode)anchor.parentNode.insertBefore(s,anchor.nextSibling);sched();}};
  }
  function pageItems(html){
    var d=new DOMParser().parseFromString(html,'text/html');
    return{items:d.querySelectorAll('ul.products > li'),more:!!d.querySelector('.woocommerce-pagination a.next')};
  }
  var canScroll=true;
  /* shop e categorie: l'indirizzo della pagina successiva arriva dal server */
  if(window.irideShopInfinite&&window.irideShopInfinite.next){
    var sl=document.querySelector('ul.products'),pg=document.querySelector('.woocommerce-pagination'),nurl=window.irideShopInfinite.next;
    if(sl&&!sl.closest('.iride-grid')){
      if(pg)pg.style.display='none';
      scroller(sl,function(){
        return fetch(nurl).then(function(r){return r.text();}).then(function(t){
          var m=t.match(/irideShopInfinite=\{"next":"([^"]*)"/);
          pageItems(t).items.forEach(function(li){sl.appendChild(document.importNode(li,true));});
          nurl=m&&m[1]?JSON.parse('"'+m[1]+'"'):'';
          return !!nurl;
        });
      });
    }
  }
  /* griglie di homepage e blocchi: pagine successive via AJAX */
  document.querySelectorAll('.iride-grid').forEach(function(grid){
    var st=grid._st={page:1,cat:''},sc=null;
    function url(cat,page){return window.irideAjax+'?action=iride_products&cat='+encodeURIComponent(cat)+'&page='+page+'&limit='+(grid.dataset.limit||12)+'&cols='+(grid.dataset.cols||4);}
    if(canScroll&&grid.hasAttribute('data-infinite')&&window.irideAjax){
      sc=grid._sc=scroller(grid,function(){
        st.page++;
        return fetch(url(st.cat,st.page)).then(function(r){return r.json();}).then(function(j){
          if(!j||!j.success)return false;
          var p=pageItems(j.data.html),ul=grid.querySelector('ul.products');
          if(!ul||!p.items.length)return false;
          p.items.forEach(function(li){ul.appendChild(document.importNode(li,true));});
          return p.more;
        });
      });
    }
    grid._url=url;
  });
  /* Filtri per categoria: ricarica la griglia via AJAX (homepage e blocchi prodotti) */
  document.querySelectorAll('.iride-collection-filter').forEach(function(bar){
    var scope=bar.closest('.section')||bar.parentNode,grid=scope.querySelector('.iride-grid');
    if(!grid||!window.irideAjax)return;
    bar.addEventListener('change',function(e){
      var sel=e.target.closest('select');if(!sel)return;
      var vals=[];
      bar.querySelectorAll('select').forEach(function(x){x.closest('.iride-fselect').classList.toggle('on',!!x.value);if(x.value)vals.push(x.value);});
      var f=vals.join(',');
      grid.style.opacity='.35';grid.style.pointerEvents='none';
      fetch(grid._url(f,1))
        .then(function(r){return r.json();})
        .then(function(j){grid.innerHTML=j&&j.success&&j.data.html?j.data.html:'<p class="iride-empty">Nessun prodotto in questa categoria.</p>';})
        .catch(function(){grid.innerHTML='<p class="iride-empty">Errore di caricamento.</p>';})
        .then(function(){grid.style.opacity='';grid.style.pointerEvents='';grid._st.cat=f;grid._st.page=1;if(grid._sc)grid._sc.reset();});
    });
  });
  /* Filtri categoria nello shop: le tendine si combinano (es. Occhiali da vista + Donna) */
  document.addEventListener('change',function(e){
    var s=e.target.closest('.iride-fgroups[data-mode="links"] select');
    if(!s)return;
    var bar=s.closest('.iride-fgroups'),q=new URLSearchParams(location.search),base=bar.dataset.base;
    ['fcat[]','paged','product-page'].forEach(function(k){q.delete(k);});
    bar.querySelectorAll('select').forEach(function(x){if(x.value)q.append('fcat[]',x.value);});
    var qs=q.toString();
    location.href=base+(qs?(base.indexOf('?')<0?'?':'&')+qs:'');
  });
  /* Filtri: applica automaticamente su desktop */
  var ff=document.querySelector('.iride-filters form');
  if(ff&&fine)ff.addEventListener('change',function(){ff.submit();});
  /* Menu mobile */
  var t=document.querySelector('.menu-toggle'),n=document.querySelector('.main-nav');
  if(t&&n&&!document.body.classList.contains('elementor-editor-active')){
    var mq=matchMedia('(max-width:860px)'),home=document.createComment('nav'),ov=document.createElement('div'),x=document.createElement('button');
    ov.className='nav-overlay';x.className='nav-close';x.type='button';x.setAttribute('aria-label','Chiudi menu');x.innerHTML='&times;';
    n.parentNode.insertBefore(home,n);
    var shut=function(){n.classList.remove('open');ov.classList.remove('open');t.setAttribute('aria-expanded','false');};
    /* su mobile il menu vive nel body (cassetto fisso, mai tagliato dai contenitori) */
    var place=function(){
      if(mq.matches){document.body.appendChild(ov);document.body.appendChild(n);n.insertBefore(x,n.firstChild);}
      else{shut();home.parentNode.insertBefore(n,home.nextSibling);x.remove();ov.remove();}
    };
    place();mq.addEventListener('change',place);
    t.addEventListener('click',function(){var o=!n.classList.contains('open');n.classList.toggle('open',o);ov.classList.toggle('open',o);t.setAttribute('aria-expanded',o);});
    n.addEventListener('click',function(e){if(e.target.closest('a'))shut();});
    x.addEventListener('click',shut);ov.addEventListener('click',shut);
    document.addEventListener('keydown',function(e){if(e.key==='Escape')shut();});
  }
  /* Carrello laterale */
  var cart=document.querySelector('.side-cart'),ov=document.querySelector('.cart-overlay');
  function open(){if(cart){cart.classList.add('open');ov.classList.add('open');}}
  function close(){if(cart){cart.classList.remove('open');ov.classList.remove('open');}}
  document.addEventListener('click',function(e){
    if(e.target.closest('.js-open-cart')){e.preventDefault();open();}
    if(e.target.closest('.side-cart-close')||e.target===ov)close();
  });
  /* Anteprima rapida prodotto (occhietto) */
  var qv;
  function qvClose(){if(qv){qv.classList.remove('open');document.documentElement.classList.remove('qv-lock');}}
  function qvOpen(id){
    if(!qv){
      qv=document.createElement('div');qv.className='iride-qv';
      qv.innerHTML='<div class="iride-qv-box" role="dialog" aria-modal="true"><button type="button" class="iride-qv-close" aria-label="Chiudi">&times;</button><div class="iride-qv-body"></div></div>';
      document.body.appendChild(qv);
      qv.addEventListener('click',function(e){
        if(e.target===qv||e.target.closest('.iride-qv-close'))qvClose();
        var th=e.target.closest('.iride-qv-thumb');
        if(th){var m=qv.querySelector('.iride-qv-main');m.removeAttribute('srcset');m.src=th.dataset.src;qv.querySelectorAll('.iride-qv-thumb').forEach(function(x){x.classList.toggle('on',x===th);});}
      });
    }
    var body=qv.querySelector('.iride-qv-body');
    body.innerHTML='<p class="iride-qv-load">Caricamento…</p>';
    qv.classList.add('open');document.documentElement.classList.add('qv-lock');
    fetch(window.irideAjax+'?action=iride_quickview&id='+encodeURIComponent(id))
      .then(function(r){return r.json();})
      .then(function(j){body.innerHTML=j&&j.success?j.data.html:'<p class="iride-qv-load">Prodotto non disponibile.</p>';})
      .catch(function(){body.innerHTML='<p class="iride-qv-load">Errore di caricamento.</p>';});
  }
  document.addEventListener('click',function(e){
    var b=e.target.closest('.iride-qv-btn');
    if(b){e.preventDefault();qvOpen(b.dataset.id);}
  });
  document.addEventListener('keydown',function(e){if(e.key==='Escape')qvClose();});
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
  if(window.jQuery)jQuery(document.body).on('added_to_cart',function(){qvClose();open();});
})();
