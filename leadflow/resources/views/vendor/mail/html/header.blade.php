@props(['url'])
{{-- PNG, not SVG: Gmail and Outlook do not display SVG. asset() gives an absolute URL from APP_URL. --}}
<tr>
<td class="header">
<a href="{{ $url }}">
<img src="{{ asset('images/logo.png') }}" width="204" height="60" alt="{{ config('app.name') }} - {{ config('brand.tagline') }}">
</a>
</td>
</tr>
