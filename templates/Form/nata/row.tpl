{*
 * Fields of the same row. $fields: their HTML; $count; $class: the theme's
 * `row` class. The grid classes are written in full so Tailwind finds them.
 *}
{strip}
{assign var=cols value=[2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-4', 5 => 'md:grid-cols-5', 6 => 'md:grid-cols-6']}
<div class="{$class} {$cols[$count]|default:'md:grid-cols-6'}">
    {foreach $fields as $html}
        <div>{$html}</div>
    {/foreach}
</div>
{/strip}
