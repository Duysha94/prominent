---
name: insecure-defaults
description: "Audits code for insecure default configuration: fallback secrets, default credentials, fail-open security switches, weak crypto, permissive access and debug leakage, tracing each candidate before reporting it. Use before a release, after adding a setting, key, token, option default or access check, or when asked whether the defaults are safe. Read-only."
allowed-tools: Read Grep Glob
---

# Insecure defaults

Adapted from Trail of Bits' `insecure-defaults` plugin (see `SOURCE.txt`). Read-only: report, do not fix.

## 1. Sweep

For each category read `references/<id>.md` (Report when / Skip when) and run the seed patterns in
`references/<id>.json`:

`fallback-secrets`, `default-credentials`, `fail-open-security`, `weak-crypto`, `permissive-access`,
`debug-features`.

The seeds are POSIX ERE and a floor, not the search: they know little PHP. Derive patterns for the
code in front of you as well. In WordPress: `get_option( $k, $default )`, `get_theme_mod()`,
`defined( 'X' ) ? X : 'literal'`, `apply_filters()` on a security decision, `permission_callback`,
`wp_ajax_nopriv_*`, `md5()` near tokens, `sslverify`, `WP_DEBUG` output.
A category where only the seeds were run is a coverage gap; say so.

## 2. Try to refute each candidate

Start from "refuted" and keep a finding only if the whole trace holds:

1. The file is reachable in production.
2. The insecure value is the one that runs. A lookup with a fallback counts; one that stops when the
   value is missing is safe. A hard-coded value cannot be refuted here.
3. The value really is insecure.
4. It reaches a security decision. Cite the line.
5. Note whether deployment always sets the value: that lowers severity, it does not refute.

## 3. Report

`file:line`, category, the trace, severity, the fix; then what was refuted and why, and the
coverage gaps. Never print a secret's value. No matches is not proof of absence.
