@extends('layouts.inside')

@section('inside')
<gkk-admin-documents 
    :folders='@json($folders)'
></gkk-admin-documents>
@endsection
