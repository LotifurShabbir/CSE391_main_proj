{{--
    "Return asset" form (POST /loans/{loan}/return). Include once per page, then trigger it with:
    <button data-bs-toggle="modal" data-bs-target="#returnModal"
            data-action="{{ route('loans.return', $loan) }}" data-name="DHK-0002 from Nusrat Jahan">
--}}
@use('App\Http\Requests\ReturnLoanRequest')

<div class="modal fade" id="returnModal" tabindex="-1" aria-labelledby="returnModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="returnModalForm" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="returnModalTitle">Return <span data-return-name></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <span class="form-label">Condition <span class="req">*</span></span>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach (ReturnLoanRequest::CONDITIONS as $condition)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="return_condition" id="condition_{{ $condition }}"
                                       value="{{ $condition }}" @checked($loop->first)>
                                <label class="form-check-label" for="condition_{{ $condition }}">{{ $condition }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <label for="return_notes" class="form-label">Notes <span class="hint">Optional</span></label>
                <textarea id="return_notes" name="notes" rows="2" maxlength="1000" class="form-control"
                          placeholder="e.g. screen scratched, charger missing"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-return-left"></i> Mark as returned</button>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
    <script>
        // Point the form at the loan whose Return button was clicked.
        document.getElementById('returnModal').addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            document.getElementById('returnModalForm').action = trigger.dataset.action;
            document.querySelector('#returnModal [data-return-name]').textContent = trigger.dataset.name;
        });
    </script>
@endPushOnce
