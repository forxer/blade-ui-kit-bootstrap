<x-modal :id="$id" :title="$title" :dismissable="false" class="fade" data-bs-backdrop="static" data-bs-keyboard="false">
    <x-slot:footer>
        <div class="btn-group" role="group">
            <x-btn-confirm-modal-no data-bs-dismiss="modal" />
            <x-btn-confirm-modal-yes data-buk-confirm-trigger="yes" />
        </div>
    </x-slot>
</x-modal>
@pushOnce('blade-ui-kit-bs-scripts', 'blade-ui-kit-bootstrap-script')
    {!! app(\BladeUIKitBootstrap\Scripts::class)->inline() !!}
@endPushOnce
