{* The daisyui field with the label on the left (sm and up); see field.tpl. *}
{strip}
{if $field.fieldset}<fieldset class="{$field.class} flex flex-col gap-4 sm:flex-row sm:items-baseline" {$field.groupAttrs}>{else}<div class="{$field.class} flex flex-col gap-4 sm:flex-row sm:items-baseline">{/if}
    {if $field.label !== ''}
        <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass} sm:w-1/4 shrink-0">
            <span class="label-text">
                {if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span> {/if}{$field.label}
                {if $field.tooltip}
                    <span class="tooltip tooltip-right" data-tip="{$field.tooltip}" tabindex="0" aria-label="{$field.tooltip}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="size-4 stroke-current opacity-70 inline-block align-middle ml-1" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </span>
                {/if}
            </span>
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
