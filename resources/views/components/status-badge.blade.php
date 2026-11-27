@props(['status'])
{{-- Menerima enum apa pun yang punya label() dan color() --}}
<x-badge :color="$status->color()" {{ $attributes }}>{{ $status->label() }}</x-badge>
