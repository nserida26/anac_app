@extends('errors.layout')

@section('title', __('trans.error_401_title'))
@section('icon', 'fas fa-user-lock')
@section('code', '401')
@section('message', __('trans.error_401_message'))
