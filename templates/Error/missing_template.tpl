
{block name='heading'}
    <h2>Missing Template</h2>
{/block}
{block name='error'}
    {if empty($debugReport)}
        <p class="error">
            <strong>Error:</strong> {$message|escape}
        </p>
    {/if}
    <p class="error">
        <strong>Template Path:</strong> {if $template_path}<code>{$template_path|escape}</code>{else}<em class="text-muted">not set</em>{/if}
    </p>
    <p class="error">
        <strong>Layout:</strong> {if $layout}<code>{$layout|escape}</code>{else}<em class="text-muted">not set</em>{/if}
    </p>
    {if $plugin}
        <p class="error">
            <strong>Plugin:</strong> <code>{$plugin|escape}</code>
        </p>
    {/if}
    <div class="error">
        <strong>Search paths:</strong>
        <pre><code>{foreach $paths as $path}{$path|escape}
{foreachelse}none{/foreach}</code></pre>
    </div>
{/block}

{block name='solution'}
    <p>Create a template file <code>{$template_file|escape}</code> on <code>{$defaultpath|escape}</code></p>
{/block}
