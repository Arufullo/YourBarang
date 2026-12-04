@extends('layout')

@section('title', 'Pesan Privat')

@section('content')
    <section class="chat-page">
        <h1 class="visually-hidden">Pesan Privat</h1>
        @include('messages.conversation', ['reportId' => $report?->id, 'chatReport' => $report, 'chatBack' => route('dashboard').'#pesan'])
    </section>
@endsection
