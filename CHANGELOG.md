# Changelog

## v1.36.0 — unreleased

- **A tool can declare its abilities.** `ToolReference::abilitiesFor()` reads them out of the tool's source, which cannot work for a tool in a package whose prefix comes from the app's config. A tool may now have `public static function abilities(): array`, and that is the whole answer for the docs, the guards and the list of granted tools. A tool without it is read as before.

## v1.35.0 — 2026-11-30

- **Staged uploads work on any filesystem disk.** `uploads.disk` was fixed to `local`, and on Laravel Cloud the local disk belongs to one instance and is wiped on deploy: an upload could land on one replica and the tool call on another, so apps there kept uploads off. Now `uploads.disk` reads `MCP_UPLOADS_DISK` (default `local`, so nothing changes until an app sets it). On Cloud, set it to the disk name of the environment's private bucket.
- **`stagedPath()` keeps its promise on a bucket.** It returns a readable local file, as before, so tools that build an `UploadedFile` from it or copy from it need no change. On a disk whose driver is not `local`, the object is streamed into a temp file once per request and the file is deleted when the request or command ends. On the local disk it is still the staged file itself, with no copy.
- **`stagedStream()`** on `AcceptsUploads` gives the staged bytes as a stream straight from the disk, for a tool that would rather not have a temp copy. `Uploads::localPath()` and `Uploads::readStream()` do the same outside a tool.
- `mcp-kit:prune` deletes each expired file from the disk it was staged on, so files staged before `MCP_UPLOADS_DISK` changed are still removed.

## v1.34.0 — 2026-11-27

- **National id numbers are redacted in the audit trail.** AFPT Flex's `update_student` takes a student's fødselsnummer as `ssn`, and the sanitizer redacted credentials only, so the number was stored in plain text in `activity_log` and the `mcp` log channel, on the preview and again on confirm. `ssn`, `personnummer`, `fodselsnummer`, `fødselsnummer` and `national_id` are now stored as `[REDACTED]`, at any depth. The whole key must match, in any case: `ssn_on_file` is kept. Rows written before this release still hold the numbers; an app that ran such a tool has to clean its own `activity_log` and log files.
- **`mcp-kit.redact_keys`** adds an app's own names to the built-in list, for a tool that takes sensitive data under another name.
- The unit tests in `tests/Unit` were not in `phpunit.xml` and never ran; they do now, on the package TestCase.

## v1.33.0 — 2026-11-16

- **An upload is typed by its own bytes when the client says nothing.** curl on macOS has no `.webp` in its table and sends such a file as `application/octet-stream`, so an app that lists `image/webp` in `uploads.mimes` refused a real WebP image (reported from production on 2026-11-11; the way round was `;type=image/webp` on the curl line). Now a file that arrives as `application/octet-stream`, or with no type at all, gets the type its content has, both for the allow-list and on the staged upload. A type the client does name is still taken at its word, and a text file called `.webp` is still refused.
- **An upload link opens in a browser.** A person whose assistant has no shell (Claude or ChatGPT in the browser, a phone) had to run curl in their own terminal to get a file to it. The link from `request_upload` now answers a GET with a page that has a file picker: the person picks the files, the page posts each one to the same link and shows the handle, and the assistant reads them with `list_uploads`. The same signature, token lookup and access gate as the POST, so the page adds no way in; an expired or altered link shows no form. `request_upload` says so in its description and in a new `browser` field in the reply.
- The page uses the frame of the sign-in pages, so `oauth.layout` applies to it too. New route `mcp-kit.uploads.link.form`, new view `mcp-kit::uploads.link`, and its strings are in `lang/en.json`.

## v1.32.0 — 2026-11-16

- **A gap takes follow-ups.** A retest, a new example or a question back had nowhere to go. A reporter who filed the same thing again was told it was already theirs, and a privileged one wrote it into the resolution of the open gap, where each note replaced the last and `list_gaps` never showed it: three follow-ups on a search gap sat unread for two days (seen in production on 2026-11-15). Now `report_gap` with `gap` (the id) and `note` adds a dated follow-up beside the report, for the people who reported the gap and for privileged staff. The status and the resolution stay as they are. Reporting your own open gap again with a `note` does the same, and so does `status` "open" with a `resolution` on a gap that is already open, since that is the call assistants had learned.
- **`report_gap` with `gap` alone shows that gap**: status, decision and every follow-up, to the people who reported it and to privileged staff. Nothing changes.
- **Follow-ups reach the other side.** What a reporter writes waits for the people who build the app (`people.builder_roles`, the ones "dev" reaches), and what anybody else writes waits for the reporters. It rides on their next tool results until `message_delivered` confirms it, like a gap answer. A long one arrives as its first `messages.follow_up_excerpt` characters (600) with a pointer to the rest. `messages.gap_follow_ups` turns the delivery off; follow-ups older than `messages.gap_answers_days` are not sent.
- **The gap list shows them.** Under each gap: its follow-ups with name, date and time, and "last follow-up" on the date line. A planned gap now shows what was planned, and a note that was written into the resolution of an open gap before this release shows as "Written on it while open", so nothing already stored stays hidden. The usage page shows the thread and has a Follow up button beside Decide.
- New event `GapFollowedUp` (gap, by, text). New column `follow_ups` on the gap table, added by a package migration. A follow-up is at most 4,000 characters, and the same note sent twice is added once.
- A custom `GapStore` keeps working unchanged, but stores follow-ups only if its `put()` and `find()` carry `Gap::$followUps`.

## v1.31.5 — 2026-11-15

- **Two tool calls at once no longer fail on a waiting message.** When a message was waiting and an assistant called two tools in parallel, both went to record that the message rode along, both found no receipt and both inserted one; the second hit the unique index and that tool call failed (seen in production on 2026-11-15). `markShown()` is now one upsert keyed on the message and the person, which makes the receipt or counts it up and yields to no other conflict. `message_delivered` had the same shape and gets the same fix.
- **Connected apps folds the permissions away.** Each connected assistant now shows a closed "What it may do (N)" toggle instead of the full list, which ran to thirty lines for a full grant. One click opens it.

## v1.31.4 — 2026-11-09

- **`request_upload` says to send a User-Agent.** An assistant wrote its own multipart POST with Python's urllib, and Cloudflare answered HTTP 403 "error code: 1010" before the request reached the app: urllib's default User-Agent is banned on every zone we run, and a WAF skip rule did not lift it. The description and the reply now say to use the curl line as given, or send a browser-like User-Agent from a client of your own, and the reply's `own_client` says that a 403 with 1010 means the client signature, not a bad link.

## v1.31.3 — 2026-10-23

- **A sign-in no longer hears that its token expires tomorrow.** The `me` resource ended with "Token expires {date}", and for a sign-in that date belongs to the access token the kit swaps every hour, so it was always today or tomorrow. Assistants put it in their first summary as a warning, though the connection renews itself. Now a sign-in gets no expiry line at all, and a pasted token, which does stop, is mentioned only once it is two weeks away, with a word to make a new one before then.

## v1.31.2 — 2026-10-20

- **`save_playbook` says which ability names it takes.** An assistant passed `support.manage`, the permission name `whoami` shows, got "There is no ability called 'support.manage'" and saved the playbook with no abilities at all. Now a permission name is answered with the abilities that need it, any other unknown name with the abilities the person holds, and the field's description gives the `app:area:action` shape. The `me` resource says the names in backticks are the abilities and the permissions are what the person may do in the app.

## v1.31.1 — 2026-10-16

- **A sign-in survives a client that sends its old refresh token again.** ChatGPT and Codex kept presenting the refresh token they had just swapped, 79 seconds to half an hour later. With a 60-second grace window the kit took that for a stolen token and revoked the sign-in: one staff member lost theirs five times in four days, another a day after connecting, and nobody was told. Now the swapped token gets the current pair back for `oauth.refresh_reuse_minutes` (1440), with a fresh access token when the first has expired, so both copies of the client agree again. Later than that is still treated as theft and revokes the grant.
- **A revoked sign-in tells its owner.** A message waits for them, saying why and to connect again, and reaches them on their next connection.
- **`report_gap` with `for`** (Owner and Dev): file a gap as someone else's report when they asked by e-mail or in a meeting, so the answer goes to them. Anyone with an account here can be named; they need no connection.
- `message_delivered` says it is bookkeeping only and is marked idempotent, so a client's own approval check is less likely to stop it.

## v1.31.0 — 2026-10-16

- **A message reaches the people who use the tools, and only them.** `send_message` searched the whole users table, so it found customers and students who would never see a message, and refused a first name: a staff member's assistant wrote to "Anders", found nobody, and his whole review of the content stayed on his own machine. Now a recipient must hold a token or a sign-in here, and a full name, first name, part of a name or e-mail is enough when it fits one person. Several matches are named back so the assistant can ask which. Nobody found lists some people who can be reached.
- **"dev" reaches the developer.** The developer is whoever holds a role in `people.builder_roles` (Dev by default) and uses the tools; an app without roles falls back to its privileged people. New `people.builder` (name, aliases, e-mails) is what people call them, whatever the account is called, so "Anders", "HeiHallo" or either address reach the same account. `whoami` and the ground rules say who builds and runs the app and that "dev" reaches them.
- A request for a tool, a fix or access is pointed to `report_gap`, in the ground rules and in the reply when a recipient is not found.

## v1.30.3 — 2026-10-14

- **A reconnect reminder can be confirmed.** `message_delivered` looked for waiting messages without the server the call came in on, and a reconnect reminder belongs to one server, so confirming one answered "not waiting" and the reminder came back on every tool result until it had been shown five times.
- **A pasted token hears about tools it was made too early to reach.** A token keeps the abilities it was minted with. When a tool arrives behind an ability the token lacks but its person may hold, the instructions describe the tool and the token cannot see it: a staff member reported the grading tools as missing for exactly that reason. Now a message names the tools and says to make a new token (at `ui.memory_url`, or the kit's tokens page), replace the old one and start a new session. A token that lacks an ability because its person may not hold it is not told.

## v1.30.2 — 2026-10-14

- **A message to named people waits until it reaches them.** It expired after 14 days like a broadcast, so a colleague's note to someone who stayed away from the tools for a while was lost unseen. Now only a message to everyone, or to an ability, expires (`messages.expires_days`, 14). `send_message` still takes `expires_days` for a personal message that should go stale.

## v1.30.1 — 2026-10-14

- An app that has not migrated the message tables yet keeps a working `whoami`. One query sat outside the guard, so a missing table emptied the whole profile instead of leaving the messages out. Found by an app's own guard test during the v1.30.0 rollout.

## v1.30.0 — 2026-10-14

- **Messages to the people using the tools, delivered by their own assistant.** A message rides first in the result of the person's next tool call in the app, whatever the tool, until their assistant confirms with `message_delivered` that it told them. It comes back at most `messages.max_shows` times (5), at most `messages.per_call` at once (3), and stops at its expiry (14 days by default). It needs nothing from the client, so it reaches Claude and ChatGPT, sign-in and pasted tokens alike. New tables `mcp_messages` and `mcp_message_receipts`.
- `send_message`: anyone using the tools can message colleagues by name or e-mail ("the course is ready for you to review"). Messaging everyone, or everyone holding an ability, is for Owner and Dev. `list_messages` shows per person whether a message was delivered, shown but not confirmed, or not seen yet. The usage page has the same form and record.
- **Gap answers arrive the same way.** The answer to a gap someone reported used to sit in `whoami` and count as heard the moment `whoami` was read, whether or not the assistant passed it on, and a staff member learned in a meeting about tools built for him weeks before. Now it is a message, and it counts as heard only when an assistant confirms. Answers settled more than `messages.gap_answers_days` (30) ago are not sent, so the first release does not deliver every old answer at once. `whoami` lists every message still waiting and marks nothing.
- **Reconnect, by itself.** A connection made by signing in (claude.ai, ChatGPT) keeps the tool list it saw when connecting. When tools the person may use have arrived since, a message tells them which, and to disconnect and connect again. A pasted token in Claude Code or Codex fetches the tools every session and is not told. `messages.reconnect` turns it off.
- The ground rules gain a Messages section: what a MESSAGE FOR block is, to tell the person in the next reply, and to confirm with `message_delivered`. `messages.enabled` turns the whole thing off and brings back the old `whoami` answers.

## v1.29.0 — 2026-10-12

- **Runs on laravel/mcp 1.0.** The constraint is now `^0.9|^1.0`, so apps can move to laravel/ai 1.x, which requires laravel/mcp 1.0. The kit used none of what 1.0 removed (session ids, `SessionInitialized`, `CAPABILITY_UI`), and the whole suite passes on 1.0.1 unchanged. Clients that still open with `initialize`, which includes claude.ai connectors today, keep working: laravel/mcp answers them on the protocol version they ask for.

## v1.28.0 — 2026-10-12

- **Going over the rate limit no longer reads as an outage.** A request over `routes.throttle` got a bare HTTP 429, and Codex took that as the server being down: one burst of about a hundred parallel calls ended a whole evening's work. Now each JSON-RPC request in the body gets an answer. A `tools/call` comes back as a tool error, and any other request as JSON-RPC error `-32000` with `data.retry_after`. Both say the call did not run, how many seconds to wait, and to make calls one after another. The response is HTTP 200 with the usual `Retry-After` and `X-RateLimit-*` headers, and a batch gets one answer per request. A body of notifications alone has nothing to answer and keeps the 429. The counting is unchanged: per token, `routes.throttle` a minute.
- The instructions footer gives the limit up front: "This server takes 120 calls a minute per connection: make calls one after another, not in parallel, and prefer a tool that takes a list." It is left out when the throttle is off.

## v1.27.0 — 2026-10-09

- **"New since you connected."** claude.ai and the desktop app keep the tool list a connector had when it connected, so tools added by a later release stay out of reach until the person reconnects, and nobody tells them. The kit now records when each tool first appears on each server (a new table, `mcp_tool_appearances`; the tools a server has on its first record carry no date, so nothing old is announced). `whoami` and the me resource list the tools that arrived after the person connected and that they may use, with the date, and ask the assistant to say once that disconnecting and connecting again brings them. "Connected" is the sign-in for a token a grant issued, the token itself otherwise. Recording costs a cache read per request and writes only when the set of tools changes.
- The Connect AI page says the same under the Claude steps: tools added since you connected come in when you disconnect and connect again.

## v1.26.1 — 2026-10-09

- A test of v1.26.0 searched the tool list as text, and `save_playbook`'s new description names `run_playbook`, so it failed. It compares tool names now. No change to the package code.

## v1.26.0 — 2026-10-09

- **Signing in reaches the high-risk abilities too, unticked.** Explicit-only abilities (refunds, role changes, merges, payouts and the like) were never offered at sign-in, so someone who connected through a connector could never use those tools, even with the permission. They are now on the consent page for whoever may hold them, which means privileged staff with the permission and nobody else. They start unticked and are marked "high risk, off unless you tick it". A sign-in that follows permissions never adds one by itself. `oauth.offer_explicit` (default true) set to false keeps them for pasted tokens only.
- **Every shared resource and prompt has a tool.** Following v1.24's `whoami` and `get_ground_rules`: `list_gaps` and `get_usage` (privileged callers only, and only listed for them), `list_playbooks`, `run_playbook` (a saved playbook's steps with its arguments filled in, the same as choosing the prompt) and `getting_started`. Each answers with the text of its resource or prompt, and is registered where the app serves that resource or prompt. Off with `resource_tools`.
- The ground rules and `save_playbook` name the tools beside the resource and the prompt.

## v1.25.0 — 2026-10-06

- **What the model reads is no longer HTML-escaped.** The me, playbooks, gaps and usage resources, the ground rules, the prompts, the first message and the Codex instructions are markdown read by a model. They were rendered with Blade's `{{ }}`, so a name like D'angelo reached the assistant as `D&#039;angelo`, and the same happened to any saved memory, playbook or app name with `'`, `&`, `<` or `"`. They now echo raw. The usage page, the tokens page and the OAuth pages are HTML, and they stay escaped.
- The guard for the me resource reads the decoded text and looks for the person's first name as written. It escaped the name itself, then had `assertSee` escape it again, so a Faker name with an apostrophe failed the guard at random.
- An app that overrides one of these views with `{{ }}` should switch to `{!! !!}`. None of the apps on the roster do.

## v1.24.0 — 2026-10-01

- **The me and ground-rules resources are tools too.** claude.ai connectors used from Claude Code pass tools through and drop resources, so an assistant there could not read `{scheme}://me` or `{scheme}://ground-rules`, and every server's instructions began by asking it to. `whoami` and the new `get_ground_rules` return the same text, and are on by default (`resource_tools`, default true). With them on, the instructions say "Start a new session by calling `whoami` and `get_ground_rules`", and the kit's first message, ground rules and getting-started prompt name `whoami` next to the resource. `me.expose_as_tool` still turns on `whoami` alone for an app that sets `resource_tools` to false.
- Two new tools in every staff server's list: apps pinning a tool inventory re-pin with `php artisan mcp:inventory`. An app that overrides `tokens/first-message` keeps its own wording, so it should say the same.

## v1.23.0 — 2026-09-30

- **The tokens page is now "Connect AI".** With `mcp-kit.oauth` on, it opens on signing in with a URL, in three numbered steps: copy the name and the address, add it to your assistant (Claude, Claude Code, Codex), and send the first message. Then come things to ask and the sign-ins the person already made, each with Disconnect (the Connected apps component, embedded). Personal tokens move behind a segmented switch, **MCP | API tokens**; minting or revoking keeps the page on the tokens half, and `?tab=tokens` opens it there. With OAuth off there is no switch: the tokens, then things to ask. The "Which model" table is gone. What the assistant remembers sits in a collapsed section at the bottom.
- The default path is `settings/connect` (the route name stays `mcp-kit.tokens`). New `ui.tokens_page.redirect_from` lists old paths that answer with a permanent redirect. New `ui.connected_apps_page.redirect_to` (a route name) makes the standalone Connected apps page redirect there.
- The component has a second alias, `mcp-kit.connect`; `mcp-kit.tokens-page` keeps working. `ConnectedApps` and `AssistantMemory` take `embedded` to drop their own heading.
- A neighbour's directions say "connect it from {url}" rather than "mint yourself a token at {url}".

## v1.22.1 — 2026-09-30

- The sign-in block shows the server's name as a field to fill in, with its own row and copy button next to the URL. Shown as a caption above the address, it read as a heading, and people did not know it was the name to type into the connector form. The client steps now say to copy Name and URL into the fields of the same name.

## v1.22.0 — 2026-09-30

- **The tokens page leads with sign-in when OAuth is on.** With `mcp-kit.oauth.enabled`, the Connect section opens with "Sign in with a URL": each server's address in a box with its own copy button, then steps for Claude (Settings → Connectors → Add custom connector), Claude Code (`claude mcp add … --transport http <url>`, then `/mcp` → Authenticate) and Codex (Settings → Plugins → MCPs, or `codex mcp add <name> --url <url>`, which opens the browser by itself). It links to Connected apps when that page is on. The token tabs follow under "Or connect with a token". Aliases and servers without presets are left out, since offering them would list the same tools twice or point staff at a customer server. `ConnectSnippets` gains `signInUrls()`, `claudeCodeSignInLines()` and `codexSignInLines()`. Nothing changes with OAuth off.

## v1.21.4 — 2026-09-30

- The service-client guard allows for a family that a merged-away server closed to service clients (v1.21.3). It no longer expects every read to be open to them.

## v1.21.3 — 2026-09-30

- **A merged-away server that turned service clients away keeps doing so.** `service_clients => false` on a server kept machine tokens off everything on it. Once that server is merged into another, its abilities live on a server that admits service clients. An alias that declares a wildcard and `service_clients => false` now keeps service clients off its ability family, read or write, at minting and on every call. Only apps with such an alias are affected.

## v1.21.2 — 2026-09-30

- **A merged-away server keeps its wildcard boundary.** When servers merge, the target's server wildcard covered every ability now on it, so after merging `legacy` into `studies`, a `studies:*` token would reach the afpt.no material it was kept apart from on purpose. When an alias declares a wildcard that names an ability's family (`legacy:*`), the target's wildcard (`studies:*`) no longer reaches that ability. The family's own wildcard still does, and the Full preset still carries it (v1.21.1). Only apps with an alias that declares a wildcard are affected.

## v1.21.1 — 2026-09-30

- **A merged-away server's wildcard keeps working.** When servers merge, the old entry becomes an `alias_of` with `presets => false`, so it is never offered as a server of its own. That also dropped its `wildcard` from the `wildcards` preset, and a Full token minted after the merge lost everything the old server held. An alias's wildcard now counts toward that preset, and `serverFor()` maps it to the target server.

## v1.21.0 — 2026-09-30

Sign-in for apps whose login is a central auth service, and a face for each server. **Nothing changes for an app that does not turn these on.**

- **`SsoConfirmsFreshLogin`.** The consent page asked the person to re-confirm through `password.confirm`, and an app that signs in through a central auth service keeps no password: consent dead-ended there. Bind this instead and stamp the SSO callback with `SsoConfirmsFreshLogin::stamp($request)`. A sign-in older than `confirm_minutes` goes back through the app's login (`oauth.login_route`, `oauth.login_parameters`) and returns to consent. A callback that never stamps gets an error that says so, not a redirect loop.
- **`oauth.follow_permissions`** (off by default). A sign-in's abilities were fixed at consent, so a permission granted the next day needed a disconnect and a new sign-in. With this on, the next refresh adds what consent would offer the person today, within the hour. It never adds an ability the person unticked (now kept on the grant as `declined`, a new nullable column on codes and grants) or one in `oauth.unticked`.
- **Avatars.** `mcp-kit.avatar` (`MCP_KIT_AVATAR`) or `avatar` on a server entry is sent as `serverInfo.icons` (MCP 2025-11-25). A URL or a path under `public/`; the MIME type comes from the extension.
- **An alias boots with its target's settings whatever the config order.** `ServerRegistry::forClass()` returned the first entry with the class, so an alias listed before its target handed its own flags to every path the class serves. It now prefers the canonical entry.

## v1.20.0 — 2026-09-30

Sign in with a URL, and one server for staff and customers. **Nothing changes for an app that does not turn these on**: no routes, no pages, the same 401, the same tool list. The three new tables are migrated regardless and stay empty.

- **`oauth` (off by default, `MCP_KIT_OAUTH`).** A person adds the server URL to Claude, ChatGPT or Codex and signs in with the app's own login instead of copying a token. `mode = local`: the app is the authorization server — dynamic client registration on an allow-list of redirect hosts plus loopback on any port, PKCE S256 required, a consent page behind the app's login that offers the configured preset for that one server and never an explicit-only ability, and a refresh token that rotates with a short grace window before a replay revokes the grant. The access token is an ordinary kit token that lives an hour, so every guard, the audit log and the permission re-check on each call work exactly as for a pasted one. `mode = delegated` (the group auth service, per `docs/specs/oauth-sign-in.md`) refuses to boot until it lands.
- **Frames follow the grant, not the token.** `Principal::frameKey()` is the token id for a pasted token and the grant for a sign-in, and task frames, hints and the frame lock all use it — otherwise the hourly rotation would split every piece of work and leave the old half open for good.
- **`TokenMinter::mintForGrant()`** takes an expiry time instead of days and writes no audit row or event per rotation. Grants and revocations are audited as `token_oauth_granted` and `token_oauth_revoked`.
- **Connected apps** (`ui.connected_apps_page`, off by default): the person's own sign-ins, and a disconnect that ends one at once. Sign-in tokens never appear on the tokens page.
- **`open_abilities` on a server entry.** A staff server can open named abilities to people who are not staff; everything else stays staff-only at the door, in every call and at minting. **`list_granted_only`** makes `tools/list` show each caller only the tools their token can use, through a replaced `tools/list` handler rather than `shouldRegister()`, so a call to an unlisted tool still gets the refusal naming the ability instead of "not found".
- `request_upload` links never outlive the token they stand in for.
- `mcp-kit:prune` also ends expired grants, drops spent codes and forgets idle clients — only with `oauth.enabled`.

## v1.19.0 — 2026-09-30

- **An unnamed frame says which tools it used.** A frame nobody named was a blank line on the usage record, though the activity log knows every call in it. Each one now reads `Used search_leads ×25, update_lead_statuses ×8, 2 more`: what it touched, not what it was for. One query for the whole record. The page shows the same line.
- **The usage record for one person.** `{scheme}://usage/{person}` takes part of a name or a user id, and the page has a Person filter. "How has Kine used this lately" was a query against production. The staff server registers the resource next to `{scheme}://usage`, so apps that published their shared list get it without a config change.
- **The record says when it stopped at its limit.** It read at most 100 frames and said nothing when it hit them. A busy app reaches that inside the 30 days, and older work read as work that never happened. The default is now 500, and the record names the cut when it makes one. An app that published `learning.recent_limit` keeps its own number.
- **A frame ends when the work stops.** A frame closed four hours after it *opened*, so an active session was cut at four hours, and a morning frame that sat idle swallowed the afternoon's unrelated work. It now closes after `learning.idle_minutes` (45) with no calls, ending at its last call. `lifetime_hours` stays as the hard cap for a token that never goes quiet, raised from 4 to 8.
- **Two calls at once open one frame.** Calls arriving together each found no open frame and each opened one, splitting the work across two half-frames. Find-or-open now runs under a per-token cache lock. A cache store without locks runs it bare, as before.
- `TaskStore::recent()` takes an optional `$person` and `abandonStale()` an optional `$idleMinutes`. A custom store needs both parameters added.
- The 17 strings of the tokens page's "Which model" block are in `lang/en.json`, so the translation ratchet is green again.

## v1.18.1 — 2026-09-30

- **An abandoned frame ends at its last call.** A frame nobody closed is marked `unknown` when the same person next calls a tool after its four hours are up, and it took that moment as its end. The moment can be days later, so the new spans read `28 Sep 07:53–29 Sep 07:39` for half an hour of work. The frame now ends at its last call. A migration moves the end of every frame already marked `unknown` to its last logged call.
- **An open frame runs to its latest call.** It showed its start alone, which hid a morning's work behind one timestamp.

## v1.18.0 — 2026-09-30

- **The usage record says when.** `{scheme}://usage` listed each piece of work with its purpose, its outcome and its call count, and never a date, although every frame has carried `created_at` and `closed_at` from the start. Without them the list answers what people did and not when: who works in the morning, how long a round takes, whether somebody came back after a permission change. Every line now ends with its span — `21 Sep 10:31–10:33`, both dates when it ran past midnight, the start alone while it is open — and the file says which timezone the times are in. The usage page shows the same span where it showed the start.
- `Task::span()` is the one formatter, so the resource and the page cannot drift apart.

## v1.17.0 — 2026-09-25

- **The tokens page says which model to pick.** Staff ran on whatever their client defaulted to, and the usage record shows why that costs quota: a daily round is two calls, a follow-up list is one, and a heavy model answers those no better than a light one. Below the connect tabs there is now a short block — the rule (thinking power is for deciding what to do or what a number means, wasted when the tool does the work), a three-row table of Light / Default / Heavy with the Claude and Codex choice for each, and the reminder that a new chat per task saves more than any model switch. The same text on every app; the per-task tables live in the staff guide.

## v1.16.0 — 2026-09-22

- **The tokens page says where to get the client, not only what to paste into it.** Every connect tab handed somebody `claude mcp add …` and assumed `claude` was already on their machine. It is not: the people minting these tokens were told an assistant could read the CRM, not to install a terminal tool. Each client tab now carries the download link, the install line for each platform, the command that proves it worked, and the vendor's own page if any of it has moved. The Claude Desktop tab says plainly that the app's Code tab reads the `claude mcp add` connection — one paste, nothing to edit — and that the JSON block is for the chat side. `mcp:token` ends with the same install line for anybody minting from a terminal.
- One source for all of it (`Tokens\ClientSetup`), so ten apps tell staff the same thing instead of drifting apart. Every link and command checked against the vendors' documentation on 2026-09-22, and the documentation linked beside it.

## v1.15.0 — 2026-09-22

- **The snapshot pins what each tool takes, not only what it is called.** A tool can gain a path that reaches further than anything it reached yesterday — a scope, a flag that settles whatever it could not match — without its name changing by a letter, and a pin of names alone stays green through that. One such flag in a consuming app was a confirmation away from cancelling thirty paying subscriptions. The inventory snapshot now holds each tool's parameter names, and the guard says what moved: `l5/reconcile_subscriptions gained: scope, settle_missing, confirm`, then asks what the tool does when each one is set and whether that is still behind a confirmation. A parameter that *disappears* is its own message — the clients already sending it break, loudly if the call fails and quietly if the argument is dropped. The command comes last, as it does everywhere else.
- **Older snapshots keep working.** A file pinned by name alone is compared by name and fails nothing it did not fail yesterday; an app opts in by running `php artisan mcp:inventory` once. `mcp:install` writes the parameter-aware shape from the start, and the command now reports both counts.
- `Guards::assertInventory($path)` is the guard's body as a callable, so an app can exercise the failure as well as the pass.

## v1.14.3 — 2026-09-22

- **The inventory guard says what a re-pin means before it says how.** It named the command first, and a message that leads with the remedy gets read as far as the remedy: an assistant clearing a red test runs `mcp:inventory` and the snapshot silently agrees to whatever was registered. Re-pinning is not a chore — it is the moment somebody says these tools belong in the catalogue. The failure now names the new tools (`crm/delete_everything`), says the snapshot is the record of what the app deliberately exposes, asks whether each one belongs, and offers taking the tool out as the other answer. The command comes last. Raised by the session working in a consuming app, whose own catalogue pin exists to force exactly that decision.

## v1.14.2 — 2026-09-22

- **A refused call about somebody else's subject says whose.** The neighbour match now also runs when a tool comes back refused: the arguments and the refusal are checked against the neighbours, and the hint lands in that reply. This is the moment an assistant decides the job is impossible and reaches for a browser, and a paragraph of instructions read an hour ago is not what it is looking at. Off with `neighbours_on_refusal => false`.
- **Neighbours carry an address, not a person.** A neighbour takes a `url` — where staff mint their own token for that connection — and every hint ends with it: *"Already connected? Then the tools are in this same conversation. If not, mint yourself a token at … and add the connection."* A hint that ends in "ask somebody" is a hint that ends.

## v1.14.1 — 2026-09-22

- **A match word ending in `*` matches the compound.** Norwegian glues its words together: `karakter` never appears, `karakterfordelingen` does, and strict word boundaries at both ends found neither it nor `studentinnleveringene`. A trailing `*` says plainly that whatever follows still belongs to the word; without one, both ends stay bounded, so `invoice` still does not match `invoicer`. Nothing is stemmed either way.

## v1.14.0 — 2026-09-22

An assistant that runs out of road has no way of knowing whether the job is impossible or simply somebody else's. Three real cases in a fortnight: a curriculum sweep read a study one page at a time for 434 calls with a one-call branch read sitting in the same tool list; a follow-up round checked twenty people against the CRM with ninety single lookups; and a content person went looking for students' homework in the material server, found nothing, and read the student web in a browser — the tool he needed was one connection away, and he already had it.

- **Each app says what it does not hold.** The new `neighbours` config names the sibling connections of the same product family, what each owns, the tools to look for and how to get in. The kit puts it in every server's instructions ("What is not here") and matches a gap report against it in the preview, so the answer arrives while the person is still asking — and confirming still files the gap, because a wrong guess must never swallow a report. Matching is whole words, both ends, and nothing is stemmed: list the plural if you want the plural. **The kit ships this empty and no default will ever fill it** — the list is read by one organisation's staff, and one client's app must never mention another's.
- **The shorter road, said at the moment it would help.** `hints.instead_of` maps a tool to the one that answers in a single call. Past `after` calls to it in one stretch of work (default 5, repeated every 15), the kit appends a sentence to that tool's own reply: *"That is 6 calls to legacy_get_node in this piece of work. `legacy_read_branch` reads a whole branch in one call."* The call is answered as normal — a nudge, never a refusal. Counted per stretch of work when frames are on, per token otherwise, and never across people.
- **Triage stops needing a database.** The gap list now carries each gap's id, the date it came in, the date each person reported it, and when and by whom a settled one was decided. `report_gap` returns the id it filed under.
- **A gap can be filed and settled in one call**, by privileged staff: pass `status` and `resolution` with the report. That is how something already answered elsewhere gets filed and answered together, instead of file, look up the id, move it.
- **Duplicates merge.** `report_gap` with `gap` (the duplicate) and `merge_into` (the gap it repeats) moves the reporters across, adds up the weight, keeps blocking if either was, and closes the duplicate pointing at the survivor. Matching is on the title, so people who phrased one thing differently each got a row; merging is the only way to make the count real.
- **A resolution can be reworded.** Re-stating the same status with a new resolution updates what the reporters read, instead of refusing with "already planned".
- **`php artisan mcp:inventory` re-pins the tool snapshot** (`--check` in CI). Since v1.11.6 `mcp:install` never overwrites a file that exists, which left the Guards failure recommending a command that could no longer do the job and editing JSON by hand as the only way out. The guard message now names this one.
- **Talking about a credential is not carrying one.** `SecretDetector` matched the words `token`, `password` and `secret` on their own, so a report about the bearer-token upload path — containing no token — was refused, and so was every gap about resetting a password. It now looks for a credential's shape: a name with a delimiter and a value, a value that looks like one, or a pasted Bearer, Sanctum, OpenAI, GitHub or Slack token, or a private key. A field named for a credential still counts when it holds an unbroken run of characters.

## v1.13.0 — 2026-09-18

Staff behind a connector could not upload a file at all. The upload endpoint takes the bearer token, and an assistant in Claude, ChatGPT or Codex with the token in its config talks MCP through a token it never sees. In studies nobody had ever staged a file: four gap reports in two days asked for picture upload that `legacy_add_image` already offered, and each picture went through the admin in the browser instead.

- **`request_upload` hands out a link that needs no token.** A new shared tool, registered where uploads are on. It signs a link to `POST /mcp/uploads/link` (`uploads.link_route`) bound to the token that asked, valid for `uploads.link_minutes` (default 30, `MCP_UPLOAD_LINK_MINUTES`), and answers with the URL, the field name, a curl line, the limits and what comes back. One link takes several files until it runs out.
- **Behind the link, nothing is new.** The link stands in for the bearer header and the rest is the bearer upload: `EnsureMcpAccess`, the throttle, the size and type limits, the handle in the owner's own dock. The token is looked up on every POST, so revoking it or blocking the person kills links already handed out. A bad or expired link answers in JSON and names `request_upload`, rather than the framework's bare 403 page.
- The upload wording (`UPLOAD_PROPERTY`, the missing-handle refusal, `list_uploads` when empty, the ground-rules footer) names the link as the way in when the token cannot be sent.

## v1.12.2 — 2026-09-17

- **The Codex terminal paste scrolls again.** v1.12.1 wrapped it along with the prose, and a wrapped awk one-liner reads as mangled shell. It is a command — three lines to paste and forget, like every other command on the page. The AGENTS.md lines below it, which a person does read, keep wrapping.
- The fields partial now says why it has no `min-width: 0` of its own: a row's min-content is a fixed label column plus a button, a floor rather than a runaway line, and removing it would spill both out of the dark box on a narrow screen.

## v1.12.1 — 2026-09-17

The "First message to the assistant" block ran off the right of the tokens page and took a horizontal scrollbar for the whole page with it. The block sits in a `flux:field`, and seven of the apps on the kit still carry the old starter kit's `[data-flux-field] { @apply grid gap-2 }`. That makes the field a grid container, and a grid item's automatic minimum size is its min-content width — so the unwrappable line widened the track instead of scrolling inside it.

- **A snippet stays inside whatever it is dropped into.** The partial's outer div now carries `min-width: 0`, which ends the item's min-content contribution in a grid or flex parent and does nothing in a block one. Every block on the page goes through that partial, so this holds for anything added later too.
- **Prose wraps; commands still scroll.** The partial takes `wrap`, and the opening message and the two AGENTS.md blocks pass it — a paragraph read by scrolling sideways is not read. The `claude mcp add` lines, the JSON and the TOML keep scrolling on purpose: a shell line broken across rows invites a bad hand-paste, and the copy button is what carries the token anyway. An app overriding `tokens/first-message` no longer needs to hand-wrap it.

## v1.12.0 — 2026-09-15

Codex sessions left most of their work unnamed: staff working in Codex had frames of 173 and 225 calls with no purpose, and worked around missing tools in the browser without filing a gap. Two changes, both aimed at where a long session actually looks.

- **The nudge comes back.** An unnamed frame used to be asked once, at `nudge_after` (call 4). A long session compacts that away long before the work ends. It is now asked again every `learning.nudge_every` calls (default 25) while the frame stays unnamed; `0` keeps the old single ask. Still its own content block, still never on `working_on` itself.
- **The Codex tab writes AGENTS.md.** Codex reads `~/.codex/AGENTS.md` at the start of every thread, in the terminal, the ChatGPT app and the IDE extension. The tab now offers a paste-and-enter command that writes a short block about `working_on` and `report_gap` there (`ConnectSnippets::codexInstructionsTerminal()`), plus the lines themselves (`codexInstructions()`). The block sits between fixed `<!-- mcp-kit -->` markers and is the same from every app, so pasting it again, or from a second app, replaces it and leaves the rest of the file alone. The wording lives in the overridable `tokens/codex-instructions` view. Shown when learning or gaps is on.

## v1.11.7 — 2026-09-11

- **Every ChatGPT-app value has its own copy button.** The form takes Name, URL, header key and header value one field at a time, but each server's values sat in one block, so a person selected each value by hand. The Codex tab now shows one row per field with a copy button on the row (`tokens/fields` partial, fed by the new `ConnectSnippets::codexAppFields()`). `codexAppLines()` still returns the aligned text blocks, now built from the fields. The copy button moved into its own partial, `tokens/copy-button`, shared with the snippet.

## v1.11.6 — 2026-09-01

Two gaps filed by an agent working in a consuming app, fixed at the root:

- **`mcp:install` never overwrites an existing file any more — `--force` included.** The flag meant "overwrite what the installer wrote before", but a scaffold cannot tell its own leftovers from the app's live content: the published config carries the whole catalogue, the docs index carries hand-written pages around the markers, and `--force` ate them. Existing files now always stand (the message says so, and how to re-scaffold: delete the file, re-run). The flag is kept so old scripts do not break; it changes nothing.
- **A runaway gap title is cut to fit, never crashed on.** `report_gap` and `working_on`'s `gap` store the title in a 255-char column; a longer sentence threw a database error instead of filing. Titles are now capped at 200 chars with an ellipsis (`Gap::title()`); the full story still lands in `need` and `missing`, which have no limit.

## v1.11.5 — 2026-09-01

- **The ChatGPT-app values now match the app's real form.** The form (Plugins → MCPs) has no field for the token itself — only for the *name* of an env var, which the app cannot read. The values block now says to leave "Bearer token env var" empty and puts the token in a static header row instead: key `Authorization`, value `Bearer …` (the "Headers" section, not "Headers from environment variables" — that row is `http_headers`, the same mechanism the terminal route writes). Confirmed working against a live server. Removal points at Plugins → MCPs too.

## v1.11.4 — 2026-09-01

- **The Codex tab now speaks to people who have never opened a terminal.** "Append to ~/.codex/config.toml" meant nothing to staff. The tab now leads with the ChatGPT app's own form (Settings → MCP servers → Add server) and per-server value blocks — Name, Streamable HTTP, URL, Bearer token — to copy straight into it. The config.toml route became one paste-and-enter terminal command (`codexTerminal()`): it creates the file if missing, strips any existing entry for these server names before appending — so re-running after a token rotation replaces instead of duplicating a TOML table, which would break the whole file — and reminds to fully quit and reopen the ChatGPT app. Removal notes both routes.

## v1.11.3 — 2026-08-31

- **The Codex snippet is now one config.toml block — no env vars, no exports.** The env-var route never reached the ChatGPT app: `bearer_token_env_var` reads the environment at connect time, GUI apps do not inherit `~/.zshrc`, and `launchctl setenv` dies with the login session. Streamable HTTP servers support `http_headers` (static values) in `~/.codex/config.toml`, and the terminal, the ChatGPT app and the IDE extension all read that file — so the snippet is now the block itself: `url` plus `http_headers = { Authorization = "Bearer …" }`. Same on-disk risk class as a token in `~/.zshrc`. There is no CLI flag for `http_headers`, so the instruction is "append to the file", not a command; `codex mcp remove <name>` still works for removal. `ConnectSnippets::envVar()` is gone with the mechanism it served.

## v1.11.2 — 2026-08-31

- The Codex snippets now say where the export goes: a comment line in the CLI snippet points at `~/.zshrc` (or the shell profile), and the TOML preamble says the exports must be there first. Copy-paste still runs as-is; new terminals keep working.

## v1.11.1 — 2026-08-31

- **The Codex connect snippets used a flag that does not exist.** Codex never takes a bearer token directly — only the *name* of an env var it reads at runtime. `codex mcp add … --bearer-token "…"` fails with "unexpected argument"; the CLI snippet is now two lines (`export CRM_MCP_TOKEN=…`, then `--bearer-token-env-var CRM_MCP_TOKEN`), and the config.toml block uses `bearer_token_env_var` with a comment saying the exports must exist. The export belongs in the shell profile so new terminals keep working.

## v1.11.0 — 2026-08-28

Local files reach the tools: a staging endpoint next to the MCP routes.

- **`POST /mcp/uploads`** (`uploads.enabled`, off by default): multipart field `file`, same bearer token, same access gate and throttle as the servers. Stages the bytes and answers with a handle (`up_…`), name, size, checksum and expiry. The endpoint is deliberately dumb — every meaning the file gains comes from the tool that consumes it.
- **`AcceptsUploads`** (on `StaffTool`): a tool declares an `upload` parameter (`UPLOAD_PROPERTY`), resolves it with `stagedUpload()`, copies from `stagedPath()` into the app's real home, and records where it went with `uploadConsumed()`. Copy, not move — one upload can feed two tools.
- **Ownership is the person, not the token.** Tokens rotate every 90 days and sessions get cut off; the next session — or the next token — lists and reuses what is already staged instead of uploading again. A foreign handle answers exactly like a missing one, so handles are not probes.
- **`list_uploads`** (shared tool): your staged files with checksum, expiry and what consumed each. Bytes go up over HTTP; everything about them is queryable over MCP.
- **A loading dock, not a warehouse**: `uploads.ttl_days` default 3 (`MCP_UPLOAD_TTL_DAYS`), `mcp-kit:prune` deletes expired rows with their bytes. Size cap `max_kb` (default 50 MB) and an optional mime allow-list.
- The connect instructions tell the assistant how, only in apps that turned it on. Works for shell-capable agents (curl with the same env-var token); a claude.ai connector cannot POST files — browser staff keep the app UI.

## v1.10.0 — 2026-08-28

Filing a gap moves to where the sentence is already being written, and list tools learn to page.

- **`working_on` takes an optional `gap`**: a short title for the missing capability, filed in the same call that closes the frame, using the frame's `purpose` as the need and its `result` as what was missing. `report_gap` had **zero** uses against 378 real calls, while seven frames described missing capability in their `result` — describing friction on the way out is natural, deciding to file a separate report is not. The same asymmetry that stopped anyone opening a frame before the middleware did it for them.
- **A frame that fought back and named nothing is asked for one**, in the reply, where the assistant has just written the reason. It points at `report_gap`, which works standalone — the frame is closed by then.
- Only for work that actually fought back: a `smooth` close naming a gap is told why nothing was filed, and the close still succeeds.
- Repeats join the open gap rather than writing a second row, exactly as `report_gap` does — both now share `ComposesGaps`, so the dedupe cannot drift.
- **The ground rules now separate the two kinds of gap**, because the code no longer matches what they said. A person asking for something missing is still offered `report_gap` and never filed without a yes; the tools fighting *you* is yours to report, through `working_on`, without asking them to weigh in on your tooling.
- **New `PagesResults` concern** (on `StaffTool`): `offset`, `direction`, a per-tool `sort`, and `total`/`has_more` on every reply. A sweep of six apps found **62 list tools and five** that let a caller past the cap — the rest ordered one fixed way with no offset, so anything beyond the limit was unreachable by any route, and a full page looked exactly like a complete answer. A tool's own ordering is kept unless the caller asks, so composite orders survive.

## v1.9.2 — 2026-08-27

- **A failed call records what the refusal said.** `reason` was filled only by an ability denial, so every other failure stored `null`: production showed `get_available_slots` failing three times and not one word of why. The tool's own text — a JSON-RPC `error.message`, or the `content` blocks of an `isError` result — is now kept (300 chars), and an uncaught exception stores its class and message. A denial still keeps its own more precise reason.

## v1.9.1 — 2026-08-27

- **`refusedParameters`**: a tool declares fields it turns away on purpose, as name => reason, and the caller gets that reason instead of a typo suggestion. v1.9.0's generic refusal fired first and stole better messages that apps had already written — flex's `update_student` explains that name and e-mail are owned by auth.afpt and that review access has its own tool, which is worth more than "did you mean `mobile`?". A call carrying only refused fields gets just those reasons, with no parameter list appended.

## v1.9.0 — 2026-08-27

An argument a tool does not declare is now refused instead of dropped.

- **`strict_parameters` (on by default).** Every `$request->get()` silently ignores an argument the tool never declared, and the tool then answers confidently about something else. The CRM's `get_available_slots`, handed `user_id` instead of `staff`, ignored it, fell back to the caller and reported that *they* had no booking calendar — the wrong person, for the wrong reason, with nothing to show anything had gone astray. The refusal names the unknown parameter, suggests the closest real one and lists them all.
- **People only.** Service clients are exempt: their calls are code we change deliberately, not a model guessing. An ability denial still wins, so a stray argument never reveals a schema to a token that may not use the tool.
- Off with `MCP_STRICT_PARAMETERS=false`; `always_allowed_parameters` (default `confirm`) is never counted as unknown.
- Redaction moved where it belongs: `Sanitizer` has unit tests, and the call-recording test now proves an undeclared secret is refused outright while a *declared* one (the CRM's `send_sms` `message`) is still redacted in the row.

## v1.8.0 — 2026-08-26

The first assistant to use `working_on` in earnest tried seven times and never got in. Every one of those refusals was logged as a successful read, and the frame it was trying to name looked exactly like one nobody had bothered with.

- **Every refusal names its parameter.** It fixed `effort` after a single refusal, because that message lists the valid values — and never found `purpose` or `result` across six attempts, because those messages asked for a thing without saying what it was called. Now: `` `result` is missing `` where it used to say "say what got in the way".
- **The names it reached for instead are accepted**: `task`, `work`, `doing`, `summary` for `purpose`; `friction`, `shortfall`, `reason`, `note`, `details` for `result`. The reply says which parameter the value went into, so the next call is right rather than merely forgiven.
- **Refusals are counted on the frame** (`mcp_tasks.refusals`, `Task::namingWasRefused()`) and lead `{scheme}://usage` and the usage page. A frame that bounced seven times and one nobody touched were indistinguishable, and they mean opposite things.
- **A tool that refuses is logged as `failed`.** `Response::error()` returns a *successful* JSON-RPC result carrying `isError`, which the transport-level check never saw, so every refusal read as `read`. A denial keeps its more precise `denied`.

## v1.7.0 — 2026-08-26

Servers can merge without stranding their clients, and presets know who they are for.

- **`alias_of` on a server entry.** When two servers merge, every client configured against the absorbed server's path is one deploy from an outage. An alias entry keeps the old path registered, serves the target's class, and makes every access decision against the target's key — a token passes at the alias exactly when it would pass at the server it points to, blocked-owner and staff gates included. Aliases are routing, not servers: the registry's new `canonical()` excludes them, and the catalogue, docs, inventory and summary counts reason over canonical servers only. Nothing offers an alias to a new client.
- **`roles` on a preset.** Permissions alone cannot separate two roles that hold the same key but deserve different token shapes — an owner and an external analyst may both hold `reports`. A preset may now name the roles it is for, matched through the same role reading the permission rules already use (spatie, enum-backed or string `role` attributes). No list means offered to everyone; privileged owners bypass every list — minting the narrower presets is how they test them.
- **The tokens page opens on the configured default preset.** `mount()` took the first key of the resolved presets and ignored `tokens.default_preset` — every app that configured `work` as its default was opening the picker on `read`. Behavior note: pages whose configured default differs from their first preset key open on a different radio after this; that is the configuration finally being honoured.
- The extended checkboxes label themselves with a readable name ("Users Admin") instead of the raw ability string, which moves into the description.

Compatibility: verified against the full suites of flex.afpt, io.afpt, studies.afpt, frontend.l5 and frontend.trustme with no config changes.

## v1.6.0 — 2026-08-26

The two records you could only read through an MCP client now have a page.

- **New page at `settings/mcp-usage`** (`ui.usage_page.enabled`, off by default): what the work was for, what fell short, what worked but fought back, and what nobody named — plus the gap list. Privileged only, like the resources it mirrors. It leads with the share of frames that got a purpose, which is the one number that measures whether anybody is naming their work.
- **A gap can finally be decided.** `Gap::PLANNED`, `DONE` and `DECLINED`, `settledFor()` and `markHeard()` all existed and nothing could reach them, so every reported gap stayed open forever and no reporter ever heard back. The page settles one with a required line saying what was decided; `GapStatusChanged` — which also already existed and was never dispatched — now fires, and everybody who reported it is marked unheard again, so planned and built are two separate pieces of news.

## v1.5.0 — 2026-08-26

Frames open themselves, and closing one carries a judgement of how hard it was.

- **Nobody opens a frame any more.** The middleware opens one on the first call and stamps every call after it. Two rounds of instructions asking the assistant to open one first produced **zero frames against ninety-six real calls** — opening one requires predicting that the work will matter, and models are bad at predicting and good at reacting. Grouping now happens whether anyone cooperates or not.
- `working_on` became *"say what that was"* rather than *"say what this will be"*. It names the open frame and closes it, and a purpose written at the end is better evidence than a guess written at the start.
- **New `effort` on close: `smooth | fiddly | fought_it`, required.** Call counts are a bad proxy for difficulty — read-before-write and preview-then-confirm make a correct write three calls by design. `done` with `fought_it` is the row the old schema could not express at all: it succeeded, so no outcome flags it and no count finds it. `{scheme}://usage` now lists those above the plain successes.
- The nudge to name a frame arrives in the result of the call itself, once, as its own content block — never appended to the tool's own text.
- Closing without a reason is refused for anything except a smooth success. Nullable column, so frames closed before this keep working.

## v1.4.2 — 2026-08-26

- The instruction to open a task frame moved into the connect-time instructions, gated on `learning.enabled`. It had lived only in the ground-rules resource, which an assistant reads late or not at all — so CRM recorded 28 tool calls and zero frames overnight. A frame has to be opened *before* the work, so the instruction has to arrive before the work too. Apps that do not record are unaffected.

## v1.4.1 — 2026-08-25

- `learning.enabled` reads `MCP_LEARNING_ENABLED`, the way `read_only` already reads `MCP_READ_ONLY`. The point of the switch is running it for a fortnight and turning it off again; that should not need a deploy.

## v1.4.0 — 2026-08-25

Task frames: the call log finally knows what the work was *for*, and whether it worked. Off by default — it records what your colleagues do all day, so turning it on is a decision.

- `working_on` opens a frame with one line on what the person wants, and closes it with an outcome: done, partly or failed. Every call in between is stamped with it by the existing activity stamper, so no tool needed a new parameter and no schema changed.
- Closing honestly is enforced where it matters: a `partly` or `failed` without saying what got in the way is refused. Those rows are the point of the feature.
- Opening a second frame closes an abandoned one as `unknown` rather than counting it as a success nobody vouched for; a frame older than `lifetime_hours` (4) ages out the same way. Frames belong to a token, so two people never share one.
- `{scheme}://usage` shows what people came to do lately and whether they got it, shortfalls first — privileged, like the gap list, because it is a record of colleagues' work. A repeat shortfall that is not on the gap list is the strongest signal in the kit.
- `{scheme}://me` tells the person plainly that this is on, what is kept and for how long. Recording what staff do without telling them is a different product.
- New table `mcp_tasks`, events `TaskOpened` and `TaskClosed` (`$task->fellShort()` is the one to listen for), and `mcp-kit:prune` takes frames with the calls they describe. Turn it on with `mcp-kit.learning.enabled`.

## v1.3.1 — 2026-08-25

Gap reports are a developer's list, not a staff one — and the people who report get an answer.

- `{scheme}://gaps` is privileged. Staff report with `report_gap`; reading what everybody reported, with names and their notes, is for whoever builds the app. Before this any token that reached a server could read the lot, including a narrow one held by somebody outside the team.
- The person who reported a gap hears what came of it: `{scheme}://me` shows the ones since built, planned or turned down, with the reason — once, then never again. The ground rules say pass it on in a line, not as the topic of the session.
- The ground rules no longer send the assistant to read the gap list first; the tool merges a repeat report on its own.

## v1.3.0 — 2026-08-25

Gap reports: when the app cannot do what someone needs, the assistant files it instead of the person having to remember afterwards.

- `report_gap` records what they were trying to do, what was missing, and whether it stopped the work. Previews without `confirm=true`; credentials refused; service clients have none.
- The same gap reported again gathers weight instead of duplicating: a matching open gap gains the second person and their note, and one person blocked makes the whole gap blocking. Reporting your own gap twice is refused.
- Privileged staff move a gap through open → planned → done/declined. Closing one without saying what was decided is refused — the people who reported it get nothing from a silent close.
- `{scheme}://gaps` lists what is open, blocking and most-reported first, with what was settled recently. The ground rules tell the assistant to read it before filing.
- The kit stores; the app routes. Listen for `GapReported` and open whatever your team actually reads — a task, an issue, a message. `GapStatusChanged` fires on a move.
- The distinction the ground rules insist on: a tool that refused because the token lacks an ability is **not** a gap — the app can do it and the fix is asking whoever grants it. Only a tool that does not exist is.
- New table `mcp_gap_reports`. Turn it off with `mcp-kit.gaps.enabled`.

## v1.2.1 — 2026-08-25

- A playbook may not take a built-in prompt's name: `getting_started` is refused at save time rather than leaving the client with two prompts of that name.

## v1.2.0 — 2026-08-25

Playbooks: a person saves the way they worked something out, and their client offers it back by name.

- `save_playbook` stores a recipe — title, one-line description, the steps, named `{{ placeholders }}` — under a name the person picks. Previews without `confirm=true` like every other write; `delete=true` removes one. Credentials are refused, a placeholder nobody declared is refused, and the cap is 30 per person.
- Each saved playbook is appended to every server the caller reaches as an MCP prompt, so Claude Code lists it as a slash command. Scope one to certain servers with `servers`, and to certain abilities with `abilities` — a token that cannot run it never sees it.
- `{scheme}://playbooks` lists what the person saved and what colleagues shared, with the steps, for reading rather than running.
- Sharing a playbook with everyone is privileged by default (`mcp-kit.playbooks.policy`). A shared playbook is read-only to colleagues: they save their own under another name.
- New table `mcp_playbooks`, new ground-rules section (offer once, never save without a yes), new events `PlaybookSaved` and `PlaybookForgotten`. Turn the whole thing off with `mcp-kit.playbooks.enabled`.

## v1.1.2 — 2026-08-25

- The connect snippet styles itself instead of trusting the host's Tailwind: a package view is only scanned when the app lists it in `@source`, so the copy button was landing on top of the code.

## v1.1.1 — 2026-08-25

- The copy button sits in the corner of the code block, and every server gets its own block as well as the combined one.

## v1.1.0 — 2026-08-25

- Tokens page: minting moved behind an "Add token" button that closes on success, every connect snippet became a code block with a copy button, and `claude mcp remove` lines joined the `claude mcp add` ones.

## v1.0.0 — 2026-08-24

Stable. The CRM, TrustMe, flex, io, studies and L5 all run on the kit.

- The `note` alias in preview responses is gone; read `next`.
- Since 0.3: preset-driven labels and guards (0.3.4/0.3.5/0.3.8), the wildcard-privilege knob (0.3.5), staff refusals name the missing permission (0.3.7).

## v0.3.5 — 2026-08-24

- `tokens.wildcards_require_privileged` (default true): turn off when every staff member may hold the server wildcard.
- The guard tests find the reads/wildcards presets by grant kind instead of assuming the keys read/full.

## v0.3.4 — 2026-08-24

- Token labels follow the app's own preset names: the wildcard label comes from the first `wildcards` preset, the read label from the first `reads` preset, and so on — read/support/admin works as well as read/work/full.

## v0.3.3 — 2026-08-23

- Tokens page: the lifetime is a choice list (30/90/180/365 days, capped by `tokens.max_days`, the default marked "recommended") instead of a number field.

## v0.3.2 — 2026-08-23

- Channel resolution outside a call: a signed-in user stamps `web`, a personal token `api`, an artisan command `cli`, everything unattended (jobs, webhooks, tests) `system`.
- `ActivityChannel::color()`.
- The lost-permission refusal reads "does not hold the '…' permission".
- Guards: the full preset need not reach a server that opted out of presets (v0.3.1).

## v0.3.0 — 2026-08-23

- `mcp-kit.docs.renderer`: the generated docs blocks come from a `DocsRenderer`; the default adds an ability matrix between `generated:abilities` markers when a document has them.
- `servers.*.presets = false` keeps a server's abilities out of the token presets; `servers.*.shared = false` keeps the shared primitives and the instructions footer off a server (customer-facing servers). `tokens.staff_only` makes presets staff-only.
- `ActivityChannel::options()`.

## v0.2.0 — 2026-08-23

- `ConfirmsWrites` opens the call context itself when no HTTP middleware did (in-app agents on the web guard, direct invocations, tests), so domain rows written during a confirmed write always share the `call_id`; the channel is `chat` when the caller has no personal token.
- `ConfirmsWrites::recordWrite()` and `writeWasRecorded()` are available to base classes that make the audit unconditional; `withinCall()` wraps any execution in a context.
- `McpCallContext` carries the channel; `DefaultChannelResolver` and the stamper read it. The audit writer no longer forces columns on its rows — the stamper fills them like on every other row.

## v0.1.0 — 2026-08-23

First release. One package for the staff-tooling foundation every HeiHallo app used to copy by hand.

- Ability catalogue and token presets from config, with server and family wildcards, explicit-only abilities, legacy aliases and service-client writes.
- `McpKit::server()` / `Mcp::staff()`: every server behind `auth:sanctum`, a per-token throttle, `EnsureMcpAccess` and `AuditMcpCall`. An `Mcp::web` route without the guards refuses to boot.
- `StaffServer` base: authored instructions plus the kit footer, shared primitives appended, read-only mode.
- Tool concerns: `ChecksAbilities`, `ConfirmsWrites` (one preview/confirm shape), `DeclaresInputSchema`, `LinksToAdmin`, `ResolvesPrincipal`; `StaffTool` bundles them.
- Every tool call and every confirmed write is an `activity_log` row in the `mcp` log; `source`, `channel` and `token_name` columns stamped on all activity rows.
- `{scheme}://ground-rules`, `{scheme}://me`, `remember_about_me`, `getting_started`; `users.assistant_memory`.
- Commands: `mcp:install`, `mcp:token`, `mcp:client-token`, `mcp:docs`, `mcp:audit-tokens`, `mcp-kit:prune`.
- Optional Livewire + Flux tokens page and assistant-memory section.
- `Testing\Guards::all()` for apps; Testbench suite on Postgres across Laravel 12/13 and activitylog 4/5.

The `note` key in preview responses is an alias of `next` and goes away in v1.0.
