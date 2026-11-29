{{-- Cross-document view transition page. Variables: $chart, $page (1 or 2). Links to the other page. --}}
@extends('workbench::layouts.app', ['transition' => true])

@section('content')
    <a id="other" href="/vt/{{ request()->route('lib') }}/{{ $page === 1 ? 2 : 1 }}">Other page</a>
    <div style="width: 500px">
        <x-charts::chart :chart="$chart" />
    </div>
@endsection
