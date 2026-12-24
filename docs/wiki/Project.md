Where the add-on is developed, why it is the way it is, and how to report a problem. The add-on was started from `UAMS-Web/statamic-addon-template` on Dec. 23, 2026, and its rules for numbers, dates and the source line are ported from the WordPress Infographic block, `UAMS-Web/uamswp-infographic`.

- [Report a problem](https://github.com/UAMS-Web/aether-infographic/issues): an issue in the repository, with what happened and what you expected.
- [Releases](https://github.com/UAMS-Web/aether-infographic/releases): each version and what changed in it.
- [Contributing](https://github.com/UAMS-Web/aether-infographic/blob/main/CONTRIBUTING.md): the path from an issue to a merged pull request.
- [Decision log](https://github.com/UAMS-Web/aether-infographic/blob/main/docs/DECISIONS.md): the decisions that have closed, with their reasons and the alternatives rejected. Read it before reopening a settled choice.
- [Development guide](https://github.com/UAMS-Web/aether-infographic/blob/main/docs/DEVELOPMENT.md): the host the add-on is exercised in, the browser check, and the commands to run.
- [Repository](https://github.com/UAMS-Web/aether-infographic): the code, and `docs/wiki/`, where these pages are edited.

## Editing these pages

The pages live in `docs/wiki/` and are published to this wiki by the **Publish wiki** workflow (`.github/workflows/publish-wiki.yml`) each time a release is published, and by hand from the repository's Actions tab. Before it publishes, it checks that the footer is not behind the release and that no page still holds template text; a failed check leaves the wiki as it was. Each run replaces the whole wiki with the folder, so a page edited in the browser is overwritten by the next run.

- Keep the folder flat: page names are unique across the wiki, and pages in a subfolder are not rewritten.
- Link between pages with relative links that carry the extension (`[Troubleshooting](Troubleshooting.md)`); the publish turns them into wiki links.
- Link a file elsewhere in the repository, an issue or a pull request with its full URL.
- Keep Home, the sidebar and the footer listing the same pages under the same labels.
- `tests/Unit/BlockFieldsetTest.php` reads [Block settings](Block-settings.md) and fails when a field handle in the fieldset is missing from its **Block fields** table.
