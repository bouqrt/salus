<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Salus · Espace patient</title>
@vite(['resources/css/app.css','resources/js/app.jsx'])
</head>
<body>
<div id="root" data-demo="{{ (int)config('salus.demo') }}" data-session="{{ (int)auth()->check() }}"></div>
<noscript>Activez JavaScript pour accéder à votre espace patient.</noscript>
</body>
</html>
