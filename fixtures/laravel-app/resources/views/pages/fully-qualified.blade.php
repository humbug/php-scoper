<p>{{ \App\Models\User::query()->count() }} users</p>
<p>{{ App\Models\Post::class === get_class($ownPost) ? 'Same class' : 'Other class' }}</p>
<p>{{ \Illuminate\Support\Str::upper('framework class') }}</p>
<script>const values = {{ Illuminate\Support\Js::from(['a', 'b']) }};</script>
