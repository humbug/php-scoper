@extends('layouts.app')

@section('title', 'Title of the page')

@section('sidebar')
    @parent
    <p>Sidebar of the page</p>
@endsection

@push('scripts')
    <script src="page.js"></script>
@endpush

@section('content')
    <p>Content of the page</p>
    @include('partials.item', ['item' => 'Included'])
    @each('partials.item', ['First', 'Second'], 'item')
@endsection
