@extends('layouts.inside')

@section('inside')
<gkk-admin-annual-meeting
    :initial-meetings='@json($meetings)'
    :folders='@json($folders)'
></gkk-admin-annual-meeting>
@endsection
