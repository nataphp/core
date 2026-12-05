{* Debug error page (only with debug on). Self-contained: no CDN, works offline.
   Child templates (missing_controller.tpl...) fill the heading, error and
   solution blocks; the rest comes from $debugReport (Nata\Error\DebugReport). *}
{function name=nataValue value=null}{strip}
    {if $value === null}<span class="v-null">null</span>
    {elseif $value === true}<span class="v-bool">true</span>
    {elseif $value === false}<span class="v-bool">false</span>
    {elseif $value === ''}<span class="v-null">(empty)</span>
    {else}{$value|escape}{/if}
{/strip}{/function}
{function name=nataTable rows=[]}
    <table class="kv">
        {foreach $rows as $key => $value}
            <tr>
                <th>{$key|escape}</th>
                <td>{if is_array($value)}{if $value}{call name=nataTable rows=$value}{else}<span class="v-null">[]</span>{/if}{else}{call name=nataValue value=$value}{/if}</td>
            </tr>
        {/foreach}
    </table>
{/function}
{function name=nataCode lines=[]}
    <pre class="code">{foreach $lines as $line}<span class="ln{if $line.current} cur{/if}"><span class="no">{$line.number}</span>{$line.code|escape}
</span>{/foreach}</pre>
{/function}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{$name|escape}{if !empty($debugReport)}: {$debugReport.exception.message|truncate:80|escape}{/if}</title>
    <style>{literal}
        :root {
            --bg: #f6f7f9; --card: #fff; --text: #1d2330; --muted: #677086; --line: #e3e6ec;
            --brand: #00AEEF; --accent: #d9363e; --accent-soft: #fdecec; --link: #0088c7; --code-bg: #f8f9fb;
            --cur: #fff1c2; --cur-line: #f0b400; --app: #1f9d55; --fw: #6b5bd6; --vendor: #8a8f9c;
            --mono: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #11141a; --card: #191d25; --text: #e4e7ee; --muted: #8e97aa; --line: #2a303c;
                --brand: #2bbcf2; --accent: #ff5f67; --accent-soft: #3a1d21; --link: #5cc8f5; --code-bg: #141821;
                --cur: #3b3317; --cur-line: #e0a800; --app: #45c27a; --fw: #9d8fff; --vendor: #7b8191;
            }
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        a { color: var(--link); }
        code, pre { font-family: var(--mono); font-size: 13px; }
        code { background: var(--code-bg); border: 1px solid var(--line); border-radius: 4px; padding: 1px 5px; }
        pre { background: var(--code-bg); border: 1px solid var(--line); border-radius: 6px; padding: 12px; overflow: auto; }
        pre code { border: 0; padding: 0; background: none; }
        hr { border: 0; border-top: 1px solid var(--line); margin: 16px 0; }
        .text-muted, .muted { color: var(--muted); }
        .wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; }
        .topbar { background: var(--card); border-bottom: 3px solid var(--brand); position: sticky; top: 0; z-index: 5; }
        .topbar .wrap { display: flex; align-items: center; gap: 16px; height: 48px; }
        .brand { display: flex; align-items: center; gap: 8px; }
        .brand .mark { width: 26px; height: 26px; flex: none; }
        .brand .word { color: var(--brand); font-size: 20px; font-weight: 300; letter-spacing: -.3px; line-height: 1; }
        .brand .word b { font-weight: 700; }
        .brand .badge { color: var(--brand); }
        .topbar nav { display: flex; gap: 14px; flex: 1; overflow-x: auto; white-space: nowrap; }
        .topbar nav a { color: var(--muted); text-decoration: none; font-size: 14px; }
        .topbar nav a:hover { color: var(--text); }
        button.copy { font: inherit; font-size: 13px; cursor: pointer; border: 1px solid var(--line); background: var(--bg); color: var(--text); border-radius: 6px; padding: 5px 10px; }
        button.copy:hover { border-color: var(--muted); }
        .hero { background: var(--card); border-bottom: 1px solid var(--line); padding: 26px 0 22px; }
        .hero .class { font-family: var(--mono); font-size: 13px; color: var(--accent); word-break: break-all; }
        .hero h1, .hero h2 { font-size: 26px; margin: 4px 0 8px; line-height: 1.25; }
        .hero .message { font-size: 18px; margin: 0 0 12px; white-space: pre-wrap; word-break: break-word; }
        .hero .where { font-family: var(--mono); font-size: 13px; color: var(--muted); word-break: break-all; }
        .hero p.error { margin: 6px 0; }
        main { padding: 20px 0 40px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 10px; margin: 0 0 18px; overflow: hidden; }
        .card > h3 { margin: 0; padding: 12px 16px; font-size: 15px; border-bottom: 1px solid var(--line); display: flex; align-items: center; gap: 10px; }
        .card > h3 .count { font-weight: 400; color: var(--muted); font-size: 13px; }
        .card .body { padding: 14px 16px; }
        .card .body > :first-child { margin-top: 0; }
        .card .body > :last-child { margin-bottom: 0; }
        .solution:not(:has(.body > *)) { display: none; }
        .solution .body > hr:first-child, .solution .body > hr:last-child { display: none; }
        .solution h4 { margin: 0 0 8px; }
        .badge { display: inline-block; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; border-radius: 10px; padding: 1px 8px; border: 1px solid currentColor; }
        .o-app { color: var(--app); } .o-framework { color: var(--fw); } .o-vendor, .o-internal { color: var(--vendor); }
        .frames-toolbar { display: flex; align-items: center; gap: 8px; padding: 10px 16px; border-bottom: 1px solid var(--line); font-size: 13px; color: var(--muted); }
        .frame { border-bottom: 1px solid var(--line); }
        .frame:last-child { border-bottom: 0; }
        .frame > summary { cursor: pointer; padding: 9px 16px; display: flex; gap: 10px; align-items: baseline; flex-wrap: wrap; list-style: none; }
        .frame > summary::-webkit-details-marker { display: none; }
        .frame > summary::before { content: "▸"; color: var(--muted); width: 10px; }
        .frame[open] > summary::before { content: "▾"; }
        .frame > summary:hover { background: var(--code-bg); }
        .frame .idx { color: var(--muted); font-family: var(--mono); font-size: 12px; min-width: 26px; }
        .frame .call { font-family: var(--mono); font-size: 13px; font-weight: 600; word-break: break-all; }
        .frame .args { color: var(--muted); font-weight: 400; }
        .frame .loc { font-family: var(--mono); font-size: 12px; color: var(--muted); word-break: break-all; }
        .frame .code { margin: 0 16px 12px; }
        .card:has(#all-frames:not(:checked)) .frame.secondary { display: none; }
        pre.code { padding: 8px 0; line-height: 1.55; }
        pre.code .ln { display: block; padding: 0 12px 0 0; white-space: pre; }
        pre.code .ln.cur { background: var(--cur); box-shadow: inset 3px 0 0 var(--cur-line); }
        pre.code .no { display: inline-block; width: 52px; padding-right: 12px; margin-right: 12px; text-align: right; color: var(--muted); border-right: 1px solid var(--line); user-select: none; }
        table.kv { border-collapse: collapse; width: 100%; font-size: 13px; }
        table.kv th, table.kv td { text-align: left; vertical-align: top; padding: 5px 8px; border-bottom: 1px solid var(--line); }
        table.kv tr:last-child > th, table.kv tr:last-child > td { border-bottom: 0; }
        table.kv th { width: 220px; font-weight: 600; color: var(--muted); font-family: var(--mono); word-break: break-all; }
        table.kv td { font-family: var(--mono); word-break: break-word; white-space: pre-wrap; }
        table.kv table.kv { background: var(--code-bg); border: 1px solid var(--line); border-radius: 4px; }
        table.kv table.kv th { width: 160px; }
        .v-null, .v-bool { color: var(--muted); font-style: italic; }
        h4.sub { margin: 16px 0 6px; font-size: 13px; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); }
        h4.sub:first-child { margin-top: 0; }
        .request-line { font-family: var(--mono); font-size: 14px; word-break: break-all; margin: 0 0 10px; }
        .method { font-weight: 700; color: var(--accent); margin-right: 6px; }
        .cause { padding: 12px 16px; border-bottom: 1px solid var(--line); }
        .cause:last-child { border-bottom: 0; }
        .cause .class { font-family: var(--mono); font-size: 13px; color: var(--accent); }
        .cause .msg { margin: 2px 0; white-space: pre-wrap; word-break: break-word; }
        .cause details { margin-top: 6px; font-size: 13px; }
        .cause details ol { margin: 6px 0 0; padding-left: 22px; font-family: var(--mono); font-size: 12px; color: var(--muted); }
        footer { color: var(--muted); font-size: 13px; padding: 0 0 30px; }
        .toast { position: fixed; bottom: 20px; right: 20px; background: var(--text); color: var(--bg); padding: 8px 14px; border-radius: 6px; font-size: 13px; opacity: 0; transition: opacity .2s; pointer-events: none; }
        .toast.on { opacity: 1; }
    {/literal}</style>
</head>
<body>
    <div class="topbar">
        <div class="wrap">
            <div class="brand">
                <svg class="mark" viewBox="0 0 40 40" aria-hidden="true">
                    <circle cx="20" cy="20" r="20" fill="#00AEEF"/>
                    <circle cx="20" cy="20" r="17.4" fill="#4FC3F3"/>
                    <circle cx="20" cy="20" r="15" fill="#80D3F6"/>
                    <circle cx="20" cy="20" r="12.8" fill="#B3E5FA"/>
                    <circle cx="20" cy="20" r="11" fill="#fff"/>
                </svg>
                <span class="word">nata<b>php</b></span>
                <span class="badge">debug</span>
            </div>
            <nav>
                {if !empty($debugReport)}
                    <a href="#stack">Stack</a>
                    {if $debugReport.previous}<a href="#causes">Causes</a>{/if}
                    {if $debugReport.sql}<a href="#sql">SQL</a>{/if}
                    {if $debugReport.request}<a href="#request">Request</a>{/if}
                    {if $debugReport.route}<a href="#route">Route</a>{/if}
                    {if $debugReport.session !== null}<a href="#session">Session</a>{/if}
                    <a href="#environment">Environment</a>
                {/if}
            </nav>
            {if !empty($debugReport)}<button type="button" class="copy" id="copy-report" title="Copy the report as plain text (secrets are masked)">Copy as text</button>{/if}
        </div>
    </div>

    <header class="hero">
        <div class="wrap">
            {if !empty($debugReport)}
                <div class="class">{$debugReport.exception.class|escape}{if $debugReport.exception.code} <span class="muted">(code {$debugReport.exception.code|escape})</span>{/if}</div>
            {/if}
            {block name='heading'}
                <h2>{$name|escape}</h2>
            {/block}
            {if !empty($debugReport)}
                <p class="message">{$debugReport.exception.message|escape}</p>
                <div class="where">{$debugReport.exception.path|escape}:{$debugReport.exception.line|escape}</div>
            {/if}
            {block name='error'}
                {if empty($debugReport)}
                    <p class="error"><strong>Error: </strong>{$message|escape|nl2br}</p>
                    <p class="error"><strong>File: </strong><code>{$file|escape}</code></p>
                    <p class="error"><strong>Line: </strong><code>{$line|escape}</code></p>
                {/if}
                {if !empty($plugin)}
                    <p class="error"><strong>Plugin: </strong><code>{$plugin|escape}</code></p>
                {/if}
                {if empty($debugReport)}
                    <p class="error"><strong>Trace: </strong></p>
                    {if $error}<pre>{$error->getTraceAsString()|escape}</pre>{else}<pre>{$trace}</pre>{/if}
                {/if}
            {/block}
        </div>
    </header>

    <main class="wrap">
        <section class="card solution">
            <div class="body">
                {block name='solution'}
                    <h4>Solution</h4>
                    <p class="text-muted"><small><em>No suggestion for this problem at the moment.</em></small></p>
                {/block}
            </div>
        </section>

        {if !empty($debugReport)}
            {$report = $debugReport}

            {if $report.sql}
                <section class="card" id="sql">
                    <h3>SQL</h3>
                    <div class="body">
                        <pre><code>{$report.sql.sql|escape}</code></pre>
                        {if $report.sql.params}
                            <h4 class="sub">Parameters</h4>
                            {call name=nataTable rows=$report.sql.params}
                        {/if}
                    </div>
                </section>
            {/if}

            {* App frames are shown; framework, vendor and internal ones behind the
               checkbox (all of them if the app has none). The throw point and the
               first app frame are open. *}
            {$appFrames = 0}
            {foreach $report.frames as $frame}{if $frame.origin == 'app'}{$appFrames = $appFrames + 1}{/if}{/foreach}
            {$openedApp = false}
            <section class="card" id="stack">
                <h3>Stack <span class="count">{$report.frames|count} frames, {$appFrames} in the app</span></h3>
                <label class="frames-toolbar">
                    <input type="checkbox" id="all-frames"{if !$appFrames} checked{/if}>
                    Show framework and vendor frames
                </label>
                <div class="frames">
                    {foreach $report.frames as $frame}
                        {$open = $frame.index == 0 || ($frame.origin == 'app' && !$openedApp && $frame.code)}
                        {if $frame.origin == 'app' && $frame.code}{$openedApp = true}{/if}
                        <details class="frame{if $frame.origin != 'app' && $frame.index != 0} secondary{/if}"{if $open} open{/if}>
                            <summary>
                                <span class="idx">#{$frame.index}</span>
                                {if $frame.call}<span class="call">{$frame.call|regex_replace:'/\(\)$/':''|escape}(<span class="args">{$frame.args|join:', '|escape}</span>)</span>{else}<span class="call">{if $frame.index == 0}thrown here{else}{ldelim}main{rdelim}{/if}</span>{/if}
                                <span class="loc">{$frame.path|escape}{if $frame.line}:{$frame.line}{/if}</span>
                                <span class="badge o-{$frame.origin}">{$frame.origin}</span>
                            </summary>
                            {if $frame.code}
                                <div class="code">{call name=nataCode lines=$frame.code}</div>
                            {else}
                                <div class="code muted"><small>No code to show.</small></div>
                            {/if}
                        </details>
                    {/foreach}
                </div>
            </section>

            {if $report.previous}
                <section class="card" id="causes">
                    <h3>Caused by <span class="count">{$report.previous|count}</span></h3>
                    {foreach $report.previous as $cause}
                        <div class="cause">
                            <div class="class">{$cause.class|escape}{if $cause.code} <span class="muted">(code {$cause.code|escape})</span>{/if}</div>
                            <p class="msg">{$cause.message|escape}</p>
                            <div class="muted"><code>{$cause.path|escape}:{$cause.line|escape}</code></div>
                            {if $cause.frames}
                                <details>
                                    <summary>Stack ({$cause.frames|count} frames)</summary>
                                    <ol start="0">
                                        {foreach $cause.frames as $frame}
                                            <li>{if $frame.call}{$frame.call|regex_replace:'/\(\)$/':''|escape}({$frame.args|join:', '|escape}) {/if}{$frame.path|escape}{if $frame.line}:{$frame.line}{/if}</li>
                                        {/foreach}
                                    </ol>
                                </details>
                            {/if}
                        </div>
                    {/foreach}
                </section>
            {/if}

            {if $report.request}
                {$request = $report.request}
                <section class="card" id="request">
                    <h3>Request</h3>
                    <div class="body">
                        <p class="request-line"><span class="method">{$request.method|escape}</span>{$request.url|escape}</p>
                        {$summary = []}
                        {if $request.ip}{$summary['Client IP'] = $request.ip}{/if}
                        {if $request.referer}{$summary['Referer'] = $request.referer}{/if}
                        {if $summary}{call name=nataTable rows=$summary}{/if}
                        {foreach ['query' => 'Query', 'data' => 'Body', 'files' => 'Files', 'cookies' => 'Cookies', 'headers' => 'Headers'] as $part => $title}
                            {if !empty($request[$part])}
                                <h4 class="sub">{$title}</h4>
                                {call name=nataTable rows=$request[$part]}
                            {/if}
                        {/foreach}
                    </div>
                </section>
            {/if}

            {if $report.route}
                <section class="card" id="route">
                    <h3>Route</h3>
                    <div class="body">{call name=nataTable rows=$report.route}</div>
                </section>
            {/if}

            {if $report.session !== null}
                <section class="card" id="session">
                    <h3>Session</h3>
                    <div class="body">{if $report.session}{call name=nataTable rows=$report.session}{else}<span class="muted">Empty.</span>{/if}</div>
                </section>
            {/if}

            <section class="card" id="environment">
                <h3>Environment</h3>
                <div class="body">{call name=nataTable rows=$report.environment}</div>
            </section>

            <textarea id="report-text" hidden readonly>{$report.text|escape}</textarea>
        {/if}

        {block name='footer'}
            <footer>PHP {phpversion} - NataPHP Framework{if $smarty.const.VERSION|default:''} {$smarty.const.VERSION|escape}{/if}. Values whose name looks secret (passwords, tokens, keys, cookies) are masked.</footer>
        {/block}
    </main>

    <div class="toast" id="toast">Copied</div>
    <script>{literal}
        (function () {
            var button = document.getElementById('copy-report');
            var text = document.getElementById('report-text');
            if (!button || !text) {
                return;
            }
            button.addEventListener('click', function () {
                var done = function () {
                    var toast = document.getElementById('toast');
                    toast.className = 'toast on';
                    setTimeout(function () { toast.className = 'toast'; }, 1500);
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text.value).then(done);
                    return;
                }
                text.hidden = false;
                text.select();
                document.execCommand('copy');
                text.hidden = true;
                done();
            });
        })();
    {/literal}</script>
</body>
</html>
