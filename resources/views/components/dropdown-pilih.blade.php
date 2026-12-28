{{-- dropdown pilih --}}
@props([
    'name' => null,
    'id',
    'options' => [],
    'value' => '',
    'placeholder' => 'Pilih salah satu',
    'ukuran' => 'h-10',
    'lebarPanel' => null,
    'aksi' => false,
    'tampil' => 'tempel',
])

@php
    $value = (string) $value;
    $terpilih = array_key_exists($value, $options) ? $options[$value] : null;

    // Menu aksi diposisikan `fixed` dari JS (lihat base.css + shared.js),
    // jadi di sini cukup sudut dan lapisannya. Dropdown isian tetap menempel
    // pada pemicunya.
    $kelasPanel = $aksi
        ? 'z-50 rounded-lg'
        : ($tampil === 'mengambang'
            ? 'absolute top-full left-0 z-20 rounded-b-lg border-t-0'
            : 'relative rounded-b-lg border-t-0');
@endphp

<div data-pilih @if (!$aksi) data-pilih-tempel @else data-pilih-aksi @endif data-pilih-placeholder="{{ $placeholder }}"
    class="relative {{ $aksi ? 'w-fit' : 'w-full' }}">
        {{-- input nilai tersembunyi --}}
    @if (!$aksi)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-pilih-value>
    @endif

    <button type="button" id="{{ $id }}" data-pilih-trigger aria-haspopup="listbox"
        {{ $attributes->class(
            $aksi
                ? 'relative z-10 flex size-8 cursor-pointer items-center justify-center rounded-lg bg-[#2563eb] text-white transition-colors hover:bg-[#1d4ed8] focus:outline-none'
                : 'relative z-10 flex ' . $ukuran . ' w-full cursor-pointer items-center justify-between gap-2 rounded-lg border border-[#8897ad] bg-white px-2 text-left text-sm tracking-[0.14px] focus:border-[#2563eb] focus:outline-none',
        ) }}>
        @if ($aksi)
            {{ $slot }}
        @else
                        {{-- label nilai terpilih --}}
            <span data-pilih-label
                class="{{ $terpilih === null ? 'text-[#8897ad]' : 'text-[#3d444e]' }}">{{ $terpilih ?? $placeholder }}</span>
            <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt="" class="size-4 shrink-0"
                width="16" height="16" data-pilih-chevron>
        @endif
    </button>

        {{-- panel pilihan --}}
    <div data-pilih-panel role="listbox" tabindex="-1"
        class="{{ $kelasPanel }} {{ $lebarPanel ?? 'w-full' }} overflow-hidden border border-[#8897ad] bg-white shadow-[0px_8px_20px_0px_rgba(15,38,82,0.12)]">
        <div class="flex max-h-[400px] flex-col overflow-y-auto">
            @foreach ($options as $nilai => $label)
                @php($aktif = (string) $nilai === $value)
                <button type="button" data-pilih-opsi data-nilai="{{ $nilai }}" role="option"
                    aria-selected="{{ $aktif ? 'true' : 'false' }}"
                    class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-3 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors last:border-b-0 hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">{{ $label }}</button>
            @endforeach
        </div>
    </div>
</div>
