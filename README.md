# Wordpress Theme Admin Page and Documentation Maker

_Add simple admin pages or a Wordpress theme documentation page to the editor, using a modern interface._

---

## Installation

via composer:
```shell
> composer require gebruederheitz/wp-theme-docs
```

Make sure you have Composer autoload or an alternative class loader present.

Requires WordPress 6.4 or later: that's the oldest version tested (see
[Tests](#tests)), and Composer won't install this package next to an older
WordPress from `johnpbloch/wordpress-core` or Roots' packages (Bedrock's
`roots/wordpress`, `roots/wordpress-no-content` and `roots/wordpress-full`);
see `conflict` in `composer.json`. WordPress installed by other means isn't
checked. Requires the PHP version in `require.php` of `composer.json`.

## Usage

```php
# functions.php (or controller class)
use Gebruederheitz\Wordpress\Documentation\AdminPage;

new AdminPage('my-extra-admin-page', 'Extra Tools', 'tools.php');
// or use the factory method
AdminPage::factory('my-extra-admin-page', 'Extra Tools', 'tools.php');
```

This will set up a basic admin page under the "Tools" tab in
the Wordpress backend with the translated title `__('Extra Tools', 'ghwp')`
(`/wordpress/wp-admin/tools.php?page=my-extra-admin-page`).

In its most basic state, this renders a page empty except for the title. You
will need to [register sections](#adding-sections) to add some content.

### Constructor (and factory) arguments

```php
AdminPage::__construct(
     string $menuSlug,
     ?string $title = null,
     ?string $menuLocation = 'themes.php',
     ?string $menuTitle = null,
     ?string $overridePath = null,
     ?string $i18nNamespace = 'ghwp'
 ): AdminPage
```

| argument | description |
| --- | --- |
| menuSlug | Where the menu will be available under $menuLocation (`?page={{this}}`) |
| title | A title displayed as `<h1>` at the top of the page, will be run through `__()`. |
| menuLocation | Where to append the new submenu. Popular places are `themes.php` or `tools.php`. |
| menuTitle | An alternative text for the menu entry. Defaults to `$title`. |
| overridePath | An alternative path, relative to the theme root, where consumers can put override templates to use instead of `template-parts/meta/docs/documentation-page.php`. |
| i18nNamespace | The namespace used for translations for menu titles, titles and within the default templates (`__(somestring, 'ghwp')`) |

### Adding sections

#### Section registration & custom sections

Any section you add must implement the `AdminPageSectionInterface`. You can
use the method `addSection()` or the filter hook to add your section to a page:

##### using `addSection()`
```php
use Gebruederheitz\Wordpress\Documentation\AdminPage ;
$page = new AdminPage('extras');
$page->addSection(new MySection());

// Using AdminPage's factory method:
AdminPage::factory('extras')->addSection($mySection);

// Adding multiple sections with addSection() or addSections()
AdminPage::factory('extras')
    ->addSection($mySection)
    ->addSection($otherSection);
AdminPage::factory('extras')
    ->addSections([
        new MySection(),
        new OtherSection(),
    ]);
```

##### using the hook
```php
use Gebruederheitz\Wordpress\Documentation\AdminPage ;
$page = new AdminPage('extras');

function ghwp_add_doc_section(array $sections) {
    $sections[] = new MyDocSection();
    
    return $sections; 
}

add_filter($page->getSectionsHook(), 'ghwp_add_doc_section');
// OR, using 'ghwp_filter_sections_' and the page's slug:
add_filter('ghwp_filter_sections_extras', 'ghwp_add_doc_section');
```

For convenience, you can extend the `AbstractAdminPageSection`, which already
has the interface implemented, only requiring you to implement three abstract
getters to get it to run.

```php
use Gebruederheitz\Wordpress\AdminPage\AbstractAdminPageSection;

class MyDocsSection extends AbstractAdminPageSection {
    public function getTitle() : string{
        return 'Documentation for my amazing feature';
    }
    
    protected function getDefaultPartial() : string{
        return __DIR__. '/../template-parts/meta/docs/feature.php';
    }
    /* Optional: Define an override path that can be used instead of your default */
    protected function getOverridePath() : string{
        return 'template-parts/meta/overrides/feature.php';
    }
    
    /* Optional: Expose public methods for your template to use */
    public function getSomeData() {
        return [/* ... */];
    }
}
```

The above example sets up a section with the title `Documentation for my amazing feature` 
rendering from the template partial at the given path.
The template is passed the instance of `AdminPage` and the current
section:

```php
<?php # template-parts/meta/docs/feature.php
    [$page, $section] = $args;
?>
<ul>
    <?php foreach ($section->getSomeData() as $datum): ?>
        <li>
            <!-- Some content -->
        </li>
    <?php endforeach; ?>
</ul>
```

> **Note**
>
> Override paths – for sections as well as for the page itself – are relative
> to the theme root and resolved with WordPress' `locate_template()`, which
> looks in the child theme first, then in the parent theme. Don't pass an
> absolute path (e.g. the result of `get_theme_file_path()`): it will never be
> found, and the default template is rendered instead.

Instead of setting the `$partial` property (or even extending the abstract class), 
you can also implement a custom rendering method:

```php
use Gebruederheitz\Wordpress\AdminPage\AdminPageSectionInterface
use Gebruederheitz\Wordpress\AdminPage\AbstractAdminPageSection;

class MySecondDocsSection extends AbstractAdminPageSection {
    /* ... */
    
    /**
     * @override
     */
    public function render(AdminPage $docs) 
    {
        get_template_part('template-parts/meta/docs/documentation', 'page', [$docs, $this]);
    }
}

/** Example of a section not extending the abstract base implementation */
class MyThirdDocsSection implements AdminPageSectionInterface {
    public function onPageSections(array $sections): array
    {
        $sections[] = $this;
        return $sections;
    } 
    
    public function getTitle(): string 
    {
        return 'My Third Docs Section is the best to date!';
    }
    
    public function render(DocumentationMenu $docs) 
    {
        get_template_part('template-parts/meta/docs/documentation', 'page', [$docs, $this]);
    }
    
}
```

### The theme documentation page

```php
# functions.php (or controller class)
use Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu;

new DocumentationMenu();
```

This will set up the basic documentation page under the "Appearance" tab in
the Wordpress backend with the translated title `__('Theme-Help', 'ghwp')`
(`/wordpress/wp-admin/themes.php?page=ghwp-help`).

It's simply a preconfigured `AdminPage`, so you will need to add sections. In
this case, you can add them right through the constructor by passing an array
as the first argument:

```php
new DocumentationMenu([$sectionOne, $sectionTwo]);
```

> **Warning**
> 
> Due to how PHP inheritance works, AdminPage's static `::factory()` method is
> available on DocumentationMenu, but it should not be used, as it will return
> a simple AdminPage object, not a DocumentationMenu instance.


#### DocumentationMenu: Changing the title and the template used

You can change the title displayed on the documentation page by passing a string
as the constructor's second argument:

```php
new \Gebruederheitz\Wordpress\Documentation\DocumentationMenu(null, 'Theme Docs!');
```

You can override the default template by creating a file in your theme's root
directory under `template-parts/meta/docs/documentation-page.php`. It receives
the page as `[$page] = $args;`. To keep the CSS that callbacks add on the
`ghwp_filter_documentation_page_styles` filter, output `$page->getPageStyles()`
inside your `<style>` element.

Alternatively you may override this default path by supplying a third argument
to the constructor (relative to the theme root, like the default):

```php
new DocumentationMenu(null, null, 'template-parts/special/docs.php');
```


#### Adding CSS to a page

The page prints its CSS into a `<style>` element. To add CSS to one page, pass it
to `addStyles()`, which works on any `AdminPage` and returns the page:

```php
(new DocumentationMenu([$sectionOne]))->addStyles(
    file_get_contents(get_theme_file_path('docs/help.css')),
);
```

Every call appends to the CSS of earlier calls. For CSS that applies to every
page the library renders, use the `ghwp_filter_documentation_page_styles`
filter instead. It starts from an empty string and receives the page as its
second argument:

```php
add_filter(
    'ghwp_filter_documentation_page_styles',
    fn(string $styles, AdminPage $page): string => $styles . '.note { color: red; }',
    10,
    2,
);
```

The page's own CSS comes first and the filter's after it, so a filter callback
can override it. In both, `</style` is written as `<\/style`, so the CSS can't
end the `<style>` element early.


#### Included sections

The sections included in this package all extend `AbstractAdminPageSection`.

```php
use Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons;

new DocumentationMenu(
    'My Theme',
    [
        new Shortcodes(),
        new Icons(),
    ]   
);
// or
$docs = new DocumentationMenu();
$docs->addSection(new Shortcodes())->addSection(new Icons());
// or
$docs->addSections([new Shortcodes(), new Icons()]);
// or
add_filter($docs->getSectionsHook(), function(array $sections): array {
    $sections[] = new Shortcodes();
    
    return $sections;
});
```

This will register the sections and add them to the help page.


#### Generic Documentation Sections

This module will create a documentation section for users based
on the attribute class `DocumentationSection`.

```php
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;

#[DocumentationSection(
    title: "My Feature",
    description: "<p>This is some <strong>content</strong> for my feature documentation.</p>"
)]
class MyDocumentedFeature {
    public function __construct() 
    {
        DocumentationSection::register($this);
        // or: DocumentationSection::register(self::class);
    }
}
```

You will need to initialize the processing of these generic section in your
AdminPage or DocumentationMenu instance you want them rendered in:

```php
// Using a regular AdminPage
\Gebruederheitz\Wordpress\AdminPage\AdminPage::factory('docs')
->processGenericSections();

// Using the DocumentationMenu constructor
new \Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu(
    sections: [/* ... */],
    processGenericSections: true // <-- enable processing
)
// or using the method
$docs = new \Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu(/* ... */);
$docs->processGenericSections();
```

The generic sections can render Markdown content if the third-party package
`fastvolt/markdown` is installed and the `markdown` property is set to `true`:

```php
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
#[DocumentationSection(
    title: "My Markdown Feature",
    description: <<< 'EOL'
        ### Markdown is awesome
        
        This is some **Markdown** content for my feature documentation.
        
        - It supports lists
        - And other _cool_ stuff
        
        ```
        // Like code blocks
        echo "Hello, World!";
        ```
    EOL,
    markdown: true
)]
class MyDocumentedFeature {
    public function __construct() 
    {
        DocumentationSection::register($this);
    }
}
```

#### Shortcode Documentation Annotations

This module will automatically create a shortcode documentation for users based
on the attribute class `ShortcodeDocumentation`.

##### Documenting shortcodes

This assumes you add your shortcodes via individual classes for each shortcode
and have both the `DocumentationMenu` page class and the `Shortcodes` section
class up and running.

###### Available attribute properties:

| Property | Type |  Description |
| --- | --- | --- |
| `shortcode` | string | The actual shortcode that you use for registration. |
| `description` | string | A short description of what your shortcode is good for. |
| `parameters` | array<string, string> | A map of parameter names and their descriptions, so users will know which parameters to pass and when. |
| `examples` | array<string> | A list of strings that will be wrapped in `<pre><code></code></pre>`, providing your users some examples of the shortcode's usage. |


The simplest way to document your Shortcode:

```php
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;

#[ShortcodeDocumentation(
    shortcode: "ghwp-my-shortcode",
    description: "Renders a thing.",
    parameters: [
        "id" => "The post ID you wish to display.",
    ],
    examples: [
        "[ghwp-my-shortcode id=123 /]"
    ]
)]
class MyShortcode {
    
    /* With a dynamic class instance... */
    public function __construct() 
    {
        ShortcodeDocumentation::register($this);
        // or: ShortcodeDocumentation::register(self::class);
        add_shortcode('ghwp-my-shortcode', [$this, 'renderShortcode'));
    }
    
    /* ...or with a static class / method */
    public static function init() 
    {
        ShortcodeDocumentation::register(self::class);
        add_shortcode('ghwp-my-shortcode', [self::class, 'renderShortcode']);
    }
}

MyShortcode::init();
/* or*/
new MyShortcode();
```

Alternatively, you can register your attribute annotation yourself:

```php
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;

/**
 * @ShortcodeDocumentation(
 *     shortcode="ghwp-my-shortcode",
 *     description="Renders a thing.",
 *     parameters={
 *       "id": "The post ID you wish to display."
 *     },
 *     examples={
 *       "[ghwp-my-shortcode id=123 /]"
 *     }
 *  )
 */
#[ShortcodeDocumentation(/* ... */)]
class MyShortcode {
    
    public function __construct() 
    {
        add_filter(
            Shortcodes::HOOK_SHORTCODE_DOCS,
            fn(array $docs) => [...$docs, self::class],
        );
        add_shortcode('ghwp-my-shortcode', [$this, 'renderShortcode'));
    }
}
```


##### Changing the template partial for the section

As with all section classes extending `AbstractAdminPageSection`, you have
two options of modifying the default output:

###### Using the default override template

Create a file in your theme's root directory under `template-parts/meta/docs/shortcodes.php`.
This template will be used instead of the provided default.

The section template will be called with two arguments: an instance each of
`DocumentationMenu` and the section (`Shortcodes`):

```php
<?php # template-parts/meta/docs/shortcodes.php
    [$page, $section] = $args;
?>
```

###### Using a different template partial location

You'll need to extend the `Shortcodes` class and provide an alternative getter:

```php
class MyShortcodes extends Shortcodes {
    // skip this if you want to keep the default partial and only
    // change the override location
    protected function getDefaultPartial(): string
    {
        return __DIR__ . '/../../templates/shortcodes.php';
    }

    protected function getOverridePath(): string
    {
        return 'template-parts/meta/docs/shortcodes.php';
    }
}
```


#### List of SVG icon partials

This module will render a list of all icons that can be used by editors (for 
instance via shortcodes). By default it searches `template-parts/svg/` in your
theme's root directory recursively for `.php` files, assuming they are templates
containing SVG markup.

This is most useful in conjunction with a shortcode that can render these SVG
partials, for instance into button blocks.

##### Setting a different path for SVG partials

Same as [with the Shortcodes section](#using-a-different-template-partial-location).


## Development

### Dependencies

- [asdf tool version manager](https://asdf-vm.com) for PHP and Node.js, with
  the versions pinned in `.tool-versions` (mirrored in `.ddev/config.yaml`)
- optional: DDEV
- [Composer 2.x](https://getcomposer.org)
- [go-task / Taskfiles](https://taskfile.dev)

The minimum PHP version supported by the package is the `require.php`
constraint in `composer.json`; prettier reads it from there.

### Tests

```shell
task test   # syntax check, unit suite, integration suite
task lint   # prettier and PHPStan
```

Two PHPUnit suites, run one after the other in separate processes:

- **unit** (`tests/Unit/`) needs no WordPress: library code calls WordPress
  only through the `Helper\WordPress` wrapper, which the tests replace with a
  recording double.
- **integration** (`tests/Integration/`) runs the same features against real
  WordPress, through
  [gebruederheitz/wp-test-support](https://github.com/gebruederheitz/wp-test-support):
  the WordPress core from `composer.lock`, loaded in the test process on a
  temporary SQLite database through the SQLite integration plugin (a dev
  dependency from the [WP Packages](https://wp-packages.org) repository),
  with a fixture theme and plugin from `tests/Fixtures/`. It covers what the
  double can't: the admin menu, template rendering and theme overrides. No
  database server, DDEV or Docker is needed.

CI runs both suites on every supported PHP line, against the WordPress in
`composer.lock` and against the oldest WordPress version supported (see above).
The lock follows the latest WordPress release: Dependabot opens a pull request
for each one.
Deprecations fail the run only when our code raises them; those that
WordPress core raises within itself on newer PHP lines are ignored.


## Migration

### v3 to v4

#### 1. PHP 8.3 or newer

The package now requires a newer PHP version than v3 did; the constraint is the
`require.php` entry in `composer.json`. Projects running an older PHP can't
install v4: Composer keeps them on the latest v3 release. Upgrade PHP first,
then the package.

#### 2. WordPress 6.4 or newer

4.x declares its WordPress minimum for the first time: 6.4. Projects that
install WordPress through `johnpbloch/wordpress-core` or Roots' packages
(`roots/wordpress`, `roots/wordpress-no-content`, `roots/wordpress-full`) can't
install 4.x with an older core, because `composer.json` declares a `conflict`
for them. Update WordPress to 6.4 or later, or stay on 3.x.

#### 3. Override paths must be relative to the theme root

Override paths are relative to the theme root. If your theme returns an absolute
path from `getOverridePath()` (or passes one as `$overridePath` to the
constructor), most likely copied from the custom section example in earlier
versions of this README, the override was never found: the default template was
rendered and nothing indicated the problem. This is fixed in the documentation
only; the library behaves as before.

To migrate, make the path relative to the theme root:

```diff
protected function getOverridePath(): string
{
-    return get_theme_file_path('template-parts/meta/overrides/feature.php');
+    return 'template-parts/meta/overrides/feature.php';
}
```

Once the path is relative, **the override takes effect for the first time**, so
before deploying the theme, check that the override template still works with the
arguments it is now called with: `[$page, $section] = $args;` (the page template
receives `[$page]`), and compare it with the current default template. If you
would rather keep the default output, remove the override file or the
`getOverridePath()` method.

#### 4. Filtered sections and class names are checked

Values returned on the registration hooks are now validated; anything else
throws an `UnexpectedValueException` that names the hook:

- `ghwp_filter_sections_{slug}` may only return sections that implement
  `AdminPageSectionInterface` (as documented above). Before, any object with
  `getTitle()` and `render()` was rendered.
- `ghwp_filter_documented_shortcodes` and `ghwp_filter_documentation_sections`
  may only receive class-name strings. Other entries failed before as well, with
  a less helpful error.

Check the callbacks you added to these hooks, whether directly via
`add_filter()` or through `addSection()`, `ShortcodeDocumentation::register()`
and `DocumentationSection::register()`.

#### 5. The default templates escape their output

- Titles, shortcode and parameter names, icon names and examples are output as
  plain text, so HTML in them is displayed as text. Examples are displayed as
  code instead of being rendered.
- Shortcode and parameter descriptions and the content of generic sections
  still allow HTML, but are filtered through `wp_kses_post()`: scripts and other
  tags it doesn't allow are removed.
- The result of the `ghwp_filter_documentation_page_styles` filter is output as
  CSS, except that `</style` is written as `<\/style`, so it can't end the
  `<style>` element early. Anything but a string throws an
  `UnexpectedValueException` that names the hook.

Check whether you put HTML into titles or names on purpose, whether your styles
filter returns anything but CSS, and whether your descriptions use markup
beyond what `wp_kses_post()` allows. Themes that override the templates are not
affected, but should escape their output as well. An overridden page template
can output `$page->getPageStyles()` to get the filtered styles with the same
check, instead of calling `apply_filters()` itself.

### v2 to v3

We've removed the deprecated Doctrine\Annotations and replaced them with native
PHP attributes. If you were using the ShortcodeDocumentation annotation, you'll
need to change your code to use the attribute instead.
We've also added a new method for registering shortcode documentation that does
not require importing the trait.

```php
- use Gebruederheitz\Wordpress\AdminPage\Documentation\Annotations\ShortcodeDocumentation;
+ use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
- use Gebruederheitz\Wordpress\AdminPage\Documentation\Traits\withShortcodeDocumentation;

- /**
-  * @ShortcodeDocumentation(
-  *   shortcode="ghwp-my-shortcode", 
-  *   description="Renders a thing.",
-  *   parameters={
-  *       "id": "The post ID you wish to display."
-  *   },
-  *   examples={
-  *     "[ghwp-my-shortcode id=123 /]"
-  *   }
-  * )
-  */
+ #[ShortcodeDocumentation(
+   shortcode: "ghwp-my-shortcode",
+   description: "Renders a thing.",
+   parameters: [
+       "id" => "The post ID you wish to display."
+   ],
+   examples: [
+       "[ghwp-my-shortcode id=123 /]"
+   ]
+ )]
+
class MyShortcode {
-    use withShortcodeDocumentation;
    
    public function __construct() 
    {
-        $this->addDocumentation();
+        ShortcodeDocumentation::register($this);
        add_shortcode('ghwp-my-shortcode', [$this, 'renderShortcode'));
    }

```

If you wish to continue using the traits, they now use the more conventional 
PascalCase naming, so `withShortcodeDocumentation` is now `WithShortcodeDocumentation`:

```php
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
- use Gebruederheitz\Wordpress\AdminPage\Documentation\Traits\withShortcodeDocumentation;
+ use Gebruederheitz\Wordpress\AdminPage\Documentation\Traits\WithShortcodeDocumentation;

#[ShortcodeDocumentation(
  shortcode: "ghwp-my-shortcode",
  description: "Renders a thing.",
  parameters: [
      "id" => "The post ID you wish to display."
  ],
  examples: [
      "[ghwp-my-shortcode id=123 /]"
  ]
)]
class MyShortcode {
-    use withShortcodeDocumentation;
+    use WithShortcodeDocumentation;
    
    public function __construct() 
    {
        $this->addDocumentation();
        add_shortcode('ghwp-my-shortcode', [$this, 'renderShortcode'));
    }

```

### v1 to v2

 - The PSR-4 namespaces changed; so instead of using `Gebruederheitz\Wordpress\Documentation\DocumentationPage`
   you will need to use `Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationPage` etc.
 - `AdminPageSectionInterface` replaces `DocumentationSectionInterface`, `AbstractAdminPageSections`
   replaces `AbstractDocumentationSection`.
 - For a complete list of namespace and class name changes refer to the table below.
 - Sections do not extend `Singleton` anymore, so you will have to construct them
   like any regular class instead of calling `::getInstance()`.
 - The filter hook for documentation sections has changed from `ghwp_filter_documentation_sections`
   to `ghwp_filter_sections_ghwp-help`. You can not use `DocumentationPage::HOOK_SECTIONS`
   anymore; either use the literal hook name, get the name via `$documentationPageInstance->getSectionsHook()`,
   or (preferred) use `$documentationPageInstance->addSection(AdminPageSectionInterface`

| changed | v1 | v2 |
| --- | --- | --- |
| moved | Gebruederheitz\Wordpress\Documentation\DocumentationPage | Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationPage
| renamed | Gebruederheitz\Wordpress\Documentation\DocumentationSectionInterface | Gebruederheitz\Wordpress\AdminPage\AdminPageSectionInterface
| renamed, moved | Gebruederheitz\Wordpress\Documentation\Sections\AbstractDocumentationSection | Gebruederheitz\Wordpress\AdminPage\AbstractAdminPageSection
| moved | Gebruederheitz\Wordpress\Documentation\Sections\Shortcode | Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcode
| moved | Gebruederheitz\Wordpress\Documentation\Sections\Icons | Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons
| moved | Gebruederheitz\Wordpress\Documentation\Annotations\ShortcodeDocumentation | Gebruederheitz\Wordpress\AdminPage\Documentation\Annotations\ShortcodeDocumentation
| moved | Gebruederheitz\Wordpress\Documentation\Traits\withShortcodeDocumentation | Gebruederheitz\Wordpress\AdminPage\Documentation\Traits\withShortcodeDocumentation
| --> | Gebruederheitz\Wordpress\Documentation\Helper\AnnotationReader | Gebruederheitz\Wordpress\AdminPage\Helper\AnnotationReader
| new | -- | Gebruederheitz\Wordpress\AdminPage\AdminPage
