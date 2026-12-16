// Optional test tool only; run reporting.php first, with marto_test served on port 8002.
const {chromium}=require(process.env.MARTO_PLAYWRIGHT||'playwright');
const assert=require('node:assert/strict');const fs=require('node:fs');
const base='http://127.0.0.1:8002/';let count=0;
const check=(ok,label)=>{assert.ok(ok,label);console.log(`PASS BROWSER ${++count}: ${label}`);};
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.MARTO_CHROME?{executablePath:process.env.MARTO_CHROME}:{})});
 try {
  const page=await browser.newPage({viewport:{width:1440,height:1000}});const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.goto(base+'index.php?page=login');await page.locator('[name=email]').fill('report-admin@marto.test');await page.locator('[name=password]').fill('IsolatedReportTest!Only');await page.getByRole('button',{name:'Sign in',exact:true}).click();await page.waitForURL('**/index.php?page=pos');
  const go=async(name)=>{const r=await page.goto(base+'index.php?page='+name);check(r.status()===200,name+' page loads');};
  const apply=async()=>{await Promise.all([page.waitForURL(/index.php\?page=/,{waitUntil:'load'}),page.getByRole('button',{name:'Apply filters',exact:true}).click()]);await page.waitForLoadState('load');};
  await go('transactions');
  check(await page.locator('[name=period]').inputValue()==='all','History defaults to all dates');
  await page.locator('[name=period]').selectOption('custom');
  await page.locator('[name=from]').fill('2020-01-02');await page.locator('[name=to]').fill('2020-01-03');
  await page.locator('[name=payment]').selectOption('online');await apply();await page.waitForURL('**/*payment=online*');
  const links=page.locator('[data-receipt]');
  check(await links.count()===2,'Two matching online sales');
  const key=await links.first().getAttribute('data-receipt');
  check(/^[a-f0-9]{32}$/.test(key),'Receipt link uses random ID');
  await links.first().click();await page.locator('#modal[open] [data-download]').waitFor();
  check(await page.locator('#modal [data-download]').getAttribute('data-download')===key,'Preview retains public ID');
  const png=await page.request.get(base+'receipt-image.php?id='+key);
  check(png.ok() && (await png.body()).subarray(1,4).toString()==='PNG','Authenticated receipt download works');
  await page.getByText('Open receipt details').click();await page.waitForURL('**/*page=receipt*');
  await page.getByText('Record return',{exact:true}).click();await page.waitForURL('**/*page=returns*');
  check(page.url().endsWith(key) && await page.locator('[name=sale_item_id]').isVisible(),'Return form opens with the same ID');
  check((await page.request.get(base+'api.php?receipt=1')).status()===404,'Numeric receipt API lookup rejected');
  await go('dashboard');await page.locator('[name=period]').selectOption('custom');await page.locator('[name=from]').fill('2020-01-02');await page.locator('[name=to]').fill('2020-01-03');await page.locator('[name=payment]').selectOption('online');await apply();
  await page.waitForURL('**/*payment=online*');
  check((await page.locator('.large-number').allTextContents()).join('|')==='₱20.00|02|₱20.00','Custom online report totals match MySQL fixtures');
  check(await page.locator('.transaction-day').count()===2 && (await page.locator('.transaction-day td:nth-child(3)').allTextContents()).every(t=>['GCash','Maya'].includes(t)),'Date dividers retained for matching receipts');
  check((await page.locator('tbody.transaction-day').allTextContents()).join(' ').includes('Maya'),'Online report includes Maya');
  fs.mkdirSync('work/management-transactions',{recursive:true});await page.screenshot({path:'work/management-transactions/dashboard-desktop.png',fullPage:true});
  await page.locator('[name=period]').selectOption('last_month');await apply();await page.waitForURL('**/*period=last_month*');check(await page.locator('[name=period]').inputValue()==='last_month','Last month selected and retained after GET');
  await go('products');await page.locator('select[name=status]').selectOption('inactive');await page.locator('[name=category]').selectOption({label:'Filter inactive category'});await page.locator('[name=q]').fill('Filter');await apply();await page.waitForURL('**/*status=inactive*');check((await page.locator('tbody tr').count())===1 && (await page.locator('tbody').innerText()).includes('Filter inactive item'),'Product category, status and search combine');
  await page.locator('[name=q]').fill('does-not-exist');await apply();await page.waitForURL('**/*q=does-not-exist*');check(await page.getByText('No matching products.').isVisible(),'Filtered empty state is clear');
  await page.getByRole('link',{name:'Reset',exact:true}).click();check(await page.locator('select[name=status]').inputValue()==='all','Reset clears product filters');
  await go('categories');await page.locator('select[name=status]').selectOption('inactive');await apply();await page.waitForURL('**/*status=inactive*');check((await page.locator('tbody tr').count())===1 && (await page.locator('tbody').innerText()).includes('Filter inactive category'),'Category status filters the list');
  await go('inventory');await page.locator('[name=movement]').selectOption('sales');await apply();await page.waitForURL('**/*movement=sales*');const stockRows=await page.locator('tbody tr').allTextContents();check(stockRows.length>0&&stockRows.every(t=>t.includes('Sale MT-')),'Inventory type filters history to sales');check(await page.getByRole('heading',{name:'Adjust stock',exact:true}).isVisible(),'Stock adjustment stays available');
  await go('users');await page.locator('[name=role]').selectOption('admin');await page.locator('select[name=status]').selectOption('active');await apply();await page.waitForURL('**/*role=admin*');check((await page.locator('[data-team-user]').count())>0 && (await page.locator('[data-team-user] td:nth-child(2)').allTextContents()).every(t=>t==='Admin'),'Team role and account filters work');
  await page.evaluate(()=>heartbeat());check((await page.locator('[data-team-user] td:nth-child(2)').allTextContents()).every(t=>t==='Admin'),'Presence refresh preserves filtered Team rows');
  await go('settings');check(await page.locator('.management-filters').count()===0,'Store settings remains unchanged');
  for(const name of ['transactions','dashboard','products','categories','inventory','users']){
   await page.setViewportSize({width:390,height:844});await page.goto(base+'index.php?page='+name);
   check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),name+' has no page overflow at 390px');
   check(await page.locator('.management-filters select').first().isVisible(),name+' dropdown visible on mobile');
  }
  await page.goto(base+'index.php?page=dashboard&period=custom&from=2020-01-02&to=2020-01-03&payment=online');await page.screenshot({path:'work/management-transactions/dashboard-mobile.png',fullPage:true});
  const bad=await page.goto(base+'index.php?page=dashboard&period[]=today');check(bad.status()>=400 && !(await page.locator('body').innerText()).includes('SQLSTATE'),'Malformed filters fail without raw database details');
  check(errors.length===0,'No browser JavaScript errors');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
