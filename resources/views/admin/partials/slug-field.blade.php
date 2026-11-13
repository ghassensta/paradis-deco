{{--
    Slug (adresse de la page), partagé par les produits et les inspirations.
    $prefix  : début de l'adresse publique, ex. url('/article')
    $current : slug actuel, absent à la création
    $source  : id du champ dont le slug suit la saisie à la création (name, title…)
    $class   : classes du conteneur
--}}
@php
    $current = $current ?? null;
    $class = $class ?? 'mb-3';
@endphp

<div class="{{ $class }}">
    <label class="form-label fw-bold" for="slug">Slug (adresse de la page)</label>

    <div class="input-group">
        <span class="input-group-text">{{ $prefix }}/</span>
        <input id="slug" name="slug" class="form-control js-slug" type="text" maxlength="255"
               value="{{ old('slug', $current) }}" placeholder="genere-depuis-le-titre"
               data-source="{{ $source }}" data-auto="{{ $current ? '0' : '1' }}">
    </div>

    <small class="text-muted d-block mt-1">
        @if ($current)
            Modifier le slug change l'adresse de la page : l'ancienne adresse redirige
            automatiquement vers la nouvelle. Ne le changez que si nécessaire.
        @else
            Laissez vide pour le générer automatiquement. Lettres minuscules, chiffres et tirets.
        @endif
    </small>

    @error('slug')
        <div class="text-danger">{{ $message }}</div>
    @enderror
</div>

<script>
    (function () {
        var slugField = document.querySelector('.js-slug');
        var sourceField = slugField && document.getElementById(slugField.dataset.source);

        if (!slugField || !sourceField) {
            return;
        }

        // Même règle que Str::slug côté serveur, qui reste la référence : la
        // ponctuation est supprimée (« d'Hiver » donne « dhiver »), les espaces
        // et tirets deviennent un seul tiret.
        var slugify = function (value) {
            return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .toLowerCase().replace(/@/g, ' at ').replace(/[^a-z0-9\s_-]/g, '')
                .replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, '');
        };

        // À la création, le slug suit la saisie tant que l'admin ne l'a pas modifié.
        sourceField.addEventListener('input', function () {
            if (slugField.dataset.auto === '1') {
                slugField.value = slugify(sourceField.value);
            }
        });

        slugField.addEventListener('input', function () {
            slugField.dataset.auto = slugField.value === '' ? '1' : '0';
        });

        slugField.addEventListener('change', function () {
            slugField.value = slugify(slugField.value);
        });
    })();
</script>
