@extends('layouts.guest')

@section('navbar')
    <x-navbar overlay />
@endsection

@section('footer')
    <x-footer />
    <x-social.pending-modal />
@endsection
