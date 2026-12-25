@extends('layouts.app')
@section('title', 'Siswa Binaan')
@section('content')
    @include('partials.page-header', [
        'title' => 'Siswa Binaan',
        'description' => 'Daftar penempatan siswa yang ditugaskan kepada Anda.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('mentor.pkl.dashboard')], ['label' => 'Siswa']],
    ])
    @include('mentor.internships.partials.navigation')
    <section class="panel module-record-panel">
        <form method="get" class="filter-bar"><label>Cari siswa atau tempat<input name="q" value="{{ $filters['q'] ?? '' }}"></label><button class="button button-secondary" type="submit">Cari</button></form>
        @if ($placements->isEmpty()) <x-ui.empty-state title="Belum ada siswa binaan" description="Siswa yang ditugaskan kepada Anda akan tampil di sini." />
        @else
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Periode</th><th>Tempat</th><th>Status</th><th>Rentang</th></tr></thead><tbody>
                @foreach ($placements as $placement)
                    <tr><td>{{ trim($placement->first_name.' '.($placement->middle_name ?? '').' '.($placement->last_name ?? '')) }}<small class="table-secondary-text">{{ $placement->student_number }}</small></td><td>{{ $placement->period_name }}</td><td>{{ $placement->place_name }}</td><td>{{ $placement->placement_status }}</td><td>{{ $placement->starts_on ?: $placement->period_starts_on }} – {{ $placement->ends_on ?: $placement->period_ends_on }}</td></tr>
                @endforeach
            </tbody></table></div>{{ $placements->links() }}
        @endif
    </section>
@endsection
