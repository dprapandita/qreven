<div class="grid gap-6">
    <x-field name="nama_tiket" label="Nama tiket" required>
        <input
            id="nama_tiket"
            name="nama_tiket"
            type="text"
            class="input"
            value="{{ old('nama_tiket', $ticketType->nama_tiket ?? '') }}"
            placeholder="Contoh: Early Bird"
            maxlength="255"
            required
        >
    </x-field>

    <div class="grid gap-6 sm:grid-cols-2">
        <x-field name="harga" label="Harga (Rp)" help="Isi 0 untuk tiket gratis." required>
            <input
                id="harga"
                name="harga"
                type="number"
                class="input"
                min="0"
                step="0.01"
                value="{{ old('harga', $ticketType->harga ?? 0) }}"
                required
            >
        </x-field>

        <x-field name="kuota" label="Kuota tersedia" required>
            <input
                id="kuota"
                name="kuota"
                type="number"
                class="input"
                min="{{ isset($ticketType) ? 0 : 1 }}"
                step="1"
                value="{{ old('kuota', $ticketType->kuota ?? '') }}"
                placeholder="100"
                required
            >
        </x-field>
    </div>
</div>
