@extends('layouts.inside')

@section('inside')
<gkk-notifications :notifications='@json($notifications)' :is-admin='@json($isAdmin)'>
    @if ($pushKey)
        <gkk-push-notifications public-key="{{ $pushKey }}"></gkk-push-notifications>
    @endif
</gkk-notifications>
@endsection
