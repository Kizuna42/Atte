@if($attendances->isNotEmpty())
    <table class="ledger">
        <thead>
            <tr>
                <th scope="col">{{ $daily ? '名前' : '日付' }}</th>
                <th scope="col">状態</th>
                <th scope="col">勤務開始</th>
                <th scope="col">勤務終了</th>
                <th scope="col">休憩合計</th>
                <th scope="col">実働時間</th>
            </tr>
        </thead>
        <tbody>
            @foreach($attendances as $row)
                @php
                    $status = $row->state;
                    if (in_array($status, ['working', 'break'], true) && $row->work_date->isBefore(today())) {
                        $status = 'unclosed';
                    }
                @endphp
                <tr>
                    <th scope="row">
                        @if($daily)
                            <a href="{{ route('users.show', $row->user) }}">{{ $row->user->name }}</a>
                        @else
                            <a href="{{ route('attendance.index', ['date' => $row->work_date->toDateString()]) }}">{{ $row->work_date->format('Y/m/d') }}</a>
                        @endif
                    </th>
                    <td class="row-status"><x-status :state="$status" /></td>
                    <td><span>勤務開始</span>{{ $row->start_time->format('H:i:s') }}</td>
                    <td><span>勤務終了</span>{{ $row->end_time?->format('H:i:s') ?? '—' }}</td>
                    <td><span>休憩合計</span>{{ $row->total_break_time }}</td>
                    <td><span>実働時間</span>{{ $row->work_time === '-' ? '—' : $row->work_time }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="table-note">休憩は終了した分を合計し、実働時間は退勤後に表示します。</p>
@else
    <p class="empty-list">{{ $daily ? 'この日の勤怠記録はありません。' : '勤怠記録はありません。' }}</p>
@endif
@include('partials.pager', ['rows' => $attendances])
