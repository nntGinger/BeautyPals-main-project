@php
    $aliases = old('aliases', isset($ingredient) ? $ingredient->aliases->pluck('alias')->all() : []);
@endphp

<label for="inci_name">Tên nguyên liệu *</label>
<input id="inci_name" @error('inci_name') aria-invalid="true" aria-describedby="inci_name-error" @enderror name="inci_name" value="{{ old('inci_name', $ingredient->inci_name ?? '') }}" maxlength="150" required>
@error('inci_name') <p class="error" id="inci_name-error">{{ $message }}</p> @enderror

<label for="display_name">Tên hiển thị *</label>
<input id="display_name" @error('display_name') aria-invalid="true" aria-describedby="display_name-error" @enderror name="display_name" value="{{ old('display_name', $ingredient->display_name ?? '') }}" maxlength="150" required>
@error('display_name') <p class="error" id="display_name-error">{{ $message }}</p> @enderror

<label for="function">Công dụng</label>
<input id="function" @error('function') aria-invalid="true" aria-describedby="function-error" @enderror name="function" value="{{ old('function', $ingredient->function ?? '') }}" maxlength="255">
@error('function') <p class="error" id="function-error">{{ $message }}</p> @enderror

<h2 style="font-size:1rem;">Alias (tối đa 20)</h2>
<div id="alias-list">
    @foreach ($aliases as $index => $alias)
        <div class="alias-row" style="display:flex;gap:.5rem;margin:.4rem 0;align-items:center">
            <input id="ingredient-alias-{{ $index }}" name="aliases[{{ $index }}]" value="{{ $alias }}" maxlength="150" aria-label="Alias {{ $index + 1 }}">
            <button type="button" class="btn-ghost remove-alias">Bỏ</button>
            @error("aliases.$index") <p class="error">{{ $message }}</p> @enderror
        </div>
    @endforeach
</div>
@error('aliases') <p class="error">{{ $message }}</p> @enderror
<button type="button" class="btn-ghost" id="add-alias">Thêm alias</button>
<div style="margin-top:1.5rem"><button type="submit">Lưu thành phần</button></div>

@push('scripts')
<script>
(() => {
    const list = document.getElementById('alias-list');
    const add = document.getElementById('add-alias');
    let nextAliasId = list.querySelectorAll('.alias-row').length;
    const renumber = () => {
        [...list.querySelectorAll('.alias-row input')].forEach((input, index) => {
            input.name = `aliases[${index}]`;
            input.setAttribute('aria-label', `Alias ${index + 1}`);
        });
        add.disabled = list.querySelectorAll('.alias-row').length >= 20;
    };
    add.addEventListener('click', () => {
        if (list.querySelectorAll('.alias-row').length >= 20) return;
        const row = document.createElement('div');
        row.className = 'alias-row';
        row.style.cssText = 'display:flex;gap:.5rem;margin:.4rem 0;align-items:center';
        const input = document.createElement('input');
        input.id = "ingredient-new-alias-" + nextAliasId++;
        input.maxLength = 150;
        input.required = true;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn-ghost remove-alias';
        remove.textContent = 'Bỏ';
        row.append(input, remove);
        list.append(row);
        renumber();
        input.focus();
    });
    list.addEventListener('click', event => {
        if (event.target.matches('.remove-alias')) {
            const row = event.target.closest('.alias-row');
            const adjacent = row.nextElementSibling || row.previousElementSibling;
            row.remove();
            renumber();
            (adjacent?.querySelector('.remove-alias') ?? add).focus();
        }
    });
    renumber();
})();
</script>
@endpush
