---
name: blade-ui-kit-bootstrap
description: "Usage patterns for blade-ui-kit-bootstrap components. Activate when working with form, input, button, modal, alert, or badge components from this package, or when extending/customizing components via config or artisan command."
license: MIT
metadata:
  author: forxer
---

# blade-ui-kit-bootstrap — Patterns détaillés

## Patterns d'usage Blade

```blade
{{-- Form avec validation --}}
<x-form :action="route('posts.store')">
    <x-label for="title" />
    <x-input name="title" />
    <x-error field="title" />
    <x-btn-save />
</x-form>

{{-- PUT/PATCH --}}
<x-form :action="route('posts.update', $post)" method="PUT">...</x-form>

{{-- Upload de fichier --}}
<x-form :action="route('posts.store')" has-files>...</x-form>

{{-- Livewire (facultatif) : name déduit de wire:model*, action inutile sous wire:submit* --}}
<x-form wire:submit="save">
    <x-label for="form.email">Email</x-label>
    <x-text wire:model.live="form.email" />
    <x-error field="form.email" />
</x-form>

{{-- Bouton de suppression avec confirmation --}}
<x-btn-delete
    :url="route('posts.destroy', $post)"
    confirm="Supprimer cet élément ?"
    :confirm-id="'confirm-delete-'.$post->id"
/>
<x-confirm-modal :id="'confirm-delete-'.$post->id" />

{{-- Modal classique --}}
<x-btn data-bs-toggle="modal" data-bs-target="#my-modal">Ouvrir</x-btn>
<x-modal id="my-modal" title="Titre">
    Contenu
    <x-slot:footer><x-btn-cancel data-bs-dismiss="modal" /></x-slot>
</x-modal>

{{-- Modal avec formulaire --}}
<x-form-modal id="edit-modal" title="Modifier" :action="route('posts.update', $post)" method="PUT">
    ...
</x-form-modal>
```

## Extension de composants

```bash
php artisan make:blade-ui-kit-bs-component MonBouton --extends=btn-save
```

- Hook `onAttributesSet()` : personnaliser les valeurs par défaut et ajouter de la logique post-hydratation
- Toujours `??=` pour que les props passées en template priment sur les defaults
- Pas de `parent::onAttributesSet()` — le package appelle `initAttributes()` automatiquement après

```php
protected function onAttributesSet(): void
{
    $this->variant ??= 'danger';
    $this->text ??= 'Mon libellé';
}
```

### Propriétés custom (extra properties)

Pour ajouter une propriété typée sans redéclarer le constructeur parent :

```php
class Archives extends Base
{
    public ?int $itemsInArchives = null;

    protected function onAttributesSet(): void
    {
        if ($this->itemsInArchives !== null) {
            $badge = '<span class="badge text-bg-light">'.$this->itemsInArchives.'</span>';
            $this->endContent = $this->endContent !== null
                ? $this->endContent.' '.$badge
                : $badge;
        }
    }
}
```

```blade
<x-btn-archives :url="route('archives')" :items-in-archives="$count" />
```

- Coercion de type automatique (`int`, `float`, `bool`, `string`)
- Conversion kebab-case → camelCase transparente
- Voir `docs/extending-components.md` section "Adding Custom Properties" pour le détail complet

Enregistrement dans `config/blade-ui-kit-bootstrap.php` :

```php
'components' => ServiceProvider::defaultComponents()
    ->merge(['mon-bouton' => MonBouton::class])   // ajouter à côté du défaut
    ->replace(['btn-save' => MonBouton::class])   // remplacer le défaut
    ->replaceAlias(['btn-save' => 'save'])          // renommer un alias
    ->except(['date', 'time'])                    // désactiver
    ->components(),
```

## Stacks layout

À inclure dans le layout de l'application :

```blade
@stack('blade-ui-kit-bs-styles')    {{-- dans <head> --}}
@stack('blade-ui-kit-bs-html')      {{-- avant </body> --}}
@bladeUiKitBsScripts                {{-- avant </body> --}}
```

La directive `@bladeUiKitBsScripts` remplace `@stack('blade-ui-kit-bs-scripts')` : elle rend une balise
`<script>` vers une route du package (cache navigateur d'un an, URL à empreinte), toujours présente, donc
un composant apparu après le premier rendu (Livewire, fragment AJAX) fonctionne. Nécessaire dans ce cas.
Sans elle, les composants poussent le même script, en ligne, dans la pile `blade-ui-kit-bs-scripts` :
rien ne change pour une application qui ne la pose pas. Après une mise à jour du package, reconstruire le
cache des routes (`php artisan route:cache`) ; tant que la route est inconnue, la directive écrit le
script en ligne. Après la mise à jour, lancer aussi `php artisan view:clear` : les vues compilées du
package peuvent rester périmées et pousser l'ancien script en ligne.

Confirmation (`data-buk-confirm`) : redemandée à chaque clic, « Oui » ferme la modale. Elle annule
l'action par défaut du navigateur et rien d'autre : elle ne retient pas un `wire:click`.

## Config keys

| Clé | Valeur par défaut | Description |
|-----|-------------------|-------------|
| `bootstrap_version` | `BootstrapVersion::V5` | Version Bootstrap (V4 ou V5) |
| `prefix` | `''` | Préfixe composants (ex: `'bs'` → `<x-bs-input>`) |
| `all_forms_with_novalidate` | `true` | Attribut `novalidate` sur tous les formulaires |
| `all_buttons_outline` | `false` | Tous les boutons en style outline |
| `alert_icon_format` | `null` | Format `sprintf` pour icône dans les alertes |
| `btn_start_icon_format` | `null` | Format `sprintf` pour icône avant le texte |
| `btn_end_icon_format` | `null` | Format `sprintf` pour icône après le texte |
| `enable_test_routes` | `APP_DEBUG` | Active les routes de test/démo des composants |

## Valeurs contraintes & support IDE

Les valeurs contraintes (`variant`, `size`, `type`, méthode HTTP, taille de modale) sont définies par des enums référentiels dans `BladeUIKitBootstrap\Enums` (`BtnVariant`, `AlertVariant`, `BadgeVariant`, `BtnSize`, `BtnType`, `HttpMethod`, `ModalSize`) : ils sont la source de vérité de la validation (valeur invalide → `InvalidArgumentException`) et sont documentés en PHPDoc `@var`/`@param` sur les composants (IntelliSense au niveau PHP). Note : les IDE complètent les noms de composants/attributs dans les balises `<x-…>`, mais ne remontent pas la complétion des valeurs ni les descriptions PHPDoc à l'intérieur des balises Blade.

## Liste complète des action buttons

`btn-save`, `btn-create`, `btn-edit`, `btn-duplicate`, `btn-delete`, `btn-destroy`, `btn-cancel`,
`btn-back`, `btn-back-list`, `btn-back-home`, `btn-show`, `btn-copy`, `btn-preview`,
`btn-logout`, `btn-email`, `btn-phone`, `btn-website`, `btn-archive`, `btn-archives`,
`btn-restore`, `btn-recycle-bin`, `btn-enable`, `btn-enabled`, `btn-disable`, `btn-disabled`,
`btn-move-up`, `btn-move-down`, `btn-confirm-modal-yes`, `btn-confirm-modal-no`

`btn-copy` (props `target` ou `string` — exactement une des deux, sinon
`InvalidArgumentException`) utilise l'API native `navigator.clipboard` via des attributs
`data-buk-copy-target`/`data-buk-copy-text` et un listener délégué sur `document` — aucune
dépendance JS externe, fonctionne avec les boutons injectés après coup (Livewire). Nécessite un
contexte sécurisé (HTTPS ou `localhost`). Émet les `CustomEvent` `buk-copy:success` /
`buk-copy:error` (`event.detail.text`). Les messages de retour sont dans les attributs
`data-buk-copy-success` et `data-buk-copy-error` du bouton (traduits au rendu), et la bulle se ferme
seule après 2 secondes. Pour une vue livrée en fragment AJAX (modale chargée à la demande), la directive
dans le layout suffit ; sans elle, terminer la vue par `@stack('blade-ui-kit-bs-scripts')` (le script
est idempotent).

## Règles

- ❌ `initAttributes()` — supprimé en v2, utiliser `onAttributesSet()`
- ❌ `onConstructing()` — supprimé en v2, utiliser `onAttributesSet()`
- ❌ Hardcoder `is-invalid` — géré automatiquement par le package
- ❌ `Blade::component()` dans un ServiceProvider — utiliser le fichier de config
- ✅ `onAttributesSet()` + `??=` pour toute extension (pas de `parent::` nécessaire)
- ✅ Enregistrer via `config/blade-ui-kit-bootstrap.php`
- ✅ Échapper soi-même les données non sûres passées aux attributs de contenu (`title`, `text`, `confirm`, `startContent`, `endContent`, `content`) avec `e()` — rendus en brut (HTML autorisé), le composant ne les auto-échappe pas
- ✅ Échapper une seule fois : le composant encode lui-même ce qu'il écrit dans un attribut relu par un script (`confirm`, `title` et `content` de `help-info`) ; `e(e())` affiche des entités dans la modale
- ✅ Un `data-buk-confirm` écrit à la main est du texte : y échapper les données avec `{{ }}` ; pour du HTML, passer par l'attribut `confirm` d'un bouton

## Références internes

- `docs/forms.md` — form, label, error
- `docs/inputs/` — tous les inputs
- `docs/buttons/` — boutons et action buttons
- `docs/modals.md` — modal, form-modal, confirm-modal
- `docs/extending-components.md` — guide complet d'extension
- `docs/configuration.md` — toutes les options de config
