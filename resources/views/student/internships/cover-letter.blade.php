@extends('layouts.app')
@section('title', 'Surat Pengantar PKL')
@section('content')
    @include('partials.page-header', [
        'title' => 'Surat Pengantar PKL',
        'description' => 'Isi data pengajuan surat pengantar untuk tempat PKL yang belum memiliki penempatan resmi.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('student.pkl.dashboard')], ['label' => 'Surat Pengantar']],
    ])
    @include('student.internships.partials.navigation')
    @if (session('success')) <x-ui.alert type="success">{{ session('success') }}</x-ui.alert> @endif
    @if ($errors->any()) <x-ui.alert type="error">{{ $errors->first() }}</x-ui.alert> @endif
    <section class="panel module-record-panel">
        <div class="section-heading"><div><h2>Form surat pengantar</h2><p>Lengkapi data perusahaan atau instansi yang akan menjadi tujuan PKL.</p></div></div>
        <form method="post" action="{{ route('student.pkl.cover-letter.store') }}" class="exam-schedule-form">
            @csrf
            <div class="exam-form-grid">
                <label>Nama lengkap siswa<input name="full_name" value="{{ old('full_name', $coverLetter->full_name ?? $student->full_name) }}" maxlength="150" required></label>
                <label>NIS / NISN<input name="student_number" value="{{ old('student_number', $coverLetter->student_number ?? ($student->student_number ?: $student->national_student_number)) }}" maxlength="50" required></label>
                <label>Kelas<input name="class_name" value="{{ old('class_name', $coverLetter->class_name ?? $student->class_name) }}" maxlength="100" required></label>
                <label>Jurusan / Program keahlian<input name="major_name" value="{{ old('major_name', $coverLetter->major_name ?? $student->major_name) }}" maxlength="150" required></label>
                <label>Nama tempat PKL<input name="company_name" value="{{ old('company_name', $coverLetter->company_name ?? '') }}" maxlength="150" required></label>
                <label>Nama pimpinan perusahaan/instansi<input name="company_leader_name" value="{{ old('company_leader_name', $coverLetter->company_leader_name ?? '') }}" maxlength="150" required></label>
                <label>Nama pembimbing industri (jika sudah ditentukan)<input name="industry_mentor_name" value="{{ old('industry_mentor_name', $coverLetter->industry_mentor_name ?? '') }}" maxlength="150"></label>
                <label>Posisi atau bidang pekerjaan (opsional)<input name="work_position" value="{{ old('work_position', $coverLetter->work_position ?? '') }}" maxlength="150"></label>
                <label>Tanggal mulai PKL<input type="date" name="starts_on" value="{{ old('starts_on', $coverLetter->starts_on ?? '') }}" required></label>
                <label>Tanggal selesai PKL<input type="date" name="ends_on" value="{{ old('ends_on', $coverLetter->ends_on ?? '') }}" required></label>
                <label>Nama kepala sekolah<input name="principal_name" value="{{ old('principal_name', $coverLetter->principal_name ?? $student->principal_name) }}" maxlength="150" required></label>
                <label>Nama guru pembimbing sekolah<input name="school_mentor_name" value="{{ old('school_mentor_name', $coverLetter->school_mentor_name ?? '') }}" maxlength="150" required></label>
                <label>Nomor surat pengantar<input name="letter_number" value="{{ old('letter_number', $coverLetter->letter_number ?? '') }}" maxlength="100" required></label>
                <label>Tanggal pembuatan surat<input type="date" name="letter_date" value="{{ old('letter_date', $coverLetter->letter_date ?? today()->toDateString()) }}" required></label>
                <label>Nomor telepon perusahaan/instansi (opsional)<input name="company_phone" value="{{ old('company_phone', $coverLetter->company_phone ?? '') }}" maxlength="32"></label>
                <label>Email perusahaan/instansi (opsional)<input type="email" name="company_email" value="{{ old('company_email', $coverLetter->company_email ?? '') }}" maxlength="255"></label>
                <label>Jumlah siswa yang diajukan<input type="number" name="student_count" value="{{ old('student_count', $coverLetter->student_count ?? 1) }}" min="1" max="999" required></label>
                <label>Keperluan / perihal surat<input name="purpose" value="{{ old('purpose', $coverLetter->purpose ?? 'Permohonan Praktik Kerja Lapangan') }}" maxlength="255" required></label>
                <label class="exam-full-field">Alamat tempat PKL<textarea name="company_address" rows="3" maxlength="5000" required>{{ old('company_address', $coverLetter->company_address ?? '') }}</textarea></label>
                <label class="exam-full-field">Catatan tambahan (opsional)<textarea name="additional_notes" rows="3" maxlength="5000">{{ old('additional_notes', $coverLetter->additional_notes ?? '') }}</textarea></label>
            </div>
            <div class="exam-form-actions"><button class="button" type="submit">Simpan data surat pengantar</button></div>
        </form>
    </section>
@endsection
