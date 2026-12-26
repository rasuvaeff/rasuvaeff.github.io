---
title: Пакеты
description: "Все пакеты rasuvaeff/* на Packagist с поиском, версией, мутационным порогом и навыком для агента."
aside: false
---

<script setup>
import packages from '../.vitepress/data/packages.json'

const skills = packages.filter((p) => p.skill && !p.frozen).length
</script>

# Все пакеты

PHP 8.3+, SemVer, проверки обратной совместимости, тесты на Testo (у одного адаптера на PHPUnit) с мутационными порогами. В каждом пакете есть `llms.txt`; в {{ skills }} ещё и навык для агента, который ставит Composer-плагин [llm/skills](https://github.com/roxblnfk/skills). Версии, пороги и навыки берутся с Packagist и из тегированных исходников при сборке сайта. У каждого пакета здесь есть man-страница; `man` отмечает написанные вручную, с примерами. У каждого пакета сначала названа проблема, которую он решает: бизнеса или разработчика. Ниже мелким шрифтом его описание из `composer.json`, на английском.

<PackageCatalog />
