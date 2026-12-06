const fs = require('fs');
const path = require('path');
const {chromium} = require(path.join(process.env.USERPROFILE, '.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright'));
const root = path.resolve(__dirname, '../..');
const out = path.join(root, 'docs/report/processes/screenshots');
const base = 'http://localhost/resep_nusantara/index.php';
const credentials = JSON.parse(fs.readFileSync(path.join(root, 'storage/seeding/resep_db-20261201-135536/akun-pengguna.json'), 'utf8').replace(/^\uFEFF/, ''));
fs.mkdirSync(out, {recursive:true});

(async () => {
  const browser = await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true,timeout:20000});
  const snapshots = [];
  try {
    async function context(){return await browser.newContext({viewport:{width:1280,height:850},deviceScaleFactor:1.5,locale:'id-ID',timezoneId:'Asia/Makassar'});}
    async function ready(page){
      await page.waitForLoadState('networkidle', {timeout:12000}).catch(()=>{});
      await page.evaluate(async()=>{
        await document.fonts.ready;
        const visible=Array.from(document.images).filter(i=>i.getBoundingClientRect().top<innerHeight);
        await Promise.race([Promise.all(visible.map(i=>i.complete?Promise.resolve():new Promise(resolve=>{i.onload=resolve;i.onerror=resolve;}))),new Promise(resolve=>setTimeout(resolve,3500))]);
      });
      const dismiss=page.getByRole('button',{name:'Tutup pemberitahuan'});
      while(await dismiss.count()) await dismiss.first().click();
    }
    async function snap(page,name,title,route){
      const response=await page.goto(base+'?r='+encodeURIComponent(route),{waitUntil:'domcontentloaded',timeout:15000});
      if(!response || response.status()!==200) throw new Error('HTTP failure: '+route);
      await ready(page);
      if(await page.locator('body').innerText().then(t=>/Fatal error|Uncaught|Warning:/.test(t))) throw new Error('Application error: '+route);
      await page.screenshot({path:path.join(out,name+'.png'),fullPage:false,animations:'disabled'});
      snapshots.push({name,title,route,url:page.url(),capturedAt:new Date().toISOString(),viewport:[1280,850]});
    }
    async function login(page,account){
      await page.goto(base+'?r=login',{waitUntil:'domcontentloaded',timeout:15000});
      await page.locator('#identifier').fill(account.username);
      await page.locator('#password').fill(account.password);
      await Promise.all([page.waitForURL(url=>!url.searchParams.get('r')?.includes('login'),{timeout:15000}),page.getByRole('button',{name:'Masuk',exact:true}).click()]);
    }
    const publicContext=await context();const publicPage=await publicContext.newPage();
    await snap(publicPage,'01_katalog_resep','Katalog resep','home');
    const detailHref=await publicPage.locator('a[href*="r=recipe&"]').filter({hasText:'Kari Ayam'}).first().getAttribute('href');
    if(!detailHref) throw new Error('Published recipe link missing');
    const detailUrl=new URL(detailHref,base);
    const response=await publicPage.goto(detailUrl.href,{waitUntil:'domcontentloaded',timeout:15000});
    if(response.status()!==200) throw new Error('Recipe detail failed');
    await ready(publicPage);
    await publicPage.screenshot({path:path.join(out,'02_detail_resep.png'),fullPage:false,animations:'disabled'});
    snapshots.push({name:'02_detail_resep',title:'Detail resep',route:'recipe',url:publicPage.url(),capturedAt:new Date().toISOString(),viewport:[1280,850]});
    await publicContext.close();
    const memberContext=await context();const memberPage=await memberContext.newPage();
    await login(memberPage,credentials.users[0]);
    await snap(memberPage,'03_dashboard_anggota','Dashboard anggota','dashboard');
    await snap(memberPage,'04_toko_bumbu','Toko bumbu','shop');
    await memberContext.close();
    const adminContext=await context();const adminPage=await adminContext.newPage();
    await login(adminPage,credentials.admin);
    await snap(adminPage,'05_produk_admin','Pengelolaan produk admin','admin/products');
    await adminContext.close();
    fs.writeFileSync(path.join(out,'manifest.json'),JSON.stringify(snapshots,null,2));
    console.log('Captured '+snapshots.length+' application pages');
  } finally {await browser.close();}
})().catch(error=>{console.error(error.message);process.exitCode=1;});
