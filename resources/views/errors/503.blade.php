@extends('errors.layout')
@section('code', '503')
@section('title', 'Sedang Dalam Pemeliharaan')
@section('icon', 'settings')
@section('tone', 'bg-sky-100 text-sky-600')
@section('message', '503' === '403' && $exception->getMessage() ? $exception->getMessage() : 'Kami sedang melakukan pemeliharaan untuk meningkatkan layanan. Silakan kembali beberapa saat lagi.')

