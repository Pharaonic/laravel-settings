---
view: components.packages.package-hero
badges:
  - label: Laravel Package
    color: blue
  - label: "{package.latestVersionLabel}"
    color: green
  - label: "{package.license} License"
    color: purple
  - label: "{package.downloadsShort}+ downloads"
    color: blue
  - label: AI Ready · Laravel Boost
    color: violet
eyebrow: "{package.name}"
title: Settings that keep
highlight: their type
buttons:
  - label: View Full Documentation
    href: "{card.docsUrl}"
    style: primary
    icon: arrow-right
  - label: View on GitHub
    href: "{package.githubUrl}"
    style: ghost
    external: true
install: "{card.install}"
labels:
  copy: Copy
  copied: Copied!
---

{package.name} stores application settings for the whole application, a named scope, or any Eloquent model, through a real `Setting` model. Every setting keeps its type, reads fall back from branch to company to global only when you ask, and the cache is forgotten only after your transaction commits. It is AI ready: `php artisan boost:install` teaches your coding agent the whole package through Laravel Boost.
