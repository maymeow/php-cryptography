# commit-reviewer

Mistral managed agent that reviews every push to `maymeow/php-cryptography` against the
repository's `AGENTS.md` rules and posts a PR review (or commit comment) with findings.

## How it works

1. A GitHub `push` webhook (registered in Mistral Studio) sends events to a trigger.
2. The trigger starts a session of this agent with the push payload as the first message.
3. The agent fetches the commit diff and `AGENTS.md` via the `github_app` connector,
   reviews the diff against the rules, and posts the review to GitHub.

## Deploy

```bash
cd .agents/commit-reviewer
uv lock
mistral agents deploy
```

## Local test

```bash
cd .agents/commit-reviewer
uv run --env-file .env agents chat -m '<push event JSON>'
```
