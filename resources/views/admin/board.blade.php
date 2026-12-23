@extends('layouts.inside')

@section('inside')
<gkk-admin-board
    :members='@json($members)'
></gkk-admin-board>
@endsection
