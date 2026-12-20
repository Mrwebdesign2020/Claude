const { chromium } = require('playwright');
const TID='210031935831', B='https://www.head-boards.nl';
(async()=>{
  const b=await chromium.launch(); const p=await (await b.newContext({viewport:{width:1440,height:900}})).newPage();
  await p.goto(`https://hoofdbord.myshopify.com/pages/partners?preview_theme_id=${TID}`,{waitUntil:'domcontentloaded'}); await p.waitForTimeout(2500);
  await p.mouse.move(921,51); await p.waitForTimeout(1500);
  const cards=await p.$$eval('a.hbmega__card',e=>e.map(x=>{const r=x.getBoundingClientRect();return [x.textContent.trim().replace(/\s+/g,' '),x.getAttribute('href'),Math.round(r.width),Math.round(r.y)]}).filter(c=>c[2]>0));
  console.log('visible cards', JSON.stringify(cards));
  await p.screenshot({path:'/home/user/Claude/head-boards/screenshots-ronde-1/header-menu-over-ons-desktop.png'});
  const card=p.locator('a.hbmega__card:visible',{hasText:/onze projecten/i}).first();
  await Promise.all([p.waitForURL(/\/blogs\/projecten/,{timeout:20000}), card.click({timeout:8000})]); await p.waitForTimeout(1000);
  console.log('RESULT', p.url().replace(B,''), await p.evaluate(()=>Shopify.theme.id), 'koopforms', (await p.$$('form[action*="/cart/add"]')).length);
  await b.close();
})().catch(e=>{console.log('ERR',String(e).slice(0,300));process.exit(1)});
