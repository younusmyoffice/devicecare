@extends('errors.site')

@section('title', __('Payment required'))
@section('code', '402')
@section('message', __('Payment is needed first'))
@section('detail', __('This page opens after a payment is complete. Finish the payment, then try again.'))
