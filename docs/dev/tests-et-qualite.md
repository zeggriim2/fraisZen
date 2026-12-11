# Tests et qualité

## Tests et qualité

### Tests

- `task test` lance les tests unitaires Pest dans `tests/Unit/` avec `APP_ENV=test`.
- `task test-browser` lance les tests navigateur dans `tests/Browser/`.

### Analyse qualité

`task analyse` agrège :

- PHP CS Fixer en dry-run ;
- PHPStan ;
- Psalm ;
- TypeScript `vue-tsc --noEmit` ;
- Hadolint sur le `Dockerfile` ;
- Actionlint sur les workflows GitHub Actions.

