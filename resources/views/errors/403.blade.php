@extends('errors.layout')
@section('code', '403')
@section('title', 'Akses Ditolak')
@section('icon', 'shield')
@section('tone', 'bg-rose-100 text-rose-600')
@section('message', '403' === '403' && $exception->getMessage() ? $exception->getMessage() : 'Anda tidak memiliki izin untuk membuka halaman ini.')

