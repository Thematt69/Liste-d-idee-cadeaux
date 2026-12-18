/* Native Chrome/Edge CDP, synthetic PHP rendering and local assets only. */
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const http = require('node:http');
const {spawn, spawnSync} = require('node:child_process');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));

async function main() {
  const browser = [process.env.LIC_TEST_BROWSER,
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
    'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    '/usr/bin/google-chrome', '/usr/bin/chromium'].find(p => p && fs.existsSync(p));
  assert(browser, 'Chrome/Edge missing: set LIC_TEST_BROWSER to an installed executable');
  const temporary = fs.mkdtempSync(path.join(os.tmpdir(), 'lic-ui-'));
  const pages = {};
  for (const kind of ['lists', 'empty']) {
    const result = spawnSync('php', ['-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
      path.join(root, 'tools/ci/list-preview.php'), kind], {encoding:'utf8', windowsHide:true});
    assert.equal(result.status, 0, 'Synthetic PHP rendering failed');
    pages[kind] = result.stdout;
  }
  const server = http.createServer((req, res) => {
    const url = new URL(req.url, 'http://127.0.0.1');
    if (url.pathname === '/') {
      res.setHeader('Content-Type', 'text/html; charset=utf-8');
      res.end(pages[url.searchParams.get('case') === 'empty' ? 'empty' : 'lists']);
      return;
    }
    const asset = path.resolve(root, '.' + url.pathname);
    const cssRoot = path.join(root, 'css') + path.sep;
    if (!asset.startsWith(cssRoot) || !fs.existsSync(asset) || !fs.statSync(asset).isFile()) {
      res.writeHead(404); res.end(); return;
    }
    const types = {'.css':'text/css', '.woff2':'font/woff2', '.woff':'font/woff'};
    res.setHeader('Content-Type', types[path.extname(asset)] || 'application/octet-stream');
    fs.createReadStream(asset).pipe(res);
  });
  let processBrowser, socket;
  try {
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const origin = 'http://127.0.0.1:' + server.address().port;
    processBrowser = spawn(browser, ['--headless=new', '--disable-gpu', '--disable-background-networking',
      '--disable-component-update', '--disable-sync', '--no-first-run', '--no-default-browser-check',
      '--remote-debugging-port=0', '--user-data-dir=' + temporary, 'about:blank'],
      {stdio:'ignore', windowsHide:true});
    const portFile = path.join(temporary, 'DevToolsActivePort');
    for (let i=0; i<200 && !fs.existsSync(portFile); i++) await delay(50);
    assert(fs.existsSync(portFile), 'Headless browser unavailable');
    const port = fs.readFileSync(portFile, 'utf8').split('\n')[0];
    const tabs = await (await fetch('http://127.0.0.1:' + port + '/json/list')).json();
    socket = new WebSocket(tabs.find(t => t.type === 'page').webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.onopen=resolve; socket.onerror=reject; });
    let id=0;
    const pending = new Map();
    const send = (method, params={}) => new Promise((resolve,reject) => {
      const key=++id;
      const timeout=setTimeout(() => {pending.delete(key);reject(Error('CDP timeout: '+method));},10000);
      pending.set(key, {resolve, reject, timeout});
      socket.send(JSON.stringify({id:key,method,params}));
    });
    socket.onmessage = event => {
      const msg=JSON.parse(event.data);
      if (msg.id && pending.has(msg.id)) {
        const p=pending.get(msg.id); pending.delete(msg.id); clearTimeout(p.timeout);
        msg.error ? p.reject(Error(msg.error.message)) : p.resolve(msg.result);
      } else if (msg.method==='Fetch.requestPaused') {
        const {requestId, request}=msg.params;
        send(request.url.startsWith(origin+'/') ? 'Fetch.continueRequest' : 'Fetch.failRequest',
          request.url.startsWith(origin+'/') ? {requestId} : {requestId,errorReason:'BlockedByClient'}).catch(()=>{});
      }
    };
    await send('Fetch.enable', {patterns:[{urlPattern:'*'}]});
    await send('Page.enable');
    const evaluate = async expression => {
      const result=await send('Runtime.evaluate', {expression,returnByValue:true,awaitPromise:true});
      assert(!result.exceptionDetails,'Browser expression failed'); return result.result.value;
    };
    const output=path.join(root,'.cache/ui'); fs.mkdirSync(output,{recursive:true});
    for (const scenario of [
      {name:'desktop-light',width:1280,height:900,theme:'light',kind:'lists',zoom:1},
      {name:'mobile-dark',width:375,height:812,theme:'dark',kind:'lists',zoom:1},
      {name:'narrow-light',width:320,height:800,theme:'light',kind:'lists',zoom:1},
      {name:'text-zoom-dark',width:640,height:900,theme:'dark',kind:'lists',zoom:2},
      {name:'empty-light',width:375,height:812,theme:'light',kind:'empty',zoom:1},
    ]) {
      await send('Emulation.setDeviceMetricsOverride', {width:scenario.width,height:scenario.height,
        deviceScaleFactor:1,mobile:false});
      await send('Page.navigate', {url:origin+'/?case='+scenario.kind});
      for(let i=0;i<100;i++) {
        if(await evaluate("document.readyState==='complete' && !!document.querySelector('.lists-page')")) break;
        await delay(30);
      }
      await evaluate(`document.documentElement.setAttribute('data-bs-theme',${JSON.stringify(scenario.theme)});
        document.documentElement.style.fontSize=${JSON.stringify(scenario.zoom*100+'%')}`);
      await evaluate('document.fonts.ready.then(()=>true)');
      // Bootstrap animates button colors during a theme change; inspect the settled state.
      await delay(250);
      const state=await evaluate(`(()=>{
        const a=[...document.querySelectorAll('a')];
        return {overflow:document.documentElement.scrollWidth>innerWidth+1,
          cards:document.querySelectorAll('.list-summary').length,
          headings:document.querySelectorAll('h1').length,
          links:a.map(x=>x.href),empty:!!document.querySelector('.lists-empty')};
      })()`);
      assert(!state.overflow,'Horizontal overflow: '+scenario.name);
      assert.equal(state.cards,scenario.kind==='lists'?3:0);
      assert.equal(state.headings,1);
      assert.equal(state.empty,scenario.kind==='empty');
      const contrast=await evaluate(`(()=>{
        const rgb=s=>s.match(/[\\d.]+/g).slice(0,3).map(Number);
        const luminance=c=>rgb(c).map(v=>{v/=255;return v<=.04045?v/12.92:((v+.055)/1.055)**2.4})
          .reduce((sum,v,i)=>sum+v*[.2126,.7152,.0722][i],0);
        const ratio=(a,b)=>{a=luminance(a);b=luminance(b);return (Math.max(a,b)+.05)/(Math.min(a,b)+.05)};
        return [...document.querySelectorAll('.lists-actions a,.list-summary-title a,.lists-count')].map(el=>{
          let background=el;
          while(background.parentElement && getComputedStyle(background).backgroundColor==='rgba(0, 0, 0, 0)')
            background=background.parentElement;
          const foreground=getComputedStyle(el).color, bg=getComputedStyle(background).backgroundColor;
          return {text:el.textContent.trim(),foreground,bg,ratio:ratio(foreground,bg)};
        });
      })()`);
      for(const item of contrast) assert(item.ratio>=4.5,
        'Text contrast '+item.ratio.toFixed(2)+': '+scenario.name+' / '+item.text+' / '+item.foreground+' on '+item.bg);
      for(let i=0;i<state.links.length;i++) {
        await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
        await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
        assert(await evaluate("document.activeElement.tagName==='A'"),'Keyboard focus missing');
      }
      const screenshot=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
      fs.writeFileSync(path.join(output,scenario.name+'.png'),Buffer.from(screenshot.data,'base64'));
      console.log('OK: '+scenario.name+' (layout, links, keyboard, text contrast >= 4.5)');
    }
    await send('Browser.close').catch(()=>{});
  } finally {
    if(socket) socket.close();
    if(processBrowser && processBrowser.exitCode===null) {
      processBrowser.kill();
      await Promise.race([new Promise(resolve=>processBrowser.once('exit',resolve)),delay(2000)]);
    }
    await new Promise(resolve=>server.close(resolve));
    // Delete only this freshly created browser profile, after verifying its parent and prefix.
    if(path.dirname(temporary)===path.resolve(os.tmpdir()) && path.basename(temporary).startsWith('lic-ui-')) {
      fs.rmSync(temporary,{recursive:true,force:true,maxRetries:5,retryDelay:200});
    }
  }
}
main().catch(error=>{console.error(error.message);process.exitCode=1;});
