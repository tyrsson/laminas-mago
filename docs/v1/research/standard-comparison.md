# Standard comparison reports

`tools/standard-compare/compare.php` builds a reviewable HTML comparison between a Mago run and
the current Laminas coding standard.

The working tree of the target repository is treated as the after-Mago state. The `--before-ref`
ref is checked out into a temporary worktree for the before-Mago PHPCS run.

"Before Mago" and "After Mago" describe Git tree states scanned by PHPCS. No Mago baseline file or
PHPCS suppression is involved.

## Usage

```powershell
php tools/standard-compare/compare.php `
    --workspace C:\path\to\laminas-component `
    --before-ref 3.22.x `
    --output C:\path\to\report.html
```

Options:

| Option | Default | Purpose |
| --- | --- | --- |
| `--workspace` | Current directory | Target repository with the after-Mago working tree. |
| `--before-ref` | `HEAD` | Git ref used for the before-Mago PHPCS run and diff. |
| `--config` | `mago.toml` in this repository | Mago config shown in report metadata. |
| `--standard` | `phpcs.xml`, then `phpcs.xml.dist` in the workspace | PHPCS standard for both runs. |
| `--phpcs` | `<workspace>/vendor/bin/phpcs` | PHPCS entry point. |
| `--paths` | `src,test` | Comma-separated paths to scan and diff. |
| `--matrix` | `docs/v1/research/rule-matrix.md` in this repository | Rule matrix used for classification. |
| `--output` | `standard-comparison.html` in the current directory | HTML report path. |

## Report sections

- **Summary cards**: findings reported by PHPCS before and after Mago, files reported by PHPCS,
  noise-only files, signal hunks, total diff churn and whitespace-only churn.
- **Reported by PHPCS, by rule**: each rule still reported after the Mago run, its count, mapped
  Mago equivalent and matrix status from `rule-matrix.md`, and expandable locations.
- **Changed files**: per-file findings, signal hunks, collapsed noise hunks, substantive churn and
  whitespace-only churn.
- **Signal diff by file**: only diff hunks whose new-side lines overlap a remaining PHPCS finding,
  with finding markers on the affected lines. All other hunks are omitted from this section.
- **Collapsed noise**: changed files with no remaining standard findings.

## Measurements

- PHPCS findings come from the component standard ruleset on the commit before Mago and on the
  working tree after Mago.
- Diff churn comes from `git diff` between `--before-ref` and the working tree.
- Whitespace-only churn is estimated by comparing total numstat churn with
  `git diff --ignore-all-space --numstat`.
- Signal hunks are diff hunks that touch at least one after-Mago PHPCS finding line. Noise hunks are
  all other hunks.
- Rule categories come from the mapped rule matrix row: `formatter`, `extension`, `analyzer`,
  `gap`, `mago`, or `unmapped`.
