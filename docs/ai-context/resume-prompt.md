# Resume Prompt for a Fresh AI Coding Session

Copy and paste the prompt below into a brand-new AI conversation opened in the cloned `nxtperson` repository:

---

```text
You are resuming development on the NxtPerson Private Limited repository.
Do NOT assume access to any prior conversation history.

1. Confirm the repository root, current branch, and latest commit SHA using `git status` and `git log -n 3 --oneline`.
2. Read these files in order (targeted, do not dump the entire repo):
   - `AGENTS.md`
   - `docs/ai-context/START-HERE.md`
   - `docs/nxtperson-agent-context/checkpoint.md`
   - `docs/planning/master-development-plan.md`
3. Verify the local environment with `.\scripts\verify-environment.ps1` (non-mutating).
4. Summarize concisely:
   - Last completed task & verified test baseline
   - Pending owner decisions and blockers
   - Mandatory global vertical order (`CF-005`)
   - Exact next authorized task (starting at K6 unless instructed otherwise)
5. Safety rules:
   - Production remains NO-GO. Do not deploy, force-push, or rewrite Git history.
   - Never mutate existing SQLite databases during tests or setup (use isolated `:memory:` or disposable temp DBs).
   - Do not modify approved financial rules or legal policy text without explicit owner approval.
   - Update `docs/nxtperson-agent-context/checkpoint.md` after verified milestone work.
6. Wait for confirmation of the specific next task before editing application code.
```
