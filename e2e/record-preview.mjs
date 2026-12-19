import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';

const BASE_URL = process.env.E2E_BASE_URL || 'http://127.0.0.1:8011';
const OUTPUT_GIF = path.resolve(process.cwd(), process.env.PREVIEW_OUTPUT || '../docs/subshield-preview.gif');
const SNAP_DIR = process.env.PREVIEW_SNAP_DIR ? path.resolve(process.cwd(), process.env.PREVIEW_SNAP_DIR) : null;
const GIF_WIDTH = 960;
const GIF_HEIGHT = 540;
const DESKTOP_VIEWPORT = { width: 1280, height: 720 };
const MOBILE_VIEWPORT = { width: 390, height: 844 };

function loadGifLibraries() {
  const candidates = [
    process.env.GIF_TOOLS_DIR,
    path.resolve(process.cwd()),
  ].filter(Boolean);

  for (const dir of candidates) {
    try {
      const req = createRequire(path.join(dir, 'package.json'));
      const gifenc = req('gifenc');
      const { PNG } = req('pngjs');
      return { gifenc, PNG };
    } catch {
      // Try next candidate directory
    }
  }

  throw new Error(
    'Missing gifenc/pngjs encoder libraries. Set GIF_TOOLS_DIR to a directory with gifenc and pngjs installed.'
  );
}

/**
 * Crisp area-averaged downsampler (e.g., 1280x720 -> 960x540) with zero external binaries.
 */
function downsampleRgba(src, srcW, srcH, dstW, dstH) {
  const dst = new Uint8Array(dstW * dstH * 4);
  const scaleX = srcW / dstW;
  const scaleY = srcH / dstH;

  for (let y = 0; y < dstH; y++) {
    const sy0 = y * scaleY;
    const sy1 = sy0 + scaleY;
    const iy0 = Math.floor(sy0);
    const iy1 = Math.min(srcH - 1, Math.ceil(sy1) - 1);

    for (let x = 0; x < dstW; x++) {
      const sx0 = x * scaleX;
      const sx1 = sx0 + scaleX;
      const ix0 = Math.floor(sx0);
      const ix1 = Math.min(srcW - 1, Math.ceil(sx1) - 1);

      let r = 0;
      let g = 0;
      let b = 0;
      let wSum = 0;

      for (let sy = iy0; sy <= iy1; sy++) {
        const wy = Math.min(sy + 1, sy1) - Math.max(sy, sy0);
        const rowOff = sy * srcW * 4;
        for (let sx = ix0; sx <= ix1; sx++) {
          const wx = Math.min(sx + 1, sx1) - Math.max(sx, sx0);
          const w = wx * wy;
          const idx = rowOff + sx * 4;
          r += src[idx] * w;
          g += src[idx + 1] * w;
          b += src[idx + 2] * w;
          wSum += w;
        }
      }

      const outIdx = (y * dstW + x) * 4;
      dst[outIdx] = Math.round(r / wSum);
      dst[outIdx + 1] = Math.round(g / wSum);
      dst[outIdx + 2] = Math.round(b / wSum);
      dst[outIdx + 3] = 255;
    }
  }

  return dst;
}

function blendFrames(rgbaA, rgbaB, alpha) {
  const out = new Uint8Array(rgbaA.length);
  const inv = 1 - alpha;
  for (let i = 0; i < rgbaA.length; i += 4) {
    out[i] = Math.round(rgbaA[i] * inv + rgbaB[i] * alpha);
    out[i + 1] = Math.round(rgbaA[i + 1] * inv + rgbaB[i + 1] * alpha);
    out[i + 2] = Math.round(rgbaA[i + 2] * inv + rgbaB[i + 2] * alpha);
    out[i + 3] = 255;
  }
  return out;
}

function buildMobileShowcaseHtml(dashDataUri, subsDataUri) {
  return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    width: 1280px;
    height: 720px;
    overflow: hidden;
    background: radial-gradient(circle at 20% 20%, rgba(99,102,241,0.30), transparent 48%),
                radial-gradient(circle at 82% 78%, rgba(16,185,129,0.22), transparent 45%),
                linear-gradient(145deg, #070b14 0%, #0f172a 55%, #111827 100%);
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
    color: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 40px 64px;
  }
  .copy {
    width: 440px;
    display: flex;
    flex-direction: column;
    gap: 18px;
  }
  .eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    width: fit-content;
    padding: 7px 14px;
    border-radius: 999px;
    border: 1px solid rgba(129, 140, 248, 0.45);
    background: rgba(99, 102, 241, 0.16);
    color: #c7d2fe;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
  }
  .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #34d399;
    box-shadow: 0 0 10px #34d399;
  }
  h1 {
    font-size: 40px;
    line-height: 1.12;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: #ffffff;
  }
  h1 span {
    background: linear-gradient(90deg, #818cf8, #38bdf8, #34d399);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }
  p {
    font-size: 16px;
    line-height: 1.55;
    color: #cbd5e1;
  }
  .pills {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 6px;
  }
  .pill {
    padding: 8px 13px;
    border-radius: 12px;
    border: 1px solid rgba(148, 163, 184, 0.24);
    background: rgba(15, 23, 42, 0.72);
    color: #e2e8f0;
    font-size: 13px;
    font-weight: 600;
  }
  .phones {
    display: flex;
    align-items: center;
    gap: 28px;
  }
  .phone-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
  }
  .phone {
    width: 286px;
    height: 608px;
    border-radius: 38px;
    padding: 10px;
    background: linear-gradient(160deg, #334155 0%, #0f172a 100%);
    border: 1px solid rgba(148, 163, 184, 0.35);
    box-shadow: 0 28px 65px rgba(0, 0, 0, 0.65), 0 0 0 1px rgba(255, 255, 255, 0.06) inset;
    position: relative;
  }
  .phone-screen {
    width: 100%;
    height: 100%;
    border-radius: 29px;
    overflow: hidden;
    background: #0b1120;
  }
  .phone-screen img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top center;
    display: block;
  }
  .phone-label {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #94a3b8;
  }
</style>
</head>
<body>
  <div class="copy">
    <div class="eyebrow"><span class="dot"></span>Installable Mobile PWA</div>
    <h1>Native App Feel on <span>iOS &amp; Android</span></h1>
    <p>
      Slim frosted top bar, 5-tab bottom navigation with quick-add, 2&times;2 KPI grids, touch-ready subscription cards, and offline-safe architecture.
    </p>
    <div class="pills">
      <div class="pill">Chrome &bull; Firefox &bull; Safari</div>
      <div class="pill">iPhone &amp; Pixel PWA</div>
      <div class="pill">WCAG Accessibility Suite</div>
      <div class="pill">Zero Bank Logins</div>
    </div>
  </div>
  <div class="phones">
    <div class="phone-wrap">
      <div class="phone">
        <div class="phone-screen"><img src="${dashDataUri}" alt="Mobile Dashboard PWA"></div>
      </div>
      <div class="phone-label">Mobile Dashboard</div>
    </div>
    <div class="phone-wrap">
      <div class="phone">
        <div class="phone-screen"><img src="${subsDataUri}" alt="Mobile Subscriptions PWA"></div>
      </div>
      <div class="phone-label">Subscriptions &amp; Bottom Nav</div>
    </div>
  </div>
</body>
</html>`;
}

async function main() {
  const { gifenc, PNG } = loadGifLibraries();
  const { GIFEncoder, quantize, applyPalette } = gifenc;
  const shots = [];

  async function capture(page, label, delayMs, crossfade = false) {
    const idx = String(shots.length + 1).padStart(3, '0');
    const rawBuf = await page.screenshot({ type: 'png', animations: 'allow' });
    const parsed = PNG.sync.read(rawBuf);
    const rgba = downsampleRgba(parsed.data, parsed.width, parsed.height, GIF_WIDTH, GIF_HEIGHT);

    if (SNAP_DIR) {
      fs.mkdirSync(SNAP_DIR, { recursive: true });
      const outPng = new PNG({ width: GIF_WIDTH, height: GIF_HEIGHT });
      outPng.data = Buffer.from(rgba);
      fs.writeFileSync(path.join(SNAP_DIR, `scene_${idx}.png`), PNG.sync.write(outPng));
    }

    shots.push({ label, rgba, delayMs, crossfade });
    console.log(`Captured [${idx}] ${label} (${delayMs}ms${crossfade ? ', fade' : ''})`);
  }

  const browser = await chromium.launch({ headless: true });

  try {
    const context = await browser.newContext({
      baseURL: BASE_URL,
      viewport: DESKTOP_VIEWPORT,
      deviceScaleFactor: 1,
      extraHTTPHeaders: { 'X-Forwarded-For': '198.51.100.188' },
    });
    const page = await context.newPage();

    // ── SCENE 1: Live FX Landing Page + Uniform Accessibility Suite ───────────
    await page.goto('/', { waitUntil: 'networkidle' });
    await page.locator('#stat-monthly').waitFor({ state: 'visible' });
    await page.locator('.currency-pill-btn[data-curr="USD"]').click();
    await page.waitForTimeout(350);
    await capture(page, 'Landing Hero (USD Live FX)', 1400, false);

    for (const curr of ['EUR', 'GBP', 'AUD']) {
      await page.locator(`.currency-pill-btn[data-curr="${curr}"]`).click();
      await page.waitForTimeout(260);
      await capture(page, `Landing Hero (${curr} Live FX)`, 750, false);
    }

    // Open Floating Accessibility Widget & demonstrate Uniform Monochrome Veil
    await page.locator('#a11yWidgetBtn').click();
    await page.waitForTimeout(260);
    await capture(page, 'Floating Accessibility Controls', 950, false);

    await page.locator('.a11y-tile[data-a11y-toggle="grayscale"]').click();
    await page.waitForTimeout(300);
    await capture(page, 'Uniform Monochrome Accessibility Mode', 1200, false);

    // Reset accessibility back to normal cleanly
    await page.locator('#a11yWidgetReset').click();
    await page.locator('#a11yWidgetClose').click();
    await page.waitForTimeout(200);

    // ── SCENE 2: Instant 10-Min Demo Sandbox -> Dark-Mode Dashboard ──────────
    await page.goto('/demo', { waitUntil: 'networkidle' });
    await page.waitForTimeout(250);
    await capture(page, '10-Min Demo Sandbox Launchpad', 900, true);

    const startBtn = page.getByRole('button', { name: /Start 10-Min Demo/i });
    await Promise.all([
      page.waitForURL('**/dashboard'),
      startBtn.click(),
    ]);
    await page.waitForLoadState('networkidle');

    // Ensure dark mode is active for sleek dark-first SaaS aesthetic
    const currentTheme = await page.locator('html').getAttribute('data-bs-theme');
    if (currentTheme !== 'dark') {
      await Promise.all([
        page.waitForResponse((res) => res.url().includes('/settings/dark-mode') && res.status() === 200),
        page.locator('#sidebarDarkToggle').click(),
      ]);
      await page.waitForTimeout(300);
    }
    // Wait for Chart.js animation to settle completely
    await page.waitForTimeout(750);
    await capture(page, 'Dark-Mode Dashboard (KPIs & Health Score)', 2100, true);

    // Smooth scroll down to showcase active portfolio alerts & charts
    await page.evaluate(() => window.scrollTo({ top: 430, behavior: 'instant' }));
    await page.waitForTimeout(350);
    await capture(page, 'Dashboard Intelligence & Renewal Timeline', 1600, false);

    // ── SCENE 3: Subscriptions Portfolio ─────────────────────────────────────
    await page.goto('/subscriptions', { waitUntil: 'networkidle' });
    await page.waitForTimeout(450);
    await capture(page, 'Subscriptions Portfolio & Multi-Currency Cards', 2000, true);

    // ── SCENE 4: AI Receipt & PDF Auto-Scanner (Human-in-the-Loop) ───────────
    await page.goto('/subscriptions/create', { waitUntil: 'networkidle' });
    await page.waitForTimeout(350);
    await capture(page, 'AI Receipt & PDF Scanner (Never Stored)', 1100, true);

    const scanPromise = page.waitForResponse(
      (res) => res.url().includes('/subscriptions/scan-receipt') && res.request().method() === 'POST'
    );
    await page.locator('#btnSandboxDemoScan').click();
    await scanPromise;
    await page.locator('#scanSuccessBanner').waitFor({ state: 'visible' });
    await page.waitForTimeout(350);
    await capture(page, 'AI Receipt Scan Auto-Fill & Human Review', 2100, false);

    // Scroll slightly to show populated subscription details + accept button
    await page.evaluate(() => window.scrollTo({ top: 360, behavior: 'instant' }));
    await page.waitForTimeout(300);
    await capture(page, 'Auto-Filled Subscription Details', 1300, false);

    // ── SCENE 5: Expenditure Analytics & 12-Month Forecast ───────────────────
    await page.goto('/expenditure', { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);
    await capture(page, 'Expenditure Analytics & 12-Month Forecast', 2100, true);

    // ── SCENE 6: AI Financial Copilot on Dashboard ───────────────────────────
    await page.goto('/dashboard', { waitUntil: 'networkidle' });
    await page.waitForTimeout(650);

    // Read live KPI numbers on screen so the Copilot demo response matches the exact displayed portfolio
    const liveSummary = await page.evaluate(() => {
      const text = document.body.innerText || '';
      const scoreMatch = text.match(/(\d{1,3})\s*\/\s*100/);
      const monthlyMatch = text.match(/MONTHLY\s+([^\n]+)/i);
      const yearlyMatch = text.match(/YEARLY\s+([^\n]+)/i);
      return {
        score: scoreMatch ? scoreMatch[1] : '49',
        monthly: monthlyMatch ? monthlyMatch[1].trim() : '$ 123.65',
        yearly: yearlyMatch ? yearlyMatch[1].trim() : '$ 1,483.84',
      };
    });

    await page.route('**/api/ai/copilot', async (route) => {
      await new Promise((r) => setTimeout(r, 380));
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          ok: true,
          flagged: false,
          reply:
            `Your active portfolio totals ${liveSummary.monthly}/mo (${liveSummary.yearly}/yr) with an Optimization Score of ${liveSummary.score}/100. Reviewing the expiring ChatGPT Plus trial and consolidating overlapping Software & Dev plans can bring spend back under your monthly budget cap.`,
        }),
      });
    });

    await page.locator('#ssAiToggleBtn').click();
    await page.locator('#ssAiWindow').waitFor({ state: 'visible' });
    await page.waitForTimeout(300);
    await capture(page, 'AI Financial Copilot Opened', 950, true);

    const copilotDone = page.waitForResponse((res) => res.url().includes('/api/ai/copilot'));
    await page.locator('.ss-ai-chip-btn').first().click();
    await page.waitForTimeout(220);
    await capture(page, 'AI Copilot Analyzing Portfolio', 450, false);

    await copilotDone;
    await page.waitForTimeout(350);
    await capture(page, 'AI Copilot Portfolio Insight Reply', 2300, false);
    await page.unroute('**/api/ai/copilot');

    // ── SCENE 7: Real Native Mobile PWA Dual-Phone Showcase ──────────────────
    await page.setViewportSize(MOBILE_VIEWPORT);

    await page.goto('/dashboard', { waitUntil: 'networkidle' });
    await page.waitForTimeout(700);
    const mobileDashBuf = await page.screenshot({ type: 'png' });

    await page.goto('/subscriptions', { waitUntil: 'networkidle' });
    await page.waitForTimeout(450);
    const mobileSubsBuf = await page.screenshot({ type: 'png' });

    const showcasePage = await context.newPage();
    await showcasePage.setViewportSize(DESKTOP_VIEWPORT);
    const dashDataUri = `data:image/png;base64,${mobileDashBuf.toString('base64')}`;
    const subsDataUri = `data:image/png;base64,${mobileSubsBuf.toString('base64')}`;
    await showcasePage.setContent(buildMobileShowcaseHtml(dashDataUri, subsDataUri), { waitUntil: 'load' });
    await showcasePage.waitForTimeout(250);
    await capture(showcasePage, 'Native Mobile PWA Showcase (iOS & Android)', 2800, true);
    await showcasePage.close();

    await context.close();

    // ── ENCODE CRISP 960x540 ANIMATED GIF WITH PER-FRAME 256-COLOR PALETTES ──
    console.log(`Encoding ${shots.length} key scenes into ${OUTPUT_GIF}...`);
    const decoded = shots;

    const gif = GIFEncoder();
    const fadeSteps = [0.33, 0.67];
    const fadeDelayMs = 80;

    function pushFrame(rgba, delayMs) {
      const palette = quantize(rgba, 256, { format: 'rgb565' });
      const index = applyPalette(rgba, palette, 'rgb565');
      gif.writeFrame(index, GIF_WIDTH, GIF_HEIGHT, {
        palette,
        delay: delayMs,
        repeat: 0,
      });
    }

    for (let i = 0; i < decoded.length; i++) {
      const frame = decoded[i];
      if (i > 0 && frame.crossfade) {
        const prev = decoded[i - 1];
        for (const alpha of fadeSteps) {
          pushFrame(blendFrames(prev.rgba, frame.rgba, alpha), fadeDelayMs);
        }
      }
      pushFrame(frame.rgba, frame.delayMs);
    }

    // Smooth loop transition back to frame 0
    for (const alpha of fadeSteps) {
      pushFrame(blendFrames(decoded[decoded.length - 1].rgba, decoded[0].rgba, alpha), fadeDelayMs);
    }

    gif.finish();
    fs.mkdirSync(path.dirname(OUTPUT_GIF), { recursive: true });
    fs.writeFileSync(OUTPUT_GIF, Buffer.from(gif.bytes()));

    const sizeKB = Math.round(fs.statSync(OUTPUT_GIF).size / 1024);
    const totalSeconds = (
      decoded.reduce((acc, s) => acc + s.delayMs + (s.crossfade ? fadeSteps.length * fadeDelayMs : 0), 0) / 1000
    ).toFixed(1);
    console.log(`SUCCESS: Wrote ${OUTPUT_GIF} (${GIF_WIDTH}x${GIF_HEIGHT}, ${sizeKB} KB, ~${totalSeconds}s loop)`);
  } finally {
    await browser.close();
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
