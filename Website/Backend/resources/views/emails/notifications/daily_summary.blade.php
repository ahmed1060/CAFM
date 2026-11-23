<p style="margin:0 0 6px 0;font-size:14px;line-height:20px;"><strong>{{ $labels['site'] }}</strong>: {{ $site_name }}</p>
<p style="margin:0 0 14px 0;font-size:14px;line-height:20px;"><strong>{{ $labels['period'] }}</strong>: {{ $start_date }} → {{ $end_date }}</p>

<ul style="margin:0;padding-left:18px;font-size:14px;line-height:20px;">
    <li><strong>{{ $labels['total_requests'] }}</strong>: {{ $kpis['total_requests'] }}</li>
    <li><strong>{{ $labels['completion_rate'] }}</strong>: {{ $kpis['completion_rate'] }}%</li>
    <li><strong>{{ $labels['avg_response_time'] }}</strong>: {{ $kpis['avg_response_time_minutes'] }} {{ $labels['minutes'] }}</li>
    <li><strong>{{ $labels['sla_compliance'] }}</strong>: {{ $kpis['sla_compliance_percent'] }}%</li>
</ul>

