{* The nata field with the label on the left (sm and up); see field.tpl. *}
{strip}
{if $field.fieldset}<fieldset class="{$field.class} flex flex-col gap-2 sm:flex-row sm:items-start" {$field.groupAttrs}>{else}<div class="{$field.class} flex flex-col gap-2 sm:flex-row sm:items-start">{/if}
    {if $field.fieldset && $field.label !== ''}
        <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass} {$field.headClass} pt-2.5 shrink-0 sm:w-1/4{if $field.invalid} text-red-500{/if}">
            {$field.label}{if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span>{/if}{if $field.optionalCue !== ''} <span class="{$field.optionalClass}">{$field.optionalCue}</span>{/if}
            {$field.tooltipHtml}
        </{$field.labelTag}>
    {elseif $field.label !== '' || $field.tooltipHtml !== ''}
        {* The tooltip is a button: next to the label, not in it *}
        <div class="{$field.headClass} pt-2.5 shrink-0 sm:w-1/4">
            {if $field.label !== ''}
                <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}{if $field.invalid} text-red-500{/if}">
                    {$field.label}{if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span>{/if}{if $field.optionalCue !== ''} <span class="{$field.optionalClass}">{$field.optionalCue}</span>{/if}
                </{$field.labelTag}>
            {/if}
            {$field.tooltipHtml}
        </div>
    {elseif !$field.placeholder}
        <span class="hidden sm:block sm:w-1/4 shrink-0"></span>
    {/if}
    <div class="flex-1 min-w-0">
        {$field.control}
        {$field.counter}
        {if $field.description !== ''}
            <p id="{$field.descriptionId}" class="{$field.descriptionClass}">{$field.description}</p>
        {/if}
        <div id="{$field.errorId}" class="{$field.errorClass}">
            <span data-nata-form-error-message>{$field.error}</span>
        </div>
    </div>
{if $field.fieldset}</fieldset>{else}</div>{/if}
{/strip}
