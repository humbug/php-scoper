@use('App\Models\Post')
@use('Illuminate\Support\Str', 'S')
<p>{{ Post::query()->count() }} posts</p>
<p>{{ S::upper('imported class') }}</p>
