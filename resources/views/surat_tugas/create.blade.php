@extends('layouts.app')

@section('title', 'Buat Surat Penugasan')
@section('page-title', 'Buat Surat Penugasan Baru')

@section('breadcrumb')
    <span>/</span>
    <a href="{{ route('surat-tugas.index') }}" class="hover:text-[#172B21]">Surat Penugasan</a>
    <span>/</span>
    <span class="text-[#172B21] font-semibold">Buat Baru</span>
@endsection

@section('content')
    @include('surat_tugas.form', ['suratTugas' => null])
@endsection
