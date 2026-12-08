{*
 * A field of the daisyui theme. `$field` is built by \Nata\Form\Renderer (its
 * texts are already escaped); `$field.control` is the control's HTML.
 * Keep `form-group`, the `<id>` class, `#<id>-error.nata-field-error` and
 * `[data-nata-form-error-message]`: the form scripts look for them.
 *}
{strip}
{if $field.fieldset}<fieldset class="{$field.class}" {$field.groupAttrs}>{else}<div class="{$field.class}">{/if}
    {if $field.label !== ''}
        <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}">
            <span class="label-text">
                {if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span> {/if}{$field.label}
                {if $field.tooltip}
                    <span class="tooltip tooltip-right" data-tip="{$field.tooltip}" tabindex="0" aria-label="{$field.tooltip}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="size-4 stroke-current opacity-70 inline-block align-middle ml-1" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </span>
                {/if}
            </span>
        </{$field.labelTag}>
    {/if}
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
