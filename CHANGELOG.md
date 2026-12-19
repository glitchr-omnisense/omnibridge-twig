# Changelog

## [2.0.1]

- `datetime`'s default pattern says the calendar year, `yyyy-MM-dd HH:mm:ss`: ICU's `YYYY` is the year of the ISO
  week, a year off in the last days of December and the first days of January (the 29th of December 2025 printed
  "2026").

## [2.0.0]

Every package of the ensemble takes its next major version. What this package is: the Twig side of omnibridge - `TwigViews`, the
contract `Views`/`ViewSources` (the host binds it under `Base\Contract\Views`; nothing names `TwigViews`) and
the extensions a host registers (`ContractExtension`, `AccessExtension`, `HelperExtension`, `FormThemeExtension`,
`MapExtension`). No site or bundle names `Omnibridge\Twig\`. Its code is 1.0.0's: the new major is
its requirement, omnisense/omnibridge `^2.0`.

## [1.0.0] - 2026-11-10

### Added

- **`FormThemeExtension`** and `templates/form/theme.html.twig` (plan "omnibase agnostic", step F5b): the generic form theme, `form()`,
  `form_start()`, `form_widget()`, `form_row()`, `form_label()`, `form_help()`, `form_errors()`, `form_rest()`, `form_end()` on a neutral
  form view (omnibase's `Base\Form\Definition\FormView`, any object with `$vars`, `$children` and `$rendered`), in omnibase's markup, for a
  host without Symfony Form. Registered by `FormThemeExtension::register($twig, $translations)`.
- **`TwigViews`**: omnisense/omnibridge's `Views` and `ViewSources` answered by Twig's `Environment`
  (given, or a closure asked when first needed) - render a template by its name, whether it exists, a
  file's path and contents (plan "omnibase agnostic", step F5a: omnibase's services render through
  `Views`, not Twig's environment). Needs omnisense/omnibridge 648a843 or later (`ViewSources`).

### Fixed

- `|str_shorten` (`HelperExtension::shorten()`) measures the text in characters (`mb_strlen`), as it
  cuts it (`mb_substr`): a multibyte text was cut short, and at the front or in the middle the cut
  started past its end (41 `é` to 10 at the front gave `[..]` alone).
- `MapExtension`'s docblock: under Laravel the buttons' routes are the application's (omnibridge/laravel
  routes the tile only); it named omnibridge/laravel's map cache routes.
- composer.json requires `ext-mbstring` and `ext-intl`, which HelperExtension uses (the text filters, `\Locale`, `\IntlDateFormatter`).
