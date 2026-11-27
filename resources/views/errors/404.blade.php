@extends('errors.layout')
@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('icon', 'search')
@section('tone', 'bg-stone-200 text-stone-600')
@section('message', '404' === '403' && $exception->getMessage() ? $exception->getMessage() : 'Halaman yang Anda cari mungkin sudah dipindahkan, dihapus, atau alamatnya salah ketik.')

