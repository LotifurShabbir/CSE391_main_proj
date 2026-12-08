@extends('layouts.app')

@section('title', 'Departments')
@section('page-title', 'Departments')

@php
    // Which modal (if any) to reopen after a validation error: 'create' or 'edit'.
    $reopenModal = $errors->any() ? old('_modal') : null;
@endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>Department In Charge</h1>
            <p class="text-muted mb-0">The dropdown list used on every asset. Only active departments can be chosen for assets.</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
            <i class="bi bi-plus-lg me-1"></i> Add Department
        </button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th class="text-center">Assets</th>
                        <th>Status</th>
                        <th>Added by</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($departments as $department)
                        <tr>
                            <td class="fw-semibold">{{ $department->name }}</td>
                            <td class="text-center">
                                <a href="{{ route('assets.index', ['department' => $department->id]) }}" class="text-decoration-none fw-semibold">{{ $department->assets_count }}</a>
                            </td>
                            <td>@include('partials.status-badge', ['status' => $department->is_active ? 'account_active' : 'inactive'])</td>
                            <td class="small text-muted">{{ $department->creator?->name ?? '—' }}</td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-light" title="Edit"
                                        data-bs-toggle="modal" data-bs-target="#editModal"
                                        data-id="{{ $department->id }}" data-name="{{ $department->name }}"
                                        data-action="{{ route('departments.update', $department) }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('departments.toggle-active', $department) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-light {{ $department->is_active ? 'text-danger' : 'text-success' }}"
                                            title="{{ $department->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="bi bi-{{ $department->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                                        {{ $department->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state">No departments yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add department --}}
    <div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('departments.store') }}" class="modal-content" novalidate>
                @csrf
                <input type="hidden" name="_modal" value="create">
                <div class="modal-header">
                    <h5 class="modal-title" id="createModalTitle">Add department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <label for="create_name" class="form-label">Department name <span class="text-danger">*</span></label>
                    <input type="text" id="create_name" name="name" placeholder="e.g. Customer Service"
                           value="{{ $reopenModal === 'create' ? old('name') : '' }}"
                           class="form-control @if ($reopenModal === 'create') @error('name') is-invalid @enderror @endif" required>
                    @if ($reopenModal === 'create')
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add department</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit department (filled in by JavaScript from the clicked row) --}}
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="editForm" class="modal-content" novalidate
                  action="{{ $reopenModal === 'edit' ? route('departments.update', old('_department_id')) : '' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="edit">
                <input type="hidden" name="_department_id" id="edit_id" value="{{ old('_department_id') }}">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalTitle">Rename department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <label for="edit_name" class="form-label">Department name <span class="text-danger">*</span></label>
                    <input type="text" id="edit_name" name="name"
                           value="{{ $reopenModal === 'edit' ? old('name') : '' }}"
                           class="form-control @if ($reopenModal === 'edit') @error('name') is-invalid @enderror @endif" required>
                    @if ($reopenModal === 'edit')
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @endif
                    <div class="form-text">Assets already using this department will show the new name.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Fill the edit modal with the clicked department's details.
        document.getElementById('editModal').addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return; // reopened after a validation error: keep the old values
            document.getElementById('editForm').action = trigger.dataset.action;
            document.getElementById('edit_id').value = trigger.dataset.id;
            const nameInput = document.getElementById('edit_name');
            nameInput.value = trigger.dataset.name;
            nameInput.classList.remove('is-invalid');
        });

        // Validation failed? Reopen the modal the user was working in.
        @if ($reopenModal)
            new bootstrap.Modal(document.getElementById('{{ $reopenModal === 'edit' ? 'editModal' : 'createModal' }}')).show();
        @endif
    </script>
@endpush
