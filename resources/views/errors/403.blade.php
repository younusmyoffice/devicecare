@extends('errors.site')

@section('title', __('Not allowed'))
@section('code', '403')
@section('message', __('You cannot open this page'))
@section('detail', __('This page belongs to another account or needs staff access. Sign in with the correct account and try again.'))
