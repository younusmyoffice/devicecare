@extends('errors.site')

@section('title', __('Too many requests'))
@section('code', '429')
@section('message', __('Please wait a moment'))
@section('detail', __('You made too many requests in a short time. Wait a minute, then try again.'))
