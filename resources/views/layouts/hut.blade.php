<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · BO Palembang Sriwijaya</title>
    <meta name="description" content="@yield('description')">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0957c3">
    <link rel="icon" href="data:image/svg+xml;base64,{{ base64_encode(file_get_contents(resource_path('images/bri-131.svg'))) }}">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>{!! file_get_contents(resource_path('css/hut.css')) !!}</style>
    @stack('styles')
</head>
<body>
    @include('sweetalert::alert')
    @yield('content')
    @include('layouts.scripts-public')
    @stack('scripts')
</body>
</html>
