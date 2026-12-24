The add-on publishes a GitHub release for each version, and Composer installs a version from its tag. The shared `cutting-releases` rule in `.claude/rules/` says when a release is cut, and the `writing-release-notes` skill says how the notes are written.

**Before a release:** read these pages against the release's code, rewrite any it leaves wrong, and set the footer's `Written against` line to the new version, in a change merged before the tag. The footer is the only place the version is written.

## Steps

1. Merge the wiki change, then confirm the `CI` run of the commit to tag, on `main`, finished with success. A run cancelled by a later push does not count.
2. Tag that commit with the version (`v0.2.0`) and push the tag.
3. Publish a GitHub release for the tag, with the title and notes the `writing-release-notes` skill describes. It is a full release, not a pre-release.
4. `publish-wiki.yml` runs on the published release: it checks the footer against the release and that no page holds template text, then publishes `docs/wiki/` to the wiki. A footer whose major.minor is older than the release, or that names a version no release carries, fails the run (a patch release needs no new footer), and the wiki stays as it was until a fix is merged and the workflow is run by hand from the Actions tab.

**Note:** a version is a minor release (`0.x.0`) when it adds a feature or changes structure, and a patch release (`0.x.y`) when it only refines. Listing the package on Packagist and the Statamic Marketplace is a separate step, in the repository's [submission checklist](https://github.com/UAMS-Web/aether-infographic/blob/main/docs/SUBMISSION.md).

## Reference

- [Project](Project.md#editing-these-pages): how these pages are edited and published.
