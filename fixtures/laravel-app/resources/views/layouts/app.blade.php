<html>
<head>
    <title>@yield('title', 'Default title')</title>
    @stack('scripts')
</head>
<body>
    @section('sidebar')
        <p>Sidebar of the layout</p>
    @show
    <main>@yield('content')</main>
</body>
</html>
