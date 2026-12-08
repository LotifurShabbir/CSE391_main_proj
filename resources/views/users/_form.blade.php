{{--
    Shared by users/create and users/edit.
    Needs: $user, $roles, $stores (already limited by UserController::formOptions).
--}}
@php
    $actor = auth()->user();
    $isEdit = $user->exists;
    $isSelf = $isEdit && $actor->is($user);
    $hqRoleId = $roles->firstWhere('role_code', 'hq_admin')?->id;
    $selectedRole = (int) old('role_id', $user->role_id ?? $roles->firstWhere('role_code', 'store_staff')?->id);
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Account details --}}
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title"><i class="bi bi-person me-2 text-muted"></i>Account details</h3></div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label for="name" class="form-label">Full name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-5">
                        <label for="employee_code" class="form-label">Employee code</label>
                        <input type="text" id="employee_code" name="employee_code" value="{{ old('employee_code', $user->employee_code) }}"
                               class="form-control @error('employee_code') is-invalid @enderror" placeholder="Optional">
                        @error('employee_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label for="email" class="form-label">Email address <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                               class="form-control @error('email') is-invalid @enderror" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Role & store --}}
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title"><i class="bi bi-shield-lock me-2 text-muted"></i>Role &amp; store</h3></div>
            <div class="card-body p-4">
                @if ($actor->isHq() && ! $isSelf)
                    {{-- HQ can choose any role and store --}}
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="role_id" class="form-label">Role <span class="text-danger">*</span></label>
                            <select id="role_id" name="role_id" class="form-select @error('role_id') is-invalid @enderror" required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected($selectedRole === $role->id)>{{ $role->role_name }}</option>
                                @endforeach
                            </select>
                            @error('role_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6" id="storeField">
                            <label for="store_id" class="form-label">Store <span class="text-danger">*</span></label>
                            <select id="store_id" name="store_id" class="form-select @error('store_id') is-invalid @enderror">
                                <option value="">Select a store…</option>
                                @foreach ($stores as $store)
                                    <option value="{{ $store->id }}" @selected((int) old('store_id', $user->store_id) === $store->id)>
                                        {{ $store->store_code }} — {{ $store->name }}{{ $store->is_active ? '' : ' (inactive)' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('store_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 d-none" id="hqNote">
                            <div class="form-text"><i class="bi bi-globe2 me-1"></i>HQ accounts are not tied to a store — they see all stores.</div>
                        </div>
                    </div>
                @else
                    {{-- Managers (and HQ editing themselves): role and store are fixed --}}
                    @php $fixedRole = $isSelf ? $user->role : $roles->first(); @endphp
                    <input type="hidden" name="role_id" value="{{ $fixedRole->id }}">
                    @if (! $isSelf || $user->store_id)
                        <input type="hidden" name="store_id" value="{{ $isSelf ? $user->store_id : $stores->first()->id }}">
                    @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control" value="{{ $fixedRole->role_name }}" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Store</label>
                            <input type="text" class="form-control"
                                   value="{{ $isSelf ? ($user->store?->name ?? 'All Stores — HQ') : $stores->first()->name }}" disabled>
                        </div>
                    </div>
                    <div class="form-text mt-2">
                        <i class="bi bi-lock me-1"></i>
                        {{ $isSelf ? 'You cannot change your own role.' : 'Store Managers can only add Store-Level Staff to their own store.' }}
                    </div>
                    @error('role_id') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                    @error('store_id') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                @endif
            </div>
        </div>

        {{-- Password --}}
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title"><i class="bi bi-key me-2 text-muted"></i>Password</h3></div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="password" class="form-label">
                            {{ $isEdit ? 'New password' : 'Password' }} @unless ($isEdit)<span class="text-danger">*</span>@endunless
                        </label>
                        <input type="password" id="password" name="password" autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror" @unless ($isEdit) required @endunless>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text">{{ $isEdit ? 'Leave blank to keep the current password.' : 'At least 8 characters.' }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">Confirm password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               autocomplete="new-password" class="form-control">
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Side column: status + save --}}
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Account status</h3></div>
            <div class="card-body p-4">
                @if ($isSelf)
                    <p class="mb-0 text-muted small"><i class="bi bi-info-circle me-1"></i>You cannot deactivate your own account.</p>
                @else
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                               @checked(old('is_active', $user->is_active))>
                        <label class="form-check-label fw-semibold" for="is_active">Account active</label>
                    </div>
                    <div class="form-text">Inactive or pending accounts cannot sign in.</div>
                @endif
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> {{ $isEdit ? 'Save changes' : 'Create user' }}
            </button>
            <a href="{{ route('users.index') }}" class="btn btn-light">Cancel</a>
        </div>
    </div>
</div>

@if ($actor->isHq() && ! $isSelf)
    @push('scripts')
        <script>
            // Hide the Store field when the HQ role is selected (HQ users see all stores).
            const roleSelect = document.getElementById('role_id');
            const toggleStoreField = () => {
                const isHq = roleSelect.value === '{{ $hqRoleId }}';
                document.getElementById('storeField').classList.toggle('d-none', isHq);
                document.getElementById('hqNote').classList.toggle('d-none', !isHq);
            };
            roleSelect.addEventListener('change', toggleStoreField);
            toggleStoreField();
        </script>
    @endpush
@endif
