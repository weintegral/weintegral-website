@extends('layout.admin')

@section('title', 'My Workbook')
@section('lede', 'Your Workbook entries: each period you worked for a Vendor and what WeIntegral pays you for it.')

@section('admin-content')
    @include('workbook.entries.table', [
        'columns' => [
            App\Enums\WorkbookColumn::StartDate,
            App\Enums\WorkbookColumn::EndDate,
            App\Enums\WorkbookColumn::Vendor,
            App\Enums\WorkbookColumn::Consultant,
            App\Enums\WorkbookColumn::ConsultantPayout,
        ],
        'labels' => [App\Enums\WorkbookColumn::ConsultantPayout->value => 'Amount'],
        'empty' => 'You have no Workbook entries yet.',
    ])
@endsection
