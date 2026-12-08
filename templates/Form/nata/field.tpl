{*
 * A field of the nata theme. `$field` is built by \Nata\Form\Renderer (its
 * texts are already escaped); `$field.control` is the control's HTML.
 * Keep `form-group`, the `<id>` class, `#<id>-error.nata-field-error` and
 * `[data-nata-form-error-message]`: the form scripts look for them.
 * `$field.tooltipHtml` is the core's tooltip (nata.form.css, nata.form.js).
 *}
{strip}
{capture name=label}{if $field.label !== ''}
    <{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}{if $field.fieldset} {$field.headClass}{/if}{if $field.invalid} text-red-500{/if}">
        {$field.label}{if $field.required}<span class="{$field.requiredClass}" aria-hidden="true">{$field.requiredCue}</span>{/if}{if $field.optionalCue !== ''} <span class="{$field.optionalClass}">{$field.optionalCue}</span>{/if}
        {if $field.fieldset}{$field.tooltipHtml}{/if}
    </{$field.labelTag}>
{/if}{/capture}
{if $field.fieldset}<fieldset class="{$field.class}" {$field.groupAttrs}>{else}<div class="{$field.class}">{/if}
    {* The tooltip is a button: next to the label, not in it; in a legend *}
    {if $field.fieldset && $field.label !== ''}
        {$smarty.capture.label}
    {elseif $field.label !== '' || $field.tooltipHtml !== ''}
        <div class="{$field.headClass}">{$smarty.capture.label}{$field.tooltipHtml}</div>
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
