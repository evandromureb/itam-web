@extends('layouts.error')

@section('code', '503')
@section('tone', 'zinc')
@section('title', __('Service Unavailable'))
@section('heading', __('Service temporarily unavailable'))
@section('message', __('The system is temporarily unavailable for maintenance or high load. Please try again shortly.'))

@section('icon')
	<flux:icon.wrench-screwdriver variant="micro" />
@endsection

@section('actions')
	<flux:button variant="primary" type="button" icon="arrow-path" onclick="window.location.reload()">
		{{ __('Try again') }}
	</flux:button>
@endsection
