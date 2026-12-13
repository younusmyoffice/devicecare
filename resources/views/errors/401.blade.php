@extends('errors.site')

@section('title', __('Sign in required'))
@section('code', '401')
@section('message', __('Please sign in'))
@section('detail', __('This page needs an account. Sign in, then open the page again.'))
