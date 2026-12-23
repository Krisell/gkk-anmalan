@extends('layouts.inside')

@section('inside')
<gkk-cleaning-schedule
    :periods='@json($periods)'
    :own='@json($own)'
    :picking='@json($picking)'
    supplies="{{ $supplies }}"
    :user='@json($user)'
></gkk-cleaning-schedule>
@endsection
