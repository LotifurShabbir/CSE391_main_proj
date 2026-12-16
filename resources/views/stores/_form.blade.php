{{-- Shared by stores/create and stores/edit. Needs: $store, optional $codeIsLocked. --}}
@php $codeIsLocked = $codeIsLocked ?? false; @endphp

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
                <section class="form-section">
                    <h2 class="form-section-title">Store details<small>The code becomes the prefix of every asset tag in this store.</small></h2>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="store_code" class="form-label">Store code <span class="req">*</span></label>
                            <input type="text" id="store_code" name="store_code" maxlength="10"
                                   value="{{ old('store_code', $store->store_code) }}"
                                   class="form-control mono text-uppercase @error('store_code') is-invalid @enderror"
                                   placeholder="KHL" @readonly($codeIsLocked) required>
                            @error('store_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <div class="form-text">
                                    {{ $codeIsLocked ? 'Locked: already used in this store\'s asset tags.' : 'Letters only.' }}
                                </div>
                            @enderror
                        </div>
                        <div class="col-md-8">
                            <label for="name" class="form-label">Store name <span class="req">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name', $store->name) }}"
                                   class="form-control @error('name') is-invalid @enderror" placeholder="Khulna Branch" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="location" class="form-label">Location <span class="hint">Optional</span></label>
                            <input type="text" id="location" name="location" value="{{ old('location', $store->location) }}"
                                   class="form-control @error('location') is-invalid @enderror" placeholder="KDA Avenue, Khulna">
                            @error('location') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="tag-panel mb-3">
                    <div class="label">Asset tags will look like</div>
                    <div class="value" id="tagExample">{{ ($store->store_code ?: 'XXX') }}-0001</div>
                    <div class="note">Numbers count up per store and are never reused.</div>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                           @checked(old('is_active', $store->is_active))>
                    <label class="form-check-label fw-medium" for="is_active">Store active</label>
                </div>
                <div class="form-text">Inactive stores can't receive new assets or staff registrations.</div>
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $store->exists ? 'Save changes' : 'Create store' }}</button>
            <a href="{{ route('stores.index') }}" class="btn btn-light">Cancel</a>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        // Live example of the tag format while typing the store code.
        document.getElementById('store_code').addEventListener('input', (event) => {
            const code = event.target.value.toUpperCase().replace(/[^A-Z]/g, '');
            document.getElementById('tagExample').textContent = (code || 'XXX') + '-0001';
        });
    </script>
@endpush
