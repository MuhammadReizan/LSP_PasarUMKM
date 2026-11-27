@extends('errors.layout')
@section('code', '429')
@section('title', 'Terlalu Banyak Permintaan')
@section('icon', 'zap')
@section('tone', 'bg-amber-100 text-amber-600')
@section('message', '429' === '403' && $exception->getMessage() ? $exception->getMessage() : 'Anda melakukan terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.')

