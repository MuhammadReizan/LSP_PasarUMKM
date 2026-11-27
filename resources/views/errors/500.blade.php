@extends('errors.layout')
@section('code', '500')
@section('title', 'Terjadi Gangguan Sistem')
@section('icon', 'alert')
@section('tone', 'bg-rose-100 text-rose-600')
@section('message', '500' === '403' && $exception->getMessage() ? $exception->getMessage() : 'Maaf, server mengalami kendala saat memproses permintaan Anda. Tim admin telah menerima notifikasi otomatis dan sedang menanganinya.')
@section('extra')<div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">⚠️ Error ini telah dicatat ke sistem monitoring sebagai <b>alert</b> untuk admin.</div>@endsection
