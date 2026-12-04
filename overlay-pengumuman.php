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
  <title>Info Pendaftaran — Pengumuman</title>
  <style>
    :root {
      --panel: rgba(31, 36, 44, .96);
      --panel-light: rgba(48, 55, 66, .96);
      --border: #858f9e;
      --text: #f7f7f7;
      --muted: #c4cbd4;
      --accent: #f2c94c;
      --green: #86efac;
      --blue: #7dd3fc;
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
      font-family: Consolas, "Courier New", monospace;
    }

    body {
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .frame {
      width: min(100vw, 1280px);
      max-width: 1280px;
      font-size: clamp(11.5px, 1.08vw, 13.8px);
      padding: 6px 8px;
      display: grid;
      grid-template-columns: minmax(0, 1fr) auto;
      gap: 8px;
      align-items: stretch;
      overflow: hidden;
      border: 2px solid var(--border);
      border-radius: 12px;
      background: var(--panel);
      box-shadow: 0 8px 30px #0008;
    }

    .left-col {
      min-width: 0;
      display: flex;
      flex-direction: column;
      gap: 5px;
    }

    .top-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 4px 10px;
      border: 1px solid #e8c65c;
      border-radius: 7px;
      background: #463b1c;
      color: #ffe58a;
      font-weight: 900;
      line-height: 1.15;
    }

    .section-label {
      color: var(--accent);
      font-size: 1.05em;
      letter-spacing: .06em;
    }

    .ws-banner-text {
      font-size: 1.12em;
      letter-spacing: .04em;
    }

    .cards-row {
      min-height: 0;
      flex: 1 1 auto;
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 6px;
    }

    .card {
      min-width: 0;
      padding: 6px 9px;
      border: 1px solid var(--border);
      border-radius: 8px;
      background: var(--panel-light);
      line-height: 1.24;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      gap: 2px;
    }

    .free-card {
      border-left: 4px solid var(--green);
    }

    .vip-card {
      border-left: 4px solid #FFD700;
    }

    .srobot-card {
      border-left: 4px solid #a855f7;
    }

    .tier-row {
      display: flex;
      align-items: center;
      gap: 6px;
      margin-bottom: 2px;
    }

    .tier {
      display: block;
      width: fit-content;
      padding: 1px 8px;
      border-radius: 4px;
      font-size: 0.92em;
      font-weight: 900;
    }

    .tier-match {
      padding: 1px 7px;
      border-radius: 4px;
      border: 1px solid rgba(255, 255, 255, .28);
      background: rgba(255, 255, 255, .12);
      color: var(--text);
      font-size: 0.85em;
      font-weight: 900;
    }

    .free-card .tier {
      border: 1px solid rgba(134, 239, 172, .5);
      background: rgba(34, 197, 94, .18);
      color: var(--green);
    }

    .vip-card .tier {
      border: 1px solid #FFD700;
      background: rgba(255, 215, 0, .16);
      color: #FFD700;
    }

    .srobot-card .tier {
      border: 1px solid #d8b4fe;
      background: linear-gradient(135deg, #581c87 0%, #7e22ce 60%, #9333ea 100%);
      color: #fff;
      text-shadow: 0 0 8px rgba(216, 180, 254, .7);
    }

    .gift {
      color: var(--muted);
    }

    .example {
      display: block;
      color: var(--text);
      font-weight: 800;
    }

    .hl-link {
      color: var(--blue);
      font-weight: 900;
    }

    .hl-menu {
      color: var(--accent);
      font-weight: 900;
    }

    .free-card .hl-menu {
      color: var(--green);
    }

    .free-note {
      font-weight: 400;
      font-size: 0.88em;
      color: var(--muted);
    }

    .donate-ticker {
      min-width: 0;
      display: flex;
      align-items: center;
      overflow: hidden;
      padding: 4px 10px;
      border: 1px solid rgba(255, 255, 255, .2);
      border-left: 4px solid #fff;
      border-radius: 7px;
      background: rgba(0, 0, 0, .45);
      font-size: 0.94em;
      font-weight: 400;
      line-height: 1.15;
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
      gap: 4px;
      padding: 6px 8px;
      border: 1px solid var(--border);
      border-radius: 9px;
      background: rgba(18, 22, 28, .92);
      text-align: center;
    }

    .qr-box {
      background: #ffffff;
      padding: 6px;
      border-radius: 7px;
      line-height: 0;
      box-shadow: 0 2px 10px rgba(0, 0, 0, .45);
    }

    .qr-img {
      width: clamp(114px, 10.6vw, 138px);
      height: clamp(114px, 10.6vw, 138px);
      display: block;
      image-rendering: pixelated;
    }

    .qr-title {
      display: block;
      color: #ffe58a;
      font-size: 0.92em;
      font-weight: 900;
      letter-spacing: .04em;
      line-height: 1.1;
    }

    .qr-sub {
      display: block;
      color: var(--muted);
      font-size: 0.78em;
      font-weight: 700;
      line-height: 1.1;
    }

    @media (max-width: 760px) {

      html,
      body {
        overflow: auto;
      }

      .frame {
        grid-template-columns: minmax(0, 1fr);
        margin: 6px;
      }

      .cards-row {
        grid-template-columns: minmax(0, 1fr);
      }

      .qr-panel {
        flex-direction: row;
        justify-content: flex-start;
        gap: 10px;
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
          <div class="tier-row">
            <strong class="tier">FREE</strong>
            <span class="tier-match">1x</span>
          </div>
          <span>Follow + tap-tap, buka link <span class="hl-link">linktr.ee/herzg</span> atau scan QR di
            kanan (Google Lens / kamera HP).</span>
          <span class="example">Pilih menu: <span class="hl-menu">REQ FREE</span></span>
          <span class="free-note">Maks 1x daftar hingga antrean FREE kosong.</span>
        </section>
        <section class="card vip-card" aria-label="Pendaftaran VIP">
          <div class="tier-row">
            <strong class="tier">VIP</strong>
            <span class="tier-match">1x</span>
          </div>
          <span class="gift">Gift 5 coin / 1k di Sociabuzz</span>
          <span class="example">Ketik: VIP NAMA CHAR <span class="free-note">(Cth: VIP KIBA (KECIL))</span></span>
          <span>Atau boleh juga daftar char lewat <span class="hl-link">linktr.ee/herzg / QR di kanan</span> → <span
              class="hl-menu">SUPPORT</span></span>
          <span class="free-note">Tanpa batasan (harga di atas hanya untuk 1x).</span>
        </section>
        <section class="card srobot-card" aria-label="Pendaftaran SROBOT">
          <div class="tier-row">
            <strong class="tier">SROBOT</strong>
            <span class="tier-match">1x</span>
          </div>
          <span class="gift">Gift 30 coin / 5k di Sociabuzz</span>
          <span class="example">Ketik: SROBOT NAMA CHAR <span class="free-note">(Cth: SROBOT SHISUI)</span></span>
          <span>Atau boleh juga daftar char lewat <span class="hl-link">linktr.ee/herzg / QR di kanan</span> → <span
              class="hl-menu">SUPPORT</span></span>
          <span class="free-note">Tanpa batasan (harga di atas hanya untuk 1x).</span>
        </section>
      </section>
      <footer class="donate-ticker" aria-label="Link daftar atau Sociabuzz">
        <div class="donate-viewport">
          <div class="donate-track">
            <span class="donate-message">Link daftar &amp; Sociabuzz ada di "linktr.ee/herzg" atau scan QR di
              sebelah kanan pakai Google Lens / kamera HP (QR Code nya tersedia juga di postingan tersemat).</span>
          </div>
        </div>
      </footer>
    </div>
    <aside class="qr-panel" aria-label="QR Code Linktree Pendaftaran dan Sociabuzz">
      <div class="qr-box">
        <img src="assets/qr-sociabuzz.png" alt="QR Code linktr.ee/herzg" class="qr-img">
      </div>
      <div>
        <strong class="qr-title">SCAN QR DAFTAR / SOCIABUZZ</strong>
        <span class="qr-sub">linktr.ee/herzg • Google Lens / Kamera</span>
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