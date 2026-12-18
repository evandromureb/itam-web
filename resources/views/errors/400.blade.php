@extends('layouts.error')

@section('code', '400')
@section('tone', 'amber')
@section('title', __('Bad request'))
@section('heading', __('Bad request'))
@section('message', __('The request could not be understood by the server. Please check the information provided and try again.'))

@section('icon')
	<flux:icon.exclamation-circle variant="micro" />
@endsection

@section('actions')
	<flux:button variant="filled" type="button" icon="arrow-left" onclick="window.history.back()">
		{{ __('Go back') }}
	</flux:button>
	<flux:button variant="primary" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '/' }}" icon="home">
		{{ __('Back to home') }}
	</flux:button>
@endsection
