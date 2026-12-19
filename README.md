# Beehive Platform Audit UI

Audit UI provides read-only audit history in the shared Beehive administration shell.

## Install and authorize

In a Laravel 13 host on PHP 8.5, install `vnrlabs/platform-audit-ui` through Composer. Its provider is discovered automatically. Run the host's usual `php artisan migrate` to create the Audit Database storage on its configured connection.

Enable the UI Shell administration menu with `ui-shell.admin.enabled`. Bind `AuditReadScope` to a host service that applies the current operator's tenant and resource predicates. Supply the validated neutral permission catalogue and grant `platform-audit-database.entry.read` through native Gate. Grant explicit publisher audit-read abilities for publisher access. With `platform-audit-database.entry.read-all`, historical publishers are visible within the same required resource scope.

Publish config with `php artisan vendor:publish --tag=platform-audit-ui-config`. The package defaults to the `admin/audit` prefix. The route group always includes `web` and `auth`. Configure `listing.per_page`, `listing.page_sizes`, `listing.columns` and `filters.options_limit` in the published file. The list uses native pagination and the application's timezone. Override package Blade views under `resources/views/vendor/platform-audit-ui` or customize the theme through UI Shell. Include the package's Blade directory in the host's Tailwind scan when building host CSS.

## Browser routes and filters

- `platform-audit-ui.history` accepts `package_name`, `action`, `subject_type`, `subject_id`, paired `actor_type` and `actor_id`, `request_id`, `correlation_id`, `operation_id`, `tenant_id`, `from`, `through`, `page` and `per_page`.
- Enter dates as `YYYY-MM-DD` in the host timezone. The selected end date includes the whole local day. Other fields match stored string values exactly.
- `platform-audit-ui.options` accepts the same filters and a `field` of `package_name`, `action`, `subject_type` or `actor_type`. Optional `search` is literal text up to 255 UTF-8 characters. The response contains an `options` array of stored values. The configured distinct option limit ranges from 1 to 100.
- `platform-audit-ui.entry` takes an entry UUID. Missing and out-of-scope entries both return 404 after authorization.

## Presentation and enrichment

Use `<x-platform-audit-ui::field-changes :changes="$changes" />` with an authorized `FieldChangeCollection` or `null`. Present sides of masked changes are rendered as redacted. An optional `labels` map can supply plain-text display labels keyed by stored field name.

Use `<x-platform-audit-ui::audit-reference role="subject" :type="$type" :identifier="$id" :current-label="$label" />` for an authorized stored reference. The supported roles are `actual_actor`, `effective_actor` and `subject`.

Hosts with an optional hook dispatcher can attach these filters:

| Hook | Argument | Values keyed by each supplied lookup key |
| --- | --- | --- |
| `platform-audit-ui.references.enrich` | `references` | Role, publisher, tenant, type and identifier |
| `platform-audit-ui.labels.enrich` | `keys` | Kind, publisher and stored key |

Each filter starts with an empty label map. Return an array of supplied lookup keys to plain-text labels. Authorize any domain lookup through its owning package and use the trusted hook context. Enrichment labels reflect current data. The UI preserves the stored value and falls back to it when enrichment is unavailable.

## History links and user details

Render a filtered link using the same exact keys as the history filter form:

```blade
<x-platform-audit-ui::audit-history-link :filters="[
    'package_name' => 'example/accounts',
    'subject_type' => 'account',
    'subject_id' => $accountId,
]" />
```

Use string filter values. Omit unused values. An optional `label` is escaped. The link uses the named history route and requires an authorized audit scope and access to the selected publisher. The history request checks access again.

The `platform-audit-ui.user_history` config defaults to an empty list. To enable optional links in the `user-management-ui.user.details.actions` slot, configure explicit mappings and make a hook dispatcher available in the host. The contribution uses the slot's trusted string `userId` as the subject ID:

```php
'user_history' => [
    [
        'publisher' => 'example/accounts',
        'subject_type' => 'account',
    ],
],
```

Set `publisher` to `null` only when you deliberately want to match the configured subject type across authorized publishers. Choose the subject type based on how your publishers record audit entries.

## Verify an independent host

Run the following from this package directory:

```sh
composer validate --strict --no-check-lock
composer --working-dir=tests/ci test
```

The test command installs a clean Laravel host with the required packages. It exercises the browser routes, scope and publisher grants, view and configuration overrides, and optional extension seams with contract fixtures. Actual optional package composition is tracked by [BRD-14].

## Standalone CI

Run `composer --working-dir=tests/ci test` with PHP 8.5, Git and Composer. The test fixture fetches the pinned standalone dependencies into a temporary directory. Development aliases exist only in the clean consumer fixture. See [migration provenance](MIGRATION_PROVENANCE.md) for the original source revision.
