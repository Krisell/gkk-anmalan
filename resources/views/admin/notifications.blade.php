@extends('layouts.inside')

@section('inside')
<gkk-admin-notifications
    :initial-sent='@json($sent)'
    :members='@json($members)'
    :pages='@json($pages)'
></gkk-admin-notifications>
@endsection
