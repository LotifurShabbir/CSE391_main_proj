{{-- An audit action as a dot + plain label. Usage: @include('partials.action-label', ['action' => $log->action_type]) --}}
@php ['label' => $actionLabel, 'tone' => $actionTone] = \App\Models\AuditLog::describeAction($action); @endphp
<span class="status status-{{ $actionTone }}">{{ $actionLabel }}</span>
