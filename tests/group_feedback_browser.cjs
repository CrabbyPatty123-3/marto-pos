// Optional browser regression: run only against the isolated marto_test server on 8002.
// Requires Playwright as a testing tool, not an application dependency.
const {chromium}=require(process.env.MARTO_PLAYWRIGHT || 'playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');fs.mkdirSync('work',{recursive:true});
const base='http://127.0.0.1:8002/';
let passed=0;
const check=(ok,label)=>{assert.ok(ok,label);console.log(`PASS BROWSER ${++passed}: ${label}`);};
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.MARTO_CHROME?{executablePath:process.env.MARTO_CHROME}:{})});
 try {
 const a=await browser.newContext({viewport:{width:1440,height:1000}}), c=await browser.newContext({viewport:{width:1440,height:1000}});
 const page=await a.newPage(), staff=await c.newPage();
 const errors=[];page.on('pageerror',e=>errors.push(e.message));staff.on('pageerror',e=>errors.push(e.message));
 async function login(p,email,password){await p.goto(base+'index.php?page=login');await p.locator('[name=email]').fill(email);await p.locator('[name=password]').fill(password);await p.getByRole('button',{name:'Sign in',exact:true}).click();await p.locator('#results-count').filter({hasText:'Shift closed'}).waitFor();}
 async function state(p){return (await p.request.get(base+'api.php')).json();}
 async function post(p,action,extra={}){const csrf=await p.locator('body').getAttribute('data-csrf');return p.request.post(base+'api.php?heartbeat=1',{data:{action,csrf,...extra}});}
 async function openShift(p,opening){await p.locator('.shift-gate').getByRole('link',{name:'Open shift',exact:true}).click();await p.locator('[name=opening]').fill(opening);await p.getByRole('button',{name:'Open shift',exact:true}).click();await p.locator('[data-add]').first().waitFor();}
 await login(page,'admin@marto.test','IsolatedAdminTest!Only');
 check(await page.locator('[data-add]').count()===0 && (await state(page)).products.length===0,'Closed shift hides catalog in browser and API');
 await openShift(page,'100');check(await page.locator('[data-add]').count()===12,'Centered Open shift control leads to working catalog');
 await login(staff,'cashier@marto.test','IsolatedCashierTest!Only');await openShift(staff,'25');
 await page.goto(base+'index.php?page=users');
 let row=page.locator('[data-team-user]').filter({hasText:'cashier@marto.test'});
 check((await row.locator('[data-presence]').textContent())==='Online' && (await row.locator('[data-drawer]').textContent()).includes('25.00'),'Admin sees signed-in staff online and open drawer amount');
 const reply=await (await post(staff,'heartbeat',{team:true})).json();check(reply.team===null,'Staff heartbeat cannot expose team data');
 await page.goto(base+'index.php?page=product_edit');
 check(await page.locator('[name=price]').inputValue()==='' && await page.locator('[name=price]').getAttribute('placeholder')==='0.00','New selling price is only a placeholder');
 await page.locator('[name=name]').fill('Browser photo test');await page.locator('[name=sku]').fill('BROWSER-PHOTO');await page.locator('[name=unit_label]').fill('piece');await page.locator('[name=category_id]').selectOption({label:'Drinks'});await page.locator('[name=price]').fill('10');await page.locator('[name=low_stock]').fill('2');
 await page.locator('[name=photo]').setInputFiles({name:'portrait.png',mimeType:'image/png',buffer:Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAFAAAACgCAIAAAAU4XzjAAAA0UlEQVR4nO3PQQ2AQBDAQLRiB3944EdQgAAEkO5NUgGd7bmvpdp+PwAGBgYGBgZeJuBP57G3AgYGBk4FDAwMnAoYGBg4FTAwMHAqYGBg4FTAwMDAqYCBgYFTAQMDA6cCBgYGTgUMDAycChgYGDgVMDAwcCpgYGDgVMDAwMCpgIGBgVMBAwMDpwIGBgZOBQwMDJwKGBgYOBUwMDBwKmBgYOBUwMDAwKmAgYGBUwEDAwOnAgYGBk4FDAwMnAoYGBg4FTAw8OSApwc8PeDpAU9vOfALiVOi79BaUU0AAAAASUVORK5CYII=','base64')});
 await page.locator('#product-photo-preview img').waitFor();
 check(await page.locator('#product-photo-preview img').evaluate(img=>getComputedStyle(img).objectFit==='contain' && img.getBoundingClientRect().height<=150),'Selected photo fits within preview');
 await page.getByRole('button',{name:'Save product',exact:true}).click();
 await page.goto(base+'index.php?page=inventory');
 await page.locator('[data-restock]').filter({hasText:'Browser photo test'}).click();
 check(await page.locator('#modal').evaluate(el=>el.open),'Running low product opens stock dialog');
 await page.locator('#modal [name=quantity]').fill('2');await page.locator('#modal [name=reason]').fill('Browser regression delivery');await page.locator('#modal').getByRole('button',{name:'Add stock',exact:true}).click();
 check((await page.locator('[data-restock]').filter({hasText:'Browser photo test'}).textContent()).includes('2 left'),'Popup stock addition persists with updated quantity');
 await page.locator('.sidebar .brand').click();await page.locator('[data-add]').first().waitFor();
 check(new URL(page.url()).searchParams.get('page')==='pos','Logo returns to Point of sale');
 const product=(await state(page)).products.find(p=>p.sku==='BROWSER-PHOTO');
 const card=page.locator(`[data-add="${product.id}"]`);
 check(await card.locator('.stock-warning').textContent()==='Low stock' && await card.locator('.stock-count').textContent()==='2','Threshold equality displays Low stock and numeric quantity');
 check(await page.locator('.add-circle').count()===0,'Product cards have no redundant plus icons');
 check(await card.evaluate(el=>el.querySelector('.product-art').getBoundingClientRect().height>el.querySelector('.product-info').getBoundingClientRect().height && getComputedStyle(el.querySelector('img')).objectFit==='contain'),'Catalog gives contained image more room than details');
 check(await page.locator('[data-add]').evaluateAll(cards=>cards.every(card=>{const a=card.getBoundingClientRect(),b=card.querySelector('.product-info').getBoundingClientRect();return b.top>=a.top && b.bottom<=a.bottom+1;})),'Every desktop card keeps its name, price and stock inside the card');
 await page.screenshot({path:'work/group-feedback-desktop.png'});
 await card.scrollIntoViewIfNeeded();await card.screenshot({path:'work/group-feedback-photo.png'});
 await page.locator('h1').click();await page.keyboard.press('/');check(await page.locator('#search').evaluate(el=>el===document.activeElement),'Slash focuses product search');
 await page.locator('#search').fill('BROWSER-PHOTO');await page.locator('#search').press('Enter');await page.locator('.cart-item').waitFor();
 check((await state(page)).basket.items.length===1,'Enter in search adds first available product');
 await page.locator('#cash').fill('100');await page.locator('#cash').press('Enter');await page.locator('[data-confirm-sale]').waitFor();
 check((await state(page)).basket.items.length===1 && (await page.locator('#modal').textContent()).includes('90.00'),'Enter in cash reviews total and change without completing sale');
 await page.keyboard.down('Enter');await page.keyboard.down('Enter');await page.keyboard.up('Enter');
 // The first keydown is a deliberate confirmation; only one sale may result.
 await page.locator('#modal-title').filter({hasText:'Sale complete'}).waitFor();
 check((await state(page)).basket.items.length===0 && Number((await state(page)).products.find(p=>p.id===product.id).stock_qty)===1,'Second Enter confirms once, even when held/repeated');
 await page.keyboard.press('Escape');await card.click();await page.locator('#cash').fill('100');await page.getByRole('button',{name:'Complete sale',exact:false}).click();
 await page.locator('[data-confirm-sale]').waitFor();await page.keyboard.press('Escape');
 check((await state(page)).basket.items.length===1 && !await page.locator('#modal').evaluate(el=>el.open),'Button uses confirmation too; Escape cancels and retains basket');
 await page.locator('h1').click();const before=(await state(page)).basket.id;await page.keyboard.press('F2');await page.keyboard.press('F4');await page.keyboard.press('F6');await page.keyboard.press('F8');
 check((await state(page)).basket.id===before && !await page.locator('#modal').evaluate(el=>el.open) && !await page.locator('#search').evaluate(el=>el===document.activeElement),'Function keys no longer perform POS actions');
 await staff.goto(base+'index.php?page=pos');await staff.locator('[data-add]').first().waitFor();
 check(await staff.locator('.stock-count').count()>0 && await staff.getByRole('link',{name:'Inventory',exact:true}).count()===0,'Staff sees stock quantities without inventory-management access');
 await staff.goto(base+'index.php?page=shifts');await staff.locator('[name=counted]').fill('25');await staff.getByRole('button',{name:'Close and reconcile shift'}).click();
 await page.goto(base+'index.php?page=users');row=page.locator('[data-team-user]').filter({hasText:'cashier@marto.test'});check(await row.locator('[data-drawer]').textContent()==='Closed','Admin drawer status reflects staff shift closing');
 await staff.getByRole('button',{name:'Sign out',exact:true}).click();
 await page.evaluate(()=>heartbeat());check(await row.locator('[data-presence]').textContent()==='Offline','Logout immediately clears presence on next admin refresh');
 await row.getByRole('button',{name:'Disable',exact:true}).click();
 await staff.locator('[name=email]').fill('cashier@marto.test');await staff.locator('[name=password]').fill('IsolatedCashierTest!Only');await staff.getByRole('button',{name:'Sign in',exact:true}).click();
 check(await staff.getByRole('alert').textContent()==='Account Disabled.','Disabled account receives requested login message');
 await page.setViewportSize({width:390,height:844});await page.locator('.sidebar .brand').click();await page.locator('[data-add]').first().waitFor();
 check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'POS has no page-wide overflow at 390px');
 await page.screenshot({path:'work/group-feedback-mobile.png'});
 check(errors.length===0,'No browser JavaScript errors during workflows');
 console.log(`ALL ${passed} GROUP FEEDBACK BROWSER CHECKS PASSED`);
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
