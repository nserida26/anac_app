@extends('errors.layout')

@section('title', __('trans.error_500_title'))
@section('icon', 'fas fa-triangle-exclamation')
@section('code', '500')
@section('message', __('trans.error_500_message'))
