---
title: "The partner does not answer: why your site is slow"
description: "The delivery service stopped answering and every visitor waits. Real PHP in your browser shows how to avoid it."
outline: false
---

# The partner is down, and your site is slow

The site asks a partner for the delivery price. The partner broke, and every request to it hangs for three seconds. A hundred visitors came in the meantime. How many of them waited?

<ProblemDemo id="partner-down" />

## What it means for a business

Somebody else's failure becomes yours: the page is slow and people leave. Under heavy traffic it gets worse: every server process is busy waiting, and even pages that do not need the partner stop opening.

With circuit-breaker the site stops asking after three failures in a row and shows the usual price at once. Once a minute one visitor checks whether the partner is back. As soon as it answers, everything returns to normal by itself.

## What circuit-breaker does not promise

It does not repair the partner and does not invent an answer. What to show instead is your decision: the usual price, the last known one, or “we will call you”. The first visitors, and those who do the checking, still wait.

## How the experiment works

When you press the button, the browser loads PHP once (7.7 MB) and runs the code of [circuit-breaker](/packages/circuit-breaker). The partner is a stand-in that never answers. A visitor comes every five seconds, but the experiment moves the clock itself, so you do not have to wait: it counts how many times someone would have waited and multiplies by three seconds. Nothing is sent to a server.
