<button
    {{ $attributes->class([
        'btn btn-'.$variant.($size !== null ? ' btn-'.$size : ''),
    ]) }}
    type="{{ $type }}"
    @if ($formId !== null)
        form="{!! $formId !!}"
    @endif
    @disabled($disabled)
    @if ($target !== null)
        data-buk-copy-target="{{ $target }}"
    @elseif ($string !== null)
        data-buk-copy-text="{{ $string }}"
    @endif
    @if ($title !== null)
        data-bs-toggle="tooltip"
        title="{!! e($title, false) !!}"
    @endif
    @if ($confirm !== null)
        data-buk-confirm="{{ $confirm }}"
        data-buk-confirm-html
        data-buk-confirm-modal="confirm-modal-{!! $confirmId !!}"
    @endif
    data-buk-copy-success="{{ trans('blade-ui-kit-bootstrap::clipboard.success') }}"
    data-buk-copy-error="{{ trans('blade-ui-kit-bootstrap::clipboard.error') }}"
>
@include('blade-ui-kit-bootstrap::bootstrap-5.components.buttons.partials.content')
</button>
@if ($confirm !== null)
    <x-confirm-modal :id="'confirm-modal-'.$confirmId" :title="$confirmTitle" :confirmVariant="$confirmVariant" />
@endif
@pushOnce('blade-ui-kit-bs-scripts', 'blade-ui-kit-bootstrap-script')
    {!! app(\BladeUIKitBootstrap\Scripts::class)->inline() !!}
@endPushOnce
