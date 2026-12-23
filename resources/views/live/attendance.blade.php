@php($final = $class->status === App\Enums\LiveClassStatus::Completed)
@if ($attendances->isEmpty())
    <x-empty title="Nobody has joined yet">Students appear here when they open the class.</x-empty>
@else
    <div class="table"><table>
        <thead><tr><th>Student</th><th>Batch then</th><th>Status</th><th>Connected</th><th>First joined</th><th>Joins</th><th></th></tr></thead>
        <tbody>
            @foreach ($attendances as $row)
                <tr>
                    <td><b>{{ $row->student->name }}</b></td>
                    <td>{{ $row->batch?->name ?? 'No batch' }}</td>
                    <td>
                        <x-badge :value="$row->effectiveStatus()" />
                        @if ($row->is_late)<span class="badge warn">Late</span>@endif
                        @if ($row->override_status)<div class="meta">Corrected from {{ $row->status->value }}: {{ $row->override_note }}</div>@endif
                    </td>
                    <td class="num">{{ App\Support\Time::duration($row->duration_seconds) }}@if ($row->is_estimated)<div class="meta">Estimated, no leave event</div>@endif</td>
                    <td class="num">@time($row->first_joined_at, 'g:i A')</td>
                    <td class="num">{{ $row->join_count }}</td>
                    <td>@if ($final)<button class="small" type="button" data-dialog="override-dialog" data-action="{{ route('attendance.override', $row) }}" data-student="{{ $row->student->name }}" data-status="{{ $row->override_status?->value }}" data-note="{{ $row->override_note }}" aria-label="Correct the attendance of {{ $row->student->name }}">Correct</button>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
    {{ $attendances->links() }}
@endif
