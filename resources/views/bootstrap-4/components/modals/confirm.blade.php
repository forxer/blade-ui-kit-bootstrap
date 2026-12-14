<x-modal :id="$id" :title="$title" :dismissable="false" class="fade" data-backdrop="static" data-keyboard="false">
    <x-slot:footer>
        <div class="btn-group" role="group">
            <x-btn-confirm-modal-yes data-buk-confirm-trigger="yes" />
            <x-btn-confirm-modal-no data-dismiss="modal" />
        </div>
    </x-slot>
</x-modal>
@pushOnce('blade-ui-kit-bs-scripts', 'blade-ui-kit-bootstrap-script')
    {!! app(\BladeUIKitBootstrap\Scripts::class)->inline() !!}
@endPushOnce
