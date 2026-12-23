<x-layout title="Enrolments">
    <div class="head"><h1>Enrolments</h1><div class="actions"><a class="btn primary" href="{{ route('enrolments.create') }}">Enrol student</a></div></div>
    <form class="filters" method="get">
        <x-field name="q" label="Student" type="search" :value="request('q')" placeholder="Name or email" />
        <x-field name="course_id" label="Course" :value="request('course_id')" :options="$courses" placeholder="Any course" />
        <x-field name="status" label="Status" :value="request('status')" :options="['active' => 'Active', 'inactive' => 'Inactive', 'cancelled' => 'Cancelled']" placeholder="Any status" />
        <button>Filter</button>
        @if (request()->hasAny('q', 'course_id', 'status'))<a class="btn" href="{{ route('enrolments.index') }}">Clear</a>@endif
    </form>
    <section class="card">
        @if ($enrolments->isEmpty())
            <x-empty title="No enrolments found">Change the filter or enrol a student.</x-empty>
        @else
            <div class="table"><table>
                <thead><tr><th>Student</th><th>Course</th><th>Batch</th><th>Status</th><th>Enrolled</th><th></th></tr></thead>
                <tbody>
                    @foreach ($enrolments as $enrolment)
                        <tr>
                            <td><b>{{ $enrolment->student->name }}</b><div class="meta">{{ $enrolment->student->email }}</div></td>
                            <td>{{ $enrolment->course->title }}</td>
                            <td>{{ $enrolment->batch?->name ?? 'No batch' }}</td>
                            <td><x-badge :value="$enrolment->status" /></td>
                            <td class="num">@time($enrolment->enrolled_at, 'j M Y')</td>
                            <td><a class="btn small" href="{{ route('enrolments.show', $enrolment) }}" aria-label="Manage the enrolment of {{ $enrolment->student->name }}">Manage</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            {{ $enrolments->links() }}
        @endif
    </section>
</x-layout>
