<html xmlns:x="urn:schemas-microsoft-com:office:excel">
@php($statuses = \App\Models\ClassAttendance::STATUSES)
@php($codes = ['present' => 'P', 'absent' => 'A', 'late' => 'L', 'excused' => 'E'])
@php($cellClass = ['present' => 'p', 'absent' => 'a', 'late' => 'l', 'excused' => 'e'])
@php($span = 4 + $lastDay)
@php($monthName = $month->format('F'))
@php($isWeekend = fn (int $day) => in_array($weekdays[$day], ['Sat', 'Sun'], true))
@php($tally = fn (string $status) => $rows->where('status', $status)->count())
@php($chipSpans = array_fill(0, 4, intdiv($span - 3, 4)))
@php($chipSpans[3] += ($span - 3) % 4)
@php($fixedCols = [76, 86, 56, 48])
@php($dayCol = 16.5)
<head>
    <meta charset="utf-8">
@verbatim
    <!--[if gte mso 9]><xml>
    <x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>
    <x:Name>Class Register</x:Name>
    <x:WorksheetOptions>
        <x:FreezePanes/>
        <x:FrozenNoSplit/>
        <x:SplitHorizontal>7</x:SplitHorizontal>
        <x:TopRowBottomPane>7</x:TopRowBottomPane>
        <x:SplitVertical>4</x:SplitVertical>
        <x:LeftColumnRightPane>4</x:LeftColumnRightPane>
        <x:ActivePane>0</x:ActivePane>
        <x:Panes><x:Pane><x:Index>3</x:Index></x:Pane></x:Panes>
        <x:Layout><x:Landscape/></x:Layout>
        <x:Print>
            <x:ValidPrinterInfo/>
            <x:PaperSizeIndex>9</x:PaperSizeIndex>
            <x:FitWidth>1</x:FitWidth>
            <x:FitHeight>0</x:FitHeight>
        </x:Print>
        <x:DisplayGridlines/>
    </x:WorksheetOptions>
    </x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->
@endverbatim
    <style>
        /* A4 landscape: 297mm wide, 10mm margins leaves ~277mm (~785pt). Widths are in pt because that is the
           unit Excel's own HTML writes — px here gets read as pt and the whole sheet comes out 1.33x too wide. */
        @page { size: A4 landscape; margin: 10mm; }
        table { border-collapse: collapse; table-layout: fixed; mso-page-orientation: landscape; font-family: 'Segoe UI', Calibri, sans-serif; }
        td, th { border: 1px solid #c6d2e1; padding: 1pt 2pt; font-size: 9pt; text-align: center; color: #1f2a37; }
        .banner { background: #1e3a5f; color: #ffffff; border-color: #1e3a5f; text-align: left; font-size: 13pt; font-weight: bold; padding: 4pt 6pt; }
        .sub { background: #eaf1f8; color: #33506f; text-align: left; padding: 2pt 6pt; }
        .label { background: #eaf1f8; color: #1e3a5f; font-weight: bold; text-align: left; white-space: nowrap; }
        .value { background: #ffffff; color: #1e3a5f; font-weight: bold; }
        /* Two digits at 9pt need the padding trimmed, or "11" is wider than the day column. */
        .dayhead { background: #1e3a5f; color: #ffffff; border-color: #1e3a5f; font-weight: bold; padding: 1pt; }
        .dayheadw { background: #5c7c9c; }
        /* A 3-letter weekday does not fit a 16.5pt day column horizontally at any readable size, so the
           Type of Day strip is turned: Excel rotates the cell text with mso-rotate, browsers do not know
           that property, so the inner span is set vertically instead. The row is tall enough for either. */
        .wd { background: #eaf1f8; color: #33506f; font-weight: bold; font-size: 8pt; padding: 2pt 1pt; }
        .wd span { display: inline-block; writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; }
        .wdw { background: #dce7f2; color: #1e3a5f; }
        .head { background: #33506f; color: #ffffff; border-color: #33506f; font-weight: bold; }
        .code { text-align: left; font-weight: bold; color: #1e3a5f; white-space: nowrap; }
        /* The name cells also carry text-align inline in the markup: Excel's HTML importer does not
           resolve class-vs-element specificity the way a browser does, so a class-only rule lands centered. */
        .name { text-align: left; }
        .khmer { text-align: left; font-family: 'Leelawadee UI', 'Khmer UI', 'Noto Sans Khmer', 'Khmer OS Battambang', sans-serif; }
        .d { background: #ffffff; }
        .alt { background: #f7fafc; }
        .dw { background: #f1f5f9; }
        .p { background: #e6f4f1; color: #0f766e; font-weight: bold; }
        .a { background: #fcebec; color: #b4232c; font-weight: bold; }
        .l { background: #fdf2e2; color: #b25e09; font-weight: bold; }
        .e { background: #e8eefb; color: #1d4ed8; font-weight: bold; }
        .section { background: #1e3a5f; color: #ffffff; border-color: #1e3a5f; font-weight: bold; text-align: left; padding: 3pt 6pt; }
        .notice { background: #fdf2e2; color: #b25e09; font-weight: bold; }
        .note { text-align: left; color: #33506f; }
        .blank { border: none; background: #ffffff; }
    </style>
</head>
<body>
<table>
    <colgroup>
        @foreach($fixedCols as $pt)<col width="{{ round($pt * 4 / 3) }}" style="width: {{ $pt }}pt; mso-width-source: userset;">@endforeach
        @for($day = 1; $day <= $lastDay; $day++)<col width="{{ round($dayCol * 4 / 3) }}" style="width: {{ $dayCol }}pt; mso-width-source: userset;">@endfor
    </colgroup>

    <tr height="26" style="height: 19.5pt; mso-height-source: userset;">
        <td colspan="{{ $span }}" class="banner">CLASS ATTENDANCE REGISTER · {{ strtoupper($studyGroup->name) }}{{ $studyGroup->code ? ' · ' . strtoupper($studyGroup->code) : '' }} · {{ strtoupper($monthName . ' ' . $month->format('Y')) }}</td>
    </tr>
    <tr>
        <td colspan="{{ $span }}" class="sub">{{ $studyGroup->campus?->name ?? 'All campuses' }}{{ $studyGroup->study_time ? ' · Study time ' . $studyGroup->study_time : '' }} · {{ $students->count() }} student(s) · {{ $rows->count() }} mark(s) saved</td>
    </tr>
    <tr>
        <td colspan="{{ $span }}" class="sub">Exported {{ now()->format('d-m-Y H:i') }} by {{ auth()->user()?->name ?? 'system' }} · offline backup copy of this register</td>
    </tr>

    <tr>
        <td class="label">Year</td>
        <td class="value" colspan="2">{{ $month->format('Y') }}</td>
        <td class="value"></td>
        @for($day = 1; $day <= $lastDay; $day++)
            <th class="dayhead{{ $isWeekend($day) ? ' dayheadw' : '' }}"@if($isWeekend($day)) style="background: #5c7c9c;"@endif>{{ $day }}</th>
        @endfor
    </tr>
    <tr>
        <td class="label">Month</td>
        <td class="value" colspan="2">{{ $monthName }}</td>
        <td class="value"></td>
        @for($day = 1; $day <= $lastDay; $day++)
            <td class="{{ $isWeekend($day) ? 'dw' : 'd' }}"></td>
        @endfor
    </tr>
    <tr height="40" style="height: 30pt; mso-height-source: userset;">
        <td class="label">Type of Day</td>
        <td class="value" colspan="2"></td>
        <td class="value"></td>
        @for($day = 1; $day <= $lastDay; $day++)
            <td class="wd{{ $isWeekend($day) ? ' wdw' : '' }}" style="mso-rotate: 90;{{ $isWeekend($day) ? ' background: #dce7f2; color: #1e3a5f;' : '' }}"><span>{{ $weekdays[$day] }}</span></td>
        @endfor
    </tr>

    <tr>
        <th class="head">Student Code</th>
        <th class="head" colspan="2" style="text-align: left;">Student Name</th>
        <th class="head">Month</th>
        @for($day = 1; $day <= $lastDay; $day++)
            <th class="dayhead{{ $isWeekend($day) ? ' dayheadw' : '' }}"@if($isWeekend($day)) style="background: #5c7c9c;"@endif></th>
        @endfor
    </tr>

    @forelse($students as $student)
        @php($tint = $loop->odd ? ' alt' : '')
        <tr height="19" style="height: 14.25pt; mso-height-source: userset;">
            <td class="code{{ $tint }}" style="text-align: left;">{{ $student->student_code ?: '-' }}</td>
            <td class="name{{ $tint }}" style="text-align: left;">{{ $student->name_english }}</td>
            <td class="khmer{{ $tint }}" style="text-align: left; font-family: 'Leelawadee UI', 'Khmer UI', 'Noto Sans Khmer', 'Khmer OS Battambang', sans-serif;">{{ $student->name_khmer }}</td>
            <td class="{{ trim('d' . $tint) }}">{{ $monthName }}</td>
            @for($day = 1; $day <= $lastDay; $day++)
                @php($status = $marks->get($student->id . '|' . $day))
                @php($markClass = $status === null ? ($isWeekend($day) ? 'dw' : 'd') . $tint : $cellClass[$status] ?? 'd')
                <td class="{{ $markClass }}">{{ $status === null ? '' : ($codes[$status] ?? strtoupper(substr($status, 0, 1))) }}</td>
            @endfor
        </tr>
    @empty
        <tr>
            <td colspan="{{ $span }}" class="notice">This class has no students on its roster.</td>
        </tr>
    @endforelse

    <tr>
        <td colspan="3" class="label">Legend</td>
        @foreach($codes as $statusKey => $letter)
            <td colspan="{{ $chipSpans[$loop->index] }}" class="{{ $cellClass[$statusKey] }}">{{ $letter }} = {{ $statuses[$statusKey] }} · {{ $tally($statusKey) }}</td>
        @endforeach
    </tr>
    @if($rows->isEmpty())
        <tr>
            <td colspan="{{ $span }}" class="notice">No attendance was saved for this class in {{ $monthName }} {{ $month->format('Y') }}.</td>
        </tr>
    @endif

    <tr height="10" style="height: 7.5pt; mso-height-source: userset;"><td colspan="{{ $span }}" class="blank"></td></tr>

    <tr>
        <td colspan="{{ $span }}" class="section">SAVED MARKS IN DETAIL — STATUS, NOTE AND WHO MARKED IT</td>
    </tr>
    <tr>
        <th class="head">Date</th><th class="head" colspan="2" style="text-align: left;">Student Name</th><th class="head">Status</th>
        <th colspan="{{ $lastDay }}" class="head">Note / Marked by</th>
    </tr>
    @forelse($rows as $row)
        @php($tint = $loop->odd ? ' alt' : '')
        @php($letter = $codes[$row->status] ?? strtoupper(substr((string) $row->status, 0, 1)))
        <tr height="19" style="height: 14.25pt; mso-height-source: userset;">
            <td class="{{ trim('code' . $tint) }}" style="text-align: left;">{{ $row->attendance_date->format('d-m-Y') }}</td>
            <td class="name{{ $tint }}" style="text-align: left;">{{ $row->student?->name_english ?? ('Student #' . $row->student_id) }}</td>
            <td class="khmer{{ $tint }}" style="text-align: left; font-family: 'Leelawadee UI', 'Khmer UI', 'Noto Sans Khmer', 'Khmer OS Battambang', sans-serif;">{{ $row->student?->name_khmer }}</td>
            <td class="{{ $cellClass[$row->status] ?? 'code' }}">{{ $letter }}</td>
            <td colspan="{{ $lastDay }}" class="note{{ $tint }}" style="text-align: left;">{{ $row->note }}{{ $row->marker ? ' — marked by ' . $row->marker->name : '' }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="{{ $span }}" class="notice">Nothing was saved in this month, so there is no detail to list.</td>
        </tr>
    @endforelse
</table>
</body>
</html>
