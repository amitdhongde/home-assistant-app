<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071426">
    <meta name="description" content="Home Assistant Home Hub — a connected platform for your home and facility.">
    <title>@yield('title', 'Sign In') · Home Assistant</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    @yield('content')
</body>
</html>
