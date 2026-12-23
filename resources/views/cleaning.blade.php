@extends('layouts.inside')

@section('inside')
<gkk-cleaning-schedule :periods='@json($periods)' :user='@json($user)'></gkk-cleaning-schedule>
@endsection
