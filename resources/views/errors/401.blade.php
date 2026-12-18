@extends('layouts.error')

@section('code', '401')
@section('tone', 'amber')
@section('title', __('Unauthenticated'))
@section('heading', __('Authentication required'))
@section('message', __('You need to sign in to access this page. Please log in with your credentials and try again.'))

@section('icon')
	<flux:icon.lock-closed variant="micro" />
@endsection

@section('actions')
	@if (\Illuminate\Support\Facades\Route::has('login'))
		<flux:button variant="primary" href="{{ route('login') }}" icon="arrow-right-end-on-rectangle">
			{{ __('Log in') }}
		</flux:button>
	@endif
	<flux:button variant="filled" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '/' }}" icon="home">
		{{ __('Back to home') }}
	</flux:button>
@endsection
