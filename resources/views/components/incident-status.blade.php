@props(['status'])
<span {{ $attributes->class(['inline-flex rounded-full px-3 py-1 text-xs font-semibold', $status === \App\Enums\IncidentStatus::Resolved ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800']) }}>{{ $status->label() }}</span>
