<x-layout title="My progress">
    <h1>My progress</h1>
    <section class="card">
        <header><h2>Courses</h2></header>
        @if ($enrolments->isEmpty())
            <x-empty title="No enrolments yet"></x-empty>
        @else
            <div class="table"><table>
                <thead><tr><th>Course</th><th>Batch</th><th>Enrolment</th><th>Progress</th><th>Attendance</th></tr></thead>
                <tbody>
                    @foreach ($enrolments as $enrolment)
                        <tr>
                            <td><b>{{ $enrolment->course->title }}</b></td>
                            <td>{{ $enrolment->batch?->name ?? 'No batch' }}</td>
                            <td><x-badge :value="$enrolment->status" /></td>
                            <td><x-progress :value="$enrolment->progress" /></td>
                            <td><x-attendance-rate :value="$enrolment->attendance" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            {{ $enrolments->links() }}
        @endif
    </section>
    <section class="card">
        <header><h2>Class attendance</h2></header>
        @if ($attendances->isEmpty())
            <x-empty title="No attendance yet">Classes appear here after you attend or miss one.</x-empty>
        @else
            <div class="table"><table>
                <thead><tr><th>Class</th><th>Date</th><th>Batch then</th><th>Status</th><th>Connected</th></tr></thead>
                <tbody>
                    @foreach ($attendances as $row)
                        <tr>
                            <td><b>{{ $row->liveClass->title }}</b><div class="meta">{{ $row->liveClass->course->title }}</div></td>
                            <td class="num">@time($row->liveClass->starts_at)</td>
                            <td>{{ $row->batch?->name ?? 'No batch' }}</td>
                            <td><x-badge :value="$row->effectiveStatus()" /> @if ($row->is_late)<span class="badge warn">Late</span>@endif</td>
                            <td class="num">{{ App\Support\Time::duration($row->duration_seconds) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            {{ $attendances->links() }}
        @endif
    </section>
    <p class="meta">Progress counts published lessons only. A class counts as attended when you are connected for at least {{ config('lms.attendance.present_percent') }}% of it.</p>
</x-layout>
