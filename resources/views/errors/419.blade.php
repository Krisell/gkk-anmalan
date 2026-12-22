@extends('layouts.app', ['site' => 'error'])
@section('title', 'Sidan har gått ut')

@section('content')
<x-error-page code="419" title="Sidan har gått ut">Du har haft sidan öppen för länge. Gå tillbaka, ladda om sidan och försök igen.</x-error-page>
@endsection
