@extends('layouts.inside')

@section('inside')
<gkk-admin-cleaning :initial-schedule='@json($schedule)'></gkk-admin-cleaning>
@endsection
