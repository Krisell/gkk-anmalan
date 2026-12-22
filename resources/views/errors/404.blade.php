@extends('layouts.app', ['site' => 'error'])
@section('title', 'Sidan finns inte')

@section('content')
<x-error-page code="404" title="Sidan finns inte">Länken kan vara gammal eller felstavad.</x-error-page>
@endsection
