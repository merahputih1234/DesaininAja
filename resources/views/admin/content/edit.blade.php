@extends('layouts.internal')
@section('title', 'Isi web utama & kontak')
@section('heading', 'Edit Isi Web Utama & Kontak')
@section('content')
@php
    $homeSteps = old('home_steps', $lists['home_steps']);
    $aboutTeam = old('about_team', $lists['about_team']);
    $howSteps = old('how_steps', $lists['how_steps']);
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-navy-100 bg-white p-4">
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="font-bold text-[#14214A]">Kelola modul web lainnya:</span>
        <a href="{{ route('admin.services.index') }}" class="rounded-lg bg-navy-50 px-3 py-1.5 font-semibold text-navy-700 hover:bg-[#FEC93B] hover:text-[#14214A]">Layanan &amp; harga</a>
        <a href="{{ route('admin.portfolio.index') }}" class="rounded-lg bg-navy-50 px-3 py-1.5 font-semibold text-navy-700 hover:bg-[#FEC93B] hover:text-[#14214A]">Portofolio</a>
        <a href="{{ route('admin.testimonials.index') }}" class="rounded-lg bg-navy-50 px-3 py-1.5 font-semibold text-navy-700 hover:bg-[#FEC93B] hover:text-[#14214A]">Testimoni</a>
        <a href="{{ route('admin.qris.edit') }}" class="rounded-lg bg-navy-50 px-3 py-1.5 font-semibold text-navy-700 hover:bg-[#FEC93B] hover:text-[#14214A]">QRIS dinamis</a>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('public.home') }}" target="_blank" rel="noopener" class="btn-secondary py-2 text-xs">Lihat Web Utama</a>
        <form method="POST" action="{{ route('admin.content.reset') }}" onsubmit="return confirm('Kembalikan seluruh teks halaman web utama ke teks bawaan? Info kontak (WhatsApp, Instagram, Email, Kota) tidak dihapus.')">
            @csrf
            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">Reset teks ke bawaan</button>
        </form>
    </div>
</div>

@if ($errors->any())
    <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
        <strong class="block font-bold">Ada beberapa isian yang perlu diperbaiki:</strong>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="Bagian konten web">
    <button type="button" data-cms-tab="beranda" class="cms-tab-btn rounded-xl bg-[#14214A] px-4 py-2.5 text-sm font-extrabold text-[#FEC93B]">1. Halaman Beranda</button>
    <button type="button" data-cms-tab="kontak" class="cms-tab-btn rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#4A5778] border border-navy-100">2. Kontak &amp; Footer</button>
    <button type="button" data-cms-tab="tentang" class="cms-tab-btn rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#4A5778] border border-navy-100">3. Tentang Kami &amp; Tim</button>
    <button type="button" data-cms-tab="halaman" class="cms-tab-btn rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#4A5778] border border-navy-100">4. Halaman Lainnya</button>
</div>

<form method="POST" action="{{ route('admin.content.update') }}" class="space-y-6">
    @csrf
    @method('PUT')

    {{-- TAB 1: BERANDA --}}
    <div data-cms-panel="beranda" class="space-y-6">
        <section class="rounded-2xl border border-navy-100 bg-white p-6 space-y-5">
            <div>
                <h2 class="font-display text-lg font-extrabold text-[#14214A]">Bagian Hero (Bagian Atas Beranda)</h2>
                <p class="text-xs text-navy-500">Teks utama yang pertama kali dilihat pengunjung saat membuka web.</p>
            </div>
            <div>
                <label for="hero_title" class="label">Judul Utama Hero</label>
                <input id="hero_title" name="hero_title" value="{{ old('hero_title', $texts['hero_title']) }}" maxlength="200" class="field">
            </div>
            <div>
                <label for="hero_subtitle" class="label">Subjudul / Deskripsi Hero</label>
                <textarea id="hero_subtitle" name="hero_subtitle" rows="2" maxlength="1500" class="field">{{ old('hero_subtitle', $texts['hero_subtitle']) }}</textarea>
                <p class="mt-1 text-xs text-navy-500">Bila tidak menyebut "Rp", harga termurah otomatis ditambahkan di belakang kalimat.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="hero_cta_text" class="label">Teks Tombol Utama</label>
                    <input id="hero_cta_text" name="hero_cta_text" value="{{ old('hero_cta_text', $texts['hero_cta_text']) }}" maxlength="200" class="field">
                </div>
                <div>
                    <label for="hero_card_1_title" class="label">Teks Kartu Mockup 1 (Kuning)</label>
                    <input id="hero_card_1_title" name="hero_card_1_title" value="{{ old('hero_card_1_title', $texts['hero_card_1_title']) }}" maxlength="200" class="field">
                </div>
                <div>
                    <label for="hero_card_2_title" class="label">Teks Kartu Mockup 2 (Putih/CV)</label>
                    <input id="hero_card_2_title" name="hero_card_2_title" value="{{ old('hero_card_2_title', $texts['hero_card_2_title']) }}" maxlength="200" class="field">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="hero_card_3_title" class="label">Kartu 3 (Judul)</label>
                        <input id="hero_card_3_title" name="hero_card_3_title" value="{{ old('hero_card_3_title', $texts['hero_card_3_title']) }}" maxlength="200" class="field">
                    </div>
                    <div>
                        <label for="hero_card_3_subtitle" class="label">Kartu 3 (Subjudul)</label>
                        <input id="hero_card_3_subtitle" name="hero_card_3_subtitle" value="{{ old('hero_card_3_subtitle', $texts['hero_card_3_subtitle']) }}" maxlength="200" class="field">
                    </div>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-navy-100 bg-white p-6 space-y-5">
            <h2 class="font-display text-lg font-extrabold text-[#14214A]">Bagian Layanan &amp; Langkah di Beranda</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="home_services_title" class="label">Judul Bagian Layanan</label>
                    <input id="home_services_title" name="home_services_title" value="{{ old('home_services_title', $texts['home_services_title']) }}" maxlength="200" class="field">
                </div>
                <div>
                    <label for="home_services_note" class="label">Catatan Samping Layanan</label>
                    <input id="home_services_note" name="home_services_note" value="{{ old('home_services_note', $texts['home_services_note']) }}" maxlength="1500" class="field">
                    <p class="mt-1 text-xs text-navy-500">Gunakan <code>{express}</code> untuk menampilkan biaya express otomatis.</p>
                </div>
            </div>

            <div class="border-t border-navy-100 pt-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <label for="home_steps_title" class="label mt-0">Judul Bagian Alur Pemesanan Beranda</label>
                        <input id="home_steps_title" name="home_steps_title" value="{{ old('home_steps_title', $texts['home_steps_title']) }}" maxlength="200" class="field mt-1 max-w-md">
                    </div>
                    <button type="button" id="add-home-step-btn" class="btn-secondary py-2 text-xs">+ Tambah langkah</button>
                </div>

                <div id="home-steps-list" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($homeSteps as $idx => $step)
                        <div class="rounded-xl border border-navy-100 bg-navy-50/40 p-3.5 space-y-2" data-repeater-row>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-navy-600">Langkah {{ $idx + 1 }}</span>
                                <button type="button" class="text-xs font-semibold text-rose-700 hover:underline" data-remove-row>Hapus</button>
                            </div>
                            <input name="home_steps[{{ $idx }}][title]" value="{{ $step['title'] ?? '' }}" placeholder="Judul langkah" maxlength="120" class="field mt-0">
                            <textarea name="home_steps[{{ $idx }}][text]" rows="2" placeholder="Penjelasan singkat" maxlength="400" class="field mt-0">{{ $step['text'] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-navy-100 bg-white p-6 space-y-5">
            <h2 class="font-display text-lg font-extrabold text-[#14214A]">Bagian Rating &amp; Ajakan Bawah (CTA)</h2>
            <div class="grid gap-4 sm:grid-cols-[12rem_1fr]">
                <div>
                    <label for="home_rating_score" class="label">Angka Rating</label>
                    <input id="home_rating_score" name="home_rating_score" value="{{ old('home_rating_score', $texts['home_rating_score']) }}" maxlength="200" class="field">
                </div>
                <div>
                    <label for="home_rating_caption" class="label">Keterangan Rating</label>
                    <input id="home_rating_caption" name="home_rating_caption" value="{{ old('home_rating_caption', $texts['home_rating_caption']) }}" maxlength="1500" class="field">
                </div>
            </div>
            <div>
                <label for="home_cta_title" class="label">Judul Ajakan Bawah (Banner Oranye)</label>
                <input id="home_cta_title" name="home_cta_title" value="{{ old('home_cta_title', $texts['home_cta_title']) }}" maxlength="200" class="field">
            </div>
            <div>
                <label for="home_cta_description" class="label">Deskripsi Bawah Ajakan</label>
                <textarea id="home_cta_description" name="home_cta_description" rows="2" maxlength="1500" class="field">{{ old('home_cta_description', $texts['home_cta_description']) }}</textarea>
                <p class="mt-1 text-xs text-navy-500">Gunakan <code>{city}</code> untuk menampilkan nama kota secara otomatis.</p>
            </div>
        </section>
    </div>

    {{-- TAB 2: KONTAK & FOOTER --}}
    <div data-cms-panel="kontak" class="hidden space-y-6">
        <section class="rounded-2xl border border-navy-100 bg-white p-6 space-y-5 max-w-3xl">
            <h2 class="font-display text-lg font-extrabold text-[#14214A]">Kontak Resmi &amp; Footer Website</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="whatsapp" class="label">Nomor WhatsApp</label>
                    <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $values['whatsapp']) }}" inputmode="tel" placeholder="081234567890" class="field">
                    <p class="mt-1 text-xs text-navy-500">Kosong = tombol WhatsApp disembunyikan.</p>
                    @error('whatsapp')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="instagram" class="label">Akun Instagram</label>
                    <input id="instagram" name="instagram" value="{{ old('instagram', $values['instagram']) }}" placeholder="desainin_.aja" class="field">
                    @error('instagram')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $values['email']) }}" class="field">
                    @error('email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="city" class="label">Kota</label>
                    <input id="city" name="city" value="{{ old('city', $values['city']) }}" required maxlength="60" class="field">
                    @error('city')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="footer_tagline" class="label">Tagline Footer Website</label>
                <textarea id="footer_tagline" name="footer_tagline" rows="2" maxlength="1500" class="field">{{ old('footer_tagline', $texts['footer_tagline']) }}</textarea>
                <p class="mt-1 text-xs text-navy-500">Gunakan <code>{city}</code> untuk menyisipkan kota secara otomatis.</p>
            </div>
        </section>
    </div>

    {{-- TAB 3: TENTANG KAMI & TIM --}}
    <div data-cms-panel="tentang" class="hidden space-y-6">
        <section class="rounded-2xl border border-navy-100 bg-white p-6 space-y-5">
            <h2 class="font-display text-lg font-extrabold text-[#14214A]">Halaman Tentang Kami</h2>
            <div>
                <label for="about_title" class="label">Judul Halaman Tentang</label>
                <input id="about_title" name="about_title" value="{{ old('about_title', $texts['about_title']) }}" maxlength="200" class="field">
            </div>
            <div>
                <label for="about_text" class="label">Paragraf Tentang Kami</label>
                <textarea id="about_text" name="about_text" rows="5" maxlength="2000" class="field">{{ old('about_text', $values['about_text']) }}</textarea>
                @error('about_text')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>

            <div class="border-t border-navy-100 pt-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-base font-extrabold text-[#14214A]">Daftar Anggota Tim</h3>
                        <p class="text-xs text-navy-500">Ditampilkan di halaman /tentang.</p>
                    </div>
                    <button type="button" id="add-team-btn" class="btn-secondary py-2 text-xs">+ Tambah anggota</button>
                </div>

                <div id="about-team-list" class="mt-4 space-y-3">
                    @foreach ($aboutTeam as $idx => $member)
                        <div class="grid gap-3 rounded-xl border border-navy-100 bg-navy-50/40 p-3.5 sm:grid-cols-[1fr_6rem_1.5fr_auto]" data-repeater-row>
                            <div>
                                <label class="text-xs font-semibold text-navy-600">Nama</label>
                                <input name="about_team[{{ $idx }}][name]" value="{{ $member['name'] ?? '' }}" maxlength="100" class="field mt-1">
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-navy-600">Inisial</label>
                                <input name="about_team[{{ $idx }}][initials]" value="{{ $member['initials'] ?? '' }}" maxlength="6" class="field mt-1 uppercase">
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-navy-600">Peran / Deskripsi</label>
                                <input name="about_team[{{ $idx }}][role]" value="{{ $member['role'] ?? '' }}" maxlength="255" class="field mt-1">
                            </div>
                            <div class="flex items-end">
                                <button type="button" class="rounded-lg px-2.5 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-50" data-remove-row>Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    {{-- TAB 4: HALAMAN LAINNYA --}}
    <div data-cms-panel="halaman" class="hidden space-y-6">
        <section class="rounded-2xl border border-navy-100 bg-white p-6 space-y-5">
            <h2 class="font-display text-lg font-extrabold text-[#14214A]">Halaman Layanan &amp; Daftar Harga</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="services_title" class="label">Judul Halaman Layanan (/layanan)</label>
                    <input id="services_title" name="services_title" value="{{ old('services_title', $texts['services_title']) }}" maxlength="200" class="field">
                </div>
                <div>
                    <label for="pricing_title" class="label">Judul Halaman Harga (/harga)</label>
                    <input id="pricing_title" name="pricing_title" value="{{ old('pricing_title', $texts['pricing_title']) }}" maxlength="200" class="field">
                </div>
                <div>
                    <label for="services_subtitle" class="label">Subjudul Halaman Layanan</label>
                    <textarea id="services_subtitle" name="services_subtitle" rows="2" maxlength="1500" class="field">{{ old('services_subtitle', $texts['services_subtitle']) }}</textarea>
                </div>
                <div>
                    <label for="pricing_subtitle" class="label">Subjudul Halaman Harga</label>
                    <textarea id="pricing_subtitle" name="pricing_subtitle" rows="2" maxlength="1500" class="field">{{ old('pricing_subtitle', $texts['pricing_subtitle']) }}</textarea>
                </div>
                <div>
                    <label for="services_notice_title" class="label">Judul Kotak Info Layanan</label>
                    <input id="services_notice_title" name="services_notice_title" value="{{ old('services_notice_title', $texts['services_notice_title']) }}" maxlength="200" class="field">
                    <label for="services_notice_body" class="label">Isi Kotak Info Layanan</label>
                    <textarea id="services_notice_body" name="services_notice_body" rows="3" maxlength="1500" class="field">{{ old('services_notice_body', $texts['services_notice_body']) }}</textarea>
                </div>
                <div>
                    <label for="pricing_terms_title" class="label">Judul Ketentuan Pemesanan (/harga)</label>
                    <input id="pricing_terms_title" name="pricing_terms_title" value="{{ old('pricing_terms_title', $texts['pricing_terms_title']) }}" maxlength="200" class="field">
                    <label for="pricing_terms_items" class="label">Daftar Ketentuan <span class="font-normal text-navy-500">(satu poin per baris)</span></label>
                    <textarea id="pricing_terms_items" name="pricing_terms_items" rows="3" maxlength="1500" class="field">{{ old('pricing_terms_items', $texts['pricing_terms_items']) }}</textarea>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-navy-100 bg-white p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-extrabold text-[#14214A]">Halaman Cara Pemesanan (/cara-pemesanan)</h2>
                </div>
                <button type="button" id="add-how-step-btn" class="btn-secondary py-2 text-xs">+ Tambah langkah</button>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="how_title" class="label">Judul Halaman Cara Pesan</label>
                    <input id="how_title" name="how_title" value="{{ old('how_title', $texts['how_title']) }}" maxlength="200" class="field">
                </div>
                <div>
                    <label for="how_subtitle" class="label">Subjudul Halaman Cara Pesan</label>
                    <input id="how_subtitle" name="how_subtitle" value="{{ old('how_subtitle', $texts['how_subtitle']) }}" maxlength="1500" class="field">
                </div>
            </div>
            <div id="how-steps-list" class="space-y-3">
                @foreach ($howSteps as $idx => $step)
                    <div class="grid gap-3 rounded-xl border border-navy-100 bg-navy-50/40 p-3.5 sm:grid-cols-[14rem_1fr_auto]" data-repeater-row>
                        <div>
                            <label class="text-xs font-semibold text-navy-600">Judul Langkah {{ $idx + 1 }}</label>
                            <input name="how_steps[{{ $idx }}][title]" value="{{ $step['title'] ?? '' }}" maxlength="120" class="field mt-1">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-navy-600">Penjelasan</label>
                            <input name="how_steps[{{ $idx }}][text]" value="{{ $step['text'] ?? '' }}" maxlength="400" class="field mt-1">
                        </div>
                        <div class="flex items-end">
                            <button type="button" class="rounded-lg px-2.5 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-50" data-remove-row>Hapus</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-navy-100 bg-white p-6 space-y-5">
            <h2 class="font-display text-lg font-extrabold text-[#14214A]">Header Portofolio, Testimoni, Kontak &amp; Form Pemesanan</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="portfolio_title" class="label">Judul Portofolio (/portofolio)</label>
                    <input id="portfolio_title" name="portfolio_title" value="{{ old('portfolio_title', $texts['portfolio_title']) }}" maxlength="200" class="field">
                    <label for="portfolio_subtitle" class="label">Subjudul Portofolio</label>
                    <input id="portfolio_subtitle" name="portfolio_subtitle" value="{{ old('portfolio_subtitle', $texts['portfolio_subtitle']) }}" maxlength="1500" class="field">
                </div>
                <div>
                    <label for="testimonials_title" class="label">Judul Testimoni (/testimoni)</label>
                    <input id="testimonials_title" name="testimonials_title" value="{{ old('testimonials_title', $texts['testimonials_title']) }}" maxlength="200" class="field">
                    <label for="testimonials_subtitle" class="label">Subjudul Testimoni</label>
                    <input id="testimonials_subtitle" name="testimonials_subtitle" value="{{ old('testimonials_subtitle', $texts['testimonials_subtitle']) }}" maxlength="1500" class="field">
                </div>
                <div>
                    <label for="contact_title" class="label">Judul Kontak (/kontak)</label>
                    <input id="contact_title" name="contact_title" value="{{ old('contact_title', $texts['contact_title']) }}" maxlength="200" class="field">
                    <label for="contact_subtitle" class="label">Subjudul Kontak</label>
                    <input id="contact_subtitle" name="contact_subtitle" value="{{ old('contact_subtitle', $texts['contact_subtitle']) }}" maxlength="1500" class="field">
                </div>
                <div>
                    <label for="order_title" class="label">Judul Form Pemesanan (/pesan)</label>
                    <input id="order_title" name="order_title" value="{{ old('order_title', $texts['order_title']) }}" maxlength="200" class="field">
                    <label for="order_subtitle" class="label">Subjudul Form Pemesanan</label>
                    <input id="order_subtitle" name="order_subtitle" value="{{ old('order_subtitle', $texts['order_subtitle']) }}" maxlength="1500" class="field">
                </div>
            </div>
        </section>
    </div>

    <div class="sticky bottom-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-navy-200 bg-white/95 p-4 shadow-lg backdrop-blur-xs">
        <p class="text-xs text-navy-600">Semua perubahan dari keempat tab di atas akan tersimpan sekaligus ke website utama.</p>
        <button class="btn-primary">Simpan semua perubahan</button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabBtns = document.querySelectorAll('[data-cms-tab]');
    const panels = document.querySelectorAll('[data-cms-panel]');

    const activateTab = (name) => {
        tabBtns.forEach((btn) => {
            const active = btn.dataset.cmsTab === name;
            btn.className = active
                ? 'cms-tab-btn rounded-xl bg-[#14214A] px-4 py-2.5 text-sm font-extrabold text-[#FEC93B]'
                : 'cms-tab-btn rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#4A5778] border border-navy-100 hover:border-[#14214A]';
        });
        panels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.cmsPanel !== name);
        });
    };

    tabBtns.forEach((btn) => btn.addEventListener('click', () => activateTab(btn.dataset.cmsTab)));

    document.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('[data-remove-row]');
        if (!removeBtn) return;
        const row = removeBtn.closest('[data-repeater-row]');
        if (row && row.parentElement.querySelectorAll('[data-repeater-row]').length > 1) {
            row.remove();
        }
    });

    let homeIdx = {{ count($homeSteps) }};
    document.getElementById('add-home-step-btn')?.addEventListener('click', () => {
        const idx = homeIdx++;
        const wrap = document.getElementById('home-steps-list');
        const div = document.createElement('div');
        div.className = 'rounded-xl border border-navy-100 bg-navy-50/40 p-3.5 space-y-2';
        div.setAttribute('data-repeater-row', '');
        div.innerHTML = `
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-navy-600">Langkah baru</span>
                <button type="button" class="text-xs font-semibold text-rose-700 hover:underline" data-remove-row>Hapus</button>
            </div>
            <input name="home_steps[${idx}][title]" placeholder="Judul langkah" maxlength="120" class="field mt-0">
            <textarea name="home_steps[${idx}][text]" rows="2" placeholder="Penjelasan singkat" maxlength="400" class="field mt-0"></textarea>
        `;
        wrap?.appendChild(div);
    });

    let teamIdx = {{ count($aboutTeam) }};
    document.getElementById('add-team-btn')?.addEventListener('click', () => {
        const idx = teamIdx++;
        const wrap = document.getElementById('about-team-list');
        const div = document.createElement('div');
        div.className = 'grid gap-3 rounded-xl border border-navy-100 bg-navy-50/40 p-3.5 sm:grid-cols-[1fr_6rem_1.5fr_auto]';
        div.setAttribute('data-repeater-row', '');
        div.innerHTML = `
            <div><label class="text-xs font-semibold text-navy-600">Nama</label><input name="about_team[${idx}][name]" maxlength="100" class="field mt-1"></div>
            <div><label class="text-xs font-semibold text-navy-600">Inisial</label><input name="about_team[${idx}][initials]" maxlength="6" class="field mt-1 uppercase"></div>
            <div><label class="text-xs font-semibold text-navy-600">Peran / Deskripsi</label><input name="about_team[${idx}][role]" maxlength="255" class="field mt-1"></div>
            <div class="flex items-end"><button type="button" class="rounded-lg px-2.5 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-50" data-remove-row>Hapus</button></div>
        `;
        wrap?.appendChild(div);
    });

    let howIdx = {{ count($howSteps) }};
    document.getElementById('add-how-step-btn')?.addEventListener('click', () => {
        const idx = howIdx++;
        const wrap = document.getElementById('how-steps-list');
        const div = document.createElement('div');
        div.className = 'grid gap-3 rounded-xl border border-navy-100 bg-navy-50/40 p-3.5 sm:grid-cols-[14rem_1fr_auto]';
        div.setAttribute('data-repeater-row', '');
        div.innerHTML = `
            <div><label class="text-xs font-semibold text-navy-600">Judul Langkah</label><input name="how_steps[${idx}][title]" maxlength="120" class="field mt-1"></div>
            <div><label class="text-xs font-semibold text-navy-600">Penjelasan</label><input name="how_steps[${idx}][text]" maxlength="400" class="field mt-1"></div>
            <div class="flex items-end"><button type="button" class="rounded-lg px-2.5 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-50" data-remove-row>Hapus</button></div>
        `;
        wrap?.appendChild(div);
    });
});
</script>
@endsection
