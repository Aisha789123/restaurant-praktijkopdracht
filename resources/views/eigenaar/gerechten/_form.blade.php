{{-- Velden die bij toevoegen en aanpassen hetzelfde zijn --}}

<!-- Groep -->
<div>
    <label for="category_id" class="block font-extrabold mb-1">Groep</label>
    <select id="category_id" name="category_id" class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
        <option value="">Kies een groep</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(old('category_id', $dish->category_id) == $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    @error('category_id')
        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
    @enderror
</div>

<!-- Naam -->
<div>
    <label for="name" class="block font-extrabold mb-1">Naam</label>
    <input id="name" name="name" type="text" value="{{ old('name', $dish->name) }}" class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
    @error('name')
        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
    @enderror
</div>

<!-- Prijs: de eigenaar typt euro's, wij slaan centen op -->
<div>
    <label for="price" class="block font-extrabold mb-1">Prijs in euro's</label>
    <input id="price" name="price" type="text" inputmode="decimal" placeholder="12,50"
        value="{{ old('price', $dish->exists ? number_format($dish->price_cents / 100, 2, ',', '') : '') }}"
        class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
    @error('price')
        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
    @enderror
</div>

<!-- Foto -->
<div>
    <label for="image" class="block font-extrabold mb-1">Foto (jpg, png of webp, max 2 MB)</label>
    @if ($dish->imageUrl())
        <img src="{{ $dish->imageUrl() }}" alt="{{ $dish->name }}" class="mb-2 w-32 h-24 rounded-xl object-cover border-4 border-black">
        <p class="mb-2 text-sm">Kies alleen een nieuwe foto als je de huidige wilt vervangen.</p>
    @endif
    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full">
    @error('image')
        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
    @enderror
</div>
