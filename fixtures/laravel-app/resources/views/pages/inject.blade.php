@inject('greeter', 'App\Services\Greeter')
@inject('config', 'Illuminate\Contracts\Config\Repository')
<p>{{ $greeter->greet('injected service') }}</p>
<p>{{ $config->get('app.env') }}</p>
