# Security Policy

## Supported Versions

| Version | Supported |
|---------|-----------|
| Latest (`main`) | ✅ |

## Reporting a Vulnerability

If you discover a security vulnerability in **PHP WebUI**, please **do not** open a public GitHub issue.

Instead, report it privately by emailing the maintainer or opening a [GitHub Security Advisory](https://docs.github.com/en/code-security/security-advisories/guidance-on-reporting-and-writing/privately-reporting-a-security-vulnerability).

Please include:

- A description of the vulnerability and its potential impact.
- Steps to reproduce or a proof-of-concept (if safe to share).
- Any suggested fix or mitigation.

We aim to acknowledge reports within **48 hours** and release a patch within **7 days** for critical issues.

## Scope

The following are **in scope**:

- XSS via Markdown, BBCode, or code blocks
- SQL injection through PDO
- CSRF bypass
- Authentication or session vulnerabilities
- API key exposure
- SSRF via provider URLs

The following are **out of scope**:

- Vulnerabilities in third-party libraries (report to upstream)
- Issues requiring physical access to the server
- Self-DoS or resource exhaustion on self-hosted instances

Thank you for helping keep PHP WebUI secure! 🔒
