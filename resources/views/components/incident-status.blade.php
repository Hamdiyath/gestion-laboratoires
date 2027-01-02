@props(['status'])
<span {{ $attributes->class(['inline-flex rounded-full px-3 py-1 text-xs font-semibold', $status === \App\Enums\IncidentStatus::Resolved ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800']) }}>{{ $status->label() }}</span>
