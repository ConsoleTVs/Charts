---
title: "Security policy"
description: "Which versions receive security fixes and how to report a vulnerability in the Charts package."
editUrl: https://github.com/ConsoleTVs/Charts/edit/main/SECURITY.md
sidebar:
  order: 3
---

<!-- Generated from SECURITY.md (main branch) by scripts/generate.mjs. Edit that file, not this one. -->
## Supported versions

| Version | Supported          |
| ------- | ------------------ |
| 8.x     | Yes |
| 6.x     | Yes (security and bug fixes only) |
| < 6.9   | No                |

8.x requires PHP 8.3+ and Laravel 12 or 13. 6.9.1 and later 6.x releases require PHP 8.2+ and Laravel 11, 12 or 13.
Projects on older PHP or Laravel versions can keep using 6.9.0, which receives no further fixes.

## Reporting a vulnerability

Please do not open a public issue for security problems. Report them privately through GitHub:
go to the repository's **Security** tab and choose **Report a vulnerability**
(https://github.com/ConsoleTVs/Charts/security/advisories/new).

Include the affected version, a description of the issue and, if possible, a minimal chart definition that reproduces it.
You will get a response as soon as possible, and fixes are released together with a published advisory.
