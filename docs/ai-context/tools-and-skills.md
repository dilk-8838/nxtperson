# Tools & Skills Inventory (Portable Reference)

> **Important:** The NxtPerson website has **zero runtime dependency** on any AI tool, skill repository, OmniRoute, Sarah, Ollama, or OpenCode.

## Required Application Tooling
- PHP **8.3+** (`pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`, `zip`)
- Composer **2.x**
- Node.js **20+** & npm
- Git

## Project-Local AI Skills (Committed in `.agents/skills/`)
- `feature-development`
- `migration-review`
- `production-readiness`
- `project-handover`
- `regression-testing`
- `security-audit`
- `ui-verification`

## Optional External Global Tooling (NOT Committed — Machine-Specific)
Historically installed outside this repo under `%USERPROFILE%\AI-Tools\` and `%USERPROFILE%\.gemini\config\skills\`:
- 50 global skills (including 19 Anthropic skills)
- Tooling repos: `agent-skills`, `anthropic-skills`, `graphify`, `taste-skill`, `ponytail`, `omniroute`
- Isolated Playwright Python/Node runtimes & launcher (`%USERPROFILE%\AI-Tools\scripts\run-skill.ps1`) — **may be blocked in standard sandbox environments**

To re-install optional external skills on another machine, consult their official upstream repositories separately. Never commit API keys, `service.json`, or personal chat histories.
