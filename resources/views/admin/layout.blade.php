<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ ucfirst($page ?? 'Sign in') }} · Wayline Admin</title>
<link rel="stylesheet" href="/admin.css">
<link rel="stylesheet" href="/scene.css">
<link rel="stylesheet" href="/insights.css">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('wayline-theme')||'light'}catch{}</script>
<script src="/insights.js" defer></script>
</head><body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
@foreach([
'flight'=>'M21 3Q19 1 16 5L13 8 3 6 1 8 10 13 6 18 3 17 2 18 6 21 9 23 10 22 9 19 14 15 19 23 21 21 17 11 20 8Q23 5 21 3Z',
'train'=>'M5 17V6Q5 3 8 3H16Q19 3 19 6V17Q19 19 17 19H7Q5 19 5 17ZM5 12H19M12 4V12M8 15H9M15 15H16M8 19L5 22M16 19L19 22',
'bus'=>'M4 19V6Q4 3 8 3H16Q20 3 20 6V19ZM4 7H20M4 13H20M7 16H9M15 16H17M6 19V22M18 19V22',
'hotel'=>'M3 21H21M5 21V3H16V21M16 10H20V21M9 21V17H12V21M8 7H9M12 7H13M8 11H9M12 11H13',
'overview'=>'M3 3H10V10H3ZM14 3H21V10H14ZM3 14H10V21H3ZM14 14H21V21H14Z',
'bookings'=>'M2 5H22V10A2 2 0 0 0 22 14V19H2V14A2 2 0 0 0 2 10ZM15 5V7M15 11V13M15 17V19',
'users'=>'M14 8A4 4 0 1 1 6 8A4 4 0 1 1 14 8M2 21Q2 15 10 15T18 21M17 4Q23 8 17 12M19 15Q22 16 22 20',
'trips'=>'M7 6A2.5 2.5 0 1 1 2 6A2.5 2.5 0 1 1 7 6M22 18A2.5 2.5 0 1 1 17 18A2.5 2.5 0 1 1 22 18M7 6H17Q23 6 20 11Q19 12 16 12H7Q1 12 4 17Q5 18 8 18H17',
'exit'=>'M10 3H4V21H10M9 12H22M17 7L22 12 17 17',
'rupee'=>'M6 4H18M6 9H18M10 4C18 4 18 14 7 14L15 22',
'arrow'=>'M4 12H20M14 6L20 12 14 18',
'cancel'=>'M21 12A9 9 0 1 1 3 12A9 9 0 1 1 21 12M9 9L15 15M15 9L9 15',
] as $symbol=>$path)
<symbol id="{{ $symbol }}" viewBox="0 0 24 24"><path d="{{ $path }}"/></symbol>
@endforeach
</defs></svg>
@yield('content')
</body></html>
