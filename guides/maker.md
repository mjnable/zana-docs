# Maker

`mj-zana/maker` generates code that follows the module layout: modules,
features (commands and queries with handlers), entities and controllers. It
writes plain code you own, and wires it into the module class, so a
generated module works straight away.

```
composer require --dev mj-zana/maker
```

## Setup

- **Namespace:** generated classes use `Modules\<Module>` under
  `modules/<Module>/`, so map `"Modules\\": "modules/"` in `composer.json`.
- **Registration:** maker is a dev dependency, so register its provider
  only where it is installed, e.g. in `bin/zana`:

  ```php
  if (class_exists(\Zana\Maker\MakerServiceProvider::class)) {
      $builder->withProviders(\Zana\Maker\MakerServiceProvider::class);
  }
  ```

- **Environment:** run the generators with `APP_ENV=development`. Every
  `make:*` command changes the registrations, and in production a compiled
  container that no longer matches is an error.

## Generating a module

```
php bin/zana make:module Clinics
php bin/zana make:entity Clinics Clinic
php bin/zana make:feature Clinics OpenClinic             # --query for a query
php bin/zana make:controller Clinics Clinics             # routed at /api/clinics
```

The same steps through the `Generator`, as the commands use it:

<!-- example: examples/guides/maker.php#generate -->
```php
// The make:* commands do this; here the Generator is used directly.
// A plan is a snapshot of the files: write each plan before making the next one.
$generator = new Generator($base);
$steps = [
    'make:module Clinics' => static fn (): array => $generator->planModule('Clinics'),
    'make:entity Clinics Clinic' => static fn (): array => $generator->planEntity('Clinics', 'Clinic'),
    'make:feature Clinics OpenClinic' => static fn (): array => $generator->planFeature('Clinics', 'OpenClinic'),
    'make:controller Clinics Clinics' => static fn (): array => $generator->planController('Clinics', 'Clinics'),
];
foreach ($steps as $command => $plan) {
    $files = $plan();
    $generator->write($files);
    echo $command, "\n";
    foreach (array_filter($files, static fn (GeneratedFile $f): bool => !str_ends_with($f->relativePath, '.gitkeep')) as $file) {
        echo '  ', $file->update ? 'updated ' : 'created ', $file->relativePath, "\n";
    }
}
```

The module class now registers the handler and the controller, maps the
handler, and loads the controller's routes:

<!-- example: examples/guides/maker.php#wiring -->
```php
$module = (string) file_get_contents("{$base}/modules/Clinics/ClinicsModule.php");
foreach (explode("\n", $module) as $line) {
    if (str_starts_with(ltrim($line), '$')) {     // the lines maker added to register() and boot()
        echo trim($line), "\n";
    }
}
```

<!-- example: examples/guides/maker.out -->
```text
make:module Clinics
  created modules/Clinics/ClinicsModule.php
  updated config/modules.php
make:entity Clinics Clinic
  created modules/Clinics/Domain/Clinic.php
  created modules/Clinics/Domain/ClinicId.php
  created modules/Clinics/Domain/ClinicRepositoryInterface.php
make:feature Clinics OpenClinic
  created modules/Clinics/Application/Features/OpenClinic/OpenClinicCommand.php
  created modules/Clinics/Application/Features/OpenClinic/OpenClinicHandler.php
  created modules/Clinics/Tests/Application/OpenClinicHandlerTest.php
  updated modules/Clinics/ClinicsModule.php
make:controller Clinics Clinics
  created modules/Clinics/Presentation/Api/ClinicsController.php
  updated modules/Clinics/ClinicsModule.php
$services->scoped(\Modules\Clinics\Application\Features\OpenClinic\OpenClinicHandler::class);
$services->transient(\Modules\Clinics\Presentation\Api\ClinicsController::class);
$container->get(\Zana\Mediator\HandlerMap::class)->register(\Modules\Clinics\Application\Features\OpenClinic\OpenClinicHandler::class);
$container->get(\Zana\Routing\Router::class)->loadAttributes(\Modules\Clinics\Presentation\Api\ClinicsController::class);
```

## Rules worth knowing

- **Wiring markers:** `make:module` writes the markers
  `// zana:maker services` and `// zana:maker boot`, and the generators add
  lines above them. Keep the marker lines.
- **Generating twice wires once.**
- **Hand-written modules** without markers are not edited. The command
  prints the lines to add instead.
- **Existing files are never replaced.** The command lists them and writes
  nothing. Add `--force` to replace them, or `--dry-run` to see the plan.
- **`config/modules.php`:** `make:module` adds the module and keeps the
  file's comments. The file must only return a list of `::class` entries.
- **Stubs:** override any of them with `<project>/stubs/<name>.stub`. An
  unknown `{{ placeholder }}` is an error.
- **Using the `Generator` directly:** a plan is a snapshot of the files.
  Write each plan before making the next, or a later plan can overwrite an
  earlier plan's changes to the module class.

## New in 2.2: websites

- `make:module Blog --web` creates a module with an HTML controller and a
  template instead of an API controller.
- `make:controller Blog Archive --web` adds an HTML controller and its
  template to a module.
- `make:page Site About` adds a localised page: its routes in every locale
  of `translation.locales`, its page metadata, and its template.
- `make:crud Blog Post --translatable` generates a complete back office for
  a content type: a list, a form per locale, draft → published → archived,
  delete after confirming, and a signed preview link, styled from the design
  tokens of the [UI/UX standard](../standards/ui-ux.md) (2.42). See
  [a back office](../cookbook/back-office.md).

The generated code is tested end to end by the maker package: it runs with
no hand edits.

## New in 2.7: instructions for AI coding agents

`make:agents` writes `AGENTS.md`, the rules and workflow of a Zana
application for AI coding agents, linked to the documentation of the
installed Zana version, plus `CLAUDE.md` and
`.github/copilot-instructions.md`, which point to it. Run it again with
`--force` after upgrading Zana. See
[working with AI coding agents](../ai-agents.md). Since 2.42 it also points
agents to the [UI/UX standard](../standards/ui-ux.md) of the version.

## New in 2.8: whole use cases

| Command | Writes |
|---|---|
| `make:feature <Module> <Feature> --field=title:string --field=pages:?int` | The command (or, with `--query`, the query) with typed fields; a required text must not be blank |
| `make:feature … --http` | Also its API action and route (`POST /api/<module>/<feature>`, `GET` for a query), the module's `ApiInput`, and an HTTP test |
| `make:value-object <Module> <Name> [--type=string\|int\|float]` | A value object with an example rule, and its test |
| `make:repository <Module> <Entity>` | The entity's database repository, with optimistic versions, its migration (a Doctrine class since 2.38, see [migrations](database.md#migrations-that-packages-write)) and its registration |

Field types are `string`, `int`, `float` and `bool`, and `?type` makes a
field optional. The generated tests pass as generated, except the handler
tests, which are marked incomplete until you write the handler. Every
`make:` command also takes `--format=json`, which lists the files, the
lines registered in the module and the manual steps (`zana.make/1`).
The [walkthrough](../ai-agents.md#a-walkthrough-a-library-api-28) builds
a small API with them, step by step.

## New in 2.11: plans

`make:plan <file.json>` generates a module, its entities, value objects,
repositories and features from one file (`"schema": "zana.plan/1"`), by
running the same `make:` commands in order. It works in a temporary copy
first, so nothing is written unless every step succeeds; `--dry-run` and
`--format=json` show the files and the equivalent commands. The
[walkthrough](../ai-agents.md#a-walkthrough-a-library-api-28) shows a plan
next to its commands.

With the maker installed, `check` also warns when `AGENTS.md` is missing
or names another Zana version (`agents.instructions`), and `make:agents`
writes the commands with your console script, e.g. `php bin/zana`.

## New in 2.21: generated routes say who may reach them

Generated code passes the security rules of `check`
([security](security.md#new-in-221-every-route-says-who-may-reach-it)) as it is:

| Command | The route it writes |
|---|---|
| `make:page`, `make:controller --web` | `#[PublicRoute(reason: …)]`: a page of the public website |
| `make:controller`, `make:feature --http` | `#[RequiresAuthentication]`, with `AuthorizationMiddleware` on the route |
| `make:crud` | the back office needs its permission, as before; the preview link is public, its signed token being the access |

```
php bin/console make:feature Shop ListProducts --query --http --public="The public catalogue"
```

- **`--public="reason"`** makes an API route public; in a plan, a feature
  takes `"public": "The public catalogue"`. An empty reason is refused.
- **A protected route needs mj-zana/security.** Without it, the command
  refuses and says to install it or pass `--public`. When `src/Bootstrap.php`
  does not register `SecurityServiceProvider`, the command lists that as a
  step to do by hand.
- **The generated API test** of a protected action proves that an anonymous
  request gets 401. How to sign a user in belongs to your application, so the
  request of a signed-in user is an incomplete test, with the request in a
  comment: sign a user in (for example with `->withToken($token)`) and
  complete it.
- To make a generated route require a permission, replace
  `#[RequiresAuthentication]` with `#[RequiresPermission('…')]`.

Reference: the [maker README](https://github.com/mjnable/zana-maker).
