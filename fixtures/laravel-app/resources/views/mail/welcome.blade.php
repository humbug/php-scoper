<x-mail::message>
# Welcome {{ $user->name }}

<x-mail::button :url="'http://localhost'">
Open
</x-mail::button>

<x-mail::panel>
Panel
</x-mail::panel>

<x-mail::table>
| Key | Value |
|-----|-------|
| A   | B     |
</x-mail::table>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
