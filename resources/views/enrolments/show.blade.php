<x-layout title="Enrolment">
    <div class="head">
        <div>
            <p class="crumb"><a href="{{ route('enrolments.index') }}">Enrolments</a></p>
            <h1>{{ $enrolment->student->name }}</h1>
            <p class="sub">{{ $enrolment->course->title }} · {{ $enrolment->batch?->name ?? 'No batch' }}</p>
        </div>
        <x-badge :value="$enrolment->status" />
    </div>
    <div class="cols">
        <section class="card">
            <header><h2>History</h2></header>
            <ul class="rows">
                @foreach ($enrolment->changes as $change)
                    <li><div class="main">
                        <b>{{ match ($change->type) {
                            'enrolled' => 'Enrolled'.($change->toBatch ? " in {$change->toBatch->name}" : ''),
                            'transferred' => 'Moved from '.($change->fromBatch->name ?? 'no batch').' to '.($change->toBatch->name ?? 'no batch'),
                            default => ucfirst($change->from_status).' to '.$change->to_status,
                        } }}</b>
                        <div class="meta">@time($change->created_at) · {{ $change->author?->name ?? 'System' }}</div>
                        @if ($change->reason)<div class="meta">{{ $change->reason }}</div>@endif
                    </div></li>
                @endforeach
            </ul>
        </section>
        <div class="stack">
            @if ($enrolment->status === App\Enums\EnrolmentStatus::Active)
                <form class="card pad stack" method="post" action="{{ route('enrolments.transfer', $enrolment) }}">
                    @csrf
                    <h2>Move to another batch</h2>
                    <p class="meta">Progress and past attendance stay. Upcoming classes change at once.</p>
                    <x-field name="batch_id" label="New batch" :options="$enrolment->course->batches->where('id', '!=', $enrolment->batch_id)->pluck('name', 'id')" />
                    <x-field name="reason" label="Reason" id="transfer-reason" maxlength="255" />
                    <button class="primary" data-busy="Moving…">Move student</button>
                </form>
            @endif
            @if ($enrolment->status !== App\Enums\EnrolmentStatus::Cancelled)
                <form class="card pad stack" method="post" action="{{ route('enrolments.status', $enrolment) }}">
                    @csrf
                    <h2>Change status</h2>
                    <x-field name="status" label="New status" :options="collect(['active' => 'Active: full access', 'inactive' => 'Inactive: paused, no access', 'cancelled' => 'Cancelled: final'])->except($enrolment->status->value)" />
                    <x-field name="reason" label="Reason" maxlength="255" />
                    <button data-busy="Saving…">Change status</button>
                </form>
            @else
                <div class="notice warn">A cancelled enrolment is final. Enrol the student again to give access back. Progress is kept.</div>
            @endif
        </div>
    </div>
</x-layout>
