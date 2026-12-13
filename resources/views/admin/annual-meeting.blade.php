@extends('layouts.inside')

@section('inside')
<gkk-admin-annual-meeting
    :initial-meetings='@json($meetings)'
    :folders='@json($folders)'
    :jwt='@json($jwt)'
></gkk-admin-annual-meeting>
@endsection
