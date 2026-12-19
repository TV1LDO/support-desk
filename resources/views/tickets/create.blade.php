@extends('layouts.app')
@section('title', 'New ticket · Support Desk')
@section('content')
    <form method="POST" action="{{ route('tickets.store') }}" class="card">
        @csrf
        <label for="customer_email">Customer email</label>
        <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" required>
        <label for="customer_name">Customer name</label>
        <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}">
        <label for="subject">Subject</label>
        <input id="subject" name="subject" value="{{ old('subject') }}" required>
        <label for="body">Message</label>
        <textarea id="body" name="body" required>{{ old('body') }}</textarea>
        <p class="muted">Tags and priority are suggested automatically from the text.</p>
        <button type="submit">Create ticket</button>
    </form>
@endsection
