{{-- Plain page: the chart rendered with container() and script() by hand. Variables: $chart. --}}
@extends('workbench::layouts.app')

@section('content')
    <div id="host" style="width: 500px">
        {!! $chart->container() !!}
        {!! $chart->script() !!}
    </div>
@endsection
