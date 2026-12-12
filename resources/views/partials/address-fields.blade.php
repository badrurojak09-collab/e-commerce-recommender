@php
    $values = $values ?? [];
    $withRecipient = $withRecipient ?? true;
    $val = fn (string $key) => old($key, $values[$key] ?? '');
@endphp

@if($withRecipient)
    <div class="grid-2">
        <div>
            <label class="field-label" for="recipient_name">Nama Penerima</label>
            <input class="input" type="text" id="recipient_name" name="recipient_name"
                   value="{{ $val('recipient_name') }}" maxlength="150" placeholder="Nama lengkap penerima">
        </div>
        <div>
            <label class="field-label" for="phone">Nomor HP Penerima</label>
            <input class="input" type="text" id="phone" name="phone"
                   value="{{ $val('phone') }}" maxlength="30" placeholder="08xxxxxxxxxx">
        </div>
    </div>
@endif

<label class="field-label" for="address">Alamat Jalan</label>
<textarea class="input" id="address" name="address" rows="2" maxlength="1000"
          placeholder="Nama jalan, nomor rumah, RT/RW">{{ $val('address') }}</textarea>

<label class="field-label" for="landmark">Patokan Lokasi</label>
<input class="input" type="text" id="landmark" name="landmark"
       value="{{ $val('landmark') }}" maxlength="255"
       placeholder="Contoh: 100 meter dari Masjid Al-Ikhlas, seberang warung Bu Sri">
<p class="muted small">Bantu kurir menemukan rumah Anda. Tulis patokan dalam ± 100 meter.</p>

<div class="grid-2">
    <div>
        <label class="field-label" for="province">Provinsi</label>
        <input class="input" type="text" id="province" name="province"
               value="{{ $val('province') }}" maxlength="100" placeholder="Jawa Timur">
    </div>
    <div>
        <label class="field-label" for="city">Kabupaten / Kota</label>
        <input class="input" type="text" id="city" name="city"
               value="{{ $val('city') }}" maxlength="100" placeholder="Kabupaten Sidoarjo">
    </div>
</div>

<div class="grid-2">
    <div>
        <label class="field-label" for="district">Kecamatan</label>
        <input class="input" type="text" id="district" name="district"
               value="{{ $val('district') }}" maxlength="100" placeholder="Kecamatan Taman">
    </div>
    <div>
        <label class="field-label" for="village">Desa / Kelurahan</label>
        <input class="input" type="text" id="village" name="village"
               value="{{ $val('village') }}" maxlength="100" placeholder="Desa Sepanjang">
    </div>
</div>

<label class="field-label" for="postal_code">Kode Pos</label>
<input class="input input-inline" type="text" id="postal_code" name="postal_code"
       value="{{ $val('postal_code') }}" maxlength="10" placeholder="61257">
