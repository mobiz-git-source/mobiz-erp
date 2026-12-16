@extends('soa_report.partials.doc')
@section('title', 'Statement of account - ' . ($customer->name ?? ''))
@section('excel')
  @if(!empty($soaMeta['routes']['export']))<a class="light" href="{{ route($soaMeta['routes']['export'], request()->except('_token')) }}">Excel</a>@endif
@endsection
@section('body')
  @include('soa_report.partials.statement', ['party' => $customer, 'rows' => $report_data, 'opening' => $opening,
      'fromDate' => $from_date, 'toDate' => $to_date, 'reportType' => $report_type, 'extras' => $extras ?? null])
@endsection
