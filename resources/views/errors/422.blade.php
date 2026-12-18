@extends('layouts.error')

@section('code', '422')
@section('tone', 'amber')
@section('title', __('Unprocessable content'))
@section('heading', __('Invalid submitted data'))
@section('message', __('The submitted data could not be processed. Please review the form fields and try again.'))

@section('icon')
	<flux:icon.document-text variant="micro" />
@endsection

@section('actions')
	<flux:button variant="filled" type="button" icon="arrow-left" onclick="window.history.back()">
		{{ __('Go back') }}
	</flux:button>
	<flux:button variant="primary" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '/' }}" icon="home">
		{{ __('Back to home') }}
	</flux:button>
@endsection
