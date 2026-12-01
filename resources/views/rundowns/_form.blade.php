<div class="grid gap-6">
    <x-field name="nama_kegiatan" label="Nama kegiatan" required>
        <input
            id="nama_kegiatan"
            name="nama_kegiatan"
            type="text"
            class="input"
            value="{{ old('nama_kegiatan', $rundown->nama_kegiatan ?? '') }}"
            placeholder="Contoh: Pembukaan acara"
            maxlength="255"
            required
        >
    </x-field>

    <div class="grid gap-6 sm:grid-cols-2">
        <x-field name="waktu_mulai" label="Waktu mulai" required>
            <input
                id="waktu_mulai"
                name="waktu_mulai"
                type="datetime-local"
                class="input"
                value="{{ old('waktu_mulai', ($rundown->waktu_mulai ?? null)?->format('Y-m-d\TH:i')) }}"
                required
            >
        </x-field>

        <x-field name="waktu_selesai" label="Waktu selesai" required>
            <input
                id="waktu_selesai"
                name="waktu_selesai"
                type="datetime-local"
                class="input"
                value="{{ old('waktu_selesai', ($rundown->waktu_selesai ?? null)?->format('Y-m-d\TH:i')) }}"
                required
            >
        </x-field>
    </div>

    <x-field name="deskripsi" label="Keterangan">
        <textarea
            id="deskripsi"
            name="deskripsi"
            rows="3"
            class="input"
            placeholder="Contoh: Sambutan ketua panitia di panggung utama."
        >{{ old('deskripsi', $rundown->deskripsi ?? '') }}</textarea>
    </x-field>
</div>
