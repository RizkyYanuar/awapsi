@extends('layouts.app')

@section('title', 'Ubah Surat Penugasan')
@section('page-title', 'Ubah Surat Penugasan')

@section('breadcrumb')
    <span>/</span>
    <a href="{{ route('surat-tugas.index') }}" class="hover:text-[#172B21]">Surat Penugasan</a>
    <span>/</span>
    <span class="text-[#172B21] font-semibold">Ubah</span>
@endsection

@section('content')
    @include('surat_tugas.form')
@endsection
