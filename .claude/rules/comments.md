# Comments: blocking

A comment is there for the person who reads the code. It says what the code cannot say.

## Write

- The reason: a constraint, an external limit, a security choice, a trap. History only when it explains the code of today (`BloomSky stopped its service in 2022: ...`).
- In English, one short sentence, true for the code next to it. Change the code, check the comment.
- `@param`, `@return` and `@since` in docblocks. A description only if it adds something to the name of the function.
- `@since` gives a released version, or the one being prepared. 3.8.15 and 3.9.0 were never released: use 4.0.0.

## Never write

- What the next line or the name of the function already says.
- `@author`, `@license`, `@package`: they are in `live-weather-station.php`. The credits of code copied from another project stay.
- Commented-out code: git keeps it. Removing existing dead code needs the agreement of the maintainer first, list in hand.
- `TODO` or `@fixme`: open an issue.

## `phpcs:ignore`

- Only for an alert that phpcs really raises, on the line of the alert or on the line just above it (nothing in between), with the exact sniff and a reason after ` -- `.
- The same case has the same sentence everywhere:
  - `template variables are local.`
  - `Guard::js() returns a safe JS literal.`
  - `InlineHelp returns a fixed help link.`
  - `output_iconic_value() validates its color and class.`
  - `the Forms trait escapes the control.`
  - `custom plugin table, values bound by prepare().` (or `values escaped by sql_literal()`, `no external value`, `schema statement without value`; add `, result cached by Cache` when it is)
- Any other case gets its own reason.
