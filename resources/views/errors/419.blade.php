@extends('layouts.error')

@section('code', '419')
@section('tone', 'amber')
@section('title', __('Page Expired'))
@section('heading', __('Session expired'))
@section('message', __('Your session has expired due to inactivity. Please reload the page or sign in again to continue.'))

@section('icon')
	<flux:icon.clock variant="micro" />
@endsection

@section('actions')
	<flux:button variant="primary" type="button" icon="arrow-path" onclick="window.location.reload()">
		{{ __('Try again') }}
	</flux:button>
	@if (\Illuminate\Support\Facades\Route::has('login'))
		<flux:button variant="filled" href="{{ route('login') }}" icon="arrow-right-end-on-rectangle">
			{{ __('Log in') }}
		</flux:button>
	@endif
@endsection
