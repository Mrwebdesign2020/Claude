const { chromium, devices } = require('playwright');
const TID='210031935831', B='https://www.head-boards.nl', SS='/home/user/Claude/head-boards/screenshots-ronde-1/';
const res=[]; const log=(k,ok,info)=>{res.push({k,ok,info});console.log((ok?'PASS ':'FAIL ')+k+' :: '+JSON.stringify(info));};
const path=u=>u.replace(B,'').split('?')[0];
async function ctxFor(browser, mobile){
  const ctx=await browser.newContext(mobile?{...devices['iPhone 13']}:{viewport:{width:1440,height:900}});
  const p=await ctx.newPage(); await p.goto(`https://hoofdbord.myshopify.com/?preview_theme_id=${TID}`,{waitUntil:'domcontentloaded'});
  return [ctx,p];
}
async function go(p,u){ await p.goto(B+u+(u.includes('?')?'&':'?')+'preview_theme_id='+TID,{waitUntil:'domcontentloaded',timeout:60000}); await p.waitForTimeout(1500);
  const tid=await p.evaluate(()=>window.Shopify&&Shopify.theme&&Shopify.theme.id); return tid; }
async function scrollAll(p){ await p.evaluate(async()=>{for(let y=0;y<document.body.scrollHeight;y+=500){window.scrollTo(0,y);await new Promise(r=>setTimeout(r,120));} window.scrollTo(0,0);}); await p.waitForTimeout(800); }
(async()=>{
  const browser=await chromium.launch();
  for (const mobile of [false,true]) {
    const tag=mobile?'mobiel':'desktop'; const [ctx,p]=await ctxFor(browser,mobile);
    // 1 blog overview
    let tid=await go(p,'/blogs/blogs');
    const crumbs=await p.$$eval('.hbproj__crumbs .hbproj__crumb',e=>e.map(x=>x.textContent.trim()));
    const tagged=await p.$$eval('a[href*="/tagged/"]',e=>e.map(x=>x.getAttribute('href')));
    log(`[${tag}] blogs/blogs breadcrumb Home>Blog, geen tabs`, JSON.stringify(crumbs)==='["Home","Blog"]' && tagged.length===0 && tid==TID, {tid,crumbs,tagged});
    await scrollAll(p); await p.screenshot({path:SS+`blog-overzicht-na-${tag}.png`,fullPage:true});
    // 2 projecten tabs
    await go(p,'/blogs/projecten');
    const tabs=await p.$$eval('a[href*="/blogs/projecten/tagged/"]',e=>e.map(x=>[x.textContent.trim(),x.getAttribute('href')]));
    log(`[${tag}] blogs/projecten tabs`, tabs.some(t=>/eetkamerbanken/i.test(t[1])), {tabs});
    const et=await p.$('a[href*="/blogs/projecten/tagged/eetkamerbanken"]');
    if(et){ await et.scrollIntoViewIfNeeded(); await Promise.all([p.waitForURL(/tagged\/eetkamerbanken/,{timeout:30000}).catch(()=>{}), et.click()]); await p.waitForTimeout(1500);
      const cards=await p.$$eval('a[href^="/blogs/projecten/"]:not([href*="tagged"])',e=>[...new Set(e.map(x=>x.getAttribute('href').split('?')[0]))]);
      log(`[${tag}] klik tab Eetkamerbanken -> gefilterde projecten`, /tagged\/eetkamerbanken/.test(p.url()) && cards.length>0, {url:path(p.url()),cards});
      await scrollAll(p); await p.screenshot({path:SS+`projecten-eetkamerbanken-${tag}.png`,fullPage:true}); }
    await go(p,'/blogs/projecten'); await scrollAll(p); await p.screenshot({path:SS+`projecten-overzicht-na-${tag}.png`,fullPage:true});
    // 3 partners get inspired
    await go(p,'/pages/partners');
    const gi=p.locator('a',{hasText:/get inspired/i}).first();
    const giHref=await gi.getAttribute('href').catch(()=>null);
    if(giHref){ await gi.scrollIntoViewIfNeeded(); await Promise.all([p.waitForURL(/\/blogs\/projecten/,{timeout:30000}).catch(()=>{}), gi.click()]); await p.waitForTimeout(1500);
      const buy=await p.$$('form[action*="/cart/add"], button[name="add"]');
      log(`[${tag}] partners > Get inspired -> /blogs/projecten (geen product)`, path(p.url())==='/blogs/projecten' && buy.length===0, {href:giHref,url:path(p.url()),koopknoppen:buy.length}); }
    else log(`[${tag}] partners > Get inspired`, false, 'knop niet gevonden');
    await go(p,'/pages/partners'); await scrollAll(p); await p.screenshot({path:SS+`partners-${tag}.png`,fullPage:true});
    // 4 menu + footer links
    const menuProj=await p.$$eval('header a, #menu-drawer a, .menu-drawer a',e=>e.filter(x=>/onze projecten/i.test(x.textContent)).map(x=>x.getAttribute('href')));
    const footProj=await p.$$eval('footer a',e=>e.filter(x=>/onze projecten|influencers/i.test(x.textContent)).map(x=>[x.textContent.trim(),x.getAttribute('href')]));
    log(`[${tag}] header 'Onze projecten'`, menuProj.length>0 && menuProj.every(h=>h.split('?')[0]==='/blogs/projecten'), {menuProj});
    log(`[${tag}] footer Onze projecten + Influencers`, footProj.length>=2 && footProj.every(([t,h])=>/projecten/i.test(t)?h==='/blogs/projecten':h==='/pages/influencers'), {footProj});
    if(!mobile){ // click header Get inspired/Onze projecten
      const a=p.locator('header a',{hasText:/onze projecten/i}).first();
      try{ await p.locator('header').getByText(/over ons/i).first().hover(); await p.waitForTimeout(600);
        await Promise.all([p.waitForURL(/\/blogs\/projecten/,{timeout:20000}), a.click({timeout:8000})]);
        log(`[${tag}] klik header Over ons > Onze projecten`, path(p.url())==='/blogs/projecten', {url:path(p.url())}); }
      catch(e){ log(`[${tag}] klik header Over ons > Onze projecten`, false, String(e).slice(0,150)); }
    }
    // 5 slider Bekijken on project pages
    for (const pg of ['/','/pages/hoofdborden','/pages/bedden','/pages/matrassen','/pages/eetkamerbanken','/pages/slaapkamer','/pages/samenwerken','/pages/hotellerie','/pages/influencers','/pages/onze-werkwijze']) {
      await go(p,pg);
      const slides=await p.$$eval('.hb-slider__swiper a[href]',e=>e.map(x=>x.getAttribute('href').split('?')[0]));
      const btns=await p.$$eval('.hb-slider__btn',e=>e.map(x=>x.getAttribute('href').split('?')[0]));
      const allProj=slides.length>0 && slides.every(h=>/^\/blogs\/projecten\/[^/]+$/.test(h));
      let clicked=null;
      if(slides.length){ const first=p.locator('.hb-slider__swiper a[href]').first(); await first.scrollIntoViewIfNeeded(); await p.waitForTimeout(500);
        try{ await Promise.all([p.waitForURL(/\/blogs\/projecten\/[^/?]+/,{timeout:20000}), first.click({timeout:8000,force:true})]); await p.waitForTimeout(1000);
          const buy=await p.$$('form[action*="/cart/add"]'); const crumb=await p.$$eval('.hbproj__crumb, nav[aria-label="Breadcrumb"] *',e=>e.map(x=>x.textContent.trim()).filter(Boolean).slice(0,6)).catch(()=>[]);
          clicked={url:path(p.url()),koop:buy.length,crumb}; }catch(e){ clicked={err:String(e).slice(0,120)}; } }
      log(`[${tag}] slider ${pg}: slides -> los project, klik`, allProj && clicked && clicked.url && clicked.koop===0, {n:slides.length,voorbeeld:slides.slice(0,2),alleProjectenKnop:btns,clicked});
      if(pg!=='/'){ await go(p,pg); await scrollAll(p); await p.screenshot({path:SS+`${pg.split('/').pop()}-${tag}.png`,fullPage:true}); }
      else { await go(p,'/'); await scrollAll(p); await p.screenshot({path:SS+`home-${tag}.png`,fullPage:true}); }
    }
    // 6 influencers redirect
    await p.goto(B+'/pages/ambassadeurs?preview_theme_id='+TID,{waitUntil:'domcontentloaded'}); await p.waitForTimeout(1000);
    const h1=await p.$$eval('h1',e=>e.map(x=>x.textContent.trim()));
    log(`[${tag}] /pages/ambassadeurs -> /pages/influencers`, path(p.url())==='/pages/influencers', {url:path(p.url()),title:await p.title(),h1});
    await ctx.close();
  }
  await browser.close();
  require('fs').writeFileSync('click-results.json',JSON.stringify(res,null,1));
  console.log('TOTAL',res.length,'FAIL',res.filter(r=>!r.ok).length);
})();
