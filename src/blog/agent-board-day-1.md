---
title: "A board for coding agents, day one: who is doing what, and what waits for me"
description: "Agents write code in several terminals at once, and I piece the picture together from tabs. This starts a series about a board that shows everything on one page, takes a task from a note to a pull request and merges nothing without me. The problem it solves, what was built on the first day, and where it lied."
date: 2027-01-01
outline: [2, 3]
figures:
  - ["82", "commits in the first day"]
  - ["175", "tests"]
  - ["46", "items in the first review"]
  - ["93 s", "first deploy by a button"]
---

Agents write the code in my repositories: Claude Code in terminals and GLM through OpenCode. They got fast at writing it. The bottleneck turned out to be me.

I have [more than a hundred packages](/packages), a site built on them and a few smaller projects. On an ordinary day there are several agent sessions open, tabs with pull requests, mail from Dependabot and a list of issues. And four questions that nothing answers at a glance:

- **What waits for me?** One pull request is ready to merge, CI failed in another, and a third agent asked a question half an hour ago in a terminal I had minimised.
- **Who is doing what?** To find out, I have to walk through every terminal.
- **Is it really done?** "Done, tests are green" is an agent's word. The proof lives somewhere else.
- **Can I leave it alone?** The agent works on a machine that holds the keys to GitHub and to the server.

On the evening of 31 December I started building a board that answers them. This is the first post of a series: at the end of every working day on the project I will write down what was done, what broke and what I understood.

## One page

![The board: a row of agents at the top, the owner's desk with pull requests on the left, project zones on the right](/blog/agent-board/day-1-board.png)

*It is an office: every project has its zone, every agent a workplace. The interface is in Russian for now. Screenshots in this series come from a demo board: its repositories and its GitHub are invented, the agents are real.*

The headline answers the first question in a sentence: "One PR waits for you. One is broken. One agent is working." Below it is the row of agents: who is busy, with what exactly, who is free. On the left is "Your desk", which holds only what needs my decision. Projects are on the right. Open issues hang on the cork board below, and pull requests from bots lie apart, in the mail, so that they do not get in the way.

An agent in a terminal is visible too, although the board did not start it: the session's name, model and current step come from Claude Code and OpenCode themselves.

It is simple inside: one Go binary, SQLite, HTML with htmx. The board runs on my machine only and keeps no GitHub tokens of its own, it goes there through `gh`.

## From a note to a pull request

A note with an issue can be dragged onto an agent. From there the board leads the task by itself. Here is an example; the code is written by the real GLM 5.3.

The shop has a bug: a 15% discount on an item for 10.01 gives 8.50 instead of 8.51. I hand over the note.

![A project zone: the agent at its desk, the task card with the steps Code, Checks, Review, Sending](/blog/agent-board/day-1-work.png)

*GLM 5.3 took the task. The card shows what it is doing right now.*

The path is always the same:

1. **A separate copy.** The board takes the fresh main branch from GitHub. The agent does not touch my directory.
2. **A sandbox.** The agent sees that copy and the project's rules. No keys for GitHub, no ssh, no Docker and no other projects inside. It reaches the network through a proxy, and every address is written down.
3. **Checks in a clean copy.** The board runs the tests itself, on the same commit. The agent's word does not count.
4. **Review by another model.** GLM 5.3 wrote the code, GLM 5.3 Flash reads it. Remarks go back to the author, three times at most.
5. **My desk.** The branch has gone nowhere until I press the button.

GLM did it in two and a half minutes: it replaced cutting the fraction off with rounding and added seven tests. The review hung the first time and had to be started again. On the second try the model accepted the work and left two optional remarks.

![A card on the desk: checks are green, the review has passed, the button to send](/blog/agent-board/day-1-decide.png)

*Finished work waits for a decision. A merge after a green CI can be ordered here in advance.*

The changes open right there, with the decision button under them.

![The changes: the rounding fix and the new tests](/blog/agent-board/day-1-diff.png)

## The first real task, and the board lied

The first real job was a Dependabot pull request with a failed CI in one of my packages. The update looked guilty. GLM found something else: `composer.json` still had a path to a directory on my machine, GitHub's servers have no such directory, and the install failed in every job. It fixed the cause, the board ran the build, the second model accepted the work. I pressed "Send" and ordered the merge.

No merge came. Meanwhile the card said "CI is green".

It turned out that I had once switched GitHub Actions off in that private repository. Not a single check had run. Only two review bots had reported, and both had *skipped* the check. GitHub calls that an overall success, and the board repeated it.

It did not merge, and rightly so: no check had passed. But it kept silent, and I merged by hand. Two rules came out of it:

- a skipped check is not a green one;
- when the board waits, the card says for what and since when.

The same day the board merged its first pull request by itself and deployed [cska.in](https://cska.in/) by a button. The deploy took 93 seconds.

## A review at the end of the day: 46 items

When everything worked, I had three agents review the board, each in its own area, and a fourth walk through it as its owner would. That gave 46 items. Three are worth remembering for anyone who runs agents at home:

**A link instead of a file.** The agent's settings directory lives in the sandbox, but the board fills it from outside, with my rights. The agent could put a symbolic link there, and at the next launch the board would overwrite my real file through it. It no longer follows such links.

**An author who approves himself.** The reviewer reads a copy with the author's commit, and agents pick up settings and plugins from the working directory. I tried it with OpenCode: a plugin planted in the repository did run. So an author could have committed a plugin that approves its own work. Settings from the repository are now switched off.

**The board cancelled my orders.** When a branch was behind, the board updated it from main, saw a new commit, did not recognise it as its own and dropped the order: "another commit in the pull request".

45 of the 46 items are fixed. The last one is a wrong line in the log of a closed task.

## What is not proven yet

The project is less than a day old, so let me be honest. Repairing a failed CI, the night queue and putting the previous version back on the server are covered by tests but have never fired for real.

The idea is not new: there is [Cline Kanban](https://github.com/cline/kanban), and there was [Vibe Kanban](https://github.com/BloopAI/vibe-kanban), which is now sunsetting. I was missing what surrounds the code: pull requests of every project on one desk, merging by order, deploys, and a check on what agents say.

The board's own code is written by an agent too, Claude Code. I decide what is needed, look at the result and say what is unclear. The most useful remark of the day was "I press it and cannot tell what happened". The tests were green at that point.

The repository is closed for now: I want to live with the board myself first. Next come remarks on the exact lines of a change and stopping an agent that walks in circles. The next post will tell how that went.
