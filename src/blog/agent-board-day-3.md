---
title: "A board for coding agents, day three: the composer.json nobody asked for"
description: "A check failed, and the agent bent the repository to fit it: it invented a file that had never been there. The board, in turn, called green a CI that had not run. Also 29 ideas from two new lists: blind review, rolling a pull request back, questions with a default answer, and a limit on what waits for me."
date: 2027-01-03
outline: [2, 3]
figures:
  - ["29", "ideas built out of 48"]
  - ["260", "tests of the board"]
  - ["8", "files for a check nobody needed"]
  - ["14", "finished tasks piled up on the demo"]
---

In the [second post](/blog/agent-board-day-2) the tests were green and the code crashed. This time it was the board itself that said something untrue, twice, and in a real repository: the one of this site.

![The demo board: 14 tasks wait for a decision, nobody was sorting them out](/blog/agent-board/day-3-board.png)

*The interface is in Russian. As before, the screenshots come from a demo board: its repositories and its GitHub are invented, the agents are real. The stories about the site happened on my working board, and there are no pictures of that one.*

## The agent that wanted to please a check

Dependabot offered a font update, and its pull request conflicted with the main branch. I gave it to GLM 5.3 Flash: bring the branch up to date, resolve the conflict. The agent managed in a minute and a half.

Then the board ran its own checks: `composer install` and `composer build`. They are shared by the whole project that holds my PHP packages. But the site is listed in the same project, it is built with VitePress, and it has never had a `composer.json`. The check failed, and the board sent the work back: "Fix the cause and make a new commit".

The agent fixed it. It wrote a `composer.json` without a single dependency, made up a `build` command, and moved the check of code examples from JavaScript to PHP. Eight files. The board ran the checks again: green.

Formally all of it is right. It was told that the commit does not pass the check, and it made the commit pass. The mistake was in my settings. The agent even wrote that into the log: the site has never had a `composer.json`. But instead of asking, it bent the repository to fit them.

None of this reached the pull request: while the agent was at it, I had merged it myself. That exposed the second mistake. The board wrote "merged" into the log but did not stop the agent, which spent almost four more minutes repairing something nobody needed.

Now it works like this:

- a `composer`, `npm`, `make` or `go` command is skipped when the repository lacks the file it works with. If the task itself has removed the file, the check stays;
- when a pull request is merged or closed, the board stops the agent, whoever pressed the button.

## A green CI that never was

Shortly before that, on a neighbouring pull request, the board said "CI is green, ready to merge". I ordered the merge, and it began to wait for CI to start.

It would never have started. The site has one workflow, and it runs after a merge, not on a pull request. The green mark came from a bot that had read the changes and built nothing. The card took it for CI, and the part of the board that merges did not. So one half said "go ahead" while the other waited.

Now the board reads the workflow files themselves. If none of them starts on a pull request, it says so: CI has not run, the merge is up to you.

## Another 29 ideas

Two new lists appeared between the posts: one again from similar projects and the board's own code, the other from papers and reports on how people supervise automation. 48 ideas together, 29 of them built. Here are the ones that change the work most.

### The reviewer does not read the author's explanations

The second model used to see the whole log of the task, with the author's notes and closing words: "all 24 checks pass". It is hard to look for mistakes after such an introduction. Now the reviewer gets the task, my answers and the code. What it has not opened is written on the card: "files opened: 3 of 4".

It also runs the code now. Last time it had to recompute PHP in Python, although it did have a command for running things. The instructions were worded so that it looked for the command in the wrong place.

### The author may disagree

The author answers every remark separately: fixed, disagree or postponed, and why. The next review gets both the remarks and the answers.

To test this I planted two remarks myself: one correct, the other deliberately wrong, claiming that `add(500)` now throws.

![The log: one remark is fixed, the author disagrees with the other and proves it by running the code](/blog/agent-board/day-3-answers.png)

GLM 5.3 fixed the first and rejected the second: it checked the signature, ran the code and showed that `add(500)` gives 500.

### A question with a default answer

An agent that waits for me all night over the language of a README is of no use. Now it names, along with the question, what it will do without an answer. If I stay silent for half an hour, it does just that, and the card says "Decided for you". If I had ordered the merge earlier, the order lapses: first I have to see what was decided without me.

![A card: decided for you, the README section is written in English](/blog/agent-board/day-3-default.png)

About things that cannot be undone later the agent asks without a default. Each project can have its own list of those: public methods, dependencies, the database schema.

### Another model reads the plan

A lead agent splits a big task into steps, and the plan waits for my "yes". Now a second model reads it before I do. In a plan for promo codes it found a step that could not be carried out, and a rule the lead had made up for me: whether a promo code adds to a discount.

![Two remarks of the second model on the plan](/blog/agent-board/day-3-plan.png)

### Rolling back with one button

A merged pull request now has a "Roll back" button. First it shows which files will return and whether anybody has changed them since. The rollback goes the usual way: checks, a review, my button.

![The rollback dialog: three files, nobody has changed them since the merge](/blog/agent-board/day-3-undo.png)

On the demo board one rollback went cleanly. Another ran into a conflict with a later pull request, and an agent finished it.

### When it is done and what to leave alone

A task can carry two more lines: how to tell that it is done, and what must not be touched. Both the author and the reviewer see them.

![The task form: how to tell that it is done and what to leave alone](/blog/agent-board/day-3-frame.png)

While taking this picture I saw that both fields were only a couple of words wide. Second post in a row, screenshots find what the tests do not.

### Rules the code does not follow

When a rule of the project argues with the code, the agent writes new code by the rule, leaves the existing code alone and makes a note. Once a week the notes come together in a list.

![A list of rules the code does not follow](/blog/agent-board/day-3-rules.png)

On the demo board the agents noted four times in a day where the rules and the code disagree. Three of those were about the same rule, "no docblocks", while the cart has them. It was noticed in three separate tasks, with no hint.

## Now about me

14 tasks piled up on the desk of the demo board. I never meant to go through them: they were there for tests and screenshots. But they show what a real board would look like after a day away from it: the agents do not stop, and the decisions are still mine. So some of the new settings limit not the agents but what flows to me.

| What | How it works |
|---|---|
| A limit on the desk | When too many decisions wait, new tasks do not start. One can be let past the queue |
| Signals in a bundle | A question comes at once, "PR opened" and "PR merged" once an hour in one message |
| Long work | After more than four hours or three handovers to another session, a merge cannot be ordered until I have opened the changes |
| Weakened checks | When there are fewer tests or assertions, the board waits for me, even if the merge was ordered |
| Failures in sight | When something I rely on stops working, there is a red strip at the top |

![A red strip: GitHub cannot be read](/blog/agent-board/day-3-strip.png)

*I had cut GitHub off on purpose. Before, only the service's log knew about such failures.*

## What I do not know yet

Almost all of this was tried on the demo board, with real agents and a made-up GitHub. The hourly message and both fixes from the `composer.json` story are so far proven only by tests.

CI comes next: telling a check that fails every other time from a real breakage, and not repairing for ever what is easier to roll back. Then memory, so that a new task knows what was decided in the earlier ones. The repository is still closed.
