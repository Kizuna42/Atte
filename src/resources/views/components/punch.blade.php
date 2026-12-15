@props(['route', 'icon', 'label', 'secondary' => false])
<form method="post" action="{{ route($route) }}">
    @csrf
    <button class="button {{ $secondary ? 'secondary' : 'main-action' }}"><x-icon :name="$icon" />{{ $label }}</button>
</form>
