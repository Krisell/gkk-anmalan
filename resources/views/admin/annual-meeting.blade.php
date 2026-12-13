@extends('layouts.inside')

@section('inside')
<gkk-admin-annual-meeting
    :initial-meetings='@json($meetings)'
></gkk-admin-annual-meeting>
@endsection
