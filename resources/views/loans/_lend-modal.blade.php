{{--
    "Loan to staff" form (POST /loans).
    Fixed asset (asset page):   @include('loans._lend-modal', ['asset' => $asset, 'staff' => $staffOptions])
    Pick an asset (Loans page): @include('loans._lend-modal', ['assets' => $loanableAssets, 'staff' => $staffOptions])
    Only staff of the chosen asset's store are offered (filtered in the browser, enforced by StoreLoanRequest).
--}}
@php
    $asset ??= null;
    $assets ??= collect();
    $isOpenAgain = $errors->any() && old('_modal') === 'lendModal';
@endphp

<div class="modal fade" id="lendModal" tabindex="-1" aria-labelledby="lendModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('loans.store') }}" class="modal-content" novalidate>
            @csrf
            <input type="hidden" name="_modal" value="lendModal">
            <div class="modal-header">
                <h2 class="modal-title" id="lendModalTitle">Loan to staff</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($isOpenAgain && $errors->has('asset_id'))
                    <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i><div>{{ $errors->first('asset_id') }}</div></div>
                @endif

                <div class="mb-3">
                    <label for="lend_asset" class="form-label">Asset <span class="req">*</span></label>
                    @if ($asset)
                        <input type="hidden" name="asset_id" value="{{ $asset->id }}" data-store="{{ $asset->store_id }}" id="lend_asset">
                        <div class="form-control d-flex align-items-center gap-2" aria-readonly="true">
                            <span class="asset-tag">{{ $asset->asset_tag }}</span>
                            <span class="text-truncate">{{ $asset->equipment_name }}</span>
                        </div>
                    @else
                        <select id="lend_asset" name="asset_id" class="form-select" required>
                            <option value="" disabled @selected(! old('asset_id'))>Choose an available asset</option>
                            @foreach ($assets as $option)
                                <option value="{{ $option->id }}" data-store="{{ $option->store_id }}" @selected($isOpenAgain && old('asset_id') == $option->id)>
                                    {{ $option->asset_tag }} — {{ $option->equipment_name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($assets->isEmpty())
                            <div class="form-text">No asset is free to lend right now.</div>
                        @endif
                    @endif
                </div>

                <div class="mb-3">
                    <label for="lend_staff" class="form-label">Staff member <span class="req">*</span></label>
                    <select id="lend_staff" name="staff_user_id" class="form-select @if ($isOpenAgain) @error('staff_user_id') is-invalid @enderror @endif" required>
                        <option value="" disabled @selected(! old('staff_user_id'))>Choose who receives it</option>
                        @foreach ($staff as $member)
                            <option value="{{ $member->id }}" data-store="{{ $member->store_id }}" @selected($isOpenAgain && old('staff_user_id') == $member->id)>
                                {{ $member->name }}{{ $member->employee_code ? ' · '.$member->employee_code : '' }}
                            </option>
                        @endforeach
                    </select>
                    @if ($isOpenAgain) @error('staff_user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
                    <div class="form-text" data-no-staff @if ($staff->isNotEmpty()) hidden @endif>This store has no active staff accounts.</div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="lend_due" class="form-label">Due back <span class="hint">Optional</span></label>
                        <input type="date" id="lend_due" name="expected_return_date" min="{{ today()->toDateString() }}"
                               value="{{ $isOpenAgain ? old('expected_return_date') : '' }}"
                               class="form-control @if ($isOpenAgain) @error('expected_return_date') is-invalid @enderror @endif">
                        @if ($isOpenAgain) @error('expected_return_date') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
                    </div>
                    <div class="col-12">
                        <label for="lend_notes" class="form-label">Notes <span class="hint">Optional</span></label>
                        <textarea id="lend_notes" name="notes" rows="2" maxlength="1000" class="form-control"
                                  placeholder="e.g. with charger and bag">{{ $isOpenAgain ? old('notes') : '' }}</textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-person-check"></i> Loan asset</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            // Offer only staff of the selected asset's store.
            const asset = document.getElementById('lend_asset');
            const staff = document.getElementById('lend_staff');
            const empty = document.querySelector('#lendModal [data-no-staff]');

            const filterStaff = () => {
                const storeId = asset.tagName === 'SELECT'
                    ? asset.selectedOptions[0]?.dataset.store
                    : asset.dataset.store;
                let visible = 0;
                [...staff.options].forEach((option) => {
                    if (!option.value) { return; }
                    const matches = !storeId || option.dataset.store === storeId;
                    option.hidden = !matches;
                    option.disabled = !matches;
                    if (matches) { visible++; }
                    if (!matches && option.selected) { staff.value = ''; }
                });
                empty.hidden = !storeId || visible > 0;
            };

            asset.addEventListener('change', filterStaff);
            filterStaff();

            @if ($isOpenAgain)
                bootstrap.Modal.getOrCreateInstance(document.getElementById('lendModal')).show();
            @endif
        })();
    </script>
@endpush
