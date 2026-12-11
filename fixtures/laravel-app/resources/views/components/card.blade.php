@props(['title', 'footer' => null])
<div {{ $attributes->merge(['class' => 'card']) }}>
    <h1>{{ $title }}</h1>
    {{ $slot }}
    @isset($footer)
        <footer>{{ $footer }}</footer>
    @endisset
</div>
