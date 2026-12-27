@extends('layouts.app')
@section('title', 'Nilai PKL')
@section('content')
    @include('partials.page-header', [
        'title' => 'Nilai PKL',
        'description' => 'Lihat penilaian praktik yang telah diterbitkan oleh pembimbing.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('student.pkl.dashboard')], ['label' => 'Nilai']],
    ])
    @include('student.internships.partials.navigation')
    @if ($assessmentExport)
        <section class="panel module-record-panel mb-3">
            <div class="section-heading"><div><h2>Formulir penilaian lengkap</h2><p>Nilai akhir PKL: {{ \App\Support\AssessmentRubric::format($assessmentExport->finalScore()) }}</p></div><a class="button" href="{{ route('student.pkl.grades.form') }}">Unduh Form Word</a></div>
        </section>
    @endif
    @if ($placement && $grades->isNotEmpty())
        @foreach ($grades as $grade)
            <section class="panel module-record-panel mb-3"><h2>Nilai: {{ number_format((float) $grade->score, 2) }}</h2>
                <p>{{ trim(implode(' ', array_filter([$grade->first_name, $grade->middle_name, $grade->last_name]))) ?: 'Pembimbing PKL' }} · {{ $grade->published_at }}</p>
                @if ($grade->scores && \App\Support\AssessmentRubric::isComplete($grade->mentor_type, $grade->scores))
                    @foreach (\App\Support\AssessmentRubric::sectionsFor($grade->mentor_type) as $code => $section)
                        <p><strong>{{ $code }}. {{ $section['title'] }}:</strong> {{ \App\Support\AssessmentRubric::format(\App\Support\AssessmentRubric::sectionAverage($grade->scores, $code)) }}</p>
                    @endforeach
                @endif
                @if ($grade->feedback)<p>{{ $grade->feedback }}</p>@endif
            </section>
        @endforeach
    @else
        <section class="panel module-record-panel"><x-ui.empty-state title="Nilai belum diterbitkan" description="Nilai PKL akan tampil setelah pembimbing menerbitkannya." /></section>
    @endif
@endsection
