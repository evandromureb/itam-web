@extends('layouts.error')

@section('code', '429')
@section('tone', 'amber')
@section('title', __('Too Many Requests'))
@section('heading', __('Too many requests'))
@section('message', __('You have made too many requests in a short period of time. Please wait a moment before trying again.'))

@section('icon')
	<flux:icon.bolt variant="micro" />
@endsection

@section('actions')
	<flux:button variant="primary" type="button" icon="arrow-path" onclick="window.location.reload()">
		{{ __('Try again') }}
	</flux:button>
	<flux:button variant="filled" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '/' }}" icon="home">
		{{ __('Back to home') }}
	</flux:button>
@endsection
