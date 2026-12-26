---
title: "Case study: moving a live site with twenty years of history and losing nothing"
description: "How the CSKA.IN fan community moved from an old CodeIgniter to Yii3: checked data, unchanged numbers and addresses, releases without downtime."
outline: [2, 3]
---

# Moving a live site with twenty years of history and losing nothing

[CSKA.IN](https://cska.in) has been online since 2003. It is a fan community: matches, statistics, a guestbook, private messages. I moved it from an old CodeIgniter to Yii3 and PHP 8.5. Three weeks passed between the first commit and the launch, and I wrote the code together with an AI agent.

| Moved | How much |
|---|---|
| Guestbook messages | 474,000 |
| Private messages | 16,600 |
| Matches | 7,668 of 7,675 |
| Players | 1,828 |

## What was at risk

People forgive a new design, but not missing history. There were three risks:

- **Losing or distorting data.** The old database had zero dates, duplicates and records that pointed nowhere.
- **Breaking links.** For years, messages and search engines had linked to posts and profiles.
- **Ending up with a system that is scary to change.** Then everything would have to be repeated in a few years.

## What I decided

### The move can be run any number of times

Every row remembers its number in the old database, so running the move again duplicates nothing. That made it possible to debug it in advance and repeat it on a fresh copy on launch day.

A separate check runs the move twice. It compares the number of records and the totals of goals, assists and cards with the old database, and then makes sure the second run changed nothing.

### Whatever was skipped is visible

If a row cannot be moved, it goes into a report with the reason. That is why I can be exact about the matches: seven were not moved, because their sport, tournament or season could not be determined.

The check also showed something nobody expected: the old statistics were incomplete. Only 1,168 matches had line-ups, and in just 304 of them did the players' goals add up to the score. I did not make up what was missing.

### Numbers and addresses stayed the same

Profiles and messages kept their numbers. Old addresses of matches, players and other main sections lead to the new pages. For sections that were closed on purpose, the site says plainly that the page is gone.

### Passwords were not moved

The old way of storing them did not meet today's requirements. A fan sets a new password by email and gets back to the same profile.

### An update does not stop the site

A new copy of the application starts next to the old one and receives visitors only after a check. If the check fails, the previous version keeps working. Database changes must suit both versions. Incompatible ones are released separately, in a short maintenance window.

## The result

- The site runs on the same domain, with the old profiles and messages.
- Search across the whole guestbook takes 35 ms; without the new index it was 283 ms.
- More than 5,300 tests check the code. They catch 96% of deliberately introduced bugs.
- Letters and video processing survive a failure: the task is recorded together with the data and repeated until it is done. [What that looks like in a crash](/demo/outbox).

## What went wrong

A week after the launch the hosting provider's server restarted without warning. The application and the database came back by themselves, but the web server in front of them did not. The site was down for about two hours, and it was I who noticed, not monitoring.

The lesson: check not only that the programs are running, but also that the site opens from the outside.

## What a business can take from this

1. **First the check, then the move.** Without it, "we moved everything" means nothing.
2. **The move must be repeatable.** Then launch day is one more rehearsal, not a leap.
3. **Numbers and addresses are data too.** Visitors and search engines notice their loss first.
4. **AI speeds up the code but does not decide what is true.** I set the rules for disputed rows and the criteria for the check.

The technical side: [how CSKA.IN is built](/blog/cska-in).
