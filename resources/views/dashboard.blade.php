@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('content')
    @include('partials.flash')
    <div class="row">
        @foreach ($statistik as $item)
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box">
                    <span class="info-box-icon text-bg-{{ $item['warna'] }} shadow-sm">
                        <i class="bi {{ $item['ikon'] }}"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ $item['label'] }}</span>
                        <span class="info-box-number">{{ $item['nilai'] }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card card-primary card-outline mb-4">
        <div class="card-header">
            <h3 class="card-title">Selamat Datang</h3>
        </div>
        <div class="card-body">
            <p class="mb-0">Template AdminLTE 4 berhasil dipasang pada proyek Gym Management.</p>
        </div>
    </div>
@endsection