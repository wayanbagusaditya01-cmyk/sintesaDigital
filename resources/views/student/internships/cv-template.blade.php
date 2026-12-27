@extends('layouts.app')
@section('title', 'Template CV')
@section('content')
    @include('partials.page-header', [
        'title' => 'Template CV',
        'description' => 'Pilih satu atau beberapa template CV profesional untuk diunduh dalam format Word.',
        'breadcrumbs' => [['label' => 'Beranda', 'url' => route('home')], ['label' => 'PKL', 'url' => route('student.pkl.dashboard')], ['label' => 'Template CV']],
    ])
    @include('student.internships.partials.navigation')
    <section class="panel module-record-panel cv-template-page">
        <div class="section-heading">
            <div><h2>Pilih template CV</h2><p>Klik card untuk melihat preview dokumen. Semua template CV PKL disimpan di server Sintesa dan diunduh langsung dalam format .docx.</p></div>
        </div>
        <div class="cv-template-grid">
            @foreach ($templates as $template)
                <article class="cv-template-card" data-preview-url="{{ asset('images/cv-templates/'.$template['preview'].'.png') }}" data-preview-title="{{ $template['name'] }}" tabindex="0" role="button" aria-label="Lihat preview {{ $template['name'] }}">
                    <span class="cv-template-select-area">
                        <img class="cv-template-preview-image" src="{{ asset('images/cv-templates/'.$template['preview'].'.png') }}" alt="Preview {{ $template['name'] }}" loading="lazy" width="1158" height="1638">
                        <span class="cv-template-card-body"><strong>{{ $template['name'] }}</strong><small>{{ $template['description'] }}</small><em>{{ $template['source'] }} · {{ $template['license'] }} · Lihat preview</em></span>
                    </span>
                    <a class="button button-small button-secondary cv-template-download" href="{{ route('student.pkl.cv-template.download', $template['slug']) }}">Unduh .docx</a>
                </article>
            @endforeach
        </div>
    </section>
    <div class="cv-preview-modal" data-cv-preview-modal hidden role="dialog" aria-modal="true" aria-labelledby="cv-preview-title">
        <div class="cv-preview-modal-backdrop" data-cv-preview-close></div>
        <div class="cv-preview-modal-panel">
            <div class="cv-preview-modal-header"><div><span class="page-eyebrow">PREVIEW TEMPLATE CV</span><h2 id="cv-preview-title" data-cv-preview-title>Template CV</h2></div><button class="cv-preview-modal-close" type="button" data-cv-preview-close aria-label="Tutup preview">×</button></div>
            <div class="cv-preview-modal-body"><img data-cv-preview-image src="" alt=""></div>
        </div>
    </div>
    <script>
        (() => {
            const modal = document.querySelector('[data-cv-preview-modal]');
            const title = modal?.querySelector('[data-cv-preview-title]');
            const image = modal?.querySelector('[data-cv-preview-image]');
            if (!modal || !title || !image) return;
            const close = () => { modal.hidden = true; document.body.classList.remove('is-modal-open'); };
            document.querySelectorAll('[data-preview-url]').forEach((card) => {
                const open = () => {
                    title.textContent = card.dataset.previewTitle;
                    image.src = card.dataset.previewUrl;
                    image.alt = `Preview ${card.dataset.previewTitle}`;
                    modal.hidden = false;
                    document.body.classList.add('is-modal-open');
                };
                card.addEventListener('click', (event) => { if (!event.target.closest('a')) open(); });
                card.addEventListener('keydown', (event) => { if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest('a')) { event.preventDefault(); open(); } });
            });
            modal.querySelectorAll('[data-cv-preview-close]').forEach((element) => element.addEventListener('click', close));
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !modal.hidden) close(); });
        })();
    </script>
@endsection
