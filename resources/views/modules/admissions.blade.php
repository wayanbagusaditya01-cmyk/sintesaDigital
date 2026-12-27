@extends('layouts.app')

@section('title', 'Beranda SPMB')

@section('content')
    @include('partials.page-header', [
        'title' => 'Beranda SPMB',
        'description' => 'Pantau pendaftaran, verifikasi, dan daya tampung penerimaan siswa.',
        'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Ruang kerja', 'url' => route('modules.index')],
            ['label' => 'SPMB'],
        ],
        'actions' => new \Illuminate\Support\HtmlString('<a class="button" href="'.route('modules.records.index', ['admissions', 'admission_applications']).'">Lihat pendaftar</a>'),
    ])

    @include('modules.partials.subpage-navigation', ['moduleKey' => $moduleKey, 'tableGroups' => $tableGroups])

    <section class="admission-welcome panel">
        <div class="admission-welcome-copy">
            <span class="admission-eyebrow">RUANG KERJA PENERIMAAN</span>
            <h2>Halo, {{ auth()->user()->name }}</h2>
            <p>Ringkasan terbaru untuk membantu panitia menindaklanjuti proses penerimaan.</p>
        </div>
        <div class="admission-cycle-card">
            <span>Siklus terbaru</span>
            @if ($latestCycle)
                <strong>{{ $latestCycle->name }}</strong>
                <span class="admission-cycle-meta">
                    <x-ui.status-badge :status="$latestCycle->status">{{ \Illuminate\Support\Str::headline($latestCycle->status) }}</x-ui.status-badge>
                    @if ($latestCycle->opens_on || $latestCycle->closes_on)
                        <span>
                            {{ $latestCycle->opens_on ? \Illuminate\Support\Carbon::parse($latestCycle->opens_on)->format(config('app.date_format', 'd/m/Y')) : 'Belum ditentukan' }}
                            –
                            {{ $latestCycle->closes_on ? \Illuminate\Support\Carbon::parse($latestCycle->closes_on)->format(config('app.date_format', 'd/m/Y')) : 'Belum ditentukan' }}
                        </span>
                    @endif
                </span>
            @else
                <strong>Belum ada siklus</strong>
                <a href="{{ route('modules.records.create', ['admissions', 'admission_cycles']) }}">Buat siklus penerimaan <span aria-hidden="true">→</span></a>
            @endif
        </div>
    </section>

    <section class="admission-stats-grid" aria-label="Ringkasan pendaftaran">
        <x-ui.stat-card label="Total pendaftar" :value="$stats['total']" note="Semua siklus penerimaan" icon="↗" />
        <x-ui.stat-card label="Menunggu verifikasi" :value="$stats['submitted']" note="Pendaftaran telah dikirim" icon="…" />
        <x-ui.stat-card label="Diterima" :value="$stats['accepted']" note="Status diterima" icon="✓" />
        <x-ui.stat-card label="Perlu perbaikan" :value="$stats['needsRevision']" note="Menunggu tindak lanjut pendaftar" icon="!" />
    </section>

    <div class="admission-dashboard-grid">
        <section class="panel admission-program-panel">
            <div class="section-heading">
                <div>
                    <h2>Peminat dan kuota program</h2>
                    <p>Perbandingan jumlah pendaftar dengan daya tampung yang ditetapkan.</p>
                </div>
                <a class="admission-text-link" href="{{ route('modules.records.index', ['admissions', 'admission_programs']) }}">Kelola kuota <span aria-hidden="true">→</span></a>
            </div>

            @if ($programStats->isNotEmpty())
                <div class="admission-program-list">
                    @foreach ($programStats as $program)
                        <article class="admission-program-row">
                            <div class="admission-program-heading">
                                <span class="admission-program-mark">{{ $program->department_code ?: mb_substr($program->department_name, 0, 1) }}</span>
                                <div class="admission-program-name">
                                    <strong>{{ $program->department_name }}</strong>
                                    <small>{{ $program->cycle_name }}</small>
                                </div>
                                <span class="admission-program-count">{{ number_format($program->applicant_count, 0, ',', '.') }} <small>peminat</small></span>
                            </div>
                            <div class="admission-progress-track" role="progressbar" aria-label="Peminat dibanding kuota {{ $program->department_name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $program->fill_percent }}">
                                <span style="width: {{ $program->fill_percent }}%"></span>
                            </div>
                            <div class="admission-program-foot">
                                <span>{{ number_format($program->accepted_count, 0, ',', '.') }} diterima</span>
                                <span>Kuota {{ number_format($program->quota, 0, ',', '.') }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state
                    title="Program penerimaan belum tersedia"
                    description="Tambahkan siklus, program, dan kuota untuk mulai memantau peminat."
                    action="Kelola program"
                    :href="route('modules.records.index', ['admissions', 'admission_programs'])"
                />
            @endif
        </section>

        <section class="panel admission-shortcuts-panel">
            <div class="section-heading">
                <div>
                    <h2>Akses cepat</h2>
                    <p>Langsung menuju data utama pengelolaan SPMB.</p>
                </div>
            </div>
            <div class="admission-shortcuts">
                @foreach ($shortcuts as $shortcut)
                    <a class="admission-shortcut" href="{{ route('modules.records.index', ['admissions', $shortcut['table']]) }}">
                        <span class="admission-shortcut-icon">{{ $shortcut['icon'] }}</span>
                        <span class="admission-shortcut-copy"><strong>{{ $shortcut['label'] }}</strong><small>{{ $shortcut['note'] }}</small></span>
                        <span class="admission-shortcut-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    <section class="panel admission-recent-panel">
        <div class="section-heading">
            <div>
                <h2>Pendaftaran terbaru</h2>
                <p>Enam pendaftaran terakhir berdasarkan tanggal pengajuan.</p>
            </div>
            <a class="admission-text-link" href="{{ route('modules.records.index', ['admissions', 'admission_applications']) }}">Semua pendaftar <span aria-hidden="true">→</span></a>
        </div>

        @if ($recentApplications->isNotEmpty())
            <div class="table-wrap">
                <table class="data-table admission-recent-table">
                    <thead>
                        <tr>
                            <th scope="col">No. pendaftaran</th>
                            <th scope="col">Calon siswa</th>
                            <th scope="col">Program</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentApplications as $application)
                            <tr>
                                <td><strong class="admission-registration-number">{{ $application->registration_number }}</strong></td>
                                <td>{{ $application->display_name }}</td>
                                <td>{{ $application->admissionProgram?->department?->name ?? '—' }}</td>
                                <td>{{ $application->applied_on?->format(config('app.date_format', 'd/m/Y')) ?? '—' }}</td>
                                <td>
                                    <x-ui.status-badge :status="$application->status">{{ $application->status_label }}</x-ui.status-badge>
                                </td>
                                <td class="table-actions">
                                    <a class="button button-tertiary button-small" href="{{ route('modules.records.show', ['admissions', 'admission_applications', $application->id]) }}">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-ui.empty-state
                title="Belum ada pendaftaran"
                description="Pendaftaran yang masuk akan ditampilkan di sini."
            />
        @endif
    </section>

    <div class="admission-dashboard-grid">
        <section class="panel admission-program-panel">
            <div class="section-heading">
                <div>
                    <h2>Verifikasi berkas</h2>
                    <p>{{ number_format($pendingDocumentCount, 0, ',', '.') }} berkas menunggu pemeriksaan.</p>
                </div>
                <a class="admission-text-link" href="{{ route('modules.records.index', ['admissions', 'admission_application_documents']) }}">Semua berkas <span aria-hidden="true">→</span></a>
            </div>
            @if ($pendingDocuments->isNotEmpty())
                <div class="admission-program-list">
                    @foreach ($pendingDocuments as $document)
                        <a class="admission-program-row admission-document-row" href="{{ route('modules.records.show', ['admissions', 'admission_application_documents', $document->id]) }}">
                            <span class="admission-program-mark">{{ mb_substr($document->document_type, 0, 1) }}</span>
                            <span class="admission-program-name">
                                <strong>{{ \Illuminate\Support\Str::headline($document->document_type) }}</strong>
                                <small>{{ $document->applicant_name !== '' ? $document->applicant_name : $document->registration_number }} · {{ $document->registration_number }}</small>
                            </span>
                            <x-ui.status-badge :status="$document->status">{{ \Illuminate\Support\Str::headline($document->status) }}</x-ui.status-badge>
                        </a>
                    @endforeach
                </div>
                @if ($pendingDocumentCount > $pendingDocuments->count())
                    <a class="admission-text-link" href="{{ route('modules.records.index', ['admissions', 'admission_application_documents']) }}">Lihat {{ number_format($pendingDocumentCount - $pendingDocuments->count(), 0, ',', '.') }} berkas lainnya <span aria-hidden="true">→</span></a>
                @endif
            @else
                <x-ui.empty-state title="Tidak ada berkas tertunda" description="Berkas pendaftaran yang membutuhkan pemeriksaan akan muncul di sini." />
            @endif
        </section>

        <section class="panel admission-program-panel">
            <div class="section-heading">
                <div>
                    <h2>Daftar ulang dan keuangan</h2>
                    <p>{{ number_format($pendingReenrollmentCount, 0, ',', '.') }} calon siswa menunggu proses daftar ulang.</p>
                </div>
                <a class="admission-text-link" href="{{ route('modules.records.index', ['admissions', 'admission_fee_summaries']) }}">Buka daftar ulang <span aria-hidden="true">→</span></a>
            </div>
            @if ($recentPayments->isNotEmpty())
                <div class="admission-program-list">
                    @foreach ($recentPayments as $payment)
                        <a class="admission-program-row admission-document-row" href="{{ route('modules.records.show', ['admissions', 'admission_payments', $payment->id]) }}">
                            <span class="admission-program-mark">{{ $payment->transaction_type === 'refund' ? '↩' : 'Rp' }}</span>
                            <span class="admission-program-name">
                                <strong>{{ $payment->applicant_name !== '' ? $payment->applicant_name : $payment->registration_number }}</strong>
                                <small>{{ $payment->receipt_number }} · {{ \Illuminate\Support\Carbon::parse($payment->paid_on)->format(config('app.date_format', 'd/m/Y')) }}</small>
                            </span>
                            <span class="admission-program-count">{{ number_format((float) $payment->total_amount, 0, ',', '.') }}<small>Rp</small></span>
                        </a>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state title="Belum ada transaksi" description="Pembayaran dan kuitansi yang dicatat akan muncul di sini." />
            @endif
            <div class="domain-supporting-stats">
                <span>Total transaksi tercatat <strong>{{ number_format($paymentCount, 0, ',', '.') }}</strong></span>
            </div>
        </section>
    </div>
@endsection
