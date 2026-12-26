---
title: Packages
description: Every rasuvaeff/* package on Packagist, searchable, with version, mutation gate and agent skill.
aside: false
---

<script setup>
import packages from './.vitepress/data/packages.json'

const skills = packages.filter((p) => p.skill && !p.frozen).length
</script>

# All packages

PHP 8.3+, SemVer, backward-compatibility checks, Testo tests (PHPUnit for one adapter) with mutation gates. Every package ships an `llms.txt`; {{ skills }} also ship an agent skill that the [llm/skills](https://github.com/roxblnfk/skills) Composer plugin installs. Versions, gates and skills are read from Packagist and the tagged sources when the site is built. Each entry first names the problem the package solves, for a business or for a developer. Every package has a manual page here; `man` marks the hand-written ones with examples.

<PackageCatalog />
