@extends('layouts.error')

@section('code', '404')
@section('tone', 'zinc')
@section('title', __('Not Found'))
@section('heading', __('Page not found'))
@section('message', __('The page you are looking for could not be found. It may have been moved, renamed, or no longer exists.'))

@section('icon')
	<flux:icon.magnifying-glass variant="micro" />
@endsection

@section('actions')
	<flux:button variant="filled" type="button" icon="arrow-left" onclick="window.history.back()">
		{{ __('Go back') }}
	</flux:button>
	<flux:button variant="primary" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '/' }}" icon="home">
		{{ __('Back to home') }}
	</flux:button>
@endsection
