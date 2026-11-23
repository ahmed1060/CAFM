<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>MyClicx FM Solutions API</title>
  <meta name="description" content="MyClicx FM Solutions – Facility Management System API" />

  <!-- Optional: sleek premium font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">

  <style>
    :root{
      --bg0:#0b0d10;
      --bg1:#0e1217;
      --card:rgba(255,255,255,.06);
      --stroke:rgba(255,255,255,.12);
      --stroke2:rgba(255,255,255,.18);

      --fg:#ffffff;
      --muted:rgba(255,255,255,.72);
      --muted2:rgba(255,255,255,.52);

      --glow1:rgba(255,255,255,.10);
      --glow2:rgba(120, 160, 255, .10);
      --shadow:rgba(0,0,0,.55);
    }

    *{box-sizing:border-box}
    html,body{height:100%}

    body{
      margin:0;
      color:var(--fg);
      background:
        radial-gradient(900px 500px at 20% 60%, var(--glow2), transparent 60%),
        radial-gradient(800px 480px at 70% 35%, var(--glow1), transparent 65%),
        linear-gradient(180deg, var(--bg0), var(--bg1));
      font-family: Manrope, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial;
      overflow-x:hidden;
    }

    /* subtle grain for luxury feel */
    body:before{
      content:"";
      position:fixed;
      inset:0;
      pointer-events:none;
      opacity:.10;
      background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='260' height='260'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='260' height='260' filter='url(%23n)' opacity='.35'/%3E%3C/svg%3E");
      mix-blend-mode:overlay;
    }

    .wrap{
      min-height:100%;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:56px 20px 84px;
    }

    .shell{
      width:min(1140px, 100%);
      position:relative;
    }

    .hero{
      display:flex;
      align-items:center;
      gap:40px;
      padding:34px 26px;
      border-radius:26px;
      background:linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.035));
      border:1px solid var(--stroke);
      box-shadow: 0 30px 90px var(--shadow);
      backdrop-filter: blur(10px);
    }

    .logo{
      width:178px;
      height:178px;
      border-radius:26px;
      display:grid;
      place-items:center;
      border:1px solid rgba(255,255,255,.10);
      background:
        radial-gradient(200px 140px at 30% 20%, rgba(255,255,255,.10), transparent 60%),
        radial-gradient(240px 160px at 70% 80%, rgba(120,160,255,.10), transparent 62%),
        rgba(255,255,255,.02);
      box-shadow: 0 20px 60px rgba(0,0,0,.45);
      flex:0 0 auto;
    }

    .logo img{
      width:140px;
      height:140px;
      object-fit:contain;
      filter: drop-shadow(0 12px 18px rgba(0,0,0,.35));
    }

    .wordmark{
      flex:1;
      display:flex;
      flex-direction:column;
      gap:14px;
      max-width:760px;
    }

    .brand{
      margin:0;
      font-size:86px;
      line-height:0.95;
      font-weight:800;
      letter-spacing:-0.035em;
      text-transform:lowercase;
    }

    .subline{
      display:flex;
      flex-wrap:wrap;
      gap:10px;
      align-items:center;
    }

    .subtitle{
      margin:0;
      font-size:18px;
      font-weight:700;
      letter-spacing:.2px;
      color:rgba(255,255,255,.78);
    }

    .pill{
      font-size:12px;
      font-weight:700;
      letter-spacing:.4px;
      color:rgba(255,255,255,.72);
      padding:7px 10px;
      border-radius:999px;
      border:1px solid var(--stroke);
      background:rgba(255,255,255,.045);
    }

    .desc{
      margin:0;
      color:var(--muted);
      font-size:16px;
      line-height:1.65;
      max-width:62ch;
    }

    .actions{
      display:flex;
      flex-wrap:wrap;
      gap:12px;
      margin-top:8px;
    }

    a.btn{
      text-decoration:none;
      color:var(--fg);
      padding:11px 14px;
      border-radius:14px;
      border:1px solid var(--stroke);
      background:rgba(255,255,255,.05);
      font-weight:700;
      font-size:14px;
      transition: transform .12s ease, border-color .12s ease, background .12s ease;
      backdrop-filter: blur(8px);
    }

    a.btn:hover{
      transform: translateY(-1px);
      border-color: var(--stroke2);
      background: rgba(255,255,255,.08);
    }

    a.btn.primary{
      background: linear-gradient(180deg, rgba(255,255,255,.18), rgba(255,255,255,.08));
      border-color: rgba(255,255,255,.22);
    }

    .meta{
      margin-top:10px;
      color:var(--muted2);
      font-size:13px;
      display:flex;
      flex-wrap:wrap;
      gap:10px;
      align-items:center;
    }

    code{
      background:rgba(0,0,0,.25);
      padding:3px 10px;
      border-radius:999px;
      border:1px solid rgba(255,255,255,.10);
      color:rgba(255,255,255,.9);
    }

    .footer{
      position:fixed;
      left:0;
      right:0;
      bottom:0;
      padding:16px 18px;
      display:flex;
      justify-content:center;
    }

    .footer .inner{
      width:min(1140px, 100%);
      display:flex;
      justify-content:space-between;
      gap:12px;
      color:var(--muted2);
      font-size:12px;
      padding:0 6px;
    }

    .footer a{
      color:rgba(255,255,255,.65);
      text-decoration:none;
    }
    .footer a:hover{ text-decoration:underline; }

    @media (max-width: 920px){
      .hero{flex-direction:column; text-align:center; padding:26px 18px;}
      .brand{font-size:60px;}
      .desc{margin-inline:auto;}
      .subline{justify-content:center;}
      .footer .inner{flex-direction:column; align-items:center;}
    }
  </style>
</head>

<body>
  <main class="wrap">
    <div class="shell">
      <section class="hero" aria-label="MyClicx FM Solutions API">
        <div class="logo" aria-label="Logo">
          <!-- Put your FM logo at /logo.png (or change this path) -->
          <img src="/logo.png" alt="MyClicx FM Solutions Logo" />
        </div>

        <div class="wordmark">
          <h1 class="brand">myclicx</h1>

          <div class="subline">
            <p class="subtitle">MyClicx FM Solutions</p>
            <span class="pill">Facility Management API</span>
          </div>

          <p class="desc">
            A premium-grade API for buildings, compounds, and asset operations—designed for secure integrations, automation,
            and enterprise reliability.
          </p>

          <div class="actions">
            <a class="btn primary" href="/docs">API Documentation</a>
            <a class="btn" href="/status">System Status</a>
            <a class="btn" href="mailto:support@myclicx.com">Support</a>
          </div>

          <div class="meta">
            Base URL: <code>{{ config('app.url') }}</code>
            <span>·</span>
            <span>© <span id="y"></span> MyClicx</span>
          </div>
        </div>
      </section>
    </div>
  </main>

  <footer class="footer">
    <div class="inner">
      <div>MyClicx FM Solutions API</div>
      <div>
        <a href="/privacy">Privacy</a> ·
        <a href="/terms">Terms</a>
      </div>
    </div>
  </footer>

  @vite('resources/js/app.js')

  <script>
    document.getElementById("y").textContent = new Date().getFullYear();
  </script>
</body>
</html>
