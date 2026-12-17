---
description: "TSF PHP and WordPress rules for namespaces, SQL, templates, and PHPDoc."
applyTo: "**/*.php"
---

## Repository-Specific Rules

- `inc\classes\front` classes should never be used/imported for admin-facing classes or views. Likewise, `inc\classes\admin` classes should never be used/imported for front-facing classes or views. If either happens, we may need to introduce a helper function that serves both the front and admin sides.
- New feature checkboxes require positive keys and labels so checked (`1`) means enabled. Use `enable_`/“Enable” for TSF switches and `allow_`/“Allow” for features WordPress enables by default (`allow_random_redirects`, `Allow random content redirects?`).

# PHP and WordPress Rules

- Write PHP attributes inline on the symbol they annotate, for example `function foo( #[\SensitiveParameter] $x )`. If the attribute plus that symbol would exceed 80 visual columns (tab = 4), put the attribute on the line above. If the attribute itself exceeds 80, wrap its arguments like a function call.
- Avoid functions `wp_sprintf`, except with `%l` lists, `wp_json_encode`, and `status_header`.
- Never add hooks in class constructs.
- File-scope `add_filter()` calls in `inc/compat/` require named callbacks with PHPDoc explaining their purpose.
- In `add_filter()` and `add_action()`, write each argument on a new line when implementing anonymous functions.
- For new `add_action()` and `add_filter()` calls, pass `0` as the fourth argument (`$accepted_args`) when the callback needs no hook arguments.
- Do not mark anonymous functions or arrow functions `static` except in instance methods. `static` only prevents binding `$this`.
- Do not create `validate_callbacks` for REST routes. Validate and sanitize parameters directly in the route callback.
- Keep gettext calls with only string literal arguments on one line, for example `\__( 'A post type archive already uses this term URL.', 'autodescription' )`.
- Use short array syntax.
- Always delimit regular expressions with `/`. Escape slashes in the pattern. Do not use `#` or other preg delimiters.
- Add trailing commas on multiline array items and function calls. Do not add them on function, method, closure, or `fn()` parameter lists, closure `use (` lists, or control-structure conditions (PHP 8.0).
- A one-line list of plain strings longer than 120 visual columns (tab = 4) requires one string per line. Sort that list by byte order unless position changes behavior, such as the search array of `str_replace`. A one-line list of at most 120 visual columns stays as written.
- Never use strict typing unless required.
- Short Echo Tags, HereDoc, and NowDoc are permitted.
- Use `(s|v)printf` for complex strings when variables still need to be escaped.
- Align array key/value separators with spaces before the separator. This overrides the global array alignment rule.
- Do not pad array access strings with spaces.
- Avoid output buffering.
- You may use `str_starts_with`, `str_ends_with`, and `str_contains`; WordPress provides these.
- Refrain from colon syntax for conditionals and loops.
- Every `foreach` requires a short `//` comment of intent immediately above it, unless its body has fewer than 3 lines and is a plain copy, filter, or call.
- You may use logical operators like `and`, `or`, and `xor`, but not in conditional expressions.
- Use `??` (or `??=`) when the coalesced value is assigned or returned. The miss value must be `null`.
- Use `?:` when any empty value is a miss and a string of `0` is not a valid keep.
- Use `or` / `and` for statement-level short-circuit, for example `isset( $x ) or $x = ...` or `get_cache() or set_cache()`. Do not use `??` as a statement.
- Pass-through wrappers stay on the opener line; the inner call whose arguments exceed 40 characters starts on the next line. After the coalesce or ternary break, a remaining single nested call may stay compact, for example `?? Query\Cache::memo( self::is_menu_page( Admin\Menu::get_page_hook_name() ) )`.
- Keep a coalesce of two wrappers on one line when the right-hand call is a single-argument pass-through, for example `memo() ?? memo( array_values(`.
- A single-property array that is the only argument stays on the opener, for example `get_post_types( [ 'public' => true ] )`. That is not the multi-argument wrap trigger. If the only argument is a multi-property array, keep `fn( [` and wrap the properties.
- Wrap a Boolean `&&` / `||` function argument so phpcs treats it as one argument.
- Inside a function, isolate a required in-body docblock from sibling statements: a blank line before the docblock and a blank line after the statement it documents. Keep the docblock glued to that expression. Consecutive documented units share one blank between them. The function-opening blank already counts as the before-blank. Do not add a blank before `}`. This is for WordPress hook documentation on sibling `do_action`, `apply_filters`, `do_action_ref_array`, `apply_filters_ref_array`, `do_action_deprecated`, and `apply_filters_deprecated`. Glue the docblock to that call. An `if` or `return` may carry the doc when that hook is the entire condition or the returned expression. If the hook is an operand of a compound `if`, keep that one `if` (cheap tests first so the hook still short-circuits). Put the doc immediately above the call, grouping the call in parentheses when `!` or a line-start `&&` / `||` would otherwise sit between the doc and the call. Do not split the `if` into extra guards to isolate the doc. It is not for undocumented hook calls. It is not for a hook doc that annotates a function argument: glue that docblock to that argument; argument wrap already isolates it. It is not for `/* translators: */`, which stays immediately above the gettext call, including when that string is an argument. It is not for other interior `/**` (closure parameter docs, explanatory comments).
- When outside global namespace:
	1. Namespace-escape only these native PHP functions: `strlen`, `is_null`, `is_bool`, `is_long`, `is_int`, `is_integer`, `is_float`, `is_double`, `is_string`, `is_array`, `is_object`, `is_resource`, `is_scalar`, `boolval`, `intval`, `floatval`, `doubleval`, `strval`, `defined`, `chr`, `ord`, `call_user_func_array`, `call_user_func`, `in_array`, `count`, `sizeof`, `get_class`, `get_called_class`, `gettype`, `func_num_args`, `func_get_args`, `array_slice`, `array_key_exists`, `sprintf`, `constant`, `function_exists`, `is_callable`, `extension_loaded`, `dirname`, `define`.
	2. Do not namespace-escape any other native PHP functions.
	3. Put imported non-native PHP symbols above the copyright header, below the direct-access guard, in this order: constants, functions, classes.
	4. Namespace-escape imported non-native PHP function calls that resolve outside the current namespace.
	5. Namespace-escape constants that are not imported.
	6. When importing multiple symbols from the same namespace, use a single import statement with a comma-separated list and each item on a new line. A single symbol stays on one line: `use The_SEO_Framework\Data;` Do not wrap a lone name in `{ }`.
	7. Mix depths in one group unless two or more symbols share the same parent namespace. Then split that parent into its own group: `use The_SEO_Framework\{ Data, Helper\Format, Helper\Query };` becomes `use The_SEO_Framework\Data;` and `use The_SEO_Framework\Helper\{ Format, Query };`. A lone nested name stays mixed: `use The_SEO_Framework\{ Data, Helper\Query };`.
	8. Within each group (constants, functions, classes), sort imported identifiers alphabetically (case-sensitive `strcmp`). `API` before `Admin`.
	9. Call the imported name. A unique leaf requires `HTML::` and requires `Format\HTML` as a brace-group item, not its own `use` line: `use The_SEO_Framework\Helper\{ Format\HTML, Query };`. Import a parent when you call that parent, or when the leaf name is already used (`Format\HTML::`, `Data\Plugin::`, `Query\Utils::`). Same-namespace siblings stay unqualified. Use the names in the code, not these pattern names.
	10. Do not namespace-escape calls to functions defined in the current namespace unless phpcs.xml already requires an exception.
- For SQL queries over 80 characters:
	1. Put every clause on a new line.
	2. If a clause exceeds 60 characters, put each logical operator on a new line, put each predicate on a new line, keep aliases on the same line as the column unless they contain an operator or exceed 60 characters, put expressions on new lines, and indent every new line by one tab.
	3. Put operators at the start of new lines.
- When mixing PHP and HTML, indent HTML to match the PHP block scope.
- Close PHP tags on a new line after an opening brace.
- Reopen PHP tags on their own line before the closing brace.
- Use double quotes for HTML attribute values.
- Do not self-close void elements.
- Do not use quote marks on literal string attribute values unless necessary.

## PHPDoc

- Every `@internal` tag requires the reason on the same line.
- Keep implementation details and isolated helper measurements in the relevant PHPDoc. Omit PHP version numbers from benchmark prose.
- For docblock-only PHP edits, run PHP lint and compare executable tokens before and after the edit.
