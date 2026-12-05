
{block name='error'}
    {if empty($debugReport)}
        <p class="error">
            <strong>Error: </strong>
            {$message|escape|nl2br}
        </p>
    {/if}
    {if $error->getConfig()}
        <div class="error">
            <strong>Configuration: </strong>
            {call name=nataTable rows=$error->getConfig()}
        </div>
    {/if}
    {if $trace && empty($debugReport)}
        <p class="error">
            <strong>Trace: </strong>
            <p><code>{$trace}</code></p>
        </p>
    {/if}
{/block}
