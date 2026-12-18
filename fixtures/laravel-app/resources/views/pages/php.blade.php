@php
    $directive = \Illuminate\Support\Str::upper('php directive');
    $greeting = (new \App\Services\Greeter())->greet('php directive');
@endphp
<?php $tag = \Illuminate\Support\Str::upper('php tag'); ?>
<p>{{ $directive }}</p>
<p>{{ $greeting }}</p>
<p>{{ $tag }}</p>
