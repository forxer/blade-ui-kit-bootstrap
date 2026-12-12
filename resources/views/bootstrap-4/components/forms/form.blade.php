@if ($hasAction)
<form method="{!! $formMethodValue() !!}" action="{{ $action }}"
@else
<form
@endif
    @if ($hasFiles) enctype="multipart/form-data" @endif
    @if ($novalidate === true) novalidate @endif
    {{ $attributes }}
>
    @if ($hasAction && $method !== 'GET')
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif
    @endif
    {!! $slot !!}
</form>