@php
  $tickets = $tickets ?? [];
  $base = $base ?? '/account/tickets';
  $showOwner = ! empty($showOwner);
  $statuses = \App\Support\StudioStaffDesk::ticketStatuses();
  $departments = \App\Support\StudioStaffDesk::ticketDepartments();
@endphp
<div class="sd-table-wrap">
  <table class="sd-table">
    <thead>
      <tr>
        <th>شماره</th>
        <th>موضوع</th>
        @if($showOwner)<th>صاحب</th>@endif
        <th>دپارتمان</th>
        <th>وضعیت</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      @forelse($tickets as $row)
        <tr>
          <td dir="ltr">{{ $row['id'] ?? '' }}</td>
          <td>{{ $row['subject'] ?? '' }}</td>
          @if($showOwner)<td>{{ $row['name'] ?? '' }}</td>@endif
          <td>{{ $departments[$row['department'] ?? 'support'] ?? 'پشتیبانی' }}</td>
          <td>{{ $statuses[$row['status'] ?? 'open'] ?? ($row['status'] ?? '') }}</td>
          <td>@if(str_starts_with((string) ($row['id'] ?? ''), 'T-'))<a href="{{ url($base.'/'.rawurlencode((string) $row['id'])) }}">مشاهده</a>@endif</td>
        </tr>
      @empty
        <tr><td colspan="{{ $showOwner ? 6 : 5 }}">تیکتی نیست.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
