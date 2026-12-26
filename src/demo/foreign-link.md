---
title: "A user's link leads inside your network"
description: "A user sent a link to an avatar and the server followed it to its own secrets. Real PHP in your browser shows how to stop that."
outline: false
---

# A user's link leads inside your network

The site lets people set an avatar by link and downloads the picture itself. An attacker sends addresses that look ordinary but lead to the company's internal machines. Will the site let them through?

<ProblemDemo id="foreign-link" />

## What it means for a business

A server sees what is hidden from outside: internal systems, databases and, in a cloud, the address that holds access keys. If the server follows any link it is given, a stranger can reach them through it. Everything that downloads by link is exposed: avatars, link previews, file imports, partner notifications.

The usual check looks at the text of the link, which says nothing about where it leads. pinned-http-client first finds the real address, refuses internal ones, and connects to exactly the address it checked.

## What pinned-http-client does not promise

It checks where a request goes, not what comes back: a downloaded file still has to be checked. And it protects only the requests that go through it.

## How the experiment works

When you press the button, the browser loads PHP once (7.7 MB) and runs the code of [pinned-http-client](/packages/pinned-http-client). Site addresses come from a table inside the experiment, not from the internet. The usual check on the left was written for comparison: it prints where the request would go and connects nowhere. On the right is the real client, which refuses before connecting.
