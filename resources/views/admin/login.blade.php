<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="margin:0">
<style>
    body{margin:0;background:#1b1f5e}
    .bp{--ink:#171a45;--sun:#ff8a3d;--gold:#ffd166;--soft:#666a8f;
        position:relative;overflow:hidden;min-height:100vh;display:grid;place-items:center;padding:32px 16px 190px;
        font-family:"Trebuchet MS","Segoe UI",system-ui,sans-serif;color:var(--ink);
        background:linear-gradient(180deg,#14174a 0%,#3b2f7d 45%,#b4518a 75%,#ff9a62 100%)}
    .bp *{box-sizing:border-box}
    .bp svg{fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .bp-sky{position:absolute;inset:0;width:100%;height:100%;color:rgba(255,255,255,.55)}
    .bp-plane{fill:#fff;stroke:none}
    .bp-pass{position:relative;z-index:1;width:100%;max-width:820px;display:grid;grid-template-columns:270px 1fr;filter:drop-shadow(0 30px 40px rgba(10,8,45,.45))}
    .bp-stub,.bp-form{padding:36px}
    .bp-stub{display:flex;flex-direction:column;justify-content:space-between;gap:28px;color:#fff;background:var(--ink);border-radius:24px 0 0 24px;border-right:3px dashed rgba(255,255,255,.45)}
    .bp-brand{display:flex;align-items:center;gap:10px;font-size:24px;font-weight:700}
    .bp-brand svg{width:26px;height:26px;color:var(--gold)}
    .bp-trip{display:flex;align-items:center;justify-content:space-between;font-size:38px;font-weight:700;letter-spacing:1px}
    .bp-trip svg{width:28px;height:28px;color:var(--sun);transform:rotate(45deg)}
    .bp-modes{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .bp-modes li{display:flex;align-items:center;gap:8px;padding:10px;border-radius:12px;background:rgba(255,255,255,.1);font-size:14px}
    .bp-modes svg{width:20px;height:20px;flex:none;color:var(--gold)}
    .bp-code{height:56px;background:repeating-linear-gradient(90deg,#fff 0 2px,transparent 2px 5px,#fff 5px 9px,transparent 9px 11px)}
    .bp-form{display:grid;gap:18px;background:#fffaf5;border-radius:0 24px 24px 0}
    .bp-form h1{margin:0;font-size:34px}
    .bp-form p{margin:-12px 0 4px;color:var(--soft)}
    .bp-form .bp-error{margin:0;padding:12px;border-radius:10px;background:#ffe3e3;color:#97161b}
    .bp-form label{display:grid;gap:6px;font-size:14px;font-weight:700}
    .bp-form input{width:100%;margin:0;padding:12px 2px;font:inherit;font-size:17px;color:var(--ink);background:transparent;border:0;border-bottom:2px solid #d9d3e6;border-radius:0}
    .bp-form input:focus{outline:0;border-bottom-color:var(--sun)}
    .bp-form button{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;margin:10px 0 0;padding:15px;font:inherit;font-size:17px;font-weight:700;color:var(--ink);background:linear-gradient(90deg,var(--gold),var(--sun));border:0;border-radius:999px;cursor:pointer}
    .bp-form button svg{width:20px;height:20px}
    .bp-form button:hover{filter:brightness(1.07)}
    .bp-form button:focus-visible{outline:3px solid var(--ink);outline-offset:3px}

    /* ground scene: hotel, train, bus */
    .bp-ground{position:absolute;left:0;right:0;bottom:0;height:170px;pointer-events:none}
    .bp-rail,.bp-road{position:absolute;left:0;right:0}
    .bp-rail{bottom:74px;height:5px;background:repeating-linear-gradient(90deg,#171a45 0 14px,#8b6b80 14px 22px)}
    .bp-road{bottom:0;height:42px;background:#171a45}
    .bp-road::after{content:"";position:absolute;left:0;right:0;top:28px;height:3px;background:repeating-linear-gradient(90deg,var(--gold) 0 24px,transparent 24px 48px)}
    .bp .bp-ground svg{position:absolute;stroke:none}
    .bp-hotel{right:4%;bottom:79px}
    .bp-win{animation:bp-blink 3s steps(1) infinite}
    .bp-train{bottom:78px;left:-320px;animation:bp-right 13s linear infinite}
    .bp-bus{bottom:18px;left:100%;animation:bp-left 10s linear infinite}
    @keyframes bp-right{to{left:100%}}
    @keyframes bp-left{to{left:-160px}}
    @keyframes bp-blink{50%{opacity:.25}}

    @media (max-width:700px){
        .bp-pass{grid-template-columns:1fr;max-width:420px}
        .bp-stub,.bp-form{padding:26px}
        .bp-stub{border-radius:24px 24px 0 0;border-right:0;border-bottom:3px dashed rgba(255,255,255,.45)}
        .bp-code{display:none}
        .bp-form{border-radius:0 0 24px 24px}
    }
    @media (prefers-reduced-motion:reduce){
        .bp-plane{display:none}
        .bp-train,.bp-bus,.bp-win{animation:none}
        .bp-train{left:5%}.bp-bus{left:65%}
    }
</style>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="flight" viewBox="0 0 24 24"><path d="M10 14L3 11 21 3 13 21 10 14 21 3"/></symbol>
    <symbol id="train" viewBox="0 0 24 24"><path d="M6 3H18V17H6ZM6 11H18M9 21L11 17M15 21L13 17"/></symbol>
    <symbol id="bus" viewBox="0 0 24 24"><path d="M4 4H20V18H4ZM4 12H20M7 18V21M17 18V21"/></symbol>
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M5 12H19M13 6L19 12 13 18"/></symbol>
</svg>

<main class="bp">
    <svg class="bp-sky" viewBox="0 0 1200 800" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <path d="M-40 240Q500 -90 1240 190" stroke-dasharray="6 10"/>
        <path class="bp-plane" d="M18 0L-10 -5 -18 -16H-23L-18 -3 -28 -2 -33 -8H-36L-33 0 -36 8H-33L-28 2 -18 3 -23 16H-18L-10 5Z">
            <animateMotion dur="14s" repeatCount="indefinite" rotate="auto" path="M-40 240Q500 -90 1240 190"/>
        </path>
    </svg>

    <div class="bp-ground" aria-hidden="true">
        <div class="bp-rail"></div>
        <div class="bp-road"></div>

        <svg class="bp-hotel" width="90" height="90" viewBox="0 0 90 90">
            <path fill="#171a45" d="M10 90V12H80V90Z"/>
            <text x="45" y="28" text-anchor="middle" font-size="13" font-weight="700" fill="#ffd166">HOTEL</text>
            <path class="bp-win" fill="#ffd166" d="M20 36h12v10H20zM58 36h12v10H58zM39 54h12v10H39z"/>
            <path class="bp-win" style="animation-delay:-1.5s" fill="#ffd166" d="M39 36h12v10H39zM20 54h12v10H20zM58 54h12v10H58z"/>
            <path fill="#ff8a3d" d="M37 72h16v18H37z"/>
        </svg>

        <svg class="bp-train" width="300" height="46" viewBox="0 0 300 46">
            <path fill="#fffaf5" d="M0 6H92V36H0ZM98 6H190V36H98ZM196 6H270Q296 12 300 36H196Z"/>
            <path fill="#3b2f7d" d="M10 13h18v11H10zM37 13h18v11H37zM64 13h18v11H64zM108 13h18v11h-18zM135 13h18v11h-18zM162 13h18v11h-18zM206 13h18v11h-18zM233 13h18v11h-18zM262 14h13l10 11h-23z"/>
            <path fill="#ff8a3d" d="M0 28H92v4H0zM98 28h92v4H98zM196 28h101l1 4H196z"/>
            <g fill="#171a45"><circle cx="18" cy="39" r="6"/><circle cx="74" cy="39" r="6"/><circle cx="116" cy="39" r="6"/><circle cx="172" cy="39" r="6"/><circle cx="214" cy="39" r="6"/><circle cx="276" cy="39" r="6"/></g>
        </svg>

        <svg class="bp-bus" width="130" height="58" viewBox="0 0 130 58">
            <rect fill="#ffd166" x="2" y="4" width="126" height="42" rx="10"/>
            <path fill="#3b2f7d" d="M8 12h20v16H8zM34 12h20v16H34zM60 12h20v16H60zM86 12h20v16H86zM112 12h10v16h-10z"/>
            <g fill="#171a45" stroke="#fff"><circle cx="30" cy="46" r="10"/><circle cx="100" cy="46" r="10"/></g>
        </svg>
    </div>

    <div class="bp-pass">
        <div class="bp-stub">
            <strong class="bp-brand"><svg><use href="#flight"/></svg>Wayline</strong>
            <div class="bp-trip" aria-hidden="true">DEL <svg><use href="#flight"/></svg> BOM</div>
            <ul class="bp-modes">
                <li><svg><use href="#flight"/></svg>Flights</li>
                <li><svg><use href="#train"/></svg>Trains</li>
                <li><svg><use href="#bus"/></svg>Buses</li>
                <li><svg viewBox="0 0 24 24"><path d="M4 21V4H16V21M16 10H21V21M2 21H22M8 8H9M12 8H12.5M8 12H9M12 12H12.5M9 21V17H11V21"/></svg>Hotels</li>
            </ul>
            <div class="bp-code" aria-hidden="true"></div>
        </div>

        <form class="bp-form" method="post" action="/admin/login">
            <h1>Welcome aboard</h1>
            <p>Sign in to your Wayline admin account.</p>
            <label>Email address
                <input required name="email" type="email" value="" autocomplete="username" autofocus>
            </label>
            <label>Password
                <input required name="password" type="password" autocomplete="current-password">
            </label>
            <button type="submit">Sign in <svg><use href="#arrow"/></svg></button>
        </form>
    </div>
</main>