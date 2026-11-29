{{--
    Layout of every demo page. Loads the stylesheet and scripts of the library named
    by the `lib` route parameter from the local npm install, in the head, so they exist
    before any chart script runs. `$slot` is set for Livewire pages, `@yield('content')`
    for plain Blade pages; `$transition` turns on cross-document view transitions; `?hook=1`
    includes `charts::livewire` in the layout (the workaround for a first chart that arrives late).
--}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Charts e2e</title>
    @foreach (\Workbench\App\Support\Demo::ASSETS[request()->route('lib')] ?? [] as $asset)
        @if (str_ends_with($asset, '.css'))
            <link rel="stylesheet" href="/vendor-js/{{ $asset }}">
        @else
            <script src="/vendor-js/{{ $asset }}"></script>
        @endif
    @endforeach
    @if (!empty($transition))
        <style>@view-transition { navigation: auto; }</style>
        {{-- Records whether the browser actually ran a view transition for this page load (read by the tests). --}}
        <script>addEventListener('pagereveal', function (event) { sessionStorage.setItem('viewTransition', event.viewTransition ? 'yes' : 'no'); });</script>
    @endif
    @if (isset($slot))
        @livewireStyles
    @endif
</head>
<body>
    {{ $slot ?? '' }}
    @yield('content')
    @if (isset($slot))
        @livewireScripts
    @endif
    @if (request()->boolean('hook'))
        @include('charts::livewire')
    @endif
</body>
</html>
