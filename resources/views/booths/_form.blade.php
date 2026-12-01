<div class="grid gap-6">
    <x-field name="nama_booth" label="Nama booth" required>
        <input
            id="nama_booth"
            name="nama_booth"
            type="text"
            class="input"
            value="{{ old('nama_booth', $booth->nama_booth ?? '') }}"
            placeholder="Contoh: Booth A1"
            maxlength="255"
            required
        >
    </x-field>

    <x-field name="harga" label="Harga sewa (Rp)" required>
        <input
            id="harga"
            name="harga"
            type="number"
            class="input"
            min="0"
            step="0.01"
            value="{{ old('harga', $booth->harga ?? 0) }}"
            required
        >
    </x-field>

    <x-field name="deskripsi" label="Keterangan">
        <textarea
            id="deskripsi"
            name="deskripsi"
            rows="3"
            class="input"
            placeholder="Contoh: Booth 3 × 3 meter di dekat pintu masuk, termasuk meja dan listrik."
        >{{ old('deskripsi', $booth->deskripsi ?? '') }}</textarea>
    </x-field>
</div>
