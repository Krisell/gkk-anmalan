@extends('layouts.inside')

@section('inside')
<gkk-admin-signature-request
    :initial-request='@json($request)'
    :sign-urls='@json($signUrls)'
    :users='@json($users)'
    :folders='@json($folders)'
></gkk-admin-signature-request>
@endsection
