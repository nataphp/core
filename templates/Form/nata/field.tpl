{*
 * A field of the nata theme. `$field` is built by \Nata\Form\Renderer (its
 * texts are already escaped); `$field.control` is the control's HTML.
 * Keep `form-group`, the `<id>` class, `#<id>-error.nata-field-error` and
 * `[data-nata-form-error-message]`: the form scripts look for them.
 *}
{strip}
{capture name=label}{if $field.label !== ''}
    <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}{if $field.invalid} text-red-500{/if}">
        {$field.label}{if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span>{/if}
        {if $field.tooltip}
            <span class="relative inline-block group/tip ml-1 align-middle" tabindex="0" aria-label="{$field.tooltip}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="size-4 stroke-gray-400 inline-block" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 px-2 py-1 text-xs text-white bg-gray-900 rounded-md whitespace-nowrap opacity-0 group-hover/tip:opacity-100 group-focus/tip:opacity-100 pointer-events-none transition-opacity z-10" aria-hidden="true">{$field.tooltip}</span>
            </span>
        {/if}
    </{$field.labelTag}>
{/if}{/capture}
{if $field.fieldset}<fieldset class="{$field.class}" {$field.groupAttrs}>{else}<div class="{$field.class}">{/if}
    {$smarty.capture.label}
    {$field.control}
    {$field.counter}
    {if $field.description !== ''}
        <p id="{$field.descriptionId}" class="{$field.descriptionClass}">{$field.description}</p>
    {/if}
    <div id="{$field.errorId}" class="{$field.errorClass}">
        <span data-nata-form-error-message>{$field.error}</span>
    </div>
{if $field.fieldset}</fieldset>{else}</div>{/if}
{/strip}
