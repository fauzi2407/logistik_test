@php
    $currentPerPage = (int) request('per_page', $default ?? 15);
    $options = [10, 15, 25, 50, 100];
@endphp
<select name="per_page" onchange="this.form && this.form.submit()" class="px-2.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700" title="Jumlah baris per halaman">
    @foreach($options as $opt)
        <option value="{{ $opt }}" {{ $currentPerPage === $opt ? 'selected' : '' }}>{{ $opt }} / hal</option>
    @endforeach
</select>
