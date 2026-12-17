<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#103f37">
<title>کافه {{ $brand->fa }} | {{ $brand->en }}</title>
<link rel="icon" href="{{ $brand->favicon ?: '/media/icon-192.png' }}">
<link rel="apple-touch-icon" href="/media/icon-192.png">
<link rel="manifest" href="/manifest.webmanifest">
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body><div id="app"></div></body>
</html>
