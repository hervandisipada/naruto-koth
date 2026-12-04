<?php
declare(strict_types=1);
require_once __DIR__ . '/api/helpers.php';

$roomKey = resolveRoomKey();
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Info Pendaftaran — Pengumuman (1280×536)</title>
  <style>
    :root {
      --panel: rgba(20, 25, 34, .96);
      --panel-light: rgba(36, 43, 56, .96);
      --border: rgba(148, 163, 184, .48);
      --text: #f8fafc;
      --muted: #cbd5e1;
      --accent: #facc15;
      --green: #4ade80;
      --blue: #38bdf8;
    }

    * {
      box-sizing: border-box;
    }

    html,
    body {
      width: 100%;
      height: 100%;
      margin: 0;
      overflow: hidden;
      background: transparent;
      color: var(--text);
      font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
    }

    body {
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .frame {
      width: min(100vw, calc(100vh * 1280 / 536));
      max-width: 1280px;
      max-height: 536px;
      aspect-ratio: 1280 / 536;
      font-size: clamp(13px, 1.45vw, 18.5px);
      padding: clamp(8px, .9vw, 12px);
      display: grid;
      grid-template-columns: minmax(0, 1fr) clamp(210px, 21vw, 268px);
      gap: clamp(8px, .9vw, 12px);
      align-items: stretch;
      overflow: hidden;
      border: 2px solid var(--border);
      border-radius: 14px;
      background: var(--panel);
      box-shadow: 0 10px 36px rgba(0, 0, 0, .65);
    }

    .left-col {
      min-width: 0;
      min-height: 0;
      display: flex;
      flex-direction: column;
      gap: clamp(6px, .65vw, 9px);
    }

    .top-bar {
      flex: 0 0 auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: clamp(5px, .55vw, 8px) clamp(10px, 1.1vw, 16px);
      border: 1px solid rgba(250, 204, 21, .65);
      border-radius: 9px;
      background: linear-gradient(90deg, rgba(70, 59, 28, .95), rgba(55, 45, 22, .95));
      color: #fef08a;
      font-weight: 900;
      line-height: 1.15;
    }

    .section-label {
      color: var(--accent);
      font-size: 1.12em;
      letter-spacing: .05em;
    }

    .ws-banner-text {
      font-size: 1.18em;
      letter-spacing: .04em;
    }

    .cards-row {
      min-height: 0;
      flex: 1 1 auto;
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      grid-template-rows: repeat(3, minmax(0, 1fr));
      gap: clamp(6px, .65vw, 9px);
    }

    .card {
      min-width: 0;
      min-height: 0;
      padding: clamp(6px, .7vw, 10px) clamp(10px, 1vw, 14px);
      border: 1px solid var(--border);
      border-radius: 10px;
      background: var(--panel-light);
      line-height: 1.25;
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: 3px;
    }

    .free-card {
      border-left: 5px solid var(--green);
    }

    .vip-card {
      border-left: 5px solid #facc15;
    }

    .srobot-card {
      border-left: 5px solid #a855f7;
    }

    .card-top {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
    }

    .tier-row {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      flex-shrink: 0;
    }

    .tier {
      display: inline-block;
      padding: 2px 10px;
      border-radius: 5px;
      font-size: 0.96em;
      font-weight: 900;
      letter-spacing: .04em;
    }

    .tier-match {
      padding: 2px 8px;
      border-radius: 5px;
      border: 1px solid rgba(255, 255, 255, .3);
      background: rgba(255, 255, 255, .12);
      color: var(--text);
      font-size: 0.88em;
      font-weight: 900;
    }

    .free-card .tier {
      border: 1px solid rgba(74, 222, 128, .55);
      background: rgba(34, 197, 94, .2);
      color: var(--green);
    }

    .vip-card .tier {
      border: 1px solid #facc15;
      background: rgba(250, 204, 21, .18);
      color: #facc15;
    }

    .srobot-card .tier {
      border: 1px solid #d8b4fe;
      background: linear-gradient(135deg, #581c87 0%, #7e22ce 60%, #9333ea 100%);
      color: #fff;
      text-shadow: 0 0 8px rgba(216, 180, 254, .7);
    }

    .card-price {
      color: #fde68a;
      font-weight: 800;
      font-size: 0.96em;
    }

    .card-main {
      color: var(--text);
      font-weight: 700;
      font-size: 0.98em;
    }

    .card-sub {
      color: var(--muted);
      font-weight: 400;
      font-size: 0.88em;
    }

    .hl-link {
      color: var(--blue);
      font-weight: 800;
    }

    .hl-menu {
      color: var(--accent);
      font-weight: 900;
    }

    .free-card .hl-menu {
      color: var(--green);
    }

    .hl-cmd {
      color: #ffffff;
      font-weight: 900;
    }

    .donate-ticker {
      flex: 0 0 auto;
      min-width: 0;
      display: flex;
      align-items: center;
      overflow: hidden;
      padding: clamp(5px, .55vw, 8px) clamp(10px, 1vw, 14px);
      border: 1px solid rgba(255, 255, 255, .22);
      border-left: 5px solid #fff;
      border-radius: 9px;
      background: rgba(0, 0, 0, .5);
      font-size: 0.92em;
      font-weight: 400;
      line-height: 1.2;
    }

    .donate-viewport {
      flex: 1 1 auto;
      min-width: 0;
      overflow: hidden;
    }

    .donate-track {
      display: flex;
      width: max-content;
      align-items: center;
      will-change: transform;
    }

    .donate-message {
      flex: 0 0 auto;
      white-space: nowrap;
    }

    .donate-ticker.is-overflowing .donate-track {
      will-change: transform;
    }

    .donate-ticker:not(.is-overflowing) .donate-track {
      width: 100%;
      justify-content: center;
    }

    .qr-panel {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 10px;
      padding: clamp(10px, 1vw, 14px);
      border: 1px solid var(--border);
      border-radius: 12px;
      background: rgba(12, 16, 23, .94);
      text-align: center;
    }

    .qr-box {
      background: #ffffff;
      padding: 10px;
      border-radius: 10px;
      line-height: 0;
      box-shadow: 0 4px 16px rgba(0, 0, 0, .5);
    }

    .qr-img {
      width: clamp(160px, 16.5vw, 214px);
      height: clamp(160px, 16.5vw, 214px);
      display: block;
      image-rendering: pixelated;
    }

    .qr-title {
      display: block;
      color: #fef08a;
      font-size: 1em;
      font-weight: 900;
      letter-spacing: .04em;
      line-height: 1.2;
    }

    .qr-link {
      display: block;
      color: var(--blue);
      font-size: 0.96em;
      font-weight: 900;
      margin-top: 3px;
      line-height: 1.2;
    }

    .qr-sub {
      display: block;
      color: var(--muted);
      font-size: 0.8em;
      font-weight: 600;
      margin-top: 3px;
      line-height: 1.2;
    }

    @media (max-width: 760px) {
      html,
      body {
        overflow: auto;
      }

      .frame {
        aspect-ratio: auto;
        max-height: none;
        grid-template-columns: minmax(0, 1fr);
        margin: 6px;
      }

      .cards-row {
        grid-template-rows: auto;
      }

      .qr-panel {
        flex-direction: row;
        justify-content: flex-start;
        gap: 12px;
        text-align: left;
      }
    }
  </style>
</head>

<body>
  <?php
  $sidebarActive = 'overlay';
  include __DIR__ . '/includes/sidebar.php';
  ?>
  <button type="button" class="koth-hamburger-btn overlay-menu-btn" onclick="kothToggleSidebar()"
    title="Buka Menu Navigasi"
    style="position: fixed; top: 8px; right: 8px; z-index: 99990; opacity: 0.25; background: rgba(0,0,0,0.6);"
    onmouseenter="this.style.opacity='1'" onmouseleave="this.style.opacity='0.25'">
    ☰
  </button>

  <main class="frame">
    <div class="left-col">
      <div class="top-bar">
        <span class="section-label">CARA DAFTAR</span>
        <span class="ws-banner-text">5 WS = DAPAT 1× VIP</span>
      </div>

      <section class="cards-row" aria-label="Cara mendaftar">
        <section class="card free-card" aria-label="Pendaftaran FREE">
          <div class="card-top">
            <div class="tier-row">
              <strong class="tier">FREE</strong>
              <span class="tier-match">1x</span>
            </div>
            <span class="card-price">Gratis • Follow + Tap-tap Layar</span>
          </div>
          <div class="card-main">
            Buka <span class="hl-link">linktr.ee/herzg</span> atau scan QR di kanan → pilih <span class="hl-menu">REQ FREE</span>
          </div>
          <div class="card-sub">Maks 1x daftar hingga antrean FREE kosong.</div>
        </section>

        <section class="card vip-card" aria-label="Pendaftaran VIP">
          <div class="card-top">
            <div class="tier-row">
              <strong class="tier">VIP</strong>
              <span class="tier-match">1x</span>
            </div>
            <span class="card-price">Gift 5 Coin / 1k Sociabuzz</span>
          </div>
          <div class="card-main">
            Ketik: <span class="hl-cmd">VIP NAMA CHAR</span> <span class="card-sub">(Cth: VIP KIBA KECIL)</span> • Atau via <span class="hl-link">linktr.ee/herzg / QR</span> → <span class="hl-menu">SUPPORT</span>
          </div>
          <div class="card-sub">Tanpa batasan daftar (harga di atas untuk 1x).</div>
        </section>

        <section class="card srobot-card" aria-label="Pendaftaran SROBOT">
          <div class="card-top">
            <div class="tier-row">
              <strong class="tier">SROBOT</strong>
              <span class="tier-match">1x</span>
            </div>
            <span class="card-price">Gift 30 Coin / 5k Sociabuzz</span>
          </div>
          <div class="card-main">
            Ketik: <span class="hl-cmd">SROBOT NAMA CHAR</span> <span class="card-sub">(Cth: SROBOT SHISUI)</span> • Atau via <span class="hl-link">linktr.ee/herzg / QR</span> → <span class="hl-menu">SUPPORT</span>
          </div>
          <div class="card-sub">Tanpa batasan daftar (harga di atas untuk 1x).</div>
        </section>
      </section>

      <footer class="donate-ticker" aria-label="Link daftar atau Sociabuzz">
        <div class="donate-viewport">
          <div class="donate-track">
            <span class="donate-message">Link daftar &amp; Sociabuzz: buka "linktr.ee/herzg" atau scan QR di kanan pakai Google Lens / kamera HP (QR tersedia juga di postingan tersemat).</span>
          </div>
        </div>
      </footer>
    </div>

    <aside class="qr-panel" aria-label="QR Code Linktree Pendaftaran dan Sociabuzz">
      <div class="qr-box">
        <img src="assets/qr-sociabuzz.png" alt="QR Code linktr.ee/herzg" class="qr-img">
      </div>
      <div>
        <strong class="qr-title">SCAN QR DAFTAR &amp; SOCIABUZZ</strong>
        <span class="qr-link">linktr.ee/herzg</span>
        <span class="qr-sub">Google Lens / Kamera HP</span>
      </div>
    </aside>
  </main>

  <script>
    (() => {
      const ticker = document.querySelector('.donate-ticker');
      const viewport = ticker.querySelector('.donate-viewport');
      const track = ticker.querySelector('.donate-track');
      const message = ticker.querySelector('.donate-message');
      const pauseDuration = 3000;
      const scrollSpeed = 65;
      let containerWidth = 0;
      let messageWidth = 0;
      let pos = 0;
      let phase = 'pause';
      let pauseStartedAt = null;
      let hasEnteredFromRight = false;
      let lastTime = null;
      let frameId = null;

      const animate = timestamp => {
        if (containerWidth <= 0 || messageWidth <= 0) {
          track.style.transform = 'translateX(0)';
          frameId = null;
          return;
        }

        if (phase === 'pause') {
          if (pauseStartedAt === null) pauseStartedAt = timestamp;
          track.style.transform = 'translateX(0)';
          if (timestamp - pauseStartedAt >= pauseDuration) {
            phase = 'scrolling';
            lastTime = timestamp;
          }
          frameId = requestAnimationFrame(animate);
          return;
        }

        if (lastTime === null) lastTime = timestamp;
        const dt = Math.min((timestamp - lastTime) / 1000, 0.1);
        lastTime = timestamp;

        pos -= scrollSpeed * dt;
        if (!hasEnteredFromRight && pos <= -messageWidth) {
          pos = containerWidth;
          hasEnteredFromRight = true;
        } else if (hasEnteredFromRight && pos <= 0) {
          pos = 0;
          hasEnteredFromRight = false;
          phase = 'pause';
          pauseStartedAt = timestamp;
        }
        track.style.transform = `translateX(${pos}px)`;

        frameId = requestAnimationFrame(animate);
      };

      const updateMarquee = () => {
        if (frameId !== null) {
          cancelAnimationFrame(frameId);
          frameId = null;
        }
        containerWidth = viewport.clientWidth;
        messageWidth = message.scrollWidth;
        const isOverflowing = containerWidth > 0 && messageWidth > 0;
        ticker.classList.toggle('is-overflowing', isOverflowing);
        pos = 0;
        phase = 'pause';
        pauseStartedAt = null;
        hasEnteredFromRight = false;
        lastTime = null;
        track.style.transform = 'translateX(0)';
        if (isOverflowing) {
          frameId = requestAnimationFrame(animate);
        }
      };

      window.addEventListener('load', updateMarquee);
      window.addEventListener('resize', updateMarquee);
      updateMarquee();
    })();
  </script>
</body>

</html>
