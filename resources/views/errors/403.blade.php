@extends('layouts.error')

@section('code', '403')
@section('tone', 'red')
@section('title', __('Forbidden'))
@section('heading', __('Access denied'))
@section('message', __('You do not have permission to access this resource. If you believe this is a mistake, contact your administrator.'))

@section('icon')
	<flux:icon.shield-exclamation variant="micro" />
@endsection

@section('actions')
	<flux:button variant="filled" type="button" icon="arrow-left" onclick="window.history.back()">
		{{ __('Go back') }}
	</flux:button>
	<flux:button variant="primary" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '/' }}" icon="home">
		{{ __('Back to home') }}
	</flux:button>
@endsection
