@extends('errors.layout')

@php
    // Message applicatif conservé s'il est explicite ; sinon libellé traduit.
    $messageBrut = trim((string) optional($exception ?? null)->getMessage());
    $messageGenerique = in_array($messageBrut, ['', 'Unauthorized', 'Forbidden', 'This action is unauthorized.'], true);
@endphp

@section('title', __('trans.error_403_title'))
@section('icon', 'fas fa-shield-halved')
@section('code', '403')
@section('message', $messageGenerique ? __('trans.error_403_message') : $messageBrut)
