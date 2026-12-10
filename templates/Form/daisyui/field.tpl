{*
 * A field of the daisyui theme. `$field` is built by \Nata\Form\Renderer (its
 * texts are already escaped); `$field.control` is the control's HTML.
 * Keep `form-group`, the `<id>` class, `#<id>-error.nata-field-error` and
 * `[data-nata-form-error-message]`: the form scripts look for them.
 * `$field.tooltipHtml` is the core's tooltip (nata.form.css, nata.form.js).
 *}
{strip}
{if $field.fieldset}<fieldset class="{$field.class}" {$field.groupAttrs}>{else}<div class="{$field.class}">{/if}
    {if $field.fieldset && $field.label !== ''}
        <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass} {$field.headClass}">
            <span class="label-text">
                {if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span> {/if}{$field.label}{if $field.optionalCue !== ''} <span class="{$field.optionalClass}">{$field.optionalCue}</span>{/if}
            </span>
            {$field.tooltipHtml}
        </{$field.labelTag}>
    {elseif $field.label !== '' || $field.tooltipHtml !== ''}
        {* The tooltip is a button: next to the label, not in it *}
        <div class="{$field.headClass}">
            {if $field.label !== ''}
                <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}">
                    <span class="label-text">
                        {if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span> {/if}{$field.label}{if $field.optionalCue !== ''} <span class="{$field.optionalClass}">{$field.optionalCue}</span>{/if}
                    </span>
                </{$field.labelTag}>
            {/if}
            {$field.tooltipHtml}
        </div>
    {/if}
    {$field.control}
    {$field.counter}
    {if $field.description !== ''}
        <p id="{$field.descriptionId}" class="{$field.descriptionClass}">{$field.description}</p>
    {/if}
    <div id="{$field.errorId}" class="{$field.errorClass}"{if !$field.invalid} hidden{/if}>
        <span data-nata-form-error-message>{$field.error}</span>
    </div>
{if $field.fieldset}</fieldset>{else}</div>{/if}
{/strip}
