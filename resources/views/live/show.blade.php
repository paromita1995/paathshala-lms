@php
    use App\Enums\LiveClassStatus as Status;
    use App\Support\Time;
    $user = auth()->user();
@endphp
<x-layout :title="$class->title">
    <div class="head">
        <div>
            <p class="crumb"><a href="{{ route('live.index') }}">Live classes</a> / <a href="{{ route('courses.show', $class->course) }}">{{ $class->course->title }}</a></p>
            <h1>{{ $class->title }}</h1>
            <p class="sub">@time($class->starts_at) to @time($class->ends_at, 'g:i A')</p>
            @if ($class->description)<p class="sub">{{ $class->description }}</p>@endif
        </div>
        <div class="actions">
            <x-badge :value="$class->status" />
            @if ($joinable)
                <form method="post" action="{{ route('live.join', $class) }}" target="_blank">@csrf<button class="primary">{{ $user->isStudent() ? 'Join class' : 'Open room as host' }}</button></form>
            @endif
            @if ($canManage)
                @if ($class->status === Status::Scheduled)
                    <form method="post" action="{{ route('live.start', $class) }}">@csrf<button class="primary" data-busy="Starting…">Start class</button></form>
                    <a class="btn" href="{{ route('live.edit', $class) }}">Edit</a>
                    <button class="danger" type="button" data-dialog="cancel-dialog">Cancel class</button>
                @elseif ($class->status === Status::Live)
                    <form method="post" action="{{ route('live.complete', $class) }}" data-confirm="End this class for everyone? Attendance is calculated now.">@csrf<button data-busy="Ending…">End class</button></form>
                @endif
            @endif
        </div>
    </div>

    @if ($class->status === Status::Cancelled)
        <div class="notice bad"><b>This class was cancelled.</b> {{ $class->transitions->last()?->reason }}</div>
    @elseif ($class->status === Status::Scheduled && $user->isStudent())
        <div class="notice">The join button appears here when the instructor starts the class. Reload this page at the start time.</div>
    @endif

    <div class="cols">
        <section class="card pad">
            <dl class="facts">
                <dt>Instructor</dt><dd>{{ $class->instructor->name }}</dd>
                <dt>For</dt><dd>{{ $class->batch ? $class->batch->name.' batch' : 'All batches' }}</dd>
                <dt>Provider</dt><dd>{{ $provider->label() }}</dd>
                @if ($class->actual_started_at)<dt>Started</dt><dd>@time($class->actual_started_at)</dd>@endif
                @if ($class->actual_ended_at)<dt>Ended</dt><dd>@time($class->actual_ended_at)</dd>@endif
                @if ($class->status === Status::Completed)
                    <dt>Recording</dt>
                    <dd>@if ($class->recording_url)<a href="{{ $class->recording_url }}" target="_blank" rel="noopener noreferrer">Watch recording</a>@else Not available @endif</dd>
                @endif
                @if ($mine)
                    <dt>My attendance</dt>
                    <dd><x-badge :value="$mine->effectiveStatus()" /> {{ Time::duration($mine->duration_seconds) }} connected{{ $mine->is_late ? ', joined late' : '' }}</dd>
                @endif
            </dl>
            @if ($canManage && $class->status === Status::Completed)
                <form class="inline" style="margin-top: 18px" method="post" action="{{ route('live.recording', $class) }}">
                    @csrf @method('put')
                    <input type="url" name="recording_url" value="{{ old('recording_url', $class->recording_url) }}" aria-label="Recording link" placeholder="https:// link to the recording">
                    <button data-busy="Saving…">Save link</button>
                </form>
            @endif
        </section>
        <section class="card">
            <header><h2>History</h2></header>
            <ul class="rows">
                @foreach ($class->transitions as $transition)
                    <li><div class="main"><b>{{ ucfirst($transition->to_status->value) }}</b><div class="meta">@time($transition->created_at) · {{ $transition->author?->name ?? 'Automatic' }}</div>@if ($transition->reason)<div class="meta">{{ $transition->reason }}</div>@endif</div></li>
                @endforeach
            </ul>
        </section>
    </div>

    @if ($canManage && $class->actual_started_at)
        <section class="card">
            <header><h2>Attendance</h2>@if ($class->status === Status::Live)<span class="meta">Updates every 15 seconds. Final when the class ends.</span>@endif</header>
            @unless ($provider->reportsAttendance())
                <p class="pad meta">This provider sends no join or leave events. "Unverified" means that the student opened the link. Correct the entries by hand after class.</p>
            @endunless
            <div data-fragment="{{ route('live.attendance', $class) }}" @if ($class->status === Status::Live) data-refresh="15" @endif aria-live="off"><div class="empty loading">Loading attendance…</div></div>
        </section>
    @endif

    @if ($canManage)
        <dialog id="cancel-dialog" aria-labelledby="cancel-title">
            <form class="stack" method="post" action="{{ route('live.cancel', $class) }}">
                @csrf
                <h2 id="cancel-title">Cancel this class?</h2>
                <p class="meta">Students can no longer join. The class stays in the history with your reason. This cannot be undone.</p>
                <div class="field"><label for="cancel-reason">Reason shown to students</label><input id="cancel-reason" name="reason" required maxlength="255"></div>
                <div class="end"><button type="button" data-close>Keep class</button><button class="danger" data-busy="Cancelling…">Cancel class</button></div>
            </form>
        </dialog>
        <dialog id="override-dialog" aria-labelledby="override-title">
            <form class="stack" method="post">
                @csrf @method('put')
                <h2 id="override-title">Correct attendance</h2>
                <p class="meta"><span data-fill="student"></span>. The measured value is kept next to your correction.</p>
                <div class="field"><label for="override-status">Status</label>
                    <select id="override-status" name="status" data-fill="status"><option value="">Use the measured value</option><option value="present">Present</option><option value="partial">Partial</option><option value="absent">Absent</option></select></div>
                <div class="field"><label for="override-note">Reason</label><input id="override-note" name="note" data-fill="note" maxlength="255"></div>
                <div class="end"><button type="button" data-close>Close</button><button class="primary" data-busy="Saving…">Save</button></div>
            </form>
        </dialog>
    @endif
</x-layout>
