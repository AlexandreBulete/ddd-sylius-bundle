# DDD Sylius Bundle

Sylius Stack Bundle for DDD Foundation. Provides Admin UI menu builder, Grid utilities, and Resource integration.

## Installation

```bash
composer require alexandrebulete/ddd-sylius-bundle
```

## Configuration

Add the bundle to your `config/bundles.php`:

```php
return [
    // ...
    AlexandreBulete\DddSyliusBundle\DddSyliusBundle::class => ['all' => true],
];
```

## Structure

```
src/
├── DddSyliusBundle.php
├── Admin/
│   └── Menu/
│       ├── MenuBuilder.php
│       └── MenuContributorInterface.php
├── Grid/
│   └── GridPageResolver.php
└── Resources/
    └── config/
        ├── services.php
        └── sylius_resource.yaml
```

## Features

### Menu Builder

The bundle provides a modular menu builder for Sylius Admin UI. Each bounded context can contribute menu items.

#### Create a Menu Contributor

```php
use AlexandreBulete\DddSyliusBundle\Admin\Menu\MenuContributorInterface;
use Knp\Menu\ItemInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.menu_contributor')]
final readonly class PostMenuContributor implements MenuContributorInterface
{
    public function contribute(ItemInterface $menu): void
    {
        $menu
            ->addChild('posts', [
                'route' => 'app_admin_post_index',
            ])
            ->setLabel('Posts')
            ->setLabelAttribute('icon', 'tabler:article');
    }
}
```

#### Group the menu under headings

The application decides the menu's sections without the contributors knowing:
each group lists the names of top-level entries, in order. Entries no group
lists go under a last heading (`other_label`, « Autres » / "Other"). Without
`groups`, the menu stays as contributed.

```yaml
ddd_sylius:
    menu:
        groups:
            content: { label: Content, items: [blog, pages, media] }
            readers: { label: Readers, items: [comment, contact] }
        # other_label: ddd_sylius.menu.other
```

Always, groups or not:

- an entry holding a single link becomes that link (label and icon kept);
- `->setExtra('badge', $count)` on an item shows a count beside its label; an
  entry without its own badge shows the sum of its links' badges.

### Grid Page Resolver

Utility for resolving pagination parameters from Grid and Request:

```php
use AlexandreBulete\DddSyliusBundle\Grid\GridPageResolver;

$page = GridPageResolver::getCurrentPage($grid, $parameters);
$itemsPerPage = GridPageResolver::getItemsPerPage($grid, $parameters);
```

### Domain refusals in the back office

An admin action the domain refuses (removing a category still in use,
deleting a published post) throws a `\DomainException` from the use case.
On a write to a Sylius `admin` route, `DomainRefusalListener` turns it into an
error flash and a redirect back to the page the click came from — instead of
an error page. Reads, other sections and other exceptions are left alone.

The flash is the translation of `domain_refusal.<snake_case class name>` in
the `flashes` domain, with the exception's public properties as parameters:

```php
final class StillInUseException extends \DomainException
{
    public function __construct(public readonly string $name, public readonly int $posts) { … }
}
```

```yaml
# translations/flashes.fr.yaml
domain_refusal:
    still_in_use_exception: "« %name% » est encore utilisé par %posts% article(s)."
```

Without a translation, the exception message is shown.

### Back-office titles

Sylius names a screen from translation keys built on the resource's
application and names: `<app>.ui.<pluralName>` (tab title, breadcrumbs,
index header) and `<app>.ui.<name>`. Its create and edit headers then read
"New" / "Edit" + the singular, which cannot agree in gender ("Nouveau page").

The bundle replaces those two headers: they read
`<app>.ui.new_<name>` and `<app>.ui.edit_<name>` when translated, and fall
back to Sylius' composition otherwise. For a `blog.post` resource:

```yaml
# translations/messages.fr.yaml
blog:
    ui:
        posts: Articles
        post: article
        new_post: Nouvel article
        edit_post: Modifier l’article
```

Prefer the typographic apostrophe (`’`): Sylius escapes the tab title twice,
and `'` shows as `&#039;`.

It also translates the grid columns Sylius leaves untranslated in French
(`sylius.ui.created_at`, `sylius.ui.updated_at`).

Two more details Sylius leaves rough:

- **Edit breadcrumbs** name the record by its first readable field — the
  hook's `rendered_field`, then `title`, `label`, `name`, `email`, `subject`,
  `code` — instead of its id (a ULID, or `default` for a one-row resource).
  A record with none of them is left out of the trail.
- **The dashboard's tab title** reads "Dashboard | <app>", separated like
  every other page.

### Forms in cards

Every Sylius create/update page goes through the bundle's form layout: a form
that declares **sections** is laid out in cards on two columns (a wide one, a
side one); a form that declares none keeps Sylius' single card.

```php
public function buildForm(FormBuilderInterface $builder, array $options): void
{
    $builder
        ->add('title', TextType::class, ['section' => 'book'])
        ->add('firstName', TextType::class, ['section' => 'book', 'span' => 'half'])
        ->add('lastName', TextType::class, ['section' => 'book', 'span' => 'half'])
        ->add('status', EnumType::class, ['class' => Status::class, 'section' => 'publication'])
        ->add('slug', TextType::class, ['section' => 'address', 'prefix' => '/books/']);
}

public function configureOptions(OptionsResolver $resolver): void
{
    $resolver->setDefaults([
        'data_class' => BookResource::class,
        'sections' => [   // card order, per column
            'book' => ['label' => 'app.section.book'],
            'publication' => ['label' => 'app.section.publication', 'column' => 'side'],
            'address' => ['label' => 'app.section.address', 'column' => 'side', 'help' => '…'],
        ],
    ]);
}
```

- `span`: `full` (default), `half`, `third`, `two_thirds` of the card's width.
- Fields without a section go first, in an untitled card.
- A section the form does not declare is created from the field's own options
  (`section_label`, `section_column`, `section_help`, `section_collapsed`).
  That is how a **form type extension brings its own card** to forms it does
  not own: a compound field alone in its card gives it its label.
- `section_collapsed: true` folds the card (open when it holds an error).

### Widgets

- `prefix` / `suffix` on any text field: `'prefix' => '/blog/'`, `'suffix' => 'px'`.
- `switch: true` on a checkbox: a toggle.
- `RatingType`: stars, `max` (5) and `half` (half stars, the value counts
  halves). Not required by default, with a "clear" button.
- `autocomplete: true` on a `ChoiceType` or `EntityType` (Symfony UX
  Autocomplete, shipped with the Sylius admin): a searchable select, single or
  multiple.
- `CreatableChoiceType`: a searchable select whose list grows from the field.
  `choices` (label => value) as `ChoiceType`; a text the list lacks comes back
  as a `NewChoice` for the use case to create. With `create_fields`
  (`field => label`) and an optional `create_title`, a new entry opens a dialog
  with those fields instead — e.g. a first and a last name:

  ```php
  $builder->add('author', CreatableChoiceType::class, [
      'choices' => $authors, // 'Vigan Delphine de' => '01J…'
      'create_fields' => ['firstName' => 'author.first_name', 'lastName' => 'author.last_name'],
      'create_title' => 'author.new',
  ]);
  // On submit: '01J…', a NewChoice (->get('lastName'), ->label()), or null.
  ```

### Status pills, stars, title and public link

A resource implementing `AdminRecordInterface` gets, on its update page, its
own name as the title (`adminLabel()`), a status pill next to it
(`adminStatus()`, a `StatusBadge` with a tone: `success`, `info`, `warning`,
`danger`, `neutral`) and a "View on the site" button (`adminPublicUrl()`).

In a grid:

```php
TwigField::create('status', '@DddSylius/admin/grid/field/status.html.twig')->setPath('adminStatus')
TwigField::create('rating', '@DddSylius/admin/grid/field/stars.html.twig')->setPath('rating') // 3.5
```

Anywhere in a template: `{{ admin_status(badge) }}`, `{{ admin_stars(3.5) }}`.

### Records in several languages

For records stored one per language, each translation pointing to its
original (see ddd-page-bundle, ddd-blog-bundle). Nothing shows on a site in
one language.

- **Translations card**: the resource implements
  `TranslatableResourceInterface` (its versions as `TranslationVersion`, the
  languages it lacks), the form adds a `TranslationsType` field with the edit
  route, the translate route and its CSRF id.
- **Translate action**: `TranslationStarter::start()` checks the token, runs
  the use case given as a closure, flashes, and redirects to the new version;
  a refused translation shows as any domain refusal.
- **Title**: the update page of such a resource shows the language being
  edited, and the original's title on a translation.
- **Grid**: list the default language unless filtered, with a badge per
  other language (online, offline, copy not translated yet, missing):

  ```php
  // Grid
  $builder->addFilter(LocaleFilter::create($locales, 'app.locale'))
      ->addField(TranslationsField::create('app_admin_book_update'));

  // Grid provider: the criteria, then a list<TranslationBadge> per row
  $criteria = LocaleFilter::criteria($criteria, $locales);
  $resource->translations = TranslationCoverage::badges($id, $family, $localeCodes);
  ```

### Content checks

A content's checks (`FindContentChecksQuery`, from `ddd-foundation`: each
check ok, to review or missing, with why — no score) shown in the back
office. The resource names its content:

```php
final class PostResource implements ResourceInterface, CheckedResourceInterface
{
    public ?ContentChecks $checks = null; // filled by the grid provider

    public function checkKind(): string { return PostChecker::KIND; }
    public function checkId(): ?string { return $this->id; }
}
```

- **Edition screen**: a **Checks** card, at the top of the side column of a
  form in cards (else after the main one), the ones to review first.
- **List**: `ChecksField::create()` shows their count ("7/9"), colored by the
  worst, the ones to review on hover. The grid provider asks for the whole
  page at once and fills each resource's `checks`.

The messages of the shared checks (`ddd.checks.text.*`,
`ddd.checks.translation.*`) are translated here; a module translates its own.

### Sylius Resource Configuration

Configure resource mapping for your bounded contexts:

```yaml
# config/packages/sylius_resource.yaml
sylius_resource:
    mapping:
        paths:
            - '%kernel.project_dir%/src/*/Infrastructure/Sylius/Resource'
```

## Example: Full Bounded Context Setup

```
src/Post/
├── Domain/
│   └── Model/Post.php
├── Infrastructure/
│   ├── Sylius/
│   │   ├── Resource/
│   │   │   └── PostResource.php
│   │   └── Grid/
│   │       └── PostGrid.php
│   └── Symfony/
│       └── Menu/
│           └── PostMenuContributor.php
```

