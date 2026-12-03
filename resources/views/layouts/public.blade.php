<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'POLAR' }} | Polinela Career Hub</title>
    <link rel="stylesheet" href="{{ asset('css/polar-freelance-marketplace.css').'?v=20261201-profile-links' }}">
    @livewireStyles
    <style>
        :root{--polar-navy:#102b45;--polar-teal:#0aa99d;--polar-bg:#f5f7ff;--polar-line:#dce5f3;--polar-muted:#6b7d92}
        *{box-sizing:border-box}body{margin:0;background:var(--polar-bg);color:var(--polar-navy);font-family:Inter,"Segoe UI",Arial,sans-serif}
        .public-topbar{height:72px;background:#fff;border-bottom:1px solid var(--polar-line);display:flex;align-items:center;justify-content:space-between;padding:0 max(24px,calc((100vw - 1180px)/2));gap:20px}
        .public-brand{display:flex;align-items:center;gap:11px;color:var(--polar-navy);text-decoration:none;font-weight:800}.public-brand-mark{width:40px;height:40px;background:var(--polar-navy);color:#fff;border-radius:11px;display:grid;place-items:center;font-size:22px}.public-brand small{display:block;color:var(--polar-muted);font-size:11px;font-weight:500}
        .public-topbar a.back{color:#fff;background:var(--polar-navy);padding:10px 16px;border-radius:9px;text-decoration:none;font-weight:650;font-size:13px}
        .public-main{max-width:1180px;margin:0 auto;padding:34px 24px 60px}.public-card{background:#fff;border:1px solid var(--polar-line);border-radius:16px;box-shadow:0 10px 28px rgba(16,43,69,.045);padding:24px}.public-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:18px}.public-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:20px}.public-stat{background:#f5f8fd;border:1px solid #e5edf7;border-radius:12px;padding:14px}.public-stat small{display:block;color:var(--polar-muted);font-size:11px}.public-stat strong{display:block;font-size:22px;margin-top:5px}.public-profile-head{display:flex;align-items:center;gap:18px}.public-avatar{width:88px;height:88px;border-radius:50%;background:#ddf6f1;display:grid;place-items:center;overflow:hidden;font-size:27px;font-weight:800;color:#008579;flex-shrink:0}.public-avatar img{width:100%;height:100%;object-fit:cover}.public-avatar [hidden]{display:none!important}.public-kicker{font-size:11px;letter-spacing:.08em;color:#008b80;font-weight:800}.public-title{margin:6px 0 5px;font-size:27px;line-height:1.2}.public-muted{color:var(--polar-muted);line-height:1.65;font-size:13px}.public-section{margin-top:20px}.public-section h2{font-size:17px;margin:0 0 14px}.public-portfolio-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.public-portfolio{border:1px solid var(--polar-line);border-radius:12px;overflow:hidden;background:#fff}.public-portfolio img{width:100%;height:150px;object-fit:cover;background:#eaf0fa}.public-portfolio-body{padding:14px}.public-portfolio h3{margin:0 0 6px;font-size:14px}.public-portfolio p{font-size:12px;color:var(--polar-muted);line-height:1.6;margin:0}.public-chip{display:inline-block;background:#edf5fb;color:#214c70;border-radius:99px;padding:5px 9px;font-size:10px;margin:8px 4px 0 0}.public-review{padding:14px 0;border-top:1px solid #edf1f6}.public-review:first-of-type{border-top:0}.public-review strong{font-size:13px}.public-review p{margin:7px 0;color:#40536a;font-size:13px;line-height:1.6}.public-project-row{display:flex;justify-content:space-between;gap:15px;border-top:1px solid #edf1f6;padding:12px 0;font-size:13px}.public-empty{padding:20px;border:1px dashed var(--polar-line);border-radius:12px;color:var(--polar-muted);font-size:13px;text-align:center}.public-legal-list{display:grid;gap:9px}.public-legal-row{display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--polar-line);border-radius:11px;background:#fbfcff;min-width:0}.public-legal-file{display:grid;place-items:center;width:38px;height:38px;flex:none;border-radius:9px;background:#eaf5f2;color:#087e72;font-size:10px;font-weight:850}.public-legal-copy{display:grid;gap:3px;flex:1;min-width:0}.public-legal-copy strong{font-size:12px;overflow-wrap:anywhere}.public-legal-copy small{font-size:10px;color:var(--polar-muted)}.public-legal-row>a{flex:none;padding:8px 10px;border-radius:8px;background:#102b45;color:#fff;text-decoration:none;font-size:10px;font-weight:750;white-space:nowrap}@media(max-width:520px){.public-legal-row{align-items:flex-start;flex-wrap:wrap}.public-legal-row>a{margin-left:50px}}
        @media(max-width:760px){.public-grid{grid-template-columns:1fr}.public-stats{grid-template-columns:repeat(2,1fr)}.public-portfolio-grid{grid-template-columns:1fr}.public-main{padding:22px 15px 40px}.public-topbar{padding:0 16px}.public-title{font-size:22px}}
    </style>
</head>
<body>
<header class="public-topbar">
    <a class="public-brand" href="/"><span class="public-brand-mark">P</span><span>POLAR<small>Polinela Career Hub</small></span></a>
    <a class="back" href="javascript:history.back()">Kembali</a>
</header>
<main class="public-main">{{ $slot }}</main>
@livewireScripts
</body>
</html>
