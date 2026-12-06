@php
    $assignOwners = $owners ?? \App\Models\User::whereIn('role', [\App\Models\User::ROLE_SALES, \App\Models\User::ROLE_STAFF])->orderBy('name')->get();
@endphp

@can('reassign', \App\Models\Prospect::class)
    <form method="post" action="{{ route('sales.prospects.assign', $prospect) }}" class="assign-form"
          onclick="event.stopPropagation()" onmousedown="event.stopPropagation()">
        @csrf
        <select name="owner_id" class="assign-select" aria-label="Atribuir responsável" title="Atribuir responsável"
                onchange="this.form.requestSubmit()" onmousedown="event.stopPropagation()">
            <option value="">Sem responsável</option>
            @foreach ($assignOwners as $owner)
                <option value="{{ $owner->id }}" @selected((int) $prospect->owner_id === (int) $owner->id)>{{ $owner->name }}</option>
            @endforeach
        </select>
    </form>
@else
    <span class="assign-owner">{{ $prospect->owner?->name ?? 'Sem responsável' }}</span>
@endcan
