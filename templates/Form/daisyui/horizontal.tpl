{* The daisyui field with the label on the left (sm and up); see field.tpl. *}
{strip}
{if $field.fieldset}<fieldset class="{$field.class} flex flex-col gap-4 sm:flex-row sm:items-baseline" {$field.groupAttrs}>{else}<div class="{$field.class} flex flex-col gap-4 sm:flex-row sm:items-baseline">{/if}
    {if $field.fieldset && $field.label !== ''}
        <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass} {$field.headClass} sm:w-1/4 shrink-0">
            <span class="label-text">
                {if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span> {/if}{$field.label}{if $field.optionalCue !== ''} <span class="{$field.optionalClass}">{$field.optionalCue}</span>{/if}
            </span>
            {$field.tooltipHtml}
        </{$field.labelTag}>
    {elseif $field.label !== '' || $field.tooltipHtml !== ''}
        {* The tooltip is a button: next to the label, not in it *}
        <div class="{$field.headClass} sm:w-1/4 shrink-0">
            {if $field.label !== ''}
                <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}">
                    <span class="label-text">
                        {if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span> {/if}{$field.label}{if $field.optionalCue !== ''} <span class="{$field.optionalClass}">{$field.optionalCue}</span>{/if}
                    </span>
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
        <div id="{$field.errorId}" class="{$field.errorClass}"{if !$field.invalid} hidden{/if}>
            <span data-nata-form-error-message>{$field.error}</span>
        </div>
    </div>
{if $field.fieldset}</fieldset>{else}</div>{/if}
{/strip}
