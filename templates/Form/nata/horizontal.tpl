{* The nata field with the label on the left (sm and up); see field.tpl. *}
{strip}
{if $field.fieldset}<fieldset class="{$field.class} flex flex-col gap-2 sm:flex-row sm:items-start" {$field.groupAttrs}>{else}<div class="{$field.class} flex flex-col gap-2 sm:flex-row sm:items-start">{/if}
    {if $field.label !== ''}
        <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass} pt-2.5 shrink-0 sm:w-1/4{if $field.invalid} text-red-500{/if}">
            {$field.label}{if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span>{/if}
            {if $field.tooltip}
                <span class="relative inline-block group/tip ml-1 align-middle" tabindex="0" aria-label="{$field.tooltip}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="size-4 stroke-gray-400 inline-block" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 px-2 py-1 text-xs text-white bg-gray-900 rounded-md whitespace-nowrap opacity-0 group-hover/tip:opacity-100 group-focus/tip:opacity-100 pointer-events-none transition-opacity z-10" aria-hidden="true">{$field.tooltip}</span>
                </span>
            {/if}
        </{$field.labelTag}>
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
