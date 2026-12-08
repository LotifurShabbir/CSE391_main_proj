{{--
    One reusable "Are you sure?" modal for DELETE actions.
    Include once per page:   @include('partials.delete-modal', ['message' => '...'])
    Trigger from a button:   <button data-bs-toggle="modal" data-bs-target="#deleteModal"
                                     data-action="{{ route('assets.destroy', $asset) }}" data-name="DHK-0001">
--}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="deleteModalForm">
                @csrf
                @method('DELETE')
                <div class="modal-body p-4 text-center">
                    <div class="error-icon mx-auto mb-3"><i class="bi bi-trash3"></i></div>
                    <h5 id="deleteModalTitle">Delete <span data-delete-name></span>?</h5>
                    <p class="text-muted mb-0">{{ $message ?? 'This action cannot be undone.' }}</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash3 me-1"></i> Yes, delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        // Point the modal's form at the item whose Delete button was clicked.
        document.getElementById('deleteModal').addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            document.getElementById('deleteModalForm').action = trigger.dataset.action;
            document.querySelector('#deleteModal [data-delete-name]').textContent = trigger.dataset.name;
        });
    </script>
@endpush
