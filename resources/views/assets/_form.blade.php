{{--
    Shared by assets/create and assets/edit.
    Needs: $asset, $stores, $departments, $tagPreviews (from AssetController::formOptions).
--}}
@php
    $user = auth()->user();
    $isEdit = $asset->exists;
    $canPickStore = ! $isEdit && $user->isHq();
    $selectedStore = (int) old('store_id', $asset->store_id ?? ($stores->count() === 1 ? $stores->first()->id : 0));
@endphp

<div class="row g-4">
    {{-- Left: the inventory fields --}}
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
                <section class="form-section">
                    <h2 class="form-section-title">Equipment</h2>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="equipment_name" class="form-label">Equipment name <span class="req">*</span></label>
                            <input type="text" id="equipment_name" name="equipment_name" value="{{ old('equipment_name', $asset->equipment_name) }}"
                                   class="form-control @error('equipment_name') is-invalid @enderror" placeholder="Laptop" required>
                            @error('equipment_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="manufacturer" class="form-label">Manufacturer <span class="hint">Optional</span></label>
                            <input type="text" id="manufacturer" name="manufacturer" value="{{ old('manufacturer', $asset->manufacturer) }}"
                                   class="form-control @error('manufacturer') is-invalid @enderror" placeholder="Dell">
                            @error('manufacturer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="model_number" class="form-label">Model number <span class="hint">Optional</span></label>
                            <input type="text" id="model_number" name="model_number" value="{{ old('model_number', $asset->model_number) }}"
                                   class="form-control @error('model_number') is-invalid @enderror" placeholder="Latitude 5440">
                            @error('model_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="serial_number" class="form-label">Serial number <span class="hint">Optional</span></label>
                            <input type="text" id="serial_number" name="serial_number" value="{{ old('serial_number', $asset->serial_number) }}"
                                   class="form-control mono @error('serial_number') is-invalid @enderror" placeholder="As printed on the device">
                            @error('serial_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <h2 class="form-section-title">Purchase details</h2>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="purchase_price" class="form-label">Purchase price <span class="hint">Optional</span></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">BDT</span>
                                <input type="number" step="0.01" min="0" id="purchase_price" name="purchase_price"
                                       value="{{ old('purchase_price', $asset->purchase_price) }}"
                                       class="form-control num text-end @error('purchase_price') is-invalid @enderror" placeholder="0.00">
                                @error('purchase_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="purchase_date" class="form-label">Purchase date <span class="hint">Optional</span></label>
                            <input type="date" id="purchase_date" name="purchase_date" max="{{ now()->toDateString() }}"
                                   value="{{ old('purchase_date', $asset->purchase_date?->toDateString()) }}"
                                   class="form-control num @error('purchase_date') is-invalid @enderror">
                            @error('purchase_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="payment_voucher_number" class="form-label">Voucher no. <span class="hint">Optional</span></label>
                            <input type="text" id="payment_voucher_number" name="payment_voucher_number"
                                   value="{{ old('payment_voucher_number', $asset->payment_voucher_number) }}"
                                   class="form-control mono @error('payment_voucher_number') is-invalid @enderror" placeholder="PV-2026-0142">
                            @error('payment_voucher_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- Right: tag, store, department, save --}}
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="tag-panel mb-4">
                    <div class="label">Asset tag</div>
                    <div class="value" id="tagPreview">{{ $isEdit ? $asset->asset_tag : ($tagPreviews[$selectedStore] ?? '———') }}</div>
                    <div class="note">
                        {{ $isEdit ? 'Permanent. It stays with this asset for life.' : 'Generated automatically when you save.' }}
                    </div>
                </div>

                <div class="mb-3">
                    <label for="store_id" class="form-label">Store <span class="req">*</span></label>
                    @if ($canPickStore)
                        <select id="store_id" name="store_id" class="form-select @error('store_id') is-invalid @enderror" required>
                            <option value="">Select a store…</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected($selectedStore === $store->id)>{{ $store->store_code }} — {{ $store->name }}</option>
                            @endforeach
                        </select>
                        @error('store_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @else
                        @php $fixedStore = $isEdit ? $asset->store : $stores->first(); @endphp
                        @unless ($isEdit) <input type="hidden" name="store_id" value="{{ $fixedStore->id }}"> @endunless
                        <input type="text" class="form-control" value="{{ $fixedStore->store_code }} — {{ $fixedStore->name }}" disabled>
                        <div class="form-text">
                            <i class="bi bi-lock"></i> {{ $isEdit ? 'Moving an asset to another store is done with a transfer.' : 'Assets are added to your own store.' }}
                        </div>
                        @error('store_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    @endif
                </div>

                <div>
                    <label for="department_id" class="form-label">Department in charge <span class="req">*</span></label>
                    <select id="department_id" name="department_id" class="form-select @error('department_id') is-invalid @enderror" required>
                        <option value="">Select a department…</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((int) old('department_id', $asset->department_id) === $department->id)>
                                {{ $department->name }}{{ $department->is_active ? '' : ' (inactive)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('department_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">This list is managed by HQ.</div>
                </div>
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> {{ $isEdit ? 'Save changes' : 'Create asset' }}
            </button>
            <a href="{{ $isEdit ? route('assets.show', $asset) : route('assets.index') }}" class="btn btn-light">Cancel</a>
        </div>
    </div>
</div>

@if ($canPickStore)
    @push('scripts')
        <script>
            // Show the tag the selected store's next asset will get (preview only).
            const tagPreviews = @json($tagPreviews);
            document.getElementById('store_id').addEventListener('change', (event) => {
                document.getElementById('tagPreview').textContent = tagPreviews[event.target.value] ?? '———';
            });
        </script>
    @endpush
@endif
