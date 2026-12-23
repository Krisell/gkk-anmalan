@extends('layouts.app', ['site' => 'error'])
@section('title', 'Du har inte åtkomst')

@section('content')
<x-error-page code="401" title="Du har inte åtkomst">Ditt konto saknar behörighet till sidan. Kontakta styrelsen om du behöver hjälp.</x-error-page>
@endsection
