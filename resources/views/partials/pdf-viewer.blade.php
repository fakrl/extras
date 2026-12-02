@extends('layouts.app')

@section('title', $title)

@section('content')
<div style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
    <a href="javascript:history.back()" class="btn btn-sm btn-tonal" style="display: inline-flex; align-items: center; gap: 6px;">
        <i class="ti ti-arrow-left"></i> Kembali
    </a>
    <a href="{{ $downloadUrl }}" class="btn btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
        <i class="ti ti-download"></i> Unduh PDF
    </a>
</div>
<iframe src="{{ $pdfUrl }}" title="{{ $title }}" style="width: 100%; height: 80vh; border: 1px solid var(--border-color); border-radius: 8px;"></iframe>
@endsection
