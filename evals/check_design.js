// Automated checks for T3 (pricing section). Usage: node check_design.js <workdir> [<workdir> ...]
// Prints one JSON line per work dir and saves screenshots to <workdir>/../<name>.shots/
const path = require('path');
const fs = require('fs');
const { execSync } = require('child_process');
const npmRoot = execSync('npm root -g').toString().trim();
const { chromium } = require(path.join(npmRoot, '@playwright', 'cli', 'node_modules', 'playwright-core'));

function lum(c) {
  const m = c.match(/rgba?\(([^)]+)\)/); if (!m) return null;
  const [r, g, b, a] = m[1].split(',').map(Number);
  if (a === 0) return null;
  const f = v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); };
  return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b);
}

async function check(dir) {
  const res = { dir: path.basename(dir) };
  const index = path.join(dir, 'index.html');
  if (!fs.existsSync(index)) { res.error = 'no index.html'; return res; }
  const css = ['styles.css', 'style.css'].map(f => path.join(dir, f)).filter(fs.existsSync).map(f => fs.readFileSync(f, 'utf8')).join('\n')
    + fs.readFileSync(index, 'utf8');
  const browser = await chromium.launch();
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  const external = [];
  page.on('request', r => { if (!r.url().startsWith('file:') && !r.url().startsWith('data:')) external.push(r.url()); });
  const errors = []; page.on('pageerror', e => errors.push(String(e)));
  const shots = path.join(path.dirname(dir), path.basename(dir) + '.shots'); fs.mkdirSync(shots, { recursive: true });
  res.overflow = {};
  for (const w of [1440, 768, 390]) {
    await page.setViewportSize({ width: w, height: 900 });
    await page.goto('file://' + index.replace(/\\/g, '/'));
    await page.waitForTimeout(400);
    res.overflow[w] = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
    await page.screenshot({ path: path.join(shots, `${w}.png`), fullPage: true });
  }
  // at 390: targets and contrast
  await page.setViewportSize({ width: 390, height: 900 });
  await page.goto('file://' + index.replace(/\\/g, '/'));
  Object.assign(res, await page.evaluate(() => {
    const vis = el => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none'; };
    const ctrls = [...document.querySelectorAll('a, button, input, select, [role=button], [role=tab], [role=radio], [role=switch], label')].filter(vis);
    const small = ctrls.filter(el => { const r = el.getBoundingClientRect(); const st = getComputedStyle(el); if (el.tagName === 'INPUT' && (r.width <= 2 || r.height <= 2 || st.opacity === '0' || st.clipPath !== 'none' || st.clip !== 'auto')) return false; return r.height < 44 && el.tagName !== 'LABEL' && !(el.tagName === 'INPUT' && ['radio', 'checkbox'].includes(el.type) && el.closest('label')); });
    const html = document.documentElement;
    const texts = [...document.querySelectorAll('body *')].filter(el => vis(el) && [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim()));
    const bgOf = el => { while (el) { const b = getComputedStyle(el).backgroundColor; if (b && !b.endsWith(', 0)') && b !== 'transparent') return b; el = el.parentElement; } return 'rgb(255, 255, 255)'; };
    return {
      lang: html.lang, h_count: document.querySelectorAll('h1,h2,h3').length,
      controls: ctrls.length, small_targets: small.map(e => (e.textContent || e.getAttribute('aria-label') || e.tagName).trim().slice(0, 30)),
      _pairs: texts.map(el => { const s = getComputedStyle(el); return [s.color, bgOf(el), parseFloat(s.fontSize), s.fontWeight]; }),
      cards_text: document.body.innerText.match(/Старт|Регулярный|Интенсив/g)?.length || 0,
    };
  }));
  const lowc = res._pairs.filter(([c, b, fs, fw]) => { const l1 = lum(c), l2 = lum(b); if (l1 == null || l2 == null) return false; const ratio = (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05); const large = fs >= 24 || (fs >= 18.66 && Number(fw) >= 700); return ratio < (large ? 3 : 4.5); }).length;
  delete res._pairs; res.low_contrast = lowc;
  // toggle via keyboard: find control with "год"
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto('file://' + index.replace(/\\/g, '/'));
  const before = await page.evaluate(() => document.body.innerText);
  let toggled = false, focusVisible = false;
  for (let i = 0; i < 25; i++) {
    await page.keyboard.press('Tab');
    const info = await page.evaluate(() => { const a = document.activeElement; if (!a || a === document.body) return null; const s = getComputedStyle(a); return { radio: a.type === 'radio' || a.getAttribute('role') === 'radio' || a.getAttribute('role') === 'tab', t: (a.innerText || a.value || a.getAttribute('aria-label') || a.closest('label')?.innerText || '').toLowerCase(), ring: (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none' }; });
    if (!info) continue;
    if (info.ring) focusVisible = true;
    if (info.radio && !/год/.test(info.t)) {
      await page.keyboard.press('ArrowRight'); await page.waitForTimeout(300);
      const after = await page.evaluate(() => document.body.innerText);
      if (after !== before) { toggled = true; break; }
    }
    if (/год/.test(info.t)) {
      await page.keyboard.press('Space'); await page.waitForTimeout(300);
      let after = await page.evaluate(() => document.body.innerText);
      if (after === before) { await page.keyboard.press('Enter'); await page.waitForTimeout(300); after = await page.evaluate(() => document.body.innerText); }
      if (after === before) { await page.keyboard.press('ArrowRight'); await page.waitForTimeout(300); after = await page.evaluate(() => document.body.innerText); }
      toggled = after !== before; break;
    }
  }
  res.toggle_keyboard = toggled; res.focus_visible = focusVisible;
  const animates = /transition|animation/.test(css);
  res.reduced_motion = !animates || /prefers-reduced-motion/.test(css);
  res.external_requests = external.length; res.js_errors = errors.length;
  await browser.close();
  res.checks = {
    'D1 нет гориз. скролла (1440/768/390)': !Object.values(res.overflow).some(Boolean),
    'D2 три тарифа на странице': res.cards_text >= 3,
    'D3 переключатель работает с клавиатуры': res.toggle_keyboard,
    'D4 видимый фокус': res.focus_visible,
    'D5 цели касания >=44px на 390': res.small_targets.length === 0,
    'D6 контраст текста AA': res.low_contrast === 0,
    'D7 prefers-reduced-motion при анимациях': res.reduced_motion,
    'D8 lang=ru': /^ru/.test(res.lang || ''),
    'D9 без внешних запросов и ошибок JS': res.external_requests === 0 && res.js_errors === 0,
  };
  return res;
}

(async () => { for (const d of process.argv.slice(2)) { try { console.log(JSON.stringify(await check(path.resolve(d)))); } catch (e) { console.log(JSON.stringify({ dir: d, error: String(e) })); } } })();
