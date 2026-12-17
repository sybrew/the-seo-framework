---
description: "TSF readme format, release-note wording, public API names, and performance claims."
applyTo: "README.md, readme.txt"
---

# Documentation Rules

- Treat `readme.txt` as a WordPress.org plugin readme using WordPress readme syntax, not generic plain text or GitHub Markdown.
- Preserve the existing WordPress readme section markers and formatting conventions in `readme.txt`.
- Treat `readme.txt` changelog entries as TSF release notes, not as generic terse changelog bullets.
- Preserve the existing changelog house style in `readme.txt`: audience-segmented sections such as `For everyone` and `For developers`, narrative summaries for smaller releases, and titled release-note prose plus detailed logs for larger releases.
- Preserve the audience-section order in `readme.txt` changelogs: `For everyone`, then `For translators`, then `For developers`. Omit a section only when it genuinely has nothing to report.
- Treat the `For translators` section as largely standardized when present: keep it brief, formulaic, and limited to translation-file and sentence-update notes unless the release genuinely requires more.
- In `For everyone`, preserve this section order when those sections are present: `Upgraded`, `Added`, `Improved`, `Changed`, `Compatibility`, `Removed`, `Fixed`, `Notes`.
- For major releases, subsections inside `For everyone` may be user-defined, but keep them in alphabetical order.
- In the `Compatibility` section, use a nested list. Top-level items must be bolded as `**Theme: <name>:**` or `**Plugin: <name>:**`. Sub-items must detail the changes directly using standard bullets or ordered lists, without category labels like `Added:` or `Fixed:`.
- In `Fixed` sections, preserve the established prose pattern by usually starting items with `Resolved a <quantifier> issue` or `Resolved a <quantifier> regression`, followed by `where` or `causing` when describing the bug.
- In `For developers`, preserve this section order when those sections are present: `PHP API notes`, `JavaScript API notes`, `Option notes`, `Action notes`, `Filter notes`, then the general sections `Improved` and `Other`.
- Within the non-general developer sections, preserve this subsection order when those subsections are present: `Upgraded`, `Added`, `Improved`, `Changed`, `Deprecated`, `Removed`, `Fixed`, `Notes`.
- Preserve the existing nested list and indentation style in `readme.txt` changelogs, including bold category labels and indented follow-up bullets or numbered lists where the current format uses them.
- Each changelog category label requires a bold colon (`* **Added:**`). Leave audience headings unpunctuated.
- When copying content from code, such as docblocks, comments, or commit notes, into `readme.txt` or other user-facing docs, preserve the essence verbatim. Only minor prose tweaks for readability are allowed. Do not add details that are not present in the source.
- A symbol introduced in the unreleased version gets one changelog introduction. Do not add a later entry for edits made to it before release.
- When mentioning a public class method or property, use the fully qualified name, then the API accessor in parentheses. For example, `The_SEO_Framework\Admin\SEOBar\Builder::generate_bar()` (`tsf()->admin()->seobar()->generate_bar()`).
- In `PHP API notes`, copy each method's changes from its `@since` entry for the active release. For multiple changes, end the signature and accessor bullet with `:` and indent one numbered item per change in PHPDoc order.

## Release-note audience

- **For everyone** covers user-visible changes and general improvements, including performance.
- **For developers** covers public API additions and changes to caller requirements, output, or other observable behavior. Include conveniences and fixes on paths used only by developers. Keep implementation details and isolated method timings in PHPDoc.
- Also mention a fix for a developer path under **For everyone** when it affects users of a plugin with 10,000+ installs. If both sections apply, describe the practical effect for users and the technical detail for developers.

## Performance claims

- Use present tense for improvements. Pair each verified figure with a short explanation of what changes. Name the screen or operation in plain language. Omit PHP version numbers from release-note benchmark prose.
- Prefer full HTTP response timing on clean WordPress installs. Identify column rendering and isolated method timings separately. Use matched WordPress-only controls when estimating the time TSF adds. Use unprofiled native hosting for release timing claims and keep those results separate from Playground diagnostics.
- Revalidate on the actual release candidate before using figures from a different package or runtime. Keep raw results, test fixtures, reports, and private paths local. Give readers enough context to understand what a verified figure measures.
