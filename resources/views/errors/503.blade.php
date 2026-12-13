@extends('errors.site')

@section('title', __('Temporarily unavailable'))
@section('code', '503')
@section('message', __('We are doing maintenance'))
@section('detail', __('The site is briefly unavailable. Please try again in a few minutes. Bookings and payments are safe.'))
