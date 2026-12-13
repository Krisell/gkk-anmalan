@extends('layouts.inside')

@section('inside')
<gkk-admin-prova-pa :registrations='@json($registrations)'></gkk-admin-prova-pa>
@endsection
