@extends('layouts.app', ['site' => 'error'])
@section('title', 'Du har inte åtkomst')

@section('content')
<x-error-page code="403" title="Du har inte åtkomst">Länken kan ha gått ut, eller så saknar ditt konto behörighet till sidan. Kontakta styrelsen om du behöver hjälp.</x-error-page>
@endsection
