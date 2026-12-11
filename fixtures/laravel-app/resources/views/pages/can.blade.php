@auth
    <p>Authenticated as {{ auth()->user()->email }}</p>
@endauth
@can('update', $ownPost)
    <p>Can update the post {{ $ownPost->id }}</p>
@endcan
@cannot('update', $otherPost)
    <p>Cannot update the post {{ $otherPost->id }}</p>
@endcannot
@canany(['update', 'delete'], $ownPost)
    <p>Can update or delete the post {{ $ownPost->id }}</p>
@endcanany
@can('create', 'App\Models\Post')
    <p>Can create a post</p>
@else
    <p>Cannot create a post</p>
@endcan
