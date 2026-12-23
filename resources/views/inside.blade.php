@extends('layouts.inside')

@section('inside')
<gkk-navigation
    :user='@json($user)'
    :unanswered='@json($unanswered)'
    :admin-tasks='@json($adminTasks)'
    :has-pending-payments='@json($hasPendingPayment)'
    :helper-registrations='@json($helperRegistrations)'
></gkk-navigation>

@if ($cleaning)
<gkk-cleaning-overview :cleaning='@json($cleaning)' :user='@json($user)'></gkk-cleaning-overview>
@endif

@auth
    @if ($user->granted_by != 0)
    <gkk-news :user='@json($user)' :news='@json($news)' :older-count='@json($olderNewsCount)'></gkk-news>
    @endif
@endauth

@endsection
