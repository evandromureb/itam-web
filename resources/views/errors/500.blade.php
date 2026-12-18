@extends('layouts.error')

@section('code', '500')
@section('tone', 'red')
@section('title', __('Server Error'))
@section('heading', __('Internal server error'))
@section('message', __('Something went wrong on our side while processing your request. Please try again in a few moments.'))

@section('icon')
	<flux:icon.server-stack variant="micro" />
@endsection

@section('actions')
	<flux:button variant="primary" type="button" icon="arrow-path" onclick="window.location.reload()">
		{{ __('Try again') }}
	</flux:button>
	<flux:button variant="filled" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '/' }}" icon="home">
		{{ __('Back to home') }}
	</flux:button>
@endsection
