<x-card title="Anonymous" class="wide" :data-posts="$user->posts->count()">
    <p>Body</p>
    <x-card-note />
    <x-slot:footer>Footer</x-slot:footer>
</x-card>
<x-card title="Attributes" @class(['plain', 'active' => true, 'hidden' => false])>
    <p>Body</p>
</x-card>
@component('components.card', ['title' => 'Directive'])
    <p>Body</p>
@endcomponent
