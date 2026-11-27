@extends('errors.layout')
@section('code', '419')
@section('title', 'Sesi Kedaluwarsa')
@section('icon', 'clock')
@section('tone', 'bg-amber-100 text-amber-600')
@section('message', '419' === '403' && $exception->getMessage() ? $exception->getMessage() : 'Halaman terlalu lama dibiarkan. Silakan muat ulang dan coba lagi.')

