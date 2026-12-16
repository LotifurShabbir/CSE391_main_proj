{{--
    "Initiate transfer" form (POST /transfers) — step 1 of 2.
    Fixed asset (asset page):      @include('transfers._transfer-modal', ['asset' => $asset, 'stores' => $destinationStores])
    Pick an asset (Transfers page): @include('transfers._transfer-modal', ['assets' => $transferableAssets, 'stores' => $destinationStores])
--}}
@php
    $asset ??= null;
    $assets ??= collect();
    $isOpenAgain = $errors->any() && old('_modal') === 'transferModal';
@endphp

<div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="transferModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('transfers.store') }}" class="modal-content" novalidate>
            @csrf
            <input type="hidden" name="_modal" value="transferModal">
            <div class="modal-header">
                <h2 class="modal-title" id="transferModalTitle">Initiate transfer</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($isOpenAgain && $errors->has('asset_id'))
                    <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i><div>{{ $errors->first('asset_id') }}</div></div>
                @endif

                <div class="mb-3">
                    <label for="transfer_asset" class="form-label">Asset <span class="req">*</span></label>
                    @if ($asset)
                        <input type="hidden" name="asset_id" value="{{ $asset->id }}" data-store="{{ $asset->store_id }}" id="transfer_asset">
                        <div class="form-control d-flex align-items-center gap-2" aria-readonly="true">
                            <span class="asset-tag">{{ $asset->asset_tag }}</span>
                            <span class="text-truncate">{{ $asset->equipment_name }}</span>
                        </div>
                    @else
                        <select id="transfer_asset" name="asset_id" class="form-select" required>
                            <option value="" disabled @selected(! old('asset_id'))>Choose an available asset</option>
                            @foreach ($assets as $option)
                                <option value="{{ $option->id }}" data-store="{{ $option->store_id }}" @selected($isOpenAgain && old('asset_id') == $option->id)>
                                    {{ $option->asset_tag }} — {{ $option->equipment_name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="transfer_store" class="form-label">Send to <span class="req">*</span></label>
                    <select id="transfer_store" name="to_store_id" class="form-select @if ($isOpenAgain) @error('to_store_id') is-invalid @enderror @endif" required>
                        <option value="" disabled @selected(! old('to_store_id'))>Choose the receiving store</option>
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" @selected($isOpenAgain && old('to_store_id') == $store->id)>{{ $store->store_code }} — {{ $store->name }}</option>
                        @endforeach
                    </select>
                    @if ($isOpenAgain) @error('to_store_id') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
                </div>

                <label for="transfer_remarks" class="form-label">Remarks <span class="hint">Optional</span></label>
                <textarea id="transfer_remarks" name="remarks" rows="2" maxlength="1000" class="form-control"
                          placeholder="Reason for the move">{{ $isOpenAgain ? old('remarks') : '' }}</textarea>

                <p class="form-text mb-0 mt-3">
                    <i class="bi bi-info-circle"></i>
                    The asset stays here until the receiving store accepts. Its tag never changes.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Send request</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            // A store can't send an asset to itself.
            const asset = document.getElementById('transfer_asset');
            const store = document.getElementById('transfer_store');

            const filterStores = () => {
                const from = asset.tagName === 'SELECT' ? asset.selectedOptions[0]?.dataset.store : asset.dataset.store;
                [...store.options].forEach((option) => {
                    if (!option.value) { return; }
                    const isSame = option.value === from;
                    option.hidden = isSame;
                    option.disabled = isSame;
                    if (isSame && option.selected) { store.value = ''; }
                });
            };

            asset.addEventListener('change', filterStores);
            filterStores();

            @if ($isOpenAgain)
                bootstrap.Modal.getOrCreateInstance(document.getElementById('transferModal')).show();
            @endif
        })();
    </script>
@endpush
