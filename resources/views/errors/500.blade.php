@extends('errors.site')

@section('title', __('Something went wrong'))
@section('code', '500')
@section('message', __('Something went wrong at our end'))
@section('detail', __('We could not complete that request. Please try again. If it keeps happening, contact support with the time it happened.'))
