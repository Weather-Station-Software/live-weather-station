# CHANGELOG: blocking

Before each commit touching plugin code (not `changelog.txt`, `readme.*` or docs): check whether `changelog.txt` needs a line, and if so write it following the established format. If a notable change is made without `changelog.txt` reflecting it, say so before committing instead of committing silently.

## Hook at every commit

1. Find the version being worked on: branch `release/4.0.0` means the top section `#4.0.0 / not released yet` of `changelog.txt`. Never create a new section for a commit that does not start a new version cycle.
2. Compare the diff to that section: does the change deserve a line (new, or an edit of an existing line covering the same work), or is it too minor/internal (comment typo, refactoring with no visible effect)?
3. If yes, add it. One line = one change, never merge two distinct changes in one line.
4. If unsure, ask before committing.

## File format

- Sections are `#X.Y.Z / <month> <day>th, <year>`, newest first. The version in progress is dated `not released yet` until it is tagged.
- Lines start with `* ` and a category: `New:`, `Improvement:`, `Changed:`, `Removed:`, `Bug fix:`, `Security:`. A full sentence, no bug description alone: say what works now.
- From 4.0.0, the lines of a section are grouped by theme under `#### ` headings: add a line to the matching theme, never above the first heading. A change which asks something of the user goes to `Before you update`.
- Technical detail (file, function) is fine at the end of a line when useful to a contributor, but the line must stay readable for a non-developer.

## readme.txt

- `changelog.txt` is the only source. The `== Changelog ==` section of `readme.txt` (the Changelog tab on WordPress.org, cut after 5,000 words) is written by `.github/scripts/readme-changelog.sh`: run it after changing `changelog.txt` and commit the result, the CI checks it. Never edit that section by hand.
- `== Upgrade Notice ==` is written by hand, once per version: in a few sentences, what the version asks of the user (the `Before you update` lines). WordPress shows it on the update screen.
